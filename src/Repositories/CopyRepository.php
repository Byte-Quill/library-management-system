<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class CopyRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query('SELECT c.id, c.book_id, c.accession_number, c.condition_label, c.location, c.status, b.title FROM book_copies c INNER JOIN books b ON b.id = c.book_id ORDER BY b.title, c.accession_number')->fetchAll();
    }

    public function availableForLoan(int $memberId): array
    {
        $statement = $this->db->prepare("SELECT c.id, c.accession_number, b.title FROM book_copies c INNER JOIN books b ON b.id = c.book_id WHERE b.status = 'active' AND (c.status = 'available' OR (c.status = 'reserved' AND EXISTS (SELECT 1 FROM reservations r WHERE r.book_id = c.book_id AND r.member_id = :member_id AND r.status = 'ready' AND (r.expires_at IS NULL OR r.expires_at > NOW())))) ORDER BY b.title, c.accession_number");
        $statement->execute(['member_id' => $memberId]);
        return $statement->fetchAll();
    }

    public function page(int $limit, int $offset): array
    {
        $statement = $this->db->prepare('SELECT c.id, c.book_id, c.accession_number, c.condition_label, c.location, c.status, b.title FROM book_copies c INNER JOIN books b ON b.id = c.book_id ORDER BY b.title, c.accession_number LIMIT :limit OFFSET :offset');
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countAll(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM book_copies')->fetchColumn();
    }

    public function bookIsActive(int $bookId): bool
    {
        $statement = $this->db->prepare("SELECT status FROM books WHERE id = :book_id LIMIT 1");
        $statement->execute(['book_id' => $bookId]);
        return $statement->fetchColumn() === 'active';
    }

    public function allAvailable(): array
    {
        return $this->db->query("SELECT c.id, c.accession_number, b.title FROM book_copies c INNER JOIN books b ON b.id = c.book_id WHERE b.status = 'active' AND c.status = 'available' ORDER BY b.title, c.accession_number")->fetchAll();
    }

    public function create(array $copy): bool
    {
        return $this->db->prepare('INSERT INTO book_copies (book_id, accession_number, condition_label, location, status) VALUES (:book_id, :accession_number, :condition_label, :location, :status)')->execute($copy);
    }

    public function updateStatus(int $id, string $status): bool
    {
        $statement = $this->db->prepare('UPDATE book_copies SET status = :status WHERE id = :id AND status NOT IN (\'borrowed\', \'reserved\')');
        $statement->execute(['id' => $id, 'status' => $status]);
        return $statement->rowCount() === 1;
    }
}