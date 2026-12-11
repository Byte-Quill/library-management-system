<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Paginator;

use App\Repositories\ReservationRepository;
use InvalidArgumentException;
use Throwable;

final class ReservationService
{
    public function __construct(private ReservationRepository $reservations, private ?array $config = null, private ?AuditService $audits = null)
    {
    }

    public function refresh(): void { $this->reservations->expireAndPromote(); }
    public function forMember(int $memberId): array { return $this->reservations->forMember($memberId); }
    public function reservableBooks(): array { return $this->reservations->reservableBooks(); }
    public function allActive(): array { return $this->reservations->allActive(); }
    public function allActivePage(int $page): array
    {
        $pagination = Paginator::page($this->reservations->countAllActive(), $page, 25);
        return ['reservations' => $this->reservations->allActivePage($pagination['per_page'], $pagination['offset']), 'page' => $pagination['page'], 'pages' => $pagination['pages'], 'total' => $pagination['total']];
    }
    public function create(int $memberId, string $bookId): void
    {
        $id = filter_var($bookId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid book is required.');
        $this->reservations->create($memberId, $id, (int) ($this->config['overdue_block_days'] ?? 0));
        $this->audits?->record($memberId, 'reservation_created', 'book', $id);
    }
    public function cancel(int $memberId, string $reservationId): void
    {
        $id = filter_var($reservationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !$this->reservations->cancel($id, $memberId)) throw new InvalidArgumentException('This reservation cannot be cancelled.');
        $this->audits?->record($memberId, 'reservation_cancelled', 'reservation', $id);
        // A cancelled ready hold may free a copy for the next member.
        try { $this->reservations->expireAndPromote(); } catch (Throwable $exception) { error_log($exception->__toString()); }
    }
}