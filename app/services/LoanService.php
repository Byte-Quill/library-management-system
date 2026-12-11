<?php
declare(strict_types=1);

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
    public function returnByAccession(string $accession, ?int $returnedBy = null): void
    {
        $accession = trim($accession);
        if ($accession === '') throw new InvalidArgumentException('An accession number is required.');
        $loanId = $this->loans->findActiveLoanIdByAccession($accession);
        if ($loanId === null) throw new InvalidArgumentException('No active loan found for that accession number.');
        $this->returnLoan((string) $loanId, $returnedBy);
    }
    public function activeForReturn(?string $search = null): array { return $this->loans->activeForReturn($search); }
    public function returnLoan(string $loanId, ?int $returnedBy = null): void
    {
        $id = filter_var($loanId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new InvalidArgumentException('A valid loan is required.');
        $this->loans->returnLoan($id, $this->config['fine'], $returnedBy);
        // A returned copy may satisfy a queued reservation.
        $this->refreshReservations();
    }
}