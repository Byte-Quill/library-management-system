<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\DashboardService;

final class DashboardController
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function index(): void
    {
        $user = AuthorizationMiddleware::requireAuthentication();
        $stats = ($user['role'] === 'member') ? $this->dashboard->member((int) $user['id']) : $this->dashboard->staff();
        require dirname(__DIR__, 2) . '/app/views/dashboard/index.php';
    }
}