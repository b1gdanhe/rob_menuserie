<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class SettingRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** Retourne toutes les valeurs sous forme de tableau associatif [key => value]. */
    public function all(): array
    {
        $stmt = $this->db->query('SELECT setting_key, setting_value FROM site_settings');
        $settings = [];
        foreach ($stmt->fetchAll() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        return $settings;
    }

    public function get(string $key, string $default = ''): string
    {
        $stmt = $this->db->prepare('SELECT setting_value FROM site_settings WHERE setting_key = :key');
        $stmt->execute(['key' => $key]);
        $row = $stmt->fetch();

        return $row === false ? $default : $row['setting_value'];
    }

    public function set(string $key, string $value): void
    {
        // REPLACE INTO est supporté à la fois par MySQL et SQLite (contrairement à
        // "ON DUPLICATE KEY UPDATE", spécifique à MySQL).
        $stmt = $this->db->prepare(
            'REPLACE INTO site_settings (setting_key, setting_value) VALUES (:key, :value)'
        );
        $stmt->execute(['key' => $key, 'value' => $value]);
    }

    /** Enregistre plusieurs paramètres en une fois : [key => value, ...]. */
    public function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $this->set($key, (string) $value);
        }
    }
}
