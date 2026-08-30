<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class ServiceRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function allActive(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM services WHERE active = 1 ORDER BY sort_order ASC, id ASC'
        );

        return $stmt->fetchAll();
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT * FROM services ORDER BY sort_order ASC, id ASC');

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM services WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO services (title, description, icon, image, sort_order, active)
             VALUES (:title, :description, :icon, :image, :sort_order, :active)'
        );
        $stmt->execute([
            'title' => $data['title'],
            'description' => $data['description'],
            'icon' => $data['icon'] ?? '',
            'image' => $data['image'],
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $data['active'] ?? 1,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE services SET title = :title, description = :description, icon = :icon,
             image = :image, sort_order = :sort_order, active = :active WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'title' => $data['title'],
            'description' => $data['description'],
            'icon' => $data['icon'] ?? '',
            'image' => $data['image'],
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $data['active'] ?? 1,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM services WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
