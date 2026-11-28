<?php

declare(strict_types=1);

namespace App\Models;

require_once dirname(__DIR__) . '/controllers/dashboardController.php';

use App\Controllers\DashboardController;
use DateTimeImmutable;

final class DashboardModel
{
    private DashboardController $controller;

    public function __construct(?DashboardController $controller = null) { $this->controller = $controller ?? new DashboardController(); }

    public function dataForUser(int $userId, DateTimeImmutable $today): array { return $this->controller->dataForUser($userId, $today); }
}
