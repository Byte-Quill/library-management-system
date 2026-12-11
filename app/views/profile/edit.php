<?php
$pageTitle = 'Profile';
$headerNav = 'member';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
<p class="eyebrow">Account settings</p><h1>Your profile</h1><?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?><?php if ($success): ?><p class="form-success" role="status"><?= e($success) ?></p><?php endif; ?><form method="post" class="book-form"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label for="name">Name</label><input id="name" name="name" autocomplete="name" value="<?= e($user['name']) ?>" required maxlength="120"><label for="email">Email</label><input id="email" name="email" type="email" autocomplete="email" value="<?= e($user['email']) ?>" required maxlength="190"><label for="current_password">Current password</label><input id="current_password" name="current_password" type="password" autocomplete="current-password"><label for="new_password">New password</label><input id="new_password" name="new_password" type="password" minlength="8" maxlength="4096" autocomplete="new-password" aria-describedby="new-password-hint"><p class="hint" id="new-password-hint">At least 8 characters. Leave blank to keep your current password.</p><button type="submit">Save profile</button></form>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
