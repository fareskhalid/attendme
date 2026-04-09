<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use DateTimeImmutable;
use PDO;

final class AttendanceService
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    /** @return array<string, mixed>|null */
    public function todayStatus(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, check_in_at, check_out_at
             FROM attendance_logs
             WHERE user_id = :user_id AND work_date = CURDATE()
             LIMIT 1'
        );
        $stmt->execute(['user_id' => $userId]);
        $record = $stmt->fetch();
        return $record ?: null;
    }

    /** @return array<string, mixed> */
    public function checkIn(array $user): array
    {
        $existing = $this->todayStatus((int)$user['id']);
        if ($existing !== null) {
            return ['ok' => false, 'message' => 'Already checked in today'];
        }

        if ($user['employment_type'] === 'full_time' && !$this->withinFullTimeWindow()) {
            return ['ok' => false, 'message' => 'Full-time check-in allowed only between 09:00 and 18:00'];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO attendance_logs (user_id, work_date, check_in_at)
             VALUES (:user_id, CURDATE(), NOW())'
        );
        $stmt->execute(['user_id' => $user['id']]);

        return ['ok' => true, 'message' => 'Checked in successfully'];
    }

    /** @return array<string, mixed> */
    public function checkOut(array $user): array
    {
        $attendance = $this->todayStatus((int)$user['id']);
        if ($attendance === null) {
            return ['ok' => false, 'message' => 'Cannot check out before check-in'];
        }
        if ($attendance['check_out_at'] !== null) {
            return ['ok' => false, 'message' => 'Already checked out today'];
        }

        $stmt = $this->db->prepare(
            'UPDATE attendance_logs
             SET check_out_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute(['id' => $attendance['id']]);

        return ['ok' => true, 'message' => 'Checked out successfully'];
    }

    private function withinFullTimeWindow(): bool
    {
        $now = new DateTimeImmutable('now');
        $start = new DateTimeImmutable('today 09:00:00');
        $end = new DateTimeImmutable('today 18:00:00');
        return $now >= $start && $now <= $end;
    }
}
