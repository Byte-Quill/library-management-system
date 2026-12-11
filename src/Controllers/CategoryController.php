<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\CategoryService;
use InvalidArgumentException;
use Throwable;

final class CategoryController
{
    public function __construct(private CategoryService $categories)
    {
    }

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null;
        $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'archive') {
                    $this->categories->archive(str_param($_POST['id'] ?? ''));
                    $success = 'Category archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->categories->unarchive(str_param($_POST['id'] ?? ''));
                    $success = 'Category reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->categories->rename(str_param($_POST['id'] ?? ''), str_param($_POST['name'] ?? ''));
                    $success = 'Category updated.';
                } else {
                    $this->categories->create(str_param($_POST['name'] ?? ''));
                    $success = 'Category created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update categories.';
                error_log($exception->__toString());
            }
        }
        $categories = $this->categories->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/categories/index.php';
    }
}