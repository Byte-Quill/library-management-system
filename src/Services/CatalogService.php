<?php
declare(strict_types=1);

namespace App\Services;

use App\Repositories\BookRepository;

final class CatalogService
{
    public function __construct(private BookRepository $books)
    {
    }

    public function detail(mixed $idInput, ?int $memberId): ?array
    {
        $id = filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) {
            return null;
        }
        $book = $this->books->findDetail($id);
        if ($book === null) {
            return null;
        }
        $hasReady = $memberId !== null && $this->books->hasReadyReservation($id, $memberId);
        $borrowableCopies = [];
        foreach ($this->books->copiesForBook($id) as $copy) {
            if ($copy['status'] === 'available' || ($copy['status'] === 'reserved' && $hasReady)) {
                $borrowableCopies[] = $copy;
            }
        }
        return ['book' => $book, 'borrowable_copies' => $borrowableCopies];
    }

    public function browse(array $input): array
    {
        $page = max(1, min(10000, (int) ($input['page'] ?? 1)));
        $perPage = 12;
        $filters = [
            'query' => trim(str_param($input['q'] ?? '')),
            'category_id' => filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'language' => trim(str_param($input['language'] ?? '')),
            'publication_year' => filter_var($input['publication_year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]) ?: null,
            'availability' => in_array($input['availability'] ?? '', ['available', 'unavailable'], true) ? $input['availability'] : '',
        ];
        $total = $this->books->count($filters);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        return [
            'books' => $this->books->search($filters, $perPage, ($page - 1) * $perPage),
            'filters' => $filters,
            'page' => $page,
            'per_page' => $perPage,
            'total' => $total,
            'total_pages' => $totalPages,
        ];
    }
}