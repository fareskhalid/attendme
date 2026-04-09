<?php

declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

use App\Controllers\AdminController;
use App\Controllers\AttendanceController;
use App\Controllers\AuthController;
use App\Controllers\TaskController;
use App\Controllers\TeamController;
use App\Router;

$router = new Router();

$router->add('POST', '/api/auth/login', [AuthController::class, 'login']);
$router->add('GET', '/api/me', [AuthController::class, 'me'], true);
$router->add('POST', '/api/auth/logout', [AuthController::class, 'logout'], true);

$router->add('GET', '/api/attendance/today', [AttendanceController::class, 'today'], true);
$router->add('POST', '/api/attendance/check-in', [AttendanceController::class, 'checkIn'], true);
$router->add('POST', '/api/attendance/check-out', [AttendanceController::class, 'checkOut'], true);

$router->add('GET', '/api/tasks/today', [TaskController::class, 'today'], true);
$router->add('GET', '/api/tasks/by-month', [TaskController::class, 'byMonth'], true);
$router->add('POST', '/api/tasks', [TaskController::class, 'create'], true);
$router->add('PATCH', '/api/tasks/{id}/toggle', [TaskController::class, 'toggle'], true);
$router->add('DELETE', '/api/tasks/{id}', [TaskController::class, 'delete'], true);

$router->add('GET', '/api/admin/teams', [TeamController::class, 'teamsList'], true, true);
$router->add('POST', '/api/admin/teams', [TeamController::class, 'create'], true, true);
$router->add('PATCH', '/api/admin/teams/{id}', [TeamController::class, 'update'], true, true);
$router->add('DELETE', '/api/admin/teams/{id}', [TeamController::class, 'delete'], true, true);

$router->add('GET', '/api/admin/employees', [AdminController::class, 'employees'], true, true);
$router->add('POST', '/api/admin/employees', [AdminController::class, 'createEmployee'], true, true);
$router->add('PATCH', '/api/admin/employees/{id}', [AdminController::class, 'updateEmployee'], true, true);
$router->add('DELETE', '/api/admin/employees/{id}', [AdminController::class, 'deleteEmployee'], true, true);
$router->add('GET', '/api/admin/employees/{id}/tasks/by-month', [AdminController::class, 'employeeTasksByMonth'], true, true);

$router->add('GET', '/api/admin/reports/daily', [AdminController::class, 'dailyReport'], true, true);

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
