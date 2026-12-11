<?php
$pageTitle = 'Reset password';
$headerNav = 'none';
$mainClass = 'auth-page';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
    <p class="eyebrow">Digital Library</p>
    <h1>Reset password</h1>
    <?php if ($success): ?><p class="form-success" role="status"><?= e($success) ?></p><?php endif; ?>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <form method="post" action="/forgot-password" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="email">Email</label>
        <input id="email" name="email" type="email" required maxlength="190" autocomplete="email">
        <button type="submit">Send reset link</button>
    </form>
    <p><a href="/login">Back to log in</a></p>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
