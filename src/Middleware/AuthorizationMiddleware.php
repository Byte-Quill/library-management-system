<?php
declare(strict_types=1);

namespace App\Middleware;

use App\Repositories\UserRepository;
use Throwable;

final class AuthorizationMiddleware
{
    public static function currentUser(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function requireAuthentication(): array
    {
        $user = self::currentUser();
        if ($user === null) {
            header('Location: /login', true, 303);
            exit;
        }

        // Revalidate against the database so suspended or removed accounts
        // lose access immediately instead of when the session expires.
        try {
            $fresh = (new UserRepository(database($GLOBALS['config'])))->find((int) ($user['id'] ?? 0));
        } catch (Throwable $exception) {
            // Fail closed: never honour a cached role when the authoritative
            // user record cannot be revalidated (e.g. suspended mid-session).
            error_log($exception->__toString());
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: /login', true, 303);
            exit;
        }
        if ($fresh === null || ($fresh['status'] ?? '') !== 'active') {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: /login', true, 303);
            exit;
        }
        // Sessions authenticated before the last password change are stale.
        $changedAt = $fresh['password_changed_at'] ?? null;
        $authAt = (int) ($_SESSION['created_at'] ?? 0);
        if ($changedAt !== null && $authAt > 0 && $authAt < strtotime((string) $changedAt)) {
            $_SESSION = [];
            session_regenerate_id(true);
            header('Location: /login', true, 303);
            exit;
        }
        unset($fresh['password_hash']);
        $_SESSION['user'] = $fresh;
        return $fresh;
    }

    public static function requireRole(array $roles): array
    {
        $user = self::requireAuthentication();
        if (!in_array($user['role'] ?? '', $roles, true)) {
            http_response_code(403);
            require dirname(__DIR__, 2) . '/app/views/errors/403.php';
            exit;
        }
        return $user;
    }
}