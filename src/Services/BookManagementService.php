<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Paginator;

use App\Repositories\BookManagementRepository;
use InvalidArgumentException;
use PDOException;
use Throwable;

final class BookManagementService
{
    public function __construct(private BookManagementRepository $books, private UploadService $uploads)
    {
    }

    public function all(): array { return $this->books->all(); }

    public function page(int $page): array
    {
        $pagination = Paginator::page($this->books->countBooks(), $page, 25);
        return ['books' => $this->books->page($pagination['per_page'], $pagination['offset']), 'page' => $pagination['page'], 'pages' => $pagination['pages'], 'total' => $pagination['total']];
    }

    /** @param list<int> $authorIds */
    private function assertRefsActive(?int $categoryId, array $authorIds): void
    {
        if ($categoryId !== null && !$this->books->categoryIsActive($categoryId)) {
            throw new InvalidArgumentException('The selected category is unavailable.');
        }
        foreach ($authorIds as $authorId) {
            if (!$this->books->authorIsActive($authorId)) {
                throw new InvalidArgumentException('One of the selected authors is unavailable.');
            }
        }
    }

    private function validatedOptionalInt(array $input, string $key, int $min, int $max, string $label): ?int
    {
        if (!isset($input[$key])) {
            return null;
        }
        if (!is_scalar($input[$key]) || trim((string) $input[$key]) === '') {
            if (!is_scalar($input[$key])) {
                throw new InvalidArgumentException("{$label} must be a valid number.");
            }
            return null;
        }
        $value = filter_var($input[$key], FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
        if ($value === false) {
            throw new InvalidArgumentException("{$label} must be a valid number.");
        }
        return $value;
    }

    public function create(array $input, array $files = []): void
    {
        $title = trim(str_param($input['title'] ?? ''));
        $language = trim(str_param($input['language'] ?? 'English'));
        $authorIds = array_values(array_unique(array_filter(array_map(static fn ($value): int => is_scalar($value) ? intval($value) : 0, (array) ($input['author_ids'] ?? [])), static fn (int $id): bool => $id > 0)));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 255 || $language === '' || mb_strlen($language, 'UTF-8') > 80 || $authorIds === []) {
            throw new InvalidArgumentException('Title, language, and at least one author are required.');
        }
        $isbn = trim(str_param($input['isbn'] ?? ''));
        $publisher = trim(str_param($input['publisher'] ?? ''));
        $description = trim(str_param($input['description'] ?? ''));
        if (mb_strlen($publisher, 'UTF-8') > 180 || mb_strlen($isbn, 'UTF-8') > 32 || mb_strlen($description, 'UTF-8') > 10000) {
            throw new InvalidArgumentException('Publisher, ISBN, or description is too long.');
        }
        $year = $this->validatedOptionalInt($input, 'publication_year', 1, 9999, 'Publication year');
        $pages = $this->validatedOptionalInt($input, 'page_count', 1, 100000, 'Page count');
        $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $this->assertRefsActive($categoryId, $authorIds);
        $cover = $this->uploads->store($files['cover'] ?? []);
        try {
            $this->books->create([
                'category_id' => $categoryId,
                'title' => $title, 'isbn' => $isbn !== '' ? $isbn : null,
                'publisher' => $publisher !== '' ? $publisher : null,
                'publication_year' => $year,
                'language' => $language, 'description' => $description !== '' ? $description : null,
                'page_count' => $pages,
                'cover_path' => $cover,
            ], $authorIds);
        } catch (Throwable $exception) {
            if ($cover !== null) $this->uploads->delete($cover);
            throw $exception;
        }
    }

    public function find(int $id): ?array { return $this->books->find($id); }

    public function authorIds(int $bookId): array { return $this->books->authorIds($bookId); }

    public function update(string $id, array $input, array $files = []): void
    {
        $bookId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookId === false) throw new InvalidArgumentException('A valid book is required.');
        $existing = $this->books->find($bookId);
        if ($existing === null) throw new InvalidArgumentException('The selected book could not be found.');

        $title = trim(str_param($input['title'] ?? ''));
        $language = trim(str_param($input['language'] ?? 'English'));
        $authorIds = array_values(array_unique(array_filter(array_map(static fn ($value): int => is_scalar($value) ? intval($value) : 0, (array) ($input['author_ids'] ?? [])), static fn (int $aid): bool => $aid > 0)));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 255 || $language === '' || mb_strlen($language, 'UTF-8') > 80 || $authorIds === []) {
            throw new InvalidArgumentException('Title, language, and at least one author are required.');
        }
        $isbn = trim(str_param($input['isbn'] ?? ''));
        $publisher = trim(str_param($input['publisher'] ?? ''));
        $description = trim(str_param($input['description'] ?? ''));
        if (mb_strlen($publisher, 'UTF-8') > 180 || mb_strlen($isbn, 'UTF-8') > 32 || mb_strlen($description, 'UTF-8') > 10000) {
            throw new InvalidArgumentException('Publisher, ISBN, or description is too long.');
        }
        $year = $this->validatedOptionalInt($input, 'publication_year', 1, 9999, 'Publication year');
        $pages = $this->validatedOptionalInt($input, 'page_count', 1, 100000, 'Page count');
        $categoryId = filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $this->assertRefsActive($categoryId, $authorIds);
        $cover = $this->uploads->store($files['cover'] ?? []);
        try {
            $this->books->update($bookId, [
                'category_id' => $categoryId,
                'title' => $title, 'isbn' => $isbn !== '' ? $isbn : null,
                'publisher' => $publisher !== '' ? $publisher : null,
                'publication_year' => $year,
                'language' => $language, 'description' => $description !== '' ? $description : null,
                'page_count' => $pages,
            ], $authorIds, $cover);
        } catch (Throwable $exception) {
            if ($cover !== null) $this->uploads->delete($cover);
            if ($exception instanceof PDOException && $exception->getCode() === '23000') {
                throw new InvalidArgumentException('That ISBN is already in use by another book.');
            }
            throw $exception;
        }
        if ($cover !== null && !empty($existing['cover_path'])) $this->uploads->delete((string) $existing['cover_path']);
    }

    public function unarchive(string $id): void
    {
        $bookId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookId === false || !$this->books->unarchive($bookId)) throw new InvalidArgumentException('The selected book could not be reactivated.');
    }

    public function archive(string $id): void
    {
        $bookId = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($bookId === false || !$this->books->archive($bookId)) throw new InvalidArgumentException('The selected book could not be archived.');
    }
}