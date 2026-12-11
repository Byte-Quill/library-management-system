<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\AuthorRepository;
use App\Repositories\CategoryRepository;
use App\Services\BookManagementService;
use InvalidArgumentException;
use Throwable;

final class BookManagementController
{
    public function __construct(private BookManagementService $books, private CategoryRepository $categories, private AuthorRepository $authors) {}

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'archive') { $this->books->archive(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\AuthorRepository;
use App\Repositories\CategoryRepository;
use App\Services\BookManagementService;
use InvalidArgumentException;
use Throwable;

final class BookManagementController
{
    public function __construct(private BookManagementService $books, private CategoryRepository $categories, private AuthorRepository $authors) {}

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'archive') { $this->books->archive((string) ($_POST['id'] ?? '')); $success = 'Book archived.'; }
                elseif (($_POST['action'] ?? '') === 'unarchive') { $this->books->unarchive((string) ($_POST['id'] ?? '')); $success = 'Book reactivated.'; }
                elseif (($_POST['action'] ?? '') === 'edit') { $this->books->update((string) ($_POST['id'] ?? ''), $_POST, $_FILES); $success = 'Book updated.'; }
                else { $this->books->create($_POST, $_FILES); $success = 'Book created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update books.'; error_log($exception->__toString()); }
        }
        $editingBook = null; $editingAuthorIds = [];
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($editId !== false) { $editingBook = $this->books->find($editId); if ($editingBook !== null) $editingAuthorIds = $this->books->authorIds($editId); }
        $booksPage = $this->books->page((int) ($_GET['page'] ?? 1)); $books = $booksPage['books']; $listPage = $booksPage['page']; $listPages = $booksPage['pages']; $listTotal = $booksPage['total']; $categories = $this->categories->all(); $authors = $this->authors->all();
        require dirname(__DIR__, 2) . '/app/views/books/index.php';
    }
}POST['id'] ?? '')); $success = 'Book archived.'; }
                elseif (($_POST['action'] ?? '') === 'unarchive') { $this->books->unarchive(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\AuthorRepository;
use App\Repositories\CategoryRepository;
use App\Services\BookManagementService;
use InvalidArgumentException;
use Throwable;

final class BookManagementController
{
    public function __construct(private BookManagementService $books, private CategoryRepository $categories, private AuthorRepository $authors) {}

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'archive') { $this->books->archive((string) ($_POST['id'] ?? '')); $success = 'Book archived.'; }
                elseif (($_POST['action'] ?? '') === 'unarchive') { $this->books->unarchive((string) ($_POST['id'] ?? '')); $success = 'Book reactivated.'; }
                elseif (($_POST['action'] ?? '') === 'edit') { $this->books->update((string) ($_POST['id'] ?? ''), $_POST, $_FILES); $success = 'Book updated.'; }
                else { $this->books->create($_POST, $_FILES); $success = 'Book created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update books.'; error_log($exception->__toString()); }
        }
        $editingBook = null; $editingAuthorIds = [];
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($editId !== false) { $editingBook = $this->books->find($editId); if ($editingBook !== null) $editingAuthorIds = $this->books->authorIds($editId); }
        $booksPage = $this->books->page((int) ($_GET['page'] ?? 1)); $books = $booksPage['books']; $listPage = $booksPage['page']; $listPages = $booksPage['pages']; $listTotal = $booksPage['total']; $categories = $this->categories->all(); $authors = $this->authors->all();
        require dirname(__DIR__, 2) . '/app/views/books/index.php';
    }
}POST['id'] ?? '')); $success = 'Book reactivated.'; }
                elseif (($_POST['action'] ?? '') === 'edit') { $this->books->update(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\AuthorRepository;
use App\Repositories\CategoryRepository;
use App\Services\BookManagementService;
use InvalidArgumentException;
use Throwable;

final class BookManagementController
{
    public function __construct(private BookManagementService $books, private CategoryRepository $categories, private AuthorRepository $authors) {}

    public function index(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'archive') { $this->books->archive((string) ($_POST['id'] ?? '')); $success = 'Book archived.'; }
                elseif (($_POST['action'] ?? '') === 'unarchive') { $this->books->unarchive((string) ($_POST['id'] ?? '')); $success = 'Book reactivated.'; }
                elseif (($_POST['action'] ?? '') === 'edit') { $this->books->update((string) ($_POST['id'] ?? ''), $_POST, $_FILES); $success = 'Book updated.'; }
                else { $this->books->create($_POST, $_FILES); $success = 'Book created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update books.'; error_log($exception->__toString()); }
        }
        $editingBook = null; $editingAuthorIds = [];
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($editId !== false) { $editingBook = $this->books->find($editId); if ($editingBook !== null) $editingAuthorIds = $this->books->authorIds($editId); }
        $booksPage = $this->books->page((int) ($_GET['page'] ?? 1)); $books = $booksPage['books']; $listPage = $booksPage['page']; $listPages = $booksPage['pages']; $listTotal = $booksPage['total']; $categories = $this->categories->all(); $authors = $this->authors->all();
        require dirname(__DIR__, 2) . '/app/views/books/index.php';
    }
}POST['id'] ?? ''), $_POST, $_FILES); $success = 'Book updated.'; }
                else { $this->books->create($_POST, $_FILES); $success = 'Book created.'; }
            } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update books.'; error_log($exception->__toString()); }
        }
        $editingBook = null; $editingAuthorIds = [];
        $editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($editId !== false) { $editingBook = $this->books->find($editId); if ($editingBook !== null) $editingAuthorIds = $this->books->authorIds($editId); }
        $booksPage = $this->books->page((int) ($_GET['page'] ?? 1)); $books = $booksPage['books']; $listPage = $booksPage['page']; $listPages = $booksPage['pages']; $listTotal = $booksPage['total']; $categories = $this->categories->all(); $authors = $this->authors->all();
        require dirname(__DIR__, 2) . '/app/views/books/index.php';
    }
}