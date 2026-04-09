<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Response;
use App\Services\AuthService;
use App\Utils\Request;

final class AuthController extends BaseController
{
    public function login(): void
    {
        $body = Request::jsonBody();
        $email = trim((string)($body['email'] ?? ''));
        $password = (string)($body['password'] ?? '');

        if ($email === '' || $password === '') {
            Response::json(['message' => 'Email and password are required'], 422);
            return;
        }

        $service = new AuthService();
        $user = $service->login($email, $password);
        if ($user === null) {
            Response::json(['message' => 'Invalid credentials'], 401);
            return;
        }

        $token = $service->createToken((int)$user['id']);
        Response::json([
            'token' => $token,
            'user' => $user,
        ]);
    }

    public function me(): void
    {
        Response::json(['user' => $this->currentUser ?? []]);
    }

    public function logout(): void
    {
        $service = new AuthService();
        $token = $service->extractBearerToken();
        if ($token !== null) {
            $service->revokeToken($token);
        }
        Response::json(['message' => 'Logged out']);
    }
}
