<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Response;
use App\Services\TeamService;
use App\Utils\Request;

final class TeamController extends BaseController
{
    public function teamsList(): void
    {
        $service = new TeamService();
        Response::json(['teams' => $service->listAll()]);
    }

    public function create(): void
    {
        $body = Request::jsonBody();
        $name = trim((string)($body['name'] ?? ''));
        if ($name === '') {
            Response::json(['message' => 'Team name is required'], 422);
            return;
        }
        $service = new TeamService();
        try {
            $id = $service->create($name);
            Response::json(['message' => 'Team created', 'id' => $id], 201);
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                Response::json(['message' => 'A team with this name already exists'], 422);
                return;
            }
            throw $e;
        }
    }

    /** @param array<string, string> $params */
    public function update(array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        $body = Request::jsonBody();
        $name = trim((string)($body['name'] ?? ''));
        if ($id <= 0 || $name === '') {
            Response::json(['message' => 'Invalid team or name'], 422);
            return;
        }
        $service = new TeamService();
        try {
            $ok = $service->update($id, $name);
            Response::json(['message' => $ok ? 'Team updated' : 'Team not found'], $ok ? 200 : 404);
        } catch (\PDOException $e) {
            if (($e->errorInfo[1] ?? null) === 1062) {
                Response::json(['message' => 'A team with this name already exists'], 422);
                return;
            }
            throw $e;
        }
    }

    /** @param array<string, string> $params */
    public function delete(array $params): void
    {
        $id = (int)($params['id'] ?? 0);
        if ($id <= 0) {
            Response::json(['message' => 'Invalid team id'], 422);
            return;
        }
        $service = new TeamService();
        $ok = $service->delete($id);
        Response::json(['message' => $ok ? 'Team deleted' : 'Team not found'], $ok ? 200 : 404);
    }
}
