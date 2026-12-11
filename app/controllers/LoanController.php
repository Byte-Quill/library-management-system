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
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { try { verify_csrf($_POST['csrf_token'] ?? null); if (($_POST['action'] ?? '') === 'renew') { $this->loans->renew((int) $user['id'], (string) ($_POST['loan_id'] ?? '')); $success = 'Book renewed.'; } else { $this->loans->issue((int) $user['id'], (string) ($_POST['copy_id'] ?? '')); $success = 'Book borrowed.'; } } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to complete this request.'; } }
        $loans = $this->loans->activeForMember((int) $user['id']); $availableCopies = $this->loans->availableCopies((int) $user['id']); require dirname(__DIR__) . '/views/loans/member.php';
    }

    public function librarian(): void
    {
        $user = AuthorizationMiddleware::requireRole(['librarian', 'administrator']); $error = null; $success = null;
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') { try { verify_csrf($_POST['csrf_token'] ?? null); if (($_POST['action'] ?? '') === 'issue') { $memberId = filter_var($_POST['member_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]); if ($memberId === false) throw new InvalidArgumentException('A valid member is required.'); $this->loans->issue($memberId, (string) ($_POST['copy_id'] ?? ''), (int) $user['id']); $success = 'Book issued.'; } else { $this->loans->returnLoan((string) ($_POST['loan_id'] ?? '')); $success = 'Book returned.'; } } catch (Throwable $exception) { $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to complete circulation request.'; } }
        $loans = $this->loans->activeForReturn(); $members = $this->users?->allMembers() ?? []; $staffCopies = $this->loans->availableCopiesForStaff(); require dirname(__DIR__) . '/views/loans/librarian.php';
    }
}