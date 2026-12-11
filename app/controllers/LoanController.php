<?php
declare(strict_types=1);

final class LoanController
{
    public function __construct(private LoanService $loans, private ?UserRepository $users = null)
    {
    }

    public function member(): void
    {
        $user = AuthorizationMiddleware::requireRole(['member']); $error = null; $success = null;
        $this->loans->refreshReservations();
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { try { verify_csrf($_POST['csrf_token'] ?? null); if (($_POST['action'] ?? '') === 'renew') { $this->loans->renew((int) $user['id'], str_param($_POST['loan_id'] ?? '')); $success = 'Book renewed.'; } elseif (($_POST['action'] ?? '') === 'borrow_accession') { $this->loans->borrowByAccession((int) $user['id'], str_param($_POST['accession_number'] ?? '')); $success = 'Book borrowed.'; } else { $this->loans->issue((int) $user['id'], str_param($_POST['copy_id'] ?? '')); $success = 'Book borrowed.'; } } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to complete this request.'; } }
        $loans = $this->loans->activeForMember((int) $user['id']); $availableCopies = $this->loans->availableCopies((int) $user['id']); require dirname(__DIR__) . '/views/loans/member.php';
    }

    public function librarian(): void
    {
        $user = AuthorizationMiddleware::requireRole(['librarian', 'administrator']); $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { try { verify_csrf($_POST['csrf_token'] ?? null); if (($_POST['action'] ?? '') === 'issue') { $memberId = filter_var($_POST['member_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); if ($memberId === false) throw new InvalidArgumentException('A valid member is required.'); $this->loans->issue($memberId, str_param($_POST['copy_id'] ?? ''), (int) $user['id']); $success = 'Book issued.'; } elseif (($_POST['action'] ?? '') === 'return_accession') { $this->loans->returnByAccession(str_param($_POST['accession_number'] ?? ''), (int) $user['id']); $success = 'Book returned.'; } else { $this->loans->returnLoan(str_param($_POST['loan_id'] ?? ''), (int) $user['id']); $success = 'Book returned.'; } } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to complete circulation request.'; } }
        $search = trim(str_param($_GET['q'] ?? '')); $loans = $this->loans->activeForReturn($search); $members = $this->users?->allMembers() ?? []; $staffCopies = $this->loans->availableCopiesForStaff(); require dirname(__DIR__) . '/views/loans/librarian.php';
    }
}