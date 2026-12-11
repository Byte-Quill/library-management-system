<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\AuditService;
use App\Services\AuthService;
use InvalidArgumentException;
use Throwable;

final class AuthController
{
    private const LOGIN_MAX_ATTEMPTS = 10;
    private const LOGIN_WINDOW = 900;
    private const REGISTER_MAX_ATTEMPTS = 5;
    private const REGISTER_WINDOW = 3600;

    public function __construct(private AuthService $auth, private AuditService $audits)
    {
    }

    public function login(): void
    {
        $this->handle('login');
    }

    public function register(): void
    {
        $this->handle('register');
    }

    public function forgotPassword(): void
    {
        $this->handleReset('forgot');
    }

    public function resetPassword(): void
    {
        $this->handleReset('reset');
    }

    public function logout(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? null);
            $user = AuthorizationMiddleware::currentUser();
            if ($user !== null) {
                $this->audits->record((int) $user['id'], 'logout', 'user', (int) $user['id']);
            }
            $_SESSION = [];
            session_destroy();
        }
        header('Location: /', true, 303);
        exit;
    }

    private function handle(string $mode): void
    {
        $error = null;
        $notice = ($mode === 'login' && isset($_GET['registered'])) ? 'Registration complete. You can now log in.'
            : (($mode === 'login' && isset($_GET['reset'])) ? 'Password updated. You can now log in.' : null);

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $error = $this->processSubmission($mode);
            if ($error === null) {
                return; // A successful submission already redirected.
            }
        }

        require dirname(__DIR__, 2) . '/app/views/auth/form.php';
    }

    private function processSubmission(string $mode): ?string
    {
        verify_csrf($_POST['csrf_token'] ?? null);

        $name = trim(str_param($_POST['name'] ?? ''));
        $email = trim(str_param($_POST['email'] ?? ''));
        $password = str_param($_POST['password'] ?? '');

        if ($this->isThrottled($mode, $email)) {
            return 'Too many attempts. Please try again later.';
        }

        if (mb_strlen($email, 'UTF-8') > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($mode === 'register' && ($name === '' || mb_strlen($name, 'UTF-8') > 120))
            || mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 4096) {
            if ($mode === 'register') {
                $this->recordFailedRegistration($email);
            }
            return 'Please provide valid details. Passwords must contain at least 8 characters.';
        }

        try {
            if ($mode === 'register') {
                $this->trackAttempt('register_attempts', self::REGISTER_WINDOW);
                $this->auth->register($name, $email, $password);
                header('Location: /login?registered=1', true, 303);
                exit;
            }

            $this->trackAttempt('login_attempts', self::LOGIN_WINDOW);
            $user = $this->auth->attempt($email, $password);
            if ($user === null) {
                return 'The email or password is incorrect.';
            }

            unset($_SESSION['login_attempts'], $_SESSION['register_attempts']);
            session_regenerate_id(true);
            csrf_regenerate();
            // Restart the absolute lifetime: a fresh login is a fresh
            // authentication, even if the anonymous session is older.
            $_SESSION['created_at'] = time();
            $_SESSION['user'] = $user;
            header('Location: /dashboard', true, 303);
            exit;
        } catch (InvalidArgumentException $exception) {
            if ($mode === 'register') {
                $this->recordFailedRegistration($email);
            }
            return $exception->getMessage();
        } catch (Throwable $exception) {
            error_log($exception->__toString());
            return 'Unable to complete this request.';
        }
    }

    private function recordFailedRegistration(string $email): void
    {
        $this->audits->record(null, 'register_failed', 'user', null, ['email_hash' => hash('sha256', strtolower(trim($email)))]);
    }

    private function handleReset(string $mode): void
    {
        $error = null;
        $success = null;
        $token = str_param($_GET['token'] ?? '');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            verify_csrf($_POST['csrf_token'] ?? null);
            try {
                if ($mode === 'forgot') {
                    $this->auth->requestPasswordReset(str_param($_POST['email'] ?? ''));
                    $success = 'If an account exists for that email, a reset link has been sent.';
                } else {
                    $token = str_param($_POST['token'] ?? '');
                    $this->auth->resetPassword($token, str_param($_POST['password'] ?? ''));
                    header('Location: /login?reset=1', true, 303);
                    exit;
                }
            } catch (InvalidArgumentException $exception) {
                $error = $exception->getMessage();
            } catch (Throwable $exception) {
                error_log($exception->__toString());
                $error = 'Unable to complete this request.';
            }
        }

        require dirname(__DIR__, 2) . '/app/views/auth/' . $mode . '.php';
    }

    private function isThrottled(string $mode, string $email = ''): bool
    {
        // Server-side throttle keyed by account email and source IP, backed
        // by audit_logs. Session counters alone are bypassed by dropping
        // the session cookie, so they are only a fallback if the DB query
        // itself fails. The per-IP login threshold is tripled to reduce
        // collateral lockout behind shared NAT addresses.
        try {
            $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null;
            if ($mode === 'register') {
                return $this->audits->countRecentFailures('user_registered', $ip, null, self::REGISTER_WINDOW) >= self::REGISTER_MAX_ATTEMPTS
                    || $this->audits->countRecentFailures('register_failed', $ip, null, self::REGISTER_WINDOW) >= self::REGISTER_MAX_ATTEMPTS;
            }
            $emailHash = $email === '' ? null : hash('sha256', strtolower(trim($email)));
            if ($emailHash !== null
                && $this->audits->countRecentFailures('login_failed', null, $emailHash, self::LOGIN_WINDOW) >= self::LOGIN_MAX_ATTEMPTS) {
                return true;
            }
            return $ip !== null
                && $this->audits->countRecentFailures('login_failed', $ip, null, self::LOGIN_WINDOW) >= self::LOGIN_MAX_ATTEMPTS * 3;
        } catch (Throwable $exception) {
            error_log($exception->__toString());
        }

        if (count($this->recentAttempts('login_attempts', self::LOGIN_WINDOW)) >= self::LOGIN_MAX_ATTEMPTS) {
            return true;
        }
        return $mode === 'register'
            && count($this->recentAttempts('register_attempts', self::REGISTER_WINDOW)) >= self::REGISTER_MAX_ATTEMPTS;
    }

    /**
     * @return list<int> Timestamps of recent attempts, pruned to the window.
     */
    private function recentAttempts(string $key, int $window): array
    {
        $now = time();
        $attempts = array_values(array_filter(
            $_SESSION[$key] ?? [],
            static fn (int $timestamp): bool => $timestamp > $now - $window
        ));
        $_SESSION[$key] = $attempts;
        return $attempts;
    }

    private function trackAttempt(string $key, int $window): void
    {
        $attempts = $this->recentAttempts($key, $window);
        $attempts[] = time();
        $_SESSION[$key] = $attempts;
    }
}
