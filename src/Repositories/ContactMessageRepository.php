<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ContactMessageRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO contact_messages (name, phone, email, service_type, message, ip_address)
             VALUES (:name, :phone, :email, :service_type, :message, :ip_address)'
        );
        $stmt->execute([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'service_type' => $data['service_type'] ?? '',
            'message' => $data['message'],
            'ip_address' => $data['ip_address'],
        ]);

        return (int) $this->db->lastInsertId();
    }

    /** Nombre de messages envoyés depuis cette IP dans les $minutes dernières minutes (anti-spam). */
    public function countRecentByIp(string $ip, int $minutes = 10): int
    {
        // Cutoff calculé en PHP (portable MySQL/SQLite) plutôt qu'avec NOW()/INTERVAL,
        // spécifiques à MySQL : les deux moteurs stockent created_at au format 'Y-m-d H:i:s',
        // qui se compare correctement en chaîne.
        $cutoff = date('Y-m-d H:i:s', time() - $minutes * 60);

        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS c FROM contact_messages WHERE ip_address = :ip AND created_at >= :cutoff'
        );
        $stmt->execute(['ip' => $ip, 'cutoff' => $cutoff]);

        return (int) $stmt->fetch()['c'];
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT * FROM contact_messages ORDER BY created_at DESC');

        return $stmt->fetchAll();
    }

    public function markProcessed(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE contact_messages SET status = 'processed' WHERE id = :id");
        $stmt->execute(['id' => $id]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM contact_messages WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
