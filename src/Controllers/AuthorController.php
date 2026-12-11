<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuthorService;
use InvalidArgumentException;
use Throwable;

final class AuthorController
{
    public function __construct(private AuthorService $authors)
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
                    $this->authors->archive(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuthorService;
use InvalidArgumentException;
use Throwable;

final class AuthorController
{
    public function __construct(private AuthorService $authors)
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
                    $this->authors->archive((string) ($_POST['id'] ?? ''));
                    $success = 'Author archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->authors->unarchive((string) ($_POST['id'] ?? ''));
                    $success = 'Author reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->authors->rename((string) ($_POST['id'] ?? ''), (string) ($_POST['name'] ?? ''));
                    $success = 'Author updated.';
                } else {
                    $this->authors->create((string) ($_POST['name'] ?? ''));
                    $success = 'Author created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update authors.';
                error_log($exception->__toString());
            }
        }
        $authors = $this->authors->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/authors/index.php';
    }
}POST['id'] ?? ''));
                    $success = 'Author archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->authors->unarchive(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuthorService;
use InvalidArgumentException;
use Throwable;

final class AuthorController
{
    public function __construct(private AuthorService $authors)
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
                    $this->authors->archive((string) ($_POST['id'] ?? ''));
                    $success = 'Author archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->authors->unarchive((string) ($_POST['id'] ?? ''));
                    $success = 'Author reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->authors->rename((string) ($_POST['id'] ?? ''), (string) ($_POST['name'] ?? ''));
                    $success = 'Author updated.';
                } else {
                    $this->authors->create((string) ($_POST['name'] ?? ''));
                    $success = 'Author created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update authors.';
                error_log($exception->__toString());
            }
        }
        $authors = $this->authors->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/authors/index.php';
    }
}POST['id'] ?? ''));
                    $success = 'Author reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->authors->rename(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuthorService;
use InvalidArgumentException;
use Throwable;

final class AuthorController
{
    public function __construct(private AuthorService $authors)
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
                    $this->authors->archive((string) ($_POST['id'] ?? ''));
                    $success = 'Author archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->authors->unarchive((string) ($_POST['id'] ?? ''));
                    $success = 'Author reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->authors->rename((string) ($_POST['id'] ?? ''), (string) ($_POST['name'] ?? ''));
                    $success = 'Author updated.';
                } else {
                    $this->authors->create((string) ($_POST['name'] ?? ''));
                    $success = 'Author created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update authors.';
                error_log($exception->__toString());
            }
        }
        $authors = $this->authors->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/authors/index.php';
    }
}POST['id'] ?? ''), str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuthorService;
use InvalidArgumentException;
use Throwable;

final class AuthorController
{
    public function __construct(private AuthorService $authors)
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
                    $this->authors->archive((string) ($_POST['id'] ?? ''));
                    $success = 'Author archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->authors->unarchive((string) ($_POST['id'] ?? ''));
                    $success = 'Author reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->authors->rename((string) ($_POST['id'] ?? ''), (string) ($_POST['name'] ?? ''));
                    $success = 'Author updated.';
                } else {
                    $this->authors->create((string) ($_POST['name'] ?? ''));
                    $success = 'Author created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update authors.';
                error_log($exception->__toString());
            }
        }
        $authors = $this->authors->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/authors/index.php';
    }
}POST['name'] ?? ''));
                    $success = 'Author updated.';
                } else {
                    $this->authors->create(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuthorService;
use InvalidArgumentException;
use Throwable;

final class AuthorController
{
    public function __construct(private AuthorService $authors)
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
                    $this->authors->archive((string) ($_POST['id'] ?? ''));
                    $success = 'Author archived.';
                } elseif (($_POST['action'] ?? '') === 'unarchive') {
                    $this->authors->unarchive((string) ($_POST['id'] ?? ''));
                    $success = 'Author reactivated.';
                } elseif (($_POST['action'] ?? '') === 'rename') {
                    $this->authors->rename((string) ($_POST['id'] ?? ''), (string) ($_POST['name'] ?? ''));
                    $success = 'Author updated.';
                } else {
                    $this->authors->create((string) ($_POST['name'] ?? ''));
                    $success = 'Author created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update authors.';
                error_log($exception->__toString());
            }
        }
        $authors = $this->authors->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/authors/index.php';
    }
}POST['name'] ?? ''));
                    $success = 'Author created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update authors.';
                error_log($exception->__toString());
            }
        }
        $authors = $this->authors->listWithStatus();
        require dirname(__DIR__, 2) . '/app/views/authors/index.php';
    }
}