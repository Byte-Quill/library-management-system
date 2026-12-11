<?php
declare(strict_types=1);

namespace App\Repositories;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use PDOException;
use Throwable;

final class LoanRepository
{
    public function __construct(private PDO $db)
    {
    }

    private function dbNow(): string
    {
        return (string) $this->db->query('SELECT NOW()')->fetchColumn();
    }

    private function plusDays(string $datetime, int $days): string
    {
        return (new DateTimeImmutable($datetime, new DateTimeZone('UTC')))
            ->modify(sprintf('%+d days', $days))
            ->format('Y-m-d H:i:s');
    }

    public function activeForMember(int $memberId): array
    {
        $statement = $this->db->prepare("SELECT l.id, l.due_at, b.title, c.accession_number, c.id AS copy_id FROM loans l INNER JOIN book_copies c ON c.id = l.copy_id INNER JOIN books b ON b.id = c.book_id WHERE l.member_id = :member_id AND l.returned_at IS NULL ORDER BY l.due_at");
        $statement->execute(['member_id' => $memberId]);
        return $statement->fetchAll();
    }

    public function issue(int $memberId, int $copyId, int $maxActiveLoans, int $loanDays, ?int $issuedBy = null, int $overdueBlockDays = 0): void
    {
        // Retry once on InnoDB deadlock: this transaction locks copies then
        // reservations, while expireAndPromote() can lock them in the
        // opposite order. A deadlock is a clean rollback, so replaying the
        // whole check-then-insert is safe.
        for ($attempt = 0; $attempt < 2; $attempt++) {
            $this->db->beginTransaction();
            try {
                $this->issueWithinTransaction($memberId, $copyId, $maxActiveLoans, $loanDays, $issuedBy, $overdueBlockDays);
                $this->db->commit();
                return;
            } catch (Throwable $exception) {
                if ($this->db->inTransaction()) {
                    $this->db->rollBack();
                }
                $deadlock = $exception instanceof PDOException
                    && ($exception->getCode() === '40001' || str_contains($exception->getMessage(), 'Deadlock found'));
                if ($deadlock && $attempt === 0) {
                    continue;
                }
                throw $exception;
            }
        }
    }

