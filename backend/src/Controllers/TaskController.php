<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Response;
use App\Services\TaskService;
use App\Utils\Request;

final class TaskController extends BaseController
{
    public function today(): void
    {
        $service = new TaskService();
        $tasks = $service->todayByUser((int)$this->currentUser['id']);
        Response::json([
            'tasks' => $tasks,
            'can_add_tasks' => $service->hasCheckedInToday((int)$this->currentUser['id']),
        ]);
    }

    public function byMonth(): void
    {
        $year = (int)(Request::query('year', (string)date('Y')) ?? date('Y'));
        $month = (int)(Request::query('month', (string)date('n')) ?? date('n'));
        $service = new TaskService();
        $days = $service->tasksGroupedByMonth((int)$this->currentUser['id'], $year, $month);
        Response::json([
            'year' => $year,
            'month' => $month,
            'days' => $days,
        ]);
    }

    public function create(): void
    {
        $body = Request::jsonBody();
        $title = trim((string)($body['task_title'] ?? ''));
        if ($title === '') {
            Response::json(['message' => 'Task title is required'], 422);
            return;
        }

        $service = new TaskService();
        $result = $service->tryCreate((int)$this->currentUser['id'], $title);
        Response::json(['message' => $result['message']], $result['ok'] ? 201 : 422);
    }

    /** @param array<string, string> $params */
    public function toggle(array $params): void
    {
        $taskId = (int)($params['id'] ?? 0);
        if ($taskId <= 0) {
            Response::json(['message' => 'Invalid task id'], 422);
            return;
        }
        $service = new TaskService();
        $updated = $service->toggle($taskId, (int)$this->currentUser['id']);
        Response::json(
            ['message' => $updated ? 'Task updated' : 'You can only change tasks for today'],
            $updated ? 200 : 404
        );
    }

    /** @param array<string, string> $params */
    public function delete(array $params): void
    {
        $taskId = (int)($params['id'] ?? 0);
        if ($taskId <= 0) {
            Response::json(['message' => 'Invalid task id'], 422);
            return;
        }
        $service = new TaskService();
        $deleted = $service->delete($taskId, (int)$this->currentUser['id']);
        Response::json(
            ['message' => $deleted ? 'Task deleted' : 'You can only delete tasks for today'],
            $deleted ? 200 : 404
        );
    }
}
