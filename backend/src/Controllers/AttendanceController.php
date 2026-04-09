<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Response;
use App\Services\AttendanceService;

final class AttendanceController extends BaseController
{
    public function today(): void
    {
        $service = new AttendanceService();
        $status = $service->todayStatus((int)$this->currentUser['id']);
        Response::json(['attendance' => $status]);
    }

    public function checkIn(): void
    {
        $service = new AttendanceService();
        $result = $service->checkIn($this->currentUser);
        Response::json(['message' => $result['message']], $result['ok'] ? 200 : 422);
    }

    public function checkOut(): void
    {
        $service = new AttendanceService();
        $result = $service->checkOut($this->currentUser);
        Response::json(['message' => $result['message']], $result['ok'] ? 200 : 422);
    }
}
