<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuditService;

final class AuditController
{
    public function __construct(private AuditService $audits)
    {
    }

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['administrator']);
        $audit = $this->audits->page((int) ($_GET['page'] ?? 1));
        require dirname(__DIR__, 2) . '/app/views/audit/index.php';
    }
}
