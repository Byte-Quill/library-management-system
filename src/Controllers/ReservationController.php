<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\ReservationService;
use InvalidArgumentException;
use Throwable;

final class ReservationController
{
    public function __construct(private ReservationService $reservations)
    {
    }

    public function member(): void
    {
        $user = AuthorizationMiddleware::requireRole(['member']);
        $error = null;
        $success = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'cancel') {
                    $this->reservations->cancel((int) $user['id'], str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\ReservationService;
use InvalidArgumentException;
use Throwable;

final class ReservationController
{
    public function __construct(private ReservationService $reservations)
    {
    }

    public function member(): void
    {
        $user = AuthorizationMiddleware::requireRole(['member']);
        $error = null;
        $success = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'cancel') {
                    $this->reservations->cancel((int) $user['id'], (string) ($_POST['id'] ?? ''));
                } else {
                    $this->reservations->create((int) $user['id'], (string) ($_POST['book_id'] ?? ''));
                }
                $success = 'Reservation updated.';
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update reservation.';
            }
        }

        $reservations = $this->reservations->forMember((int) $user['id']);
        $books = $this->reservations->reservableBooks();
        require dirname(__DIR__, 2) . '/app/views/reservations/member.php';
    }

    public function librarian(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);

        $reservationsPage = $this->reservations->allActivePage((int) ($_GET['page'] ?? 1));
        $reservations = $reservationsPage['reservations'];
        $listPage = $reservationsPage['page'];
        $listPages = $reservationsPage['pages'];
        $listTotal = $reservationsPage['total'];
        require dirname(__DIR__, 2) . '/app/views/reservations/librarian.php';
    }
}
POST['id'] ?? ''));
                } else {
                    $this->reservations->create((int) $user['id'], str_param(<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\ReservationService;
use InvalidArgumentException;
use Throwable;

final class ReservationController
{
    public function __construct(private ReservationService $reservations)
    {
    }

    public function member(): void
    {
        $user = AuthorizationMiddleware::requireRole(['member']);
        $error = null;
        $success = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                if (($_POST['action'] ?? '') === 'cancel') {
                    $this->reservations->cancel((int) $user['id'], (string) ($_POST['id'] ?? ''));
                } else {
                    $this->reservations->create((int) $user['id'], (string) ($_POST['book_id'] ?? ''));
                }
                $success = 'Reservation updated.';
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update reservation.';
            }
        }

        $reservations = $this->reservations->forMember((int) $user['id']);
        $books = $this->reservations->reservableBooks();
        require dirname(__DIR__, 2) . '/app/views/reservations/member.php';
    }

    public function librarian(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);

        $reservationsPage = $this->reservations->allActivePage((int) ($_GET['page'] ?? 1));
        $reservations = $reservationsPage['reservations'];
        $listPage = $reservationsPage['page'];
        $listPages = $reservationsPage['pages'];
        $listTotal = $reservationsPage['total'];
        require dirname(__DIR__, 2) . '/app/views/reservations/librarian.php';
    }
}
POST['book_id'] ?? ''));
                }
                $success = 'Reservation updated.';
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update reservation.';
            }
        }

        $reservations = $this->reservations->forMember((int) $user['id']);
        $books = $this->reservations->reservableBooks();
        require dirname(__DIR__, 2) . '/app/views/reservations/member.php';
    }

    public function librarian(): void
    {
        AuthorizationMiddleware::requireRole(['librarian', 'administrator']);

        $reservationsPage = $this->reservations->allActivePage((int) ($_GET['page'] ?? 1));
        $reservations = $reservationsPage['reservations'];
        $listPage = $reservationsPage['page'];
        $listPages = $reservationsPage['pages'];
        $listTotal = $reservationsPage['total'];
        require dirname(__DIR__, 2) . '/app/views/reservations/librarian.php';
    }
}
