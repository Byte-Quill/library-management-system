<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\CatalogService;

final class CatalogController
{
    public function __construct(private CatalogService $catalog)
    {
    }

    public function index(): void
    {
        $catalog = $this->catalog->browse($_GET);
        require dirname(__DIR__, 2) . '/app/views/catalog/index.php';
    }

    public function show(): void
    {
        $user = AuthorizationMiddleware::currentUser();
        $memberId = (($user['role'] ?? '') === 'member') ? (int) $user['id'] : null;
        $detail = $this->catalog->detail($_GET['id'] ?? null, $memberId);
        if ($detail === null) {
            http_response_code(404);
            require dirname(__DIR__, 2) . '/app/views/errors/404.php';
            return;
        }
        require dirname(__DIR__, 2) . '/app/views/catalog/detail.php';
    }
}