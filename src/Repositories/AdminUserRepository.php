<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class AdminUserRepository
{
    private const MAX_ATTEMPTS = 5;
    private const LOCK_MINUTES = 15;

    public function __construct(private PDO $db)
    {
    }

    public function findByUsername(string $username): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM admin_users WHERE username = :username');
        $stmt->execute(['username' => $username]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM admin_users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    /** Un compte fraîchement créé doit toujours changer son mot de passe à la première connexion. */
    public function create(string $username, string $password): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO admin_users (username, password_hash, must_change_password)
             VALUES (:username, :hash, 1)'
        );
        $stmt->execute([
            'username' => $username,
            'hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function mustChangePassword(array $user): bool
    {
        return (int) ($user['must_change_password'] ?? 0) === 1;
    }

    public function isLocked(array $user): bool
    {
        return $user['locked_until'] !== null && strtotime($user['locked_until']) > time();
    }

    public function registerFailedAttempt(int $id, int $currentAttempts): void
    {
        $attempts = $currentAttempts + 1;
        $lockUntil = null;

        if ($attempts >= self::MAX_ATTEMPTS) {
            $lockUntil = date('Y-m-d H:i:s', time() + self::LOCK_MINUTES * 60);
            $attempts = 0;
        }

        $stmt = $this->db->prepare(
            'UPDATE admin_users SET failed_attempts = :attempts, locked_until = :locked_until WHERE id = :id'
        );
        $stmt->execute(['attempts' => $attempts, 'locked_until' => $lockUntil, 'id' => $id]);
    }

    public function resetFailedAttempts(int $id): void
    {
        $stmt = $this->db->prepare(
            'UPDATE admin_users SET failed_attempts = 0, locked_until = NULL WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
    }

    /** Changer son propre mot de passe (formulaire admin) lève l'obligation de le changer. */
    public function updatePassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare(
            'UPDATE admin_users SET password_hash = :hash, must_change_password = 0 WHERE id = :id'
        );
        $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
    }

    /**
     * Réinitialisation externe (ex. `seed.php --force`) : à la différence de updatePassword(),
     * on réarme must_change_password pour forcer un changement à la prochaine connexion,
     * puisque le mot de passe imposé (ex. "admin") n'est pas censé rester utilisé tel quel.
     */
    public function resetPassword(int $id, string $password): void
    {
        $stmt = $this->db->prepare(
            'UPDATE admin_users SET password_hash = :hash, must_change_password = 1,
             failed_attempts = 0, locked_until = NULL WHERE id = :id'
        );
        $stmt->execute(['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]);
    }
}
