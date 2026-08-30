<?php

declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class TestimonialRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function allActive(): array
    {
        $stmt = $this->db->query(
            'SELECT * FROM testimonials WHERE active = 1 ORDER BY sort_order ASC, id ASC'
        );

        return $stmt->fetchAll();
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT * FROM testimonials ORDER BY sort_order ASC, id ASC');

        return $stmt->fetchAll();
    }

    public function find(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM testimonials WHERE id = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();

        return $row === false ? null : $row;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO testimonials (client_name, client_role, content, rating, image, sort_order, active)
             VALUES (:client_name, :client_role, :content, :rating, :image, :sort_order, :active)'
        );
        $stmt->execute([
            'client_name' => $data['client_name'],
            'client_role' => $data['client_role'] ?? '',
            'content' => $data['content'],
            'rating' => $data['rating'] ?? 5,
            'image' => $data['image'] ?? '',
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $data['active'] ?? 1,
        ]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE testimonials SET client_name = :client_name, client_role = :client_role,
             content = :content, rating = :rating, image = :image, sort_order = :sort_order,
             active = :active WHERE id = :id'
        );
        $stmt->execute([
            'id' => $id,
            'client_name' => $data['client_name'],
            'client_role' => $data['client_role'] ?? '',
            'content' => $data['content'],
            'rating' => $data['rating'] ?? 5,
            'image' => $data['image'] ?? '',
            'sort_order' => $data['sort_order'] ?? 0,
            'active' => $data['active'] ?? 1,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM testimonials WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }
}
