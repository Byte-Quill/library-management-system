<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Middleware\AuthorizationMiddleware;
use App\Services\ProfileService;
use InvalidArgumentException;
use Throwable;

final class ProfileController
{
    public function __construct(private ProfileService $profiles) {}

    public function edit(): void
    {
        $user = AuthorizationMiddleware::requireAuthentication();
        $error = null;
        $success = null;

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            try {
                verify_csrf($_POST['csrf_token'] ?? null);
                $user = $this->profiles->update((int) $user['id'], $_POST);
                if (!empty($user['password_changed'])) {
                    // This session just proved the new password; restart its
                    // auth timestamp so it is not treated as pre-change.
                    $_SESSION['created_at'] = time();
                }
                session_regenerate_id(true);
                $_SESSION['user'] = $user;
                $success = 'Profile updated.';
            } catch (Throwable $exception) {
                $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Unable to update profile.';
            }
        }

        require dirname(__DIR__, 2) . '/app/views/profile/edit.php';
    }
}
