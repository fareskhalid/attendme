<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Response;
use App\Services\AdminService;
use App\Services\TaskService;
use App\Utils\Request;

final class AdminController extends BaseController
{
    public function employees(): void
    {
        $service = new AdminService();
        Response::json(['employees' => $service->employees()]);
    }

    public function createEmployee(): void
    {
        $body = Request::jsonBody();
        $fullName = trim((string)($body['full_name'] ?? ''));
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');
        $employmentType = (string)($body['employment_type'] ?? 'full_time');
        $role = (string)($body['role'] ?? 'employee');
        $teamIdRaw = $body['team_id'] ?? null;
        $teamId = null;
        if ($teamIdRaw !== null && $teamIdRaw !== '') {
            $teamId = (int)$teamIdRaw;
        }

        if ($fullName === '' || $email === '' || $password === '') {
            Response::json(['message' => 'full_name, email, and password are required'], 422);
            return;
        }
        if (!in_array($employmentType, ['full_time', 'part_time'], true)) {
            Response::json(['message' => 'employment_type must be full_time or part_time'], 422);
            return;
        }
        if (!in_array($role, ['admin', 'employee'], true)) {
            Response::json(['message' => 'role must be admin or employee'], 422);
            return;
        }
        if ($role === 'employee' && $teamId === null) {
            Response::json(['message' => 'Employees must be assigned to a team (team_id)'], 422);
            return;
        }

        $service = new AdminService();
        try {
            $service->createEmployee($fullName, $email, $password, $employmentType, $role, $teamId);
            Response::json(['message' => 'Employee created'], 201);
        } catch (\InvalidArgumentException $e) {
            Response::json(['message' => $e->getMessage()], 422);
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                Response::json(['message' => 'Email already registered'], 422);
                return;
            }
            throw $e;
        }
    }

    /** @param array<string, string> $params */
    public function updateEmployee(array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::json(['message' => 'Invalid employee id'], 422);
            return;
        }

        $body = Request::jsonBody();
        $patch = [];
        foreach (['full_name', 'email', 'employment_type', 'role', 'password'] as $key) {
            if (array_key_exists($key, $body)) {
                $patch[$key] = $body[$key];
            }
        }
        if (array_key_exists('team_id', $body)) {
            $v = $body['team_id'];
            $patch['team_id'] = ($v === null || $v === '') ? null : (int)$v;
        }
        if (array_key_exists('is_active', $body)) {
            $patch['is_active'] = (bool)$body['is_active'];
        }

        if ($patch === []) {
            Response::json(['message' => 'No fields to update'], 422);
            return;
        }

        $service = new AdminService();
        try {
            $ok = $service->updateEmployee($id, $patch);
            Response::json(['message' => $ok ? 'Employee updated' : 'Employee not found'], $ok ? 200 : 404);
        } catch (\InvalidArgumentException $e) {
            Response::json(['message' => $e->getMessage()], 422);
        }
    }

    /** @param array<string, string> $params */
    public function deleteEmployee(array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::json(['message' => 'Invalid employee id'], 422);
            return;
        }
        if ($id === (int)$this->currentUser['id']) {
            Response::json(['message' => 'You cannot delete your own account'], 403);
            return;
        }

        $service = new AdminService();
        $ok = $service->deleteEmployee($id);
        Response::json(['message' => $ok ? 'Employee deleted' : 'Employee not found'], $ok ? 200 : 404);
    }

    /** @param array<string, string> $params */
    public function employeeTasksByMonth(array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        $year = (int)(Request::query('year', (string)date('Y')) ?? date('Y'));
        $month = (int)(Request::query('month', (string)date('n')) ?? date('n'));
        if ($id <= 0) {
            Response::json(['message' => 'Invalid employee id'], 422);
            return;
        }

        $admin = new AdminService();
        $emp = $admin->employeeById($id);
        if ($emp === null) {
            Response::json(['message' => 'Employee not found'], 404);
            return;
        }

        $taskService = new TaskService();
        $days = $taskService->tasksGroupedByMonth($id, $year, $month);
        Response::json([
            'employee' => [
                'id' => $emp['id'],
                'full_name' => $emp['full_name'],
                'email' => $emp['email'],
                'team_name' => $emp['team_name'],
            ],
            'year' => $year,
            'month' => $month,
            'days' => $days,
        ]);
    }

    public function dailyReport(): void
    {
        $date = Request::query('date', date('Y-m-d')) ?? date('Y-m-d');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            Response::json(['message' => 'Invalid date format. Use YYYY-MM-DD'], 422);
            return;
        }

        $service = new AdminService();
        Response::json([
            'date' => $date,
            'report' => $service->dailyReport($date),
        ]);
    }
}
