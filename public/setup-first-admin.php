<?php
declare(strict_types=1);

/**
 * One-time first-administrator bootstrap for hosts without CLI access
 * (e.g. InfinityFree shared hosting).
 *
 * Guards, in order:
 *   1. Refuses permanently once any administrator account exists.
 *   2. Requires SETUP_TOKEN (>= 16 chars) in .env; the token is checked
 *      with hash_equals() on every POST.
 *
 * After creating the administrator, delete this file and remove
 * SETUP_TOKEN from .env.
 */

require dirname(__DIR__) . '/app/bootstrap.php';

$setupToken = env('SETUP_TOKEN');
$message = '';
$error = '';

try {
    $db = database($config);
    $adminCount = $db->prepare(
        "SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.id = u.role_id WHERE r.name = 'administrator'"
    );
    $adminCount->execute();
    $adminExists = (int) $adminCount->fetchColumn() > 0;
} catch (Throwable) {
    $adminExists = false;
    $error = 'Database is not reachable yet. Import database/001_schema.sql, 002_seed.sql, and 003_password_resets.sql, and check the DB_* values in .env first.';
}

if ($adminExists) {
    $error = 'An administrator account already exists. This setup page is disabled.';
} elseif (!$error && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = str_param($_POST['setup_token'] ?? '');
    $name = trim(str_param($_POST['name'] ?? ''));
    $email = strtolower(trim(str_param($_POST['email'] ?? '')));
    $password = str_param($_POST['password'] ?? '');

    if (strlen($setupToken) < 16 || !hash_equals($setupToken, $token)) {
        $error = 'Invalid setup token.';
    } elseif ($name === '' || mb_strlen($name, 'UTF-8') > 120 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'A valid name and email are required.';
    } elseif (mb_strlen($password, 'UTF-8') < 8 || mb_strlen($password, 'UTF-8') > 4096) {
        $error = 'Password must contain at least 8 characters.';
    } else {
        try {
            $role = $db->prepare("SELECT id FROM roles WHERE name = 'administrator'");
            $role->execute();
            $roleId = $role->fetchColumn();

            $existingEmail = $db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
            $existingEmail->execute(['email' => $email]);

            if ($roleId === false) {
                $error = 'Administrator role not found. Import database/002_seed.sql first.';
            } elseif ($existingEmail->fetchColumn() !== false) {
                $error = 'An account with that email already exists.';
            } else {
                $db->prepare('INSERT INTO users (role_id, name, email, password_hash) VALUES (:role_id, :name, :email, :password_hash)')
                    ->execute([
                        'role_id' => $roleId,
                        'name' => $name,
                        'email' => $email,
                        'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    ]);
                $message = 'Administrator account created. Delete public/setup-first-admin.php and remove SETUP_TOKEN from .env now.';
                $adminExists = true;
            }
        } catch (Throwable) {
            $error = 'Unable to create the administrator account.';
        }
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#1e3a8a">
    <title>Create administrator | Digital Library</title>
    <link rel="stylesheet" href="/assets/app.css">
    <script src="/assets/app.js" defer></script>
</head>
<body>
<a class="skip-link" href="#main">Skip to content</a>
<main id="main" tabindex="-1" class="container auth-page">
    <div class="auth-card">
        <p class="eyebrow">Digital Library</p>
        <h1>Create administrator</h1>
        <?php if ($message !== ''): ?><p class="form-success" role="status"><?= e($message) ?></p><?php endif; ?>
        <?php if ($error !== ''): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
        <?php if (!$adminExists && $message === ''): ?>
        <form method="post" class="auth-form">
            <label for="setup_token">Setup token</label>
            <input id="setup_token" name="setup_token" type="password" required autocomplete="off">
            <label for="name">Name</label>
            <input id="name" name="name" required maxlength="120" autocomplete="name">
            <label for="email">Email</label>
            <input id="email" name="email" type="email" required maxlength="190" autocomplete="email">
            <label for="password">Password</label>
            <input id="password" name="password" type="password" required minlength="8" maxlength="4096" autocomplete="new-password" aria-describedby="password-hint">
            <p class="hint" id="password-hint">At least 8 characters.</p>
            <button type="submit">Create administrator</button>
        </form>
        <?php endif; ?>
        <p><a href="/" class="text-link">Back to catalog</a></p>
    </div>
</main>
</body>
</html>
