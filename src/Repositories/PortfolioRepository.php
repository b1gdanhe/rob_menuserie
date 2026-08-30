<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class PortfolioRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function allActive(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM portfolio_items WHERE active = 1 ORDER BY sort_order ASC, id DESC'
        );

        return $stmt->fetchAll();
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT * FROM portfolio_items ORDER BY sort_order ASC, id DESC');

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM portfolio_items WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO portfolio_items (category, title, description, image, sort_order, active)
             VALUES (:category, :title, :description, :image, :sort_order, :active)'
        );
        $stmt->execute([
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'],
            'image' => $data['image'],
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $data['active'] ?? 1,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE portfolio_items SET category = :category, title = :title, description = :description,
             image = :image, sort_order = :sort_order, active = :active WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'category' => $data['category'],
            'title' => $data['title'],
            'description' => $data['description'],
            'image' => $data['image'],
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $data['active'] ?? 1,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM portfolio_items WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
