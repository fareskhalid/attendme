<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use DateTimeImmutable;
use PDO;

final class TaskService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function hasCheckedInToday(int $userId): bool
    {
        $stmt = $this->db->prepare(
            'SELECT 1 FROM attendance_logs
             WHERE user_id = :user_id AND work_date = CURDATE() AND check_in_at IS NOT NULL
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        return (bool)$stmt->fetchColumn();
    }

    /** @return array<int, array<string, mixed>> */
    public function todayByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT id, task_title, is_done, created_at, task_date
             FROM daily_tasks
             WHERE user_id = :user_id AND task_date = CURDATE()
             ORDER BY id DESC'
        );
        $stmt->execute(['user_id' => $userId]);
        return $stmt->fetchAll();
    }

    /** @return array{ok: bool, message: string} */
    public function tryCreate(int $userId, string $title): array
    {
        if (!$this->hasCheckedInToday($userId)) {
            return ['ok' => false, 'message' => 'Check in before adding tasks'];
        }
        $stmt = $this->db->prepare(
            'INSERT INTO daily_tasks (user_id, task_date, task_title, is_done)
             VALUES (:user_id, CURDATE(), :task_title, 0)'
        );
        $stmt->execute([
            'user_id' => $userId,
            'task_title' => $title,
        ]);
        return ['ok' => true, 'message' => 'Task created'];
    }

    public function toggle(int $taskId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'UPDATE daily_tasks
             SET is_done = 1 - is_done
             WHERE id = :id AND user_id = :user_id AND task_date = CURDATE()'
        );
        $stmt->execute(['id' => $taskId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    public function delete(int $taskId, int $userId): bool
    {
        $stmt = $this->db->prepare(
            'DELETE FROM daily_tasks
             WHERE id = :id AND user_id = :user_id AND task_date = CURDATE()'
        );
        $stmt->execute(['id' => $taskId, 'user_id' => $userId]);
        return $stmt->rowCount() > 0;
    }

    /**
     * Tasks for a user in a calendar month, grouped by day (YYYY-MM-DD).
     *
     * @return array<int, array{date: string, tasks: array<int, array<string, mixed>>}>
     */
    public function tasksGroupedByMonth(int $userId, int $year, int $month): array
    {
        if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
            return [];
        }
        $start = sprintf('%04d-%02d-01', $year, $month);
        $endExclusive = (new DateTimeImmutable($start))->modify('first day of next month')->format('Y-m-d');

        $stmt = $this->db->prepare(
            'SELECT id, task_date, task_title, is_done, created_at
             FROM daily_tasks
             WHERE user_id = :user_id
               AND task_date >= :start AND task_date < :end_exclusive
             ORDER BY task_date ASC, id ASC'
        );
        $stmt->execute([
            'user_id' => $userId,
            'start' => $start,
            'end_exclusive' => $endExclusive,
        ]);
        $rows = $stmt->fetchAll();

        /** @var array<string, array<int, array<string, mixed>>> $byDay */
        $byDay = [];
        foreach ($rows as $row) {
            $d = (string)$row['task_date'];
            if (!isset($byDay[$d])) {
                $byDay[$d] = [];
            }
            $byDay[$d][] = $row;
        }

        $out = [];
        foreach ($byDay as $date => $tasks) {
            $out[] = ['date' => $date, 'tasks' => $tasks];
        }
        return $out;
    }
}
