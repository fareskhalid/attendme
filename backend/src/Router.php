<?php

declare(strict_types=1);

namespace App;

use App\Services\AuthService;

final class Router
{
    /** @var array<int, array<string, mixed>> */
    private array $routes = [];

    public function add(
        string $method,
        string $path,
        array $handler,
        bool $requiresAuth = false,
        bool $requiresAdmin = false
    ): void {
        $this->routes[] = [
            'method' => strtoupper($method),
            'path' => $path,
            'handler' => $handler,
            'requiresAuth' => $requiresAuth,
            'requiresAdmin' => $requiresAdmin,
        ];
    }

    public function dispatch(string $method, string $uri): void
    {
        $cleanPath = parse_url($uri, PHP_URL_PATH) ?: '/';
        $method = strtoupper($method);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            $params = $this->match($route['path'], $cleanPath);
            if ($params === null) {
                continue;
            }

            $authService = new AuthService();
            $currentUser = null;

            if ($route['requiresAuth']) {
                $currentUser = $authService->userFromBearerToken();
                if ($currentUser === null) {
                    Response::json(['message' => 'Unauthorized'], 401);
                    return;
                }
            }

            if ($route['requiresAdmin'] && ($currentUser['role'] ?? 'employee') !== 'admin') {
                Response::json(['message' => 'Forbidden'], 403);
                return;
            }

            [$className, $methodName] = $route['handler'];
            $controller = new $className($currentUser);
            $controller->$methodName($params);
            return;
        }

        Response::json(['message' => 'Not found'], 404);
    }

    /** @return array<string, string>|null */
    private function match(string $routePath, string $actualPath): ?array
    {
        $routeParts = explode('/', trim($routePath, '/'));
        $actualParts = explode('/', trim($actualPath, '/'));
        if (count($routeParts) !== count($actualParts)) {
            return null;
        }

        $params = [];
        foreach ($routeParts as $index => $part) {
            $actual = $actualParts[$index];
            if (preg_match('/^\{(.+)\}$/', $part, $matches) === 1) {
                $params[$matches[1]] = $actual;
                continue;
            }
            if ($part !== $actual) {
                return null;
            }
        }

        return $params;
    }
}
