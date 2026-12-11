<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Repositories\UserRepository;
use App\Services\LoanService;
use InvalidArgumentException;
use Throwable;

final class LoanController
{
    public function __construct(private LoanService $loans, private ?UserRepository $users = null)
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
                if (($_POST['action'] ?? '') === 'renew') {
                    $this->loans->renew((int) $user['id'], str_param($_POST['loan_id'] ?? ''));
                    $success = 'Book renewed.';
                } elseif (($_POST['action'] ?? '') === 'borrow_accession') {
                    $this->loans->borrowByAccession((int) $user['id'], str_param($_POST['accession_number'] ?? ''));
                    $success = 'Book borrowed.';
                } else {
                    $this->loans->issue((int) $user['id'], str_param($_POST['copy_id'] ?? ''));
                    $success = 'Book borrowed.';
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to complete this request.';
            }
        }

        $loans = $this->loans->activeForMember((int) $user['id']);
        $availableCopies = $this->loans->availableCopies((int) $user['id']);
        require dirname(__DIR__, 2) . '/app/views/loans/member.php';
    }

    public function librarian(): void
    {
        $user = AuthorizationMiddleware::requireRole(['librarian', 'administrator']);
        $error = null;
        $success = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                $action = $_POST['action'] ?? '';
                if ($action === 'issue') {
                    $memberId = filter_var($_POST['member_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if ($memberId === false) {
                        throw new InvalidArgumentException('A valid member is required.');
                    }
                    $this->loans->issue($memberId, str_param($_POST['copy_id'] ?? ''), (int) $user['id']);
                    $success = 'Book issued.';
                } elseif ($action === 'mark_lost') {
                    $fee = $this->loans->markLost(str_param($_POST['loan_id'] ?? ''), (int) $user['id']);
                    $success = $fee > 0
                        ? sprintf('Book marked lost. Replacement fee assessed: %s.', number_format($fee, 2))
                        : 'Book marked lost.';
                } elseif ($action === 'pay_fine') {
                    $paymentMethod = trim(str_param($_POST['payment_method'] ?? ''));
                    $this->loans->payFine(str_param($_POST['loan_id'] ?? ''), $paymentMethod === '' ? null : $paymentMethod, (int) $user['id']);
                    $success = 'Fine marked paid.';
                } elseif ($action === 'waive_fine') {
                    $this->loans->waiveFine(str_param($_POST['loan_id'] ?? ''), (int) $user['id']);
                    $success = 'Fine waived.';
                } elseif ($action === 'return_accession') {
                    $result = $this->loans->returnByAccession(str_param($_POST['accession_number'] ?? ''), (int) $user['id']);
                    $success = $this->returnSuccessMessage($result);
                } else {
                    $result = $this->loans->returnLoan(str_param($_POST['loan_id'] ?? ''), (int) $user['id']);
                    $success = $this->returnSuccessMessage($result);
                }
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to complete circulation request.';
            }
        }

        $search = trim(str_param($_GET['q'] ?? ''));
        $returnsPage = $this->loans->activeForReturnPage($search, (int) ($_GET['page'] ?? 1));
        $loans = $returnsPage['loans'];
        $listPage = $returnsPage['page'];
        $listPages = $returnsPage['pages'];
        $listTotal = $returnsPage['total'];
        $finesPage = $this->loans->assessedFinesPage((int) ($_GET['fine_page'] ?? 1));
        $assessedFines = $finesPage['fines'];
        $finePage = $finesPage['page'];
        $finePages = $finesPage['pages'];
        $fineTotal = $finesPage['total'];
        $members = $this->users?->allMembers() ?? [];
        $staffCopies = $this->loans->availableCopiesForStaff();
        require dirname(__DIR__, 2) . '/app/views/loans/librarian.php';
    }

    /** @param array{charged_days:int, amount:float, daily_rate:float} $result */
    private function returnSuccessMessage(array $result): string
    {
        if ($result['amount'] <= 0) {
            return 'Book returned.';
        }
        return sprintf('Book returned. Fine assessed: %s (%d day(s) at %s/day).', number_format($result['amount'], 2), $result['charged_days'], number_format($result['daily_rate'], 2));
    }
}