    private function issueWithinTransaction(int $memberId, int $copyId, int $maxActiveLoans, int $loanDays, ?int $issuedBy = null, int $overdueBlockDays = 0): void
    {
        // Serialize concurrent borrows by the same member so the loan-limit
        // and duplicate-title counts below cannot both pass on stale reads
        // of different copies (DB-002). The deadlock retry in issue()
        // covers any lock-order inversion against reservation promotion.
        $memberStatement = $this->db->prepare('SELECT status, role_id FROM users WHERE id = :member_id FOR UPDATE');
        $memberStatement->execute(['member_id' => $memberId]);
        $memberRow = $memberStatement->fetch();
        $roleStatement = $this->db->prepare('SELECT name FROM roles WHERE id = :role_id');
        $roleStatement->execute(['role_id' => $memberRow['role_id'] ?? 0]);
        if (!$memberRow || $memberRow['status'] !== 'active' || $roleStatement->fetchColumn() !== 'member') {
            throw new InvalidArgumentException('This member cannot borrow books.');
        }
        $copy = $this->db->prepare("SELECT c.id, c.book_id, c.status FROM book_copies c INNER JOIN books b ON b.id = c.book_id WHERE c.id = :copy_id AND b.status = 'active' FOR UPDATE");
            $copy->execute(['copy_id' => $copyId]);
            $copyData = $copy->fetch();
            if (!$copyData) {
                throw new InvalidArgumentException('This copy is not available.');
            }
            if ($copyData['status'] === 'reserved') {
                // A copy held for a ready reservation may only be borrowed by
                // the member it is held for. Locks the reservation row so a
                // concurrent expiry cannot release it mid-transaction.
                $held = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = :book_id AND member_id = :member_id AND status = 'ready' AND (expires_at IS NULL OR expires_at > NOW()) FOR UPDATE");
                $held->execute(['book_id' => $copyData['book_id'], 'member_id' => $memberId]);
                if ((int) $held->fetchColumn() < 1) {
                    throw new InvalidArgumentException('This copy is not available.');
                }
            } elseif ($copyData['status'] !== 'available') {
                throw new InvalidArgumentException('This copy is not available.');
            }
            $active = $this->db->prepare('SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND returned_at IS NULL');
            $active->execute(['member_id' => $memberId]);
            if ((int) $active->fetchColumn() >= $maxActiveLoans) {
                throw new InvalidArgumentException('The active loan limit has been reached.');
            }
            $duplicate = $this->db->prepare('SELECT COUNT(*) FROM loans l INNER JOIN book_copies c ON c.id = l.copy_id WHERE l.member_id = :member_id AND c.book_id = :book_id AND l.returned_at IS NULL');
            $duplicate->execute(['member_id' => $memberId, 'book_id' => $copyData['book_id']]);
            if ((int) $duplicate->fetchColumn() > 0) {
                throw new InvalidArgumentException('You already have an active loan for this title.');
            }
            $now = $this->dbNow();
            $overdueCutoff = $this->plusDays($now, -max(0, $overdueBlockDays));
            $overdue = $this->db->prepare('SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND returned_at IS NULL AND due_at < :cutoff');
            $overdue->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $overdue->bindValue(':cutoff', $overdueCutoff);
            $overdue->execute();
            if ((int) $overdue->fetchColumn() > 0) {
                throw new InvalidArgumentException('You have overdue books. Return them before borrowing more.');
            }
            $unpaid = $this->db->prepare("SELECT COALESCE(SUM(fine_amount), 0) FROM loans WHERE member_id = :member_id AND fine_status = 'assessed'");
            $unpaid->execute(['member_id' => $memberId]);
            if ((float) $unpaid->fetchColumn() > 0) {
                throw new InvalidArgumentException('You have unpaid fines. Please settle them at the desk before borrowing more.');
            }
            // issued_at/due_at derive from one DB-server NOW() read so both
            // share one clock and timezone, bound as plain datetimes instead
            // of INTERVAL placeholders (BUG-03).
            $loan = $this->db->prepare('INSERT INTO loans (copy_id, member_id, issued_by, issued_at, due_at) VALUES (:copy_id, :member_id, :issued_by, :issued_at, :due_at)');
            $loan->bindValue(':copy_id', $copyId, PDO::PARAM_INT);
            $loan->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $loan->bindValue(':issued_by', $issuedBy, $issuedBy === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $loan->bindValue(':issued_at', $now);
            $loan->bindValue(':due_at', $this->plusDays($now, $loanDays));
            $loan->execute();
            $this->db->prepare("UPDATE book_copies SET status = 'borrowed' WHERE id = :copy_id")->execute(['copy_id' => $copyId]);
            // Any active reservation for this title is satisfied by this loan.
            // Terminal rows are kept as history: the generated active_flag
            // unique key only restricts pending/ready rows (DB-004).
            $this->db->prepare("UPDATE reservations SET status = 'fulfilled', fulfilled_at = NOW() WHERE book_id = :book_id AND member_id = :member_id AND status IN ('pending', 'ready')")->execute(['book_id' => $copyData['book_id'], 'member_id' => $memberId]);
            // Release held copies that no longer match a ready reservation
            // (the borrower may have taken a different copy than the hold).
            $ready = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = :book_id AND status = 'ready' FOR UPDATE");
            $ready->execute(['book_id' => $copyData['book_id']]);
            $reserved = $this->db->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = :book_id AND status = 'reserved' FOR UPDATE");
            $reserved->execute(['book_id' => $copyData['book_id']]);
            $excess = (int) $reserved->fetchColumn() - (int) $ready->fetchColumn();
            if ($excess > 0) {
                $releaseHeld = $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE book_id = :book_id AND status = 'reserved' ORDER BY id LIMIT 1");
                for ($i = 0; $i < $excess; $i++) {
                    $releaseHeld->execute(['book_id' => $copyData['book_id']]);
                }
            }
    }

    public function renew(int $memberId, int $loanId, int $loanDays, int $maxRenewals): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT l.due_at, l.renewals_count, c.book_id, (l.due_at < NOW()) AS overdue FROM loans l INNER JOIN book_copies c ON c.id = l.copy_id WHERE l.id = :id AND l.member_id = :member_id AND l.returned_at IS NULL FOR UPDATE');
            $statement->execute(['id' => $loanId, 'member_id' => $memberId]);
            $loan = $statement->fetch();
            if (!$loan) {
                throw new InvalidArgumentException('This loan cannot be renewed.');
            }
            if ((int) $loan['overdue'] === 1) {
                throw new InvalidArgumentException('This loan is overdue and cannot be renewed.');
            }
            if ((int) $loan['renewals_count'] >= $maxRenewals) {
                throw new InvalidArgumentException('This loan has reached the renewal limit.');
            }
            $queued = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = :book_id AND status IN ('pending', 'ready') FOR UPDATE");
            $queued->execute(['book_id' => $loan['book_id']]);
            if ((int) $queued->fetchColumn() > 0) {
                throw new InvalidArgumentException('This title is reserved by another member and cannot be renewed.');
            }
            $update = $this->db->prepare('UPDATE loans SET due_at = :new_due_at, renewals_count = renewals_count + 1 WHERE id = :id AND returned_at IS NULL');
            $update->bindValue(':new_due_at', $this->plusDays((string) $loan['due_at'], $loanDays));
            $update->bindValue(':id', $loanId, PDO::PARAM_INT);
            $update->execute();
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    /** @return array{0:string,1:array<string,string>} FROM/WHERE fragment (no leading columns) and parameters. */
    private function activeForReturnFromWhere(?string $search): array
    {
        $sql = "FROM loans l INNER JOIN users u ON u.id = l.member_id INNER JOIN book_copies c ON c.id = l.copy_id INNER JOIN books b ON b.id = c.book_id WHERE l.returned_at IS NULL";
        $parameters = [];
        if ($search !== null && trim($search) !== '') {
            $like = '%' . addcslashes(trim($search), '%_\\') . '%';
            $sql .= ' AND (c.accession_number LIKE :q_accession OR b.title LIKE :q_title OR u.name LIKE :q_member)';
            $parameters = ['q_accession' => $like, 'q_title' => $like, 'q_member' => $like];
        }
        return [$sql, $parameters];
    }

    public function activeForReturn(?string $search = null): array
    {
        [$fromWhere, $parameters] = $this->activeForReturnFromWhere($search);
        $statement = $this->db->prepare('SELECT l.id, l.due_at, l.member_id, b.title, u.name AS member_name, c.accession_number, (l.due_at < NOW()) AS is_overdue ' . $fromWhere . ' ORDER BY l.due_at');
        $statement->execute($parameters);
        return $statement->fetchAll();
    }

    public function activeForReturnPage(?string $search, int $limit, int $offset): array
    {
        [$fromWhere, $parameters] = $this->activeForReturnFromWhere($search);
        $statement = $this->db->prepare('SELECT l.id, l.due_at, l.member_id, b.title, u.name AS member_name, c.accession_number, (l.due_at < NOW()) AS is_overdue ' . $fromWhere . ' ORDER BY l.due_at LIMIT :limit OFFSET :offset');
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countActiveForReturn(?string $search): int
    {
        [$fromWhere, $parameters] = $this->activeForReturnFromWhere($search);
        $statement = $this->db->prepare('SELECT COUNT(*) ' . $fromWhere);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }

    public function findActiveLoanIdByAccession(string $accession): ?int
    {
        $statement = $this->db->prepare('SELECT l.id FROM loans l INNER JOIN book_copies c ON c.id = l.copy_id WHERE c.accession_number = :accession AND l.returned_at IS NULL LIMIT 1');
        $statement->execute(['accession' => $accession]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    public function findAvailableCopyIdByAccession(int $memberId, string $accession): ?int
    {
        $statement = $this->db->prepare("SELECT c.id FROM book_copies c INNER JOIN books b ON b.id = c.book_id WHERE b.status = 'active' AND c.accession_number = :accession AND (c.status = 'available' OR (c.status = 'reserved' AND EXISTS (SELECT 1 FROM reservations r WHERE r.book_id = c.book_id AND r.member_id = :member_id AND r.status = 'ready'))) LIMIT 1");
        $statement->execute(['accession' => $accession, 'member_id' => $memberId]);
        $id = $statement->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** @return array{late_days:int, charged_days:int, amount:float, daily_rate:float, grace_days:int} */
    public function returnLoan(int $loanId, array $fine, ?int $returnedBy = null): array
    {
        $result = ['late_days' => 0, 'charged_days' => 0, 'amount' => 0.0, 'daily_rate' => (float) $fine['daily_rate'], 'grace_days' => (int) $fine['grace_days']];
        $this->db->beginTransaction();
        try {
            // Compute lateness on the database server: due_at was written
            // with NOW(), so the app server clock must not decide the fine.
            $statement = $this->db->prepare('SELECT l.copy_id, l.due_at, l.returned_at, GREATEST(0, CEIL(TIMESTAMPDIFF(SECOND, l.due_at, NOW()) / 86400)) AS late_days FROM loans l WHERE l.id = :id FOR UPDATE');
            $statement->execute(['id' => $loanId]); $loan = $statement->fetch();
            if (!$loan || $loan['returned_at'] !== null) throw new InvalidArgumentException('This loan has already been returned.');
            $lateDays = max(0, (int) $loan['late_days'] - $fine['grace_days']);
            $amount = min($fine['max_amount'], $lateDays * $fine['daily_rate']);
            $result = ['late_days' => (int) $loan['late_days'], 'charged_days' => $lateDays, 'amount' => (float) $amount, 'daily_rate' => (float) $fine['daily_rate'], 'grace_days' => (int) $fine['grace_days']];
            $update = $this->db->prepare('UPDATE loans SET returned_at = NOW(), fine_amount = :fine, fine_status = :fine_status, returned_by = :returned_by WHERE id = :id AND returned_at IS NULL');
            $update->bindValue(':fine', number_format($amount, 2, '.', ''));
            $update->bindValue(':fine_status', $amount > 0 ? 'assessed' : 'none');
            $update->bindValue(':returned_by', $returnedBy, $returnedBy === null ? PDO::PARAM_NULL : PDO::PARAM_INT);
            $update->bindValue(':id', $loanId, PDO::PARAM_INT);
            $update->execute();
            $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE id = :copy_id AND status = 'borrowed'")->execute(['copy_id' => $loan['copy_id']]);
            $this->db->commit();
        } catch (Throwable $exception) { if ($this->db->inTransaction()) { $this->db->rollBack(); } throw $exception; }
        return $result;
    }

    public function markLost(int $loanId, int $staffId, float $fee): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('SELECT copy_id, returned_at FROM loans WHERE id = :id FOR UPDATE');
            $statement->execute(['id' => $loanId]);
            $loan = $statement->fetch();
            if (!$loan || $loan['returned_at'] !== null) {
                throw new InvalidArgumentException('This loan has already been returned.');
            }
            $update = $this->db->prepare('UPDATE loans SET returned_at = NOW(), fine_amount = :fee, fine_status = :fine_status, returned_by = :staff_id WHERE id = :id AND returned_at IS NULL');
            $update->bindValue(':fee', number_format($fee, 2, '.', ''));
            $update->bindValue(':fine_status', $fee > 0 ? 'assessed' : 'none');
            $update->bindValue(':staff_id', $staffId, PDO::PARAM_INT);
            $update->bindValue(':id', $loanId, PDO::PARAM_INT);
            $update->execute();
            $this->db->prepare("UPDATE book_copies SET status = 'lost' WHERE id = :copy_id AND status = 'borrowed'")->execute(['copy_id' => $loan['copy_id']]);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function assessedFines(): array
    {
        return $this->db->query("SELECT l.id, l.fine_amount, l.returned_at, b.title, u.name AS member_name, c.accession_number FROM loans l INNER JOIN users u ON u.id = l.member_id INNER JOIN book_copies c ON c.id = l.copy_id INNER JOIN books b ON b.id = c.book_id WHERE l.fine_status = 'assessed' ORDER BY l.returned_at DESC LIMIT 100")->fetchAll();
    }

    public function assessedFinesPage(int $limit, int $offset): array
    {
        $statement = $this->db->prepare("SELECT l.id, l.fine_amount, l.returned_at, b.title, u.name AS member_name, c.accession_number FROM loans l INNER JOIN users u ON u.id = l.member_id INNER JOIN book_copies c ON c.id = l.copy_id INNER JOIN books b ON b.id = c.book_id WHERE l.fine_status = 'assessed' ORDER BY l.returned_at DESC LIMIT :limit OFFSET :offset");
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countAssessedFines(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM loans WHERE fine_status = 'assessed'")->fetchColumn();
    }

    public function markFinePaid(int $loanId, ?string $method): bool
    {
        $statement = $this->db->prepare("UPDATE loans SET fine_status = 'paid', fine_paid_at = NOW(), fine_payment_method = :method WHERE id = :id AND fine_status = 'assessed'");
        $statement->bindValue(':method', $method, $method === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':id', $loanId, PDO::PARAM_INT);
        $statement->execute();
        return $statement->rowCount() === 1;
    }

    public function waiveFine(int $loanId, int $staffId): bool
    {
        $statement = $this->db->prepare("UPDATE loans SET fine_status = 'waived', fine_waived_by = :staff_id WHERE id = :id AND fine_status = 'assessed'");
        $statement->execute(['staff_id' => $staffId, 'id' => $loanId]);
        return $statement->rowCount() === 1;
    }
}