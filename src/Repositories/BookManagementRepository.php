<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;
use Throwable;

final class BookManagementRepository
{
    public function __construct(private PDO $db)
    {
    }

    public function all(): array
    {
        return $this->db->query("SELECT b.id, b.title, b.isbn, b.status, MAX(c.name) AS category, COUNT(copies.id) AS copy_count FROM books b LEFT JOIN categories c ON c.id = b.category_id LEFT JOIN book_copies copies ON copies.book_id = b.id GROUP BY b.id, b.title, b.isbn, b.status ORDER BY b.title")->fetchAll();
    }

    public function page(int $limit, int $offset): array
    {
        $statement = $this->db->prepare("SELECT b.id, b.title, b.isbn, b.status, MAX(c.name) AS category, COUNT(copies.id) AS copy_count FROM books b LEFT JOIN categories c ON c.id = b.category_id LEFT JOIN book_copies copies ON copies.book_id = b.id GROUP BY b.id, b.title, b.isbn, b.status ORDER BY b.title LIMIT :limit OFFSET :offset");
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        return $statement->fetchAll();
    }

    public function countBooks(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM books')->fetchColumn();
    }

    public function categoryIsActive(int $id): bool
    {
        $statement = $this->db->prepare("SELECT status FROM categories WHERE id = :id LIMIT 1");
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() === 'active';
    }

    public function authorIsActive(int $id): bool
    {
        $statement = $this->db->prepare("SELECT status FROM authors WHERE id = :id LIMIT 1");
        $statement->execute(['id' => $id]);
        return $statement->fetchColumn() === 'active';
    }

    public function create(array $book, array $authorIds): void
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare('INSERT INTO books (category_id, title, isbn, publisher, publication_year, language, description, page_count, cover_path) VALUES (:category_id, :title, :isbn, :publisher, :publication_year, :language, :description, :page_count, :cover_path)');
            $statement->execute($book);
            $bookId = (int) $this->db->lastInsertId();
            $authors = $this->db->prepare('INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)');
            foreach ($authorIds as $authorId) {
                $authors->execute(['book_id' => $bookId, 'author_id' => $authorId]);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function find(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, category_id, title, isbn, publisher, publication_year, language, description, page_count, cover_path, status FROM books WHERE id = :id LIMIT 1');
        $statement->execute(['id' => $id]);
        $book = $statement->fetch();
        return $book ?: null;
    }

    public function authorIds(int $bookId): array
    {
        $statement = $this->db->prepare('SELECT author_id FROM book_authors WHERE book_id = :book_id ORDER BY author_id');
        $statement->execute(['book_id' => $bookId]);
        return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
    }

    public function update(int $id, array $book, array $authorIds, ?string $cover): void
    {
        $this->db->beginTransaction();
        try {
            if ($cover !== null) {
                $statement = $this->db->prepare('UPDATE books SET category_id = :category_id, title = :title, isbn = :isbn, publisher = :publisher, publication_year = :publication_year, language = :language, description = :description, page_count = :page_count, cover_path = :cover_path WHERE id = :id');
                $book['cover_path'] = $cover;
            } else {
                $statement = $this->db->prepare('UPDATE books SET category_id = :category_id, title = :title, isbn = :isbn, publisher = :publisher, publication_year = :publication_year, language = :language, description = :description, page_count = :page_count WHERE id = :id');
                unset($book['cover_path']);
            }
            $book['id'] = $id;
            $statement->execute($book);
            $this->db->prepare('DELETE FROM book_authors WHERE book_id = :book_id')->execute(['book_id' => $id]);
            $authors = $this->db->prepare('INSERT INTO book_authors (book_id, author_id) VALUES (:book_id, :author_id)');
            foreach ($authorIds as $authorId) {
                $authors->execute(['book_id' => $id, 'author_id' => $authorId]);
            }
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    public function unarchive(int $id): bool
    {
        $statement = $this->db->prepare("UPDATE books SET status = 'active' WHERE id = :id AND status = 'archived'");
        $statement->execute(['id' => $id]);
        return $statement->rowCount() === 1;
    }

    public function archive(int $id): bool
    {
        $this->db->beginTransaction();
        try {
            $statement = $this->db->prepare("UPDATE books SET status = 'archived' WHERE id = :id AND status = 'active'");
            $statement->execute(['id' => $id]);
            $archived = $statement->rowCount() === 1;
            if ($archived) {
                // Archived titles can no longer be borrowed; drop their queue.
                $this->db->prepare("UPDATE reservations SET status = 'cancelled' WHERE book_id = :id AND status IN ('pending', 'ready')")->execute(['id' => $id]);
                $this->db->prepare("UPDATE book_copies SET status = 'available' WHERE book_id = :id AND status = 'reserved'")->execute(['id' => $id]);
            }
            $this->db->commit();
            return $archived;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }
}