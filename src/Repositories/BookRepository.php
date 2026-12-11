<?php
declare(strict_types=1);

namespace App\Repositories;

use PDO;

final class BookRepository
{
    public function __construct(private PDO $db)
    {
    }

    /** @return array{0:string,1:array<string,mixed>} WHERE clause (without keyword) and bound parameters. */
    private function filterWhere(array $filters): array
    {
        $conditions = ["b.status = 'active'"];
        $parameters = [];

        if ($filters['query'] !== '') {
            $conditions[] = '(b.title LIKE :title_query OR b.isbn LIKE :isbn_query OR EXISTS (
                SELECT 1 FROM book_authors search_ba
                INNER JOIN authors search_a ON search_a.id = search_ba.author_id
                WHERE search_ba.book_id = b.id AND search_a.name LIKE :author_query
            ))';
            $parameters['title_query'] = '%' . $filters['query'] . '%';
            $parameters['isbn_query'] = '%' . $filters['query'] . '%';
            $parameters['author_query'] = '%' . $filters['query'] . '%';
        }
        if ($filters['category_id'] !== null) {
            $conditions[] = 'b.category_id = :category_id';
            $parameters['category_id'] = $filters['category_id'];
        }
        if ($filters['language'] !== '') {
            $conditions[] = 'b.language = :language';
            $parameters['language'] = $filters['language'];
        }
        if ($filters['publication_year'] !== null) {
            $conditions[] = 'b.publication_year = :publication_year';
            $parameters['publication_year'] = $filters['publication_year'];
        }
        if ($filters['availability'] === 'available') {
            $conditions[] = "EXISTS (SELECT 1 FROM book_copies available_copy WHERE available_copy.book_id = b.id AND available_copy.status = 'available')";
        } elseif ($filters['availability'] === 'unavailable') {
            $conditions[] = "NOT EXISTS (SELECT 1 FROM book_copies unavailable_copy WHERE unavailable_copy.book_id = b.id AND unavailable_copy.status = 'available')";
        }

        return [implode(' AND ', $conditions), $parameters];
    }

    public function search(array $filters, int $limit, int $offset): array
    {
        [$where, $parameters] = $this->filterWhere($filters);

        // Page first, then aggregate copy/author stats only for the books
        // on this page (PERF-002): previously both derived tables grouped
        // the entire copies/authors tables on every search.
        $statement = $this->db->prepare("SELECT b.id, b.title, b.isbn, b.publisher, b.publication_year, b.language,
                b.description, b.page_count, b.cover_path, c.name AS category
            FROM books b
            LEFT JOIN categories c ON c.id = b.category_id AND c.status = 'active'
            WHERE {$where}
            ORDER BY b.title ASC
            LIMIT :limit OFFSET :offset");
        foreach ($parameters as $name => $value) {
            $statement->bindValue(':' . $name, $value);
        }
        $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();
        $rows = $statement->fetchAll();
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (array $row): int => (int) $row['id'], $rows);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $copyStatement = $this->db->prepare("SELECT book_id, COUNT(*) AS copy_count, SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_count FROM book_copies WHERE book_id IN ({$placeholders}) GROUP BY book_id");
        foreach ($ids as $index => $id) {
            $copyStatement->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $copyStatement->execute();
        $copyStats = [];
        foreach ($copyStatement->fetchAll() as $stat) {
            $copyStats[(int) $stat['book_id']] = $stat;
        }

        $authorStatement = $this->db->prepare("SELECT ba.book_id, GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR ', ') AS authors FROM book_authors ba INNER JOIN authors a ON a.id = ba.author_id AND a.status = 'active' WHERE ba.book_id IN ({$placeholders}) GROUP BY ba.book_id");
        foreach ($ids as $index => $id) {
            $authorStatement->bindValue($index + 1, $id, PDO::PARAM_INT);
        }
        $authorStatement->execute();
        $authorStats = [];
        foreach ($authorStatement->fetchAll() as $stat) {
            $authorStats[(int) $stat['book_id']] = $stat['authors'];
        }

        foreach ($rows as &$row) {
            $bookId = (int) $row['id'];
            $row['copy_count'] = (int) ($copyStats[$bookId]['copy_count'] ?? 0);
            $row['available_count'] = (int) ($copyStats[$bookId]['available_count'] ?? 0);
            $row['authors'] = $authorStats[$bookId] ?? null;
        }
        unset($row);

        return $rows;
    }

    public function findDetail(int $id): ?array
    {
        $statement = $this->db->prepare("SELECT b.id, b.title, b.isbn, b.publisher, b.publication_year, b.language, b.description, b.page_count, b.category_id, c.name AS category, COALESCE(copy_stats.copy_count, 0) AS copy_count, COALESCE(copy_stats.available_count, 0) AS available_count, author_stats.authors AS authors FROM books b LEFT JOIN categories c ON c.id = b.category_id AND c.status = 'active' LEFT JOIN (SELECT book_id, COUNT(*) AS copy_count, SUM(CASE WHEN status = 'available' THEN 1 ELSE 0 END) AS available_count FROM book_copies WHERE book_id = :book_id GROUP BY book_id) copy_stats ON copy_stats.book_id = b.id LEFT JOIN (SELECT ba.book_id, GROUP_CONCAT(a.name ORDER BY a.name SEPARATOR ', ') AS authors FROM book_authors ba INNER JOIN authors a ON a.id = ba.author_id AND a.status = 'active' WHERE ba.book_id = :book_id_authors GROUP BY ba.book_id) author_stats ON author_stats.book_id = b.id WHERE b.id = :id AND b.status = 'active' LIMIT 1");
        $statement->execute(['book_id' => $id, 'book_id_authors' => $id, 'id' => $id]);
        $book = $statement->fetch();
        return $book ?: null;
    }

    public function copiesForBook(int $bookId): array
    {
        $statement = $this->db->prepare('SELECT id, accession_number, status FROM book_copies WHERE book_id = :book_id ORDER BY accession_number');
        $statement->execute(['book_id' => $bookId]);
        return $statement->fetchAll();
    }

    public function hasReadyReservation(int $bookId, int $memberId): bool
    {
        $statement = $this->db->prepare("SELECT COUNT(*) FROM reservations WHERE book_id = :book_id AND member_id = :member_id AND status = 'ready' AND (expires_at IS NULL OR expires_at > NOW())");
        $statement->execute(['book_id' => $bookId, 'member_id' => $memberId]);
        return (int) $statement->fetchColumn() > 0;
    }

    public function count(array $filters): int
    {
        [$where, $parameters] = $this->filterWhere($filters);
        $statement = $this->db->prepare('SELECT COUNT(*) FROM books b WHERE ' . $where);
        $statement->execute($parameters);
        return (int) $statement->fetchColumn();
    }
}
