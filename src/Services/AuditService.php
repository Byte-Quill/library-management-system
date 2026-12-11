<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Paginator;

use App\Repositories\AuditRepository;
use Throwable;

final class AuditService
{
    public function __construct(private AuditRepository $audits)
    {
    }

    public function record(?int $userId, string $action, ?string $entityType = null, ?int $entityId = null, array $metadata = []): void
    {
        try { $this->audits->record($userId, $action, $entityType, $entityId, $metadata); } catch (Throwable $exception) { error_log($exception->__toString()); }
    }

    public function countRecentFailures(string $action, ?string $ipAddress, ?string $emailHash, int $windowSeconds): int
    {
        return $this->audits->countRecent($action, $ipAddress, $emailHash, $windowSeconds);
    }

    public function page(int $page): array
    {
        $pagination = Paginator::page($this->audits->count(), $page, 25);
        return ['logs' => $this->audits->page($pagination['per_page'], $pagination['offset']), 'page' => $pagination['page'], 'pages' => $pagination['pages'], 'total' => $pagination['total']];
    }
}