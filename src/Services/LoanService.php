<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Paginator;

use App\Repositories\CopyRepository;
use App\Repositories\LoanRepository;
use App\Repositories\ReservationRepository;
use InvalidArgumentException;
use Throwable;

final class LoanService
{
    public function __construct(private LoanRepository $loans, private array $config, private ?ReservationRepository $reservations = null, private ?CopyRepository $copies = null)
    {
    }

    public function activeForMember(int $memberId): array { return $this->loans->activeForMember($memberId); }
    public function availableCopies(int $memberId): array { return $this->copies?->availableForLoan($memberId) ?? []; }
    public function refreshReservations(): void
    {
        if ($this->reservations !== null) {
            try { $this->reservations->expireAndPromote(); } catch (Throwable $exception) { error_log($exception->__toString()); }
        }
    }
    public function issue(int $memberId, string $copyId, ?int $issuedBy = null): void
    {
        $id = filter_var($copyId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid copy is required.');
        $this->loans->issue($memberId, $id, $this->config['max_active_loans'], $this->config['loan_days'], $issuedBy, (int) ($this->config['overdue_block_days'] ?? 0));
    }
    public function availableCopiesForStaff(): array { return $this->copies?->allAvailable() ?? []; }
    public function renew(int $memberId, string $loanId): void
    {
        $id = filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid loan is required.');
        $this->loans->renew($memberId, $id, $this->config['loan_days'], (int) ($this->config['max_renewals'] ?? 1));
    }
    public function borrowByAccession(int $memberId, string $accession): void
    {
        $accession = trim($accession);
        if ($accession === '') throw new InvalidArgumentException('An accession number is required.');
        $copyId = $this->loans->findAvailableCopyIdByAccession($memberId, $accession);
        if ($copyId === null) throw new InvalidArgumentException('No available copy found for that accession number.');
        $this->issue($memberId, (string) $copyId);
    }
    /** @return array{late_days:int, charged_days:int, amount:float, daily_rate:float, grace_days:int} */
    public function returnByAccession(string $accession, ?int $returnedBy = null): array
    {
        $accession = trim($accession);
        if ($accession === '') throw new InvalidArgumentException('An accession number is required.');
        $loanId = $this->loans->findActiveLoanIdByAccession($accession);
        if ($loanId === null) throw new InvalidArgumentException('No active loan found for that accession number.');
        return $this->returnLoan((string) $loanId, $returnedBy);
    }
    public function activeForReturn(?string $search = null): array { return $this->loans->activeForReturn($search); }
    public function activeForReturnPage(?string $search, int $page): array
    {
        $pagination = Paginator::page($this->loans->countActiveForReturn($search), $page, 25);
        return ['loans' => $this->loans->activeForReturnPage($search, $pagination['per_page'], $pagination['offset']), 'page' => $pagination['page'], 'pages' => $pagination['pages'], 'total' => $pagination['total']];
    }
    /** @return array{late_days:int, charged_days:int, amount:float, daily_rate:float, grace_days:int} */
    public function returnLoan(string $loanId, ?int $returnedBy = null): array
    {
        $id = filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid loan is required.');
        $result = $this->loans->returnLoan($id, $this->config['fine'], $returnedBy);
        // A returned copy may satisfy a queued reservation.
        $this->refreshReservations();
        return $result;
    }
    public function markLost(string $loanId, int $staffId): float
    {
        $id = filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid loan is required.');
        $fee = max(0.0, (float) ($this->config['lost_loan_fee'] ?? 25.00));
        $this->loans->markLost($id, $staffId, $fee);
        return $fee;
    }
    public function assessedFines(): array { return $this->loans->assessedFines(); }
    public function assessedFinesPage(int $page): array
    {
        $pagination = Paginator::page($this->loans->countAssessedFines(), $page, 25);
        return ['fines' => $this->loans->assessedFinesPage($pagination['per_page'], $pagination['offset']), 'page' => $pagination['page'], 'pages' => $pagination['pages'], 'total' => $pagination['total']];
    }
    public function payFine(string $loanId, ?string $method): void
    {
        $id = filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $method = $method !== null ? trim($method) : null;
        if ($method === '') $method = null;
        if ($id === false || ($method !== null && mb_strlen($method, 'UTF-8') > 40) || !$this->loans->markFinePaid($id, $method)) {
            throw new InvalidArgumentException('This fine cannot be marked paid.');
        }
    }
    public function waiveFine(string $loanId, int $staffId): void
    {
        $id = filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false || !$this->loans->waiveFine($id, $staffId)) {
            throw new InvalidArgumentException('This fine cannot be waived.');
        }
    }
}