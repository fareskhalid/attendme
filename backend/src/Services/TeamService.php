<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use PDO;

final class TeamService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function listAll(): array
    {
        $stmt = $this->db->query(
            'SELECT id, name, created_at FROM teams ORDER BY name'
        );
        return $stmt->fetchAll();
    }

    public function create(string $name): int
    {
        $stmt = $this->db->prepare('INSERT INTO teams (name) VALUES (:name)');
        $stmt->execute(['name' => $name]);
        return (int)$this->db->lastInsertId();
    }

    public function update(int $id, string $name): bool
    {
        $stmt = $this->db->prepare('UPDATE teams SET name = :name WHERE id = :id');
        $stmt->execute(['id' => $id, 'name' => $name]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM teams WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    public function exists(int $id): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM teams WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        return (bool)$stmt->fetchColumn();
    }
}
