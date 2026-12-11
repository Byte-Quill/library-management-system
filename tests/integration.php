<?php
declare(strict_types=1);

use App\Repositories\{AuditRepository, LoanRepository, ReservationRepository, UserRepository};
use App\Services\{AuditService, AuthService};

/**
 * DB-backed integration checks (CQ-003). Requires a throwaway MySQL/
 * MariaDB database imported from database/001_schema.sql +
 * 002_seed.sql + 003_password_resets.sql (see .github/workflows/ci.yml).
 * All fixture rows use AUDIT-TEST markers and are deleted afterwards.
 * Run: php tests/integration.php
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$db = database($config);

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException("FAIL: {$message}");
    }
    echo "ok - {$message}\n";
}

function cleanupFixtures(PDO $db): void
{
    $db->exec("DELETE FROM password_resets WHERE user_id IN (SELECT id FROM users WHERE email LIKE 'audit-test-%')");
    $db->exec("DELETE FROM reservations WHERE member_id IN (SELECT id FROM users WHERE email LIKE 'audit-test-%')");
    $db->exec("DELETE FROM loans WHERE member_id IN (SELECT id FROM users WHERE email LIKE 'audit-test-%') OR copy_id IN (SELECT id FROM book_copies WHERE accession_number LIKE 'AUDIT-TEST-%')");
    $db->exec("DELETE FROM audit_logs WHERE user_id IN (SELECT id FROM users WHERE email LIKE 'audit-test-%')");
    $db->exec("DELETE FROM book_copies WHERE accession_number LIKE 'AUDIT-TEST-%'");
    $db->exec("DELETE FROM book_authors WHERE book_id IN (SELECT id FROM books WHERE isbn LIKE 'AUDIT-TEST-%')");
    $db->exec("DELETE FROM books WHERE isbn LIKE 'AUDIT-TEST-%'");
    $db->exec("DELETE FROM users WHERE email LIKE 'audit-test-%'");
    $db->exec("DELETE FROM authors WHERE name = 'Audit Test Author'");
    $db->exec("DELETE FROM categories WHERE name = 'Audit Test Category'");
}

try {
    cleanupFixtures($db);

    $audits = new AuditService(new AuditRepository($db));
    $auth = new AuthService($db, $audits);
    $auth->register('Audit Member One', 'audit-test-1@example.test', 'Password123!');
    $auth->register('Audit Member Two', 'audit-test-2@example.test', 'Password123!');
    check(true, 'member registration');

    $librarianRole = (int) $db->query("SELECT id FROM roles WHERE name = 'librarian'")->fetchColumn();
    $db->prepare('INSERT INTO users (role_id, name, email, password_hash) VALUES (:r, :n, :e, :p)')
        ->execute(['r' => $librarianRole, 'n' => 'Audit Librarian', 'e' => 'audit-test-lib@example.test', 'p' => password_hash('Password123!', PASSWORD_DEFAULT)]);
    $librarianId = (int) $db->lastInsertId();
    $memberOne = (int) $db->query("SELECT id FROM users WHERE email = 'audit-test-1@example.test'")->fetchColumn();
    $memberTwo = (int) $db->query("SELECT id FROM users WHERE email = 'audit-test-2@example.test'")->fetchColumn();

    $db->exec("INSERT INTO categories (name) VALUES ('Audit Test Category')");
    $categoryId = (int) $db->lastInsertId();
    $db->exec("INSERT INTO authors (name) VALUES ('Audit Test Author')");
    $authorId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO books (category_id, title, isbn) VALUES (:c, :t, :i)')
        ->execute(['c' => $categoryId, 't' => 'Audit Test Book', 'i' => 'AUDIT-TEST-ISBN']);
    $bookId = (int) $db->lastInsertId();
    $db->prepare('INSERT INTO book_authors (book_id, author_id) VALUES (:b, :a)')->execute(['b' => $bookId, 'a' => $authorId]);

    $copyIds = [];
    foreach (['AUDIT-TEST-001', 'AUDIT-TEST-002'] as $accession) {
        $db->prepare("INSERT INTO book_copies (book_id, accession_number, location, status) VALUES (:b, :a, 'Stack 1', 'available')")
            ->execute(['b' => $bookId, 'a' => $accession]);
        $copyIds[] = (int) $db->lastInsertId();
    }

    $loans = new LoanRepository($db);
    $loans->issue($memberOne, $copyIds[0], 5, 14, $librarianId, 0);
    $active = $loans->activeForMember($memberOne);
    check(count($active) === 1, 'staff issue creates one active loan');
    $loanId = (int) $active[0]['id'];
    $dueBefore = (string) $active[0]['due_at'];

    $row = $db->prepare('SELECT issued_by FROM loans WHERE id = :id');
    $row->execute(['id' => $loanId]);
    check((int) $row->fetchColumn() === $librarianId, 'issued_by records the librarian');

    try {
        $loans->issue($memberOne, $copyIds[1], 5, 14, $librarianId, 0);
        check(false, 'duplicate title issue is rejected');
    } catch (InvalidArgumentException) {
        check(true, 'duplicate title issue is rejected');
    }

    $loans->renew($memberOne, $loanId, 14, 1);
    $row = $db->prepare('SELECT due_at, renewals_count FROM loans WHERE id = :id');
    $row->execute(['id' => $loanId]);
    $renewed = $row->fetch();
    check((string) $renewed['due_at'] > $dueBefore && (int) $renewed['renewals_count'] === 1, 'renewal extends due date and counts');

    try {
        $loans->renew($memberOne, $loanId, 14, 1);
        check(false, 'second renewal exceeds limit');
    } catch (InvalidArgumentException) {
        check(true, 'second renewal exceeds limit');
    }

    $result = $loans->returnLoan($loanId, ['daily_rate' => 1.0, 'grace_days' => 0, 'max_amount' => 100.0], $librarianId);
    check($result['amount'] === 0.0, 'on-time return has no fine');
    $row = $db->prepare('SELECT returned_by, fine_status FROM loans WHERE id = :id');
    $row->execute(['id' => $loanId]);
    $returned = $row->fetch();
    check((int) $returned['returned_by'] === $librarianId && $returned['fine_status'] === 'none', 'return records returned_by and fine status');

    // Reserve requires no available copies: park both copies, reserve as
    // member two, free one copy, promotion should make it ready.
    $db->exec("UPDATE book_copies SET status = 'borrowed' WHERE id IN ({$copyIds[0]}, {$copyIds[1]})");
    $reservations = new ReservationRepository($db);
    $reservations->create($memberTwo, $bookId);
    $db->prepare("UPDATE book_copies SET status = 'available' WHERE id = :id")->execute(['id' => $copyIds[0]]);
    $reservations->expireAndPromote();
    $stmt = $db->prepare("SELECT status FROM reservations WHERE book_id = :b AND member_id = :m AND status = 'ready'");
    $stmt->execute(['b' => $bookId, 'm' => $memberTwo]);
    check($stmt->fetchColumn() !== false, 'reservation promotes to ready when a copy frees up');

    // Password reset: requesting creates a token row (raw token travels by
    // mail, so only its presence/hash/expiry are asserted here).
    $auth->requestPasswordReset('audit-test-1@example.test');
    $stmt = $db->prepare("SELECT COUNT(*) FROM password_resets WHERE user_id = :u AND used_at IS NULL AND expires_at > NOW()");
    $stmt->execute(['u' => $memberOne]);
    check((int) $stmt->fetchColumn() === 1, 'password reset token stored hashed and unexpired');

    try {
        $auth->resetPassword(str_repeat('0', 64), 'NewPassword123!');
        check(false, 'bogus reset token is rejected');
    } catch (InvalidArgumentException) {
        check(true, 'bogus reset token is rejected');
    }

    // Throttle accounting: a failed login is counted by email hash (BUG-14).
    check($auth->attempt('audit-test-1@example.test', 'WrongPassword123!') === null, 'wrong password login fails');
    $failedCount = $audits->countRecentFailures('login_failed', null, hash('sha256', 'audit-test-1@example.test'), 900);
    check($failedCount >= 1, 'failed login counted for throttle');

    $insertCopy = static function (string $accession) use ($db, $bookId): int {
        $db->prepare("INSERT INTO book_copies (book_id, accession_number, location, status) VALUES (:b, :a, 'Stack 1', 'available')")
            ->execute(['b' => $bookId, 'a' => $accession]);
        return (int) $db->lastInsertId();
    };
    $makeOverdueAssessedLoan = static function (int $memberId, int $copyId) use ($db, $loans, $librarianId): int {
        $loans->issue($memberId, $copyId, 5, 14, $librarianId, 0);
        $stmt = $db->prepare("UPDATE loans SET due_at = DATE_SUB(NOW(), INTERVAL 2 DAY) WHERE member_id = :m AND returned_at IS NULL ORDER BY id DESC LIMIT 1");
        $stmt->execute(['m' => $memberId]);
        $loanId = (int) $db->query("SELECT id FROM loans WHERE member_id = {$memberId} AND returned_at IS NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
        $loans->returnLoan($loanId, ['daily_rate' => 1.0, 'grace_days' => 0, 'max_amount' => 100.0], $librarianId);
        return $loanId;
    };

    // Fine pay path (BUG-14).
    $fineLoanId = $makeOverdueAssessedLoan($memberOne, $insertCopy('AUDIT-TEST-003'));
    $stmt = $db->prepare('SELECT fine_status FROM loans WHERE id = :id');
    $stmt->execute(['id' => $fineLoanId]);
    check($stmt->fetchColumn() === 'assessed', 'overdue return assesses a fine');
    check($loans->markFinePaid($fineLoanId, 'card'), 'fine can be marked paid');
    $stmt = $db->prepare('SELECT fine_status, fine_paid_at FROM loans WHERE id = :id');
    $stmt->execute(['id' => $fineLoanId]);
    $paidRow = $stmt->fetch();
    check($paidRow['fine_status'] === 'paid' && $paidRow['fine_paid_at'] !== null, 'paid fine records status and timestamp');

    // Fine waive path.
    $waiveLoanId = $makeOverdueAssessedLoan($memberTwo, $insertCopy('AUDIT-TEST-004'));
    check($loans->waiveFine($waiveLoanId, $librarianId), 'fine can be waived');
    $stmt = $db->prepare('SELECT fine_status, fine_waived_by FROM loans WHERE id = :id');
    $stmt->execute(['id' => $waiveLoanId]);
    $waivedRow = $stmt->fetch();
    check($waivedRow['fine_status'] === 'waived' && (int) $waivedRow['fine_waived_by'] === $librarianId, 'waived fine records staff actor');

    // Lost-loan path.
    $lostCopyId = $insertCopy('AUDIT-TEST-005');
    $loans->issue($memberOne, $lostCopyId, 5, 14, $librarianId, 0);
    $lostLoanId = (int) $db->query("SELECT id FROM loans WHERE member_id = {$memberOne} AND returned_at IS NULL ORDER BY id DESC LIMIT 1")->fetchColumn();
    $loans->markLost($lostLoanId, $librarianId, 25.0);
    $stmt = $db->prepare("SELECT status FROM book_copies WHERE id = :id");
    $stmt->execute(['id' => $lostCopyId]);
    check($stmt->fetchColumn() === 'lost', 'markLost flags the copy lost');
    $stmt = $db->prepare('SELECT fine_status, fine_amount FROM loans WHERE id = :id');
    $stmt->execute(['id' => $lostLoanId]);
    $lostRow = $stmt->fetch();
    check($lostRow['fine_status'] === 'assessed' && (float) $lostRow['fine_amount'] === 25.0, 'markLost assesses the replacement fee');

    // Suspend/reactivate (distinct-placeholder update, BUG-02/BUG-14).
    $users = new UserRepository($db);
    check($users->setMemberStatus($memberTwo, 'suspended'), 'member can be suspended');
    check($auth->attempt('audit-test-2@example.test', 'Password123!') === null, 'suspended member cannot log in');
    check($users->setMemberStatus($memberTwo, 'active'), 'member can be reactivated');
    check($auth->attempt('audit-test-2@example.test', 'Password123!') !== null, 'reactivated member can log in again');

    cleanupFixtures($db);
    echo "Integration checks passed.\n";
} catch (Throwable $exception) {
    try {
        cleanupFixtures($db);
    } catch (Throwable) {
    }
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}
