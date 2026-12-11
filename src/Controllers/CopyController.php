<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\BookManagementRepository;
use App\Services\CopyService;
use InvalidArgumentException;
use Throwable;

final class CopyController
{
    public function __construct(private CopyService $copies, private BookManagementRepository $books)
    {
    }

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'status') { $this->copies->updateStatus(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\BookManagementRepository;
use App\Services\CopyService;
use InvalidArgumentException;
use Throwable;

final class CopyController
{
    public function __construct(private CopyService $copies, private BookManagementRepository $books)
    {
    }

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'status') { $this->copies->updateStatus((string) ($_POST['id'] ?? ''), (string) ($_POST['status'] ?? '')); $success = 'Copy status updated.'; }
                else { $this->copies->create($_POST); $success = 'Physical copy created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update physical copies.'; error_log($exception->__toString()); }
        }
        $copyPage = $this->copies->page((int) ($_GET['page'] ?? 1)); $copies = $copyPage['copies']; $listPage = $copyPage['page']; $listPages = $copyPage['pages']; $listTotal = $copyPage['total']; $books = array_values(array_filter($this->books->all(), static fn (array $book): bool => $book['status'] === 'active'));
        require dirname(__DIR__, 2) . '/app/views/copies/index.php';
    }
}POST['id'] ?? ''), str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\BookManagementRepository;
use App\Services\CopyService;
use InvalidArgumentException;
use Throwable;

final class CopyController
{
    public function __construct(private CopyService $copies, private BookManagementRepository $books)
    {
    }

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'status') { $this->copies->updateStatus((string) ($_POST['id'] ?? ''), (string) ($_POST['status'] ?? '')); $success = 'Copy status updated.'; }
                else { $this->copies->create($_POST); $success = 'Physical copy created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update physical copies.'; error_log($exception->__toString()); }
        }
        $copyPage = $this->copies->page((int) ($_GET['page'] ?? 1)); $copies = $copyPage['copies']; $listPage = $copyPage['page']; $listPages = $copyPage['pages']; $listTotal = $copyPage['total']; $books = array_values(array_filter($this->books->all(), static fn (array $book): bool => $book['status'] === 'active'));
        require dirname(__DIR__, 2) . '/app/views/copies/index.php';
    }
}POST['status'] ?? '')); $success = 'Copy status updated.'; }
                else { $this->copies->create($_POST); $success = 'Physical copy created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update physical copies.'; error_log($exception->__toString()); }
        }
        $copyPage = $this->copies->page((int) ($_GET['page'] ?? 1)); $copies = $copyPage['copies']; $listPage = $copyPage['page']; $listPages = $copyPage['pages']; $listTotal = $copyPage['total']; $books = array_values(array_filter($this->books->all(), static fn (array $book): bool => $book['status'] === 'active'));
        require dirname(__DIR__, 2) . '/app/views/copies/index.php';
    }
}