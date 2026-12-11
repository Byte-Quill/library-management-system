<?php
$pageTitle = 'Choose a new password';
$headerNav = 'none';
$mainClass = 'auth-page';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
    <p class="eyebrow">Digital Library</p>
    <h1>Choose a new password</h1>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="/reset-password" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="token" value="<?= e($token) ?>">
        <label for="password">New password</label>
        <input id="password" name="password" type="password" required minlength="8" maxlength="4096" autocomplete="new-password">
        <button type="submit">Set new password</button>
    </form>
    <p><a href="/login">Back to log in</a></p>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
