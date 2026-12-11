<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\ReservationRepository;
use InvalidArgumentException;
use Throwable;

final class ReservationService
{
    public function __construct(private ReservationRepository $reservations)
    {
    }

    public function refresh(): void { $this->reservations->expireAndPromote(); }
    public function forMember(int $memberId): array { return $this->reservations->forMember($memberId); }
    public function reservableBooks(): array { return $this->reservations->reservableBooks(); }
    public function allActive(): array { return $this->reservations->allActive(); }
    public function allActivePage(int $page): array
    {
        $perPage = 25;
        $total = $this->reservations->countAllActive();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        return ['reservations' => $this->reservations->allActivePage($perPage, ($page - 1) * $perPage), 'page' => $page, 'pages' => $pages, 'total' => $total];
    }
    public function create(int $memberId, string $bookId): void
    {
        $id = filter_var($bookId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid book is required.');
        $this->reservations->create($memberId, $id);
    }
    public function cancel(int $memberId, string $reservationId): void
    {
        $id = filter_var($reservationId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !$this->reservations->cancel($id, $memberId)) throw new InvalidArgumentException('This reservation cannot be cancelled.');
        // A cancelled ready hold may free a copy for the next member.
        try { $this->reservations->expireAndPromote(); } catch (Throwable $exception) { error_log($exception->__toString()); }
    }
}