<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use PDO;

final class AdminService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<int, array<string, mixed>> */
    public function employees(): array
    {
        $stmt = $this->db->query(
            'SELECT u.id, u.full_name, u.email, u.role, u.employment_type, u.team_id, u.is_active, u.created_at,
                    t.name AS team_name
             FROM users u
             LEFT JOIN teams t ON t.id = u.team_id
             ORDER BY u.full_name'
        );
        return $stmt->fetchAll();
    }

    /** @return array<string, mixed>|null */
    public function employeeById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.id, u.full_name, u.email, u.role, u.employment_type, u.team_id, u.is_active, u.created_at,
                    t.name AS team_name
             FROM users u
             LEFT JOIN teams t ON t.id = u.team_id
             WHERE u.id = :id
             LIMIT 1'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function createEmployee(
        string $fullName,
        string $email,
        string $password,
        string $employmentType,
        string $role,
        ?int $teamId
    ): void {
        if ($role === 'employee' && $teamId === null) {
            throw new \InvalidArgumentException('Employees must be assigned to a team');
        }
        if ($role === 'admin') {
            $teamId = null;
        }
        if ($teamId !== null) {
            $ts = new TeamService();
            if (!$ts->exists($teamId)) {
                throw new \InvalidArgumentException('Invalid team');
            }
        }
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, password_hash, employment_type, role, team_id, is_active)
             VALUES (:full_name, :email, :password_hash, :employment_type, :role, :team_id, 1)'
        );
        $stmt->execute([
            'full_name' => $fullName,
            'email' => $email,
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'employment_type' => $employmentType,
            'role' => $role,
            'team_id' => $teamId,
        ]);
    }

    /**
     * @param array<string, mixed> $fields
     */
    public function updateEmployee(int $id, array $fields): bool
    {
        $current = $this->employeeById($id);
        if ($current === null) {
            return false;
        }

        $next = [
            'full_name' => (string)$current['full_name'],
            'email' => (string)$current['email'],
            'employment_type' => (string)$current['employment_type'],
            'role' => (string)$current['role'],
            'team_id' => $current['team_id'] !== null && $current['team_id'] !== '' ? (int)$current['team_id'] : null,
            'is_active' => (int)$current['is_active'],
        ];

        if (isset($fields['full_name'])) {
            $next['full_name'] = trim((string)$fields['full_name']);
        }
        if (isset($fields['email'])) {
            $next['email'] = trim((string)$fields['email']);
        }
        if (isset($fields['employment_type']) && in_array($fields['employment_type'], ['full_time', 'part_time'], true)) {
            $next['employment_type'] = (string)$fields['employment_type'];
        }
        if (isset($fields['role']) && in_array($fields['role'], ['admin', 'employee'], true)) {
            $next['role'] = (string)$fields['role'];
        }
        if (array_key_exists('is_active', $fields)) {
            $next['is_active'] = (int)(bool)$fields['is_active'];
        }
        if (array_key_exists('team_id', $fields)) {
            $v = $fields['team_id'];
            if ($v === null || $v === '') {
                $next['team_id'] = null;
            } else {
                $next['team_id'] = (int)$v;
            }
        }

        if ($next['role'] === 'admin') {
            $next['team_id'] = null;
        }

        if ($next['role'] === 'employee' && $next['is_active'] === 1 && $next['team_id'] === null) {
            throw new \InvalidArgumentException('Active employees must belong to a team');
        }

        if ($next['team_id'] !== null) {
            $ts = new TeamService();
            if (!$ts->exists($next['team_id'])) {
                throw new \InvalidArgumentException('Invalid team');
            }
        }

        $password = isset($fields['password']) ? (string)$fields['password'] : '';

        if ($next['full_name'] === '' || $next['email'] === '') {
            throw new \InvalidArgumentException('Full name and email cannot be empty');
        }

        $params = [
            'id' => $id,
            'full_name' => $next['full_name'],
            'email' => $next['email'],
            'employment_type' => $next['employment_type'],
            'role' => $next['role'],
            'team_id' => $next['team_id'],
            'is_active' => $next['is_active'],
        ];

        $sql = 'UPDATE users SET full_name = :full_name, email = :email, employment_type = :employment_type,
                role = :role, team_id = :team_id, is_active = :is_active';

        if ($password !== '') {
            $sql .= ', password_hash = :password_hash';
            $params['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
        }
        $sql .= ' WHERE id = :id';

        try {
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            return true;
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                throw new \InvalidArgumentException('Email already in use');
            }
            throw $e;
        }
    }

    public function deleteEmployee(int $id): bool
    {
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->rowCount() > 0;
    }

    /** @return array<int, array<string, mixed>> */
    public function dailyReport(string $date): array
    {
        $stmt = $this->db->prepare(
            'SELECT
                u.id AS user_id,
                u.full_name,
                u.employment_type,
                t.name AS team_name,
                a.check_in_at,
                a.check_out_at,
                COALESCE(SUM(CASE WHEN dt.is_done = 1 THEN 1 ELSE 0 END), 0) AS tasks_done,
                COALESCE(COUNT(dt.id), 0) AS total_tasks
             FROM users u
             LEFT JOIN teams t ON t.id = u.team_id
             LEFT JOIN attendance_logs a
               ON a.user_id = u.id AND a.work_date = :date
             LEFT JOIN daily_tasks dt
               ON dt.user_id = u.id AND dt.task_date = :date
             WHERE u.is_active = 1
             GROUP BY u.id, u.full_name, u.employment_type, t.name, a.check_in_at, a.check_out_at
             ORDER BY t.name, u.full_name'
        );
        $stmt->execute(['date' => $date]);
        return $stmt->fetchAll();
    }
}
