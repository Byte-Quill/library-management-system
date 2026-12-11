<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Paginator;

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
        $requestedPage = (int) ($input['page'] ?? 1);
        $filters = [
            'query' => mb_substr(trim(str_param($input['q'] ?? '')), 0, 100, 'UTF-8'),
            'category_id' => filter_var($input['category_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null,
            'language' => trim(str_param($input['language'] ?? '')),
            'publication_year' => filter_var($input['publication_year'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9999]]) ?: null,
            'availability' => in_array($input['availability'] ?? '', ['available', 'unavailable'], true) ? $input['availability'] : '',
        ];
        $pagination = Paginator::page($this->books->count($filters), $requestedPage, 12);
        return [
            'books' => $this->books->search($filters, $pagination['per_page'], $pagination['offset']),
            'filters' => $filters,
            'page' => $pagination['page'],
            'per_page' => $pagination['per_page'],
            'total' => $pagination['total'],
            'total_pages' => $pagination['pages'],
        ];
    }
}