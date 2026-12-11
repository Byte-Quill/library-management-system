<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\MemberService;
use InvalidArgumentException;
use Throwable;

final class MemberController
{
    public function __construct(private MemberService $members)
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
                if (($_POST['action'] ?? '') === 'suspend') {
                    $this->members->suspend(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\MemberService;
use InvalidArgumentException;
use Throwable;

final class MemberController
{
    public function __construct(private MemberService $members)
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
                if (($_POST['action'] ?? '') === 'suspend') {
                    $this->members->suspend((string) ($_POST['id'] ?? ''));
                    $success = 'Member suspended.';
                } elseif (($_POST['action'] ?? '') === 'reactivate') {
                    $this->members->reactivate((string) ($_POST['id'] ?? ''));
                    $success = 'Member reactivated.';
                } else {
                    $this->members->create(
                        (string) ($_POST['name'] ?? ''),
                        (string) ($_POST['email'] ?? ''),
                        (string) ($_POST['password'] ?? '')
                    );
                    $success = 'Member created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to create member.';
                error_log($exception->__toString());
            }
        }
        $membersPage = $this->members->page((int) ($_GET['page'] ?? 1)); $members = $membersPage['members']; $listPage = $membersPage['page']; $listPages = $membersPage['pages']; $listTotal = $membersPage['total'];
        require dirname(__DIR__, 2) . '/app/views/members/index.php';
    }
}
POST['id'] ?? ''));
                    $success = 'Member suspended.';
                } elseif (($_POST['action'] ?? '') === 'reactivate') {
                    $this->members->reactivate(str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\MemberService;
use InvalidArgumentException;
use Throwable;

final class MemberController
{
    public function __construct(private MemberService $members)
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
                if (($_POST['action'] ?? '') === 'suspend') {
                    $this->members->suspend((string) ($_POST['id'] ?? ''));
                    $success = 'Member suspended.';
                } elseif (($_POST['action'] ?? '') === 'reactivate') {
                    $this->members->reactivate((string) ($_POST['id'] ?? ''));
                    $success = 'Member reactivated.';
                } else {
                    $this->members->create(
                        (string) ($_POST['name'] ?? ''),
                        (string) ($_POST['email'] ?? ''),
                        (string) ($_POST['password'] ?? '')
                    );
                    $success = 'Member created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to create member.';
                error_log($exception->__toString());
            }
        }
        $membersPage = $this->members->page((int) ($_GET['page'] ?? 1)); $members = $membersPage['members']; $listPage = $membersPage['page']; $listPages = $membersPage['pages']; $listTotal = $membersPage['total'];
        require dirname(__DIR__, 2) . '/app/views/members/index.php';
    }
}
POST['id'] ?? ''));
                    $success = 'Member reactivated.';
                } else {
                    $this->members->create(
                        str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\MemberService;
use InvalidArgumentException;
use Throwable;

final class MemberController
{
    public function __construct(private MemberService $members)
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
                if (($_POST['action'] ?? '') === 'suspend') {
                    $this->members->suspend((string) ($_POST['id'] ?? ''));
                    $success = 'Member suspended.';
                } elseif (($_POST['action'] ?? '') === 'reactivate') {
                    $this->members->reactivate((string) ($_POST['id'] ?? ''));
                    $success = 'Member reactivated.';
                } else {
                    $this->members->create(
                        (string) ($_POST['name'] ?? ''),
                        (string) ($_POST['email'] ?? ''),
                        (string) ($_POST['password'] ?? '')
                    );
                    $success = 'Member created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to create member.';
                error_log($exception->__toString());
            }
        }
        $membersPage = $this->members->page((int) ($_GET['page'] ?? 1)); $members = $membersPage['members']; $listPage = $membersPage['page']; $listPages = $membersPage['pages']; $listTotal = $membersPage['total'];
        require dirname(__DIR__, 2) . '/app/views/members/index.php';
    }
}
POST['name'] ?? ''),
                        str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\MemberService;
use InvalidArgumentException;
use Throwable;

final class MemberController
{
    public function __construct(private MemberService $members)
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
                if (($_POST['action'] ?? '') === 'suspend') {
                    $this->members->suspend((string) ($_POST['id'] ?? ''));
                    $success = 'Member suspended.';
                } elseif (($_POST['action'] ?? '') === 'reactivate') {
                    $this->members->reactivate((string) ($_POST['id'] ?? ''));
                    $success = 'Member reactivated.';
                } else {
                    $this->members->create(
                        (string) ($_POST['name'] ?? ''),
                        (string) ($_POST['email'] ?? ''),
                        (string) ($_POST['password'] ?? '')
                    );
                    $success = 'Member created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to create member.';
                error_log($exception->__toString());
            }
        }
        $membersPage = $this->members->page((int) ($_GET['page'] ?? 1)); $members = $membersPage['members']; $listPage = $membersPage['page']; $listPages = $membersPage['pages']; $listTotal = $membersPage['total'];
        require dirname(__DIR__, 2) . '/app/views/members/index.php';
    }
}
POST['email'] ?? ''),
                        str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\MemberService;
use InvalidArgumentException;
use Throwable;

final class MemberController
{
    public function __construct(private MemberService $members)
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
                if (($_POST['action'] ?? '') === 'suspend') {
                    $this->members->suspend((string) ($_POST['id'] ?? ''));
                    $success = 'Member suspended.';
                } elseif (($_POST['action'] ?? '') === 'reactivate') {
                    $this->members->reactivate((string) ($_POST['id'] ?? ''));
                    $success = 'Member reactivated.';
                } else {
                    $this->members->create(
                        (string) ($_POST['name'] ?? ''),
                        (string) ($_POST['email'] ?? ''),
                        (string) ($_POST['password'] ?? '')
                    );
                    $success = 'Member created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to create member.';
                error_log($exception->__toString());
            }
        }
        $membersPage = $this->members->page((int) ($_GET['page'] ?? 1)); $members = $membersPage['members']; $listPage = $membersPage['page']; $listPages = $membersPage['pages']; $listTotal = $membersPage['total'];
        require dirname(__DIR__, 2) . '/app/views/members/index.php';
    }
}
POST['password'] ?? '')
                    );
                    $success = 'Member created.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to create member.';
                error_log($exception->__toString());
            }
        }
        $membersPage = $this->members->page((int) ($_GET['page'] ?? 1)); $members = $membersPage['members']; $listPage = $membersPage['page']; $listPages = $membersPage['pages']; $listTotal = $membersPage['total'];
        require dirname(__DIR__, 2) . '/app/views/members/index.php';
    }
}
