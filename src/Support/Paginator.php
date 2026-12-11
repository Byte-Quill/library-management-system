<?php
declare(strict_types=1);

namespace App\Support;

/**
 * Shared pagination arithmetic for staff/catalogue lists.
 * Clamps the requested page into [1, pages] and derives the offset.
 */
final class Paginator
{
    /** @return array{page:int, pages:int, total:int, per_page:int, offset:int} */
    public static function page(int $total, int $page, int $perPage): array
    {
        $perPage = max(1, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        return [
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'per_page' => $perPage,
            'offset' => ($page - 1) * $perPage,
        ];
    }
}
