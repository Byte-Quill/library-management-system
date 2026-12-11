<?php
declare(strict_types=1);

namespace App\Repositories;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;
use PDOException;
use Throwable;

final class ReservationRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function forMember(int $memberId): array
    {
        $statement = $this->db->prepare('SELECT r.id, r.status, r.created_at, r.expires_at, b.title FROM reservations r INNER JOIN books b ON b.id = r.book_id WHERE r.member_id = :member_id ORDER BY r.created_at DESC');
        $statement->execute(['member_id' => $memberId]);
        return $statement->fetchAll();
    }

    public function reservableBooks(): array
    {
        return $this->db->query("SELECT b.id, b.title FROM books b WHERE b.status = 'active' AND NOT EXISTS (SELECT 1 FROM book_copies c WHERE c.book_id = b.id AND c.status = 'available') ORDER BY b.title ASC")->fetchAll();
    }

    public function allActive(): array
    {
        return $this->db->query("SELECT r.id, r.status, r.created_at, r.expires_at, b.title, u.name AS member_name FROM reservations r INNER JOIN books b ON b.id = r.book_id INNER JOIN users u ON u.id = r.member_id WHERE r.status IN ('pending', 'ready') ORDER BY r.book_id, r.created_at")->fetchAll();
    }

    public function allActivePage(int $limit, int $offset): array
    {
        $statement = $this->db->prepare("SELECT r.id, r.status, r.created_at, r.expires_at, b.title, u.name AS member_name FROM reservations r INNER JOIN books b ON b.id = r.book_id INNER JOIN users u ON u.id = r.member_id WHERE r.status IN ('pending', 'ready') ORDER BY r.book_id, r.created_at LIMIT :limit OFFSET :offset");
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countAllActive(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM reservations WHERE status IN ('pending', 'ready')")->fetchColumn();
    }

    public function create(int $memberId, int $bookId, int $overdueBlockDays = 0): void
    {
        $this->db->beginTransaction();
        try {
            $available = $this->db->prepare("SELECT COUNT(*) FROM book_copies WHERE book_id = :book_id AND status = 'available'");
            $available->execute(['book_id' => $bookId]);
            if ((int) $available->fetchColumn() > 0) throw new InvalidArgumentException('This title is currently available to borrow.');
            $duplicate = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = :book_id AND member_id = :member_id AND status IN ('pending', 'ready')");
            $duplicate->execute(['book_id' => $bookId, 'member_id' => $memberId]);
            if ((int) $duplicate->fetchColumn() > 0) throw new InvalidArgumentException('You already have an active reservation for this title.');
            $activeLoan = $this->db->prepare('SELECT COUNT(*) FROM loans l INNER JOIN book_copies c ON c.id = l.copy_id WHERE l.member_id = :member_id AND c.book_id = :book_id AND l.returned_at IS NULL');
            $activeLoan->execute(['member_id' => $memberId, 'book_id' => $bookId]);
            if ((int) $activeLoan->fetchColumn() > 0) throw new InvalidArgumentException('You already have an active loan for this title.');
            $now = (string) $this->db->query('SELECT NOW()')->fetchColumn();
            $overdueCutoff = (new DateTimeImmutable($now, new DateTimeZone('UTC')))
                ->modify(sprintf('-%d days', max(0, $overdueBlockDays)))
                ->format('Y-m-d H:i:s');
            $overdue = $this->db->prepare('SELECT COUNT(*) FROM loans WHERE member_id = :member_id AND returned_at IS NULL AND due_at < :cutoff');
            $overdue->bindValue(':member_id', $memberId, PDO::PARAM_INT);
            $overdue->bindValue(':cutoff', $overdueCutoff);
            $overdue->execute();
            if ((int) $overdue->fetchColumn() > 0) throw new InvalidArgumentException('You have overdue books. Return them before reserving more.');
            $unpaid = $this->db->prepare("SELECT COALESCE(SUM(fine_amount), 0) FROM loans WHERE member_id = :member_id AND fine_status = 'assessed'");
            $unpaid->execute(['member_id' => $memberId]);
            if ((float) $unpaid->fetchColumn() > 0) throw new InvalidArgumentException('You have unpaid fines. Please settle them at the desk before reserving more.');
            $statement = $this->db->prepare("INSERT INTO reservations (book_id, member_id, status) SELECT id, :member_id, 'pending' FROM books WHERE id = :book_id AND status = 'active'");
            try {
                $statement->execute(['book_id' => $bookId, 'member_id' => $memberId]);
            } catch (PDOException $exception) {
                // Unique-constraint violation from a concurrent reservation.
                if ($exception->getCode() === '23000') {
                    throw new InvalidArgumentException('You already have an active reservation for this title.');
                }
                throw $exception;
            }
            if ($statement->rowCount() !== 1) throw new InvalidArgumentException('The selected title is unavailable for reservation.');
            $this->db->commit();
        } catch (Throwable $exception) { if ($this->db->inTransaction()) { $this->db->rollBack(); } throw $exception; }
    }

    public function cancel(int $reservationId, int $memberId): bool
    {
        $this->db->beginTransaction();
        try {
            $lookup = $this->db->prepare("SELECT book_id, status FROM reservations WHERE id = :id AND member_id = :member_id AND status IN ('pending', 'ready') FOR UPDATE");
            $lookup->execute(['id' => $reservationId, 'member_id' => $memberId]);
            $reservation = $lookup->fetch();
            if (!$reservation) {
                $this->db->rollBack();
                return false;
            }
            // Cancelled rows stay as history; active_flag (NULL for terminal
            // statuses) keeps the unique key from blocking re-reservation.
            $statement = $this->db->prepare("UPDATE reservations SET status = 'cancelled' WHERE id = :id AND member_id = :member_id AND status IN ('pending', 'ready')");
            $statement->execute(['id' => $reservationId, 'member_id' => $memberId]);
            $cancelled = $statement->rowCount() === 1;
            // Release the held copy only when this cancel actually applied.
            if ($cancelled && $reservation['status'] === 'ready') {
                $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE book_id = :book_id AND status = 'reserved' ORDER BY id LIMIT 1")->execute(['book_id' => $reservation['book_id']]);
            }
            $this->db->commit();
            return $cancelled;
        } catch (Throwable $exception) { if ($this->db->inTransaction()) { $this->db->rollBack(); } throw $exception; }
    }

    public function expireAndPromote(): void
    {
        $this->db->beginTransaction();
        try {
            // Expire ready reservations whose pickup window has passed and
            // release the copies they hold. FOR UPDATE keeps a concurrent run
            // from expiring (and releasing) the same rows a second time.
            $expired = $this->db->query("SELECT book_id, COUNT(*) AS total FROM reservations WHERE status = 'ready' AND expires_at IS NOT NULL AND expires_at < NOW() GROUP BY book_id FOR UPDATE")->fetchAll();
            if ($expired !== []) {
                // Expired rows stay as history (see DB-004 note in cancel()).
                $this->db->exec("UPDATE reservations SET status = 'expired' WHERE status = 'ready' AND expires_at IS NOT NULL AND expires_at < NOW()");
                $release = $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE book_id = :book_id AND status = 'reserved' ORDER BY id LIMIT 1");
                foreach ($expired as $row) {
                    for ($i = 0; $i < (int) $row['total']; $i++) {
                        $release->execute(['book_id' => $row['book_id']]);
                    }
                }
            }

            // Promote the oldest pending reservations for each book that has
            // available copies, holding one copy per promoted reservation.
            // Copies are locked before reservation rows (same order as
            // LoanRepository::issue, to avoid deadlocks) and the hold is
            // undone by exact copy id if the promotion loses a race.
            $candidates = $this->db->query("SELECT DISTINCT book_id FROM reservations WHERE status = 'pending'")->fetchAll(PDO::FETCH_COLUMN);
            $promote = $this->db->prepare("UPDATE reservations SET status = 'ready', expires_at = DATE_ADD(NOW(), INTERVAL 3 DAY) WHERE id = :id AND status = 'pending'");
            $next = $this->db->prepare("SELECT id FROM reservations WHERE book_id = :book_id AND status = 'pending' ORDER BY created_at ASC, id ASC LIMIT 1");
            $pickCopy = $this->db->prepare("SELECT id FROM book_copies WHERE book_id = :book_id AND status = 'available' ORDER BY id ASC LIMIT 1 FOR UPDATE");
            $holdById = $this->db->prepare("UPDATE book_copies SET status = 'reserved' WHERE id = :id");
            $releaseById = $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE id = :id AND status = 'reserved'");
            foreach ($candidates as $bookId) {
                while (true) {
                    $next->execute(['book_id' => $bookId]);
                    $reservationId = $next->fetchColumn();
                    if ($reservationId === false) {
                        break;
                    }
                    $pickCopy->execute(['book_id' => $bookId]);
                    $copyId = $pickCopy->fetchColumn();
                    if ($copyId === false) {
                        break; // No physical copy is free right now.
                    }
                    $holdById->execute(['id' => (int) $copyId]);
                    $promote->execute(['id' => (int) $reservationId]);
                    if ($promote->rowCount() !== 1) {
                        // The reservation was handled concurrently; undo this hold.
                        $releaseById->execute(['id' => (int) $copyId]);
                        break;
                    }
                }
            }

            $this->db->commit();
        } catch (Throwable $exception) { if ($this->db->inTransaction()) { $this->db->rollBack(); } throw $exception; }
    }
}