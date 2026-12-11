<?php
declare(strict_types=1);

use App\Middleware\AuthorizationMiddleware;

/**
 * Shared page head, site header, and opening <main> tag.
 *
 * Expected view variables:
 *   $pageTitle string Page title (the site suffix is appended).
 *   $headerNav string One of: staff, member, catalog, legal, dashboard, none.
 *   $mainClass string Optional extra class for <main> (e.g. 'page-shell').
 */
$headerNav ??= 'none';
$mainClass ??= '';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | Digital Library</title>
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body>
<?php if ($headerNav === 'staff'): ?>
<?php $staffUser = AuthorizationMiddleware::currentUser(); ?>
<header class="site-header">
    <a class="brand" href="/dashboard">Digital Library</a>
    <nav aria-label="Staff navigation">
        <a href="/">Catalog</a>
        <a href="/manage/returns">Returns</a>
        <a href="/manage/reservations">Reservations</a>
        <a href="/manage/books">Books</a>
        <a href="/manage/copies">Copies</a>
        <a href="/manage/categories">Categories</a>
        <a href="/manage/authors">Authors</a>
        <a href="/manage/members">Members</a>
        <?php if (($staffUser['role'] ?? '') === 'administrator'): ?>
            <a href="/admin/audit">Audit log</a>
        <?php endif; ?>
        <a href="/profile">Profile</a>
        <form method="post" action="/logout"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button type="submit">Log out</button></form>
    </nav>
</header>
<?php elseif ($headerNav === 'member'): ?>
<header class="site-header">
    <a class="brand" href="/dashboard">Digital Library</a>
    <nav aria-label="Account navigation">
        <a href="/">Catalog</a>
        <a href="/loans">My loans</a>
        <a href="/reservations">Reservations</a>
        <a href="/profile">Profile</a>
        <form method="post" action="/logout"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button type="submit">Log out</button></form>
    </nav>
</header>
<?php elseif ($headerNav === 'legal'): ?>
<header class="site-header"><a class="brand" href="/">Digital Library</a><nav><a href="/">Catalog</a></nav></header>
<?php elseif ($headerNav === 'dashboard'): ?>
<header class="site-header">
    <a class="brand" href="/">Digital Library</a>
    <nav aria-label="Account navigation">
        <a href="/">Catalog</a>
        <?php if (($user['role'] ?? '') === 'member'): ?>
            <a href="/loans">My loans</a>
            <a href="/reservations">Reservations</a>
        <?php else: ?>
            <a href="/manage/returns">Returns</a>
            <a href="/manage/reservations">Reservations</a>
            <a href="/manage/books">Books</a>
            <a href="/manage/copies">Copies</a>
            <a href="/manage/categories">Categories</a>
            <a href="/manage/authors">Authors</a>
            <a href="/manage/members">Members</a>
            <?php if (($user['role'] ?? '') === 'administrator'): ?>
                <a href="/admin/audit">Audit log</a>
            <?php endif; ?>
        <?php endif; ?>
        <a href="/profile">Profile</a>
        <span><?= e($user['name']) ?></span>
        <form method="post" action="/logout">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <button type="submit"><?= icon('logout') ?><span>Log out</span></button>
        </form>
    </nav>
</header>
<?php elseif ($headerNav === 'catalog'): ?>
<header class="site-header">
    <a class="brand" href="/">
        <span class="brand-mark">DL</span>
        <span>Digital Library</span>
    </a>
    <nav aria-label="Main navigation">
        <a href="/">Browse</a>
        <?php if (($catalogUser = AuthorizationMiddleware::currentUser()) !== null): ?>
            <?php if (($catalogUser['role'] ?? '') === 'member'): ?>
                <a href="/loans">My loans</a>
                <a href="/reservations">Reservations</a>
                <a href="/profile">Profile</a>
            <?php elseif (in_array($catalogUser['role'] ?? '', ['librarian', 'administrator'], true)): ?>
                <a href="/manage/returns">Returns</a>
                <a href="/manage/books">Books</a>
                <a href="/manage/members">Members</a>
                <?php if (($catalogUser['role'] ?? '') === 'administrator'): ?>
                    <a href="/admin/audit">Audit log</a>
                <?php endif; ?>
            <?php endif; ?>
            <a class="nav-button" href="/dashboard">My dashboard</a>
        <?php else: ?>
            <a href="/login">Log in</a>
            <a class="nav-button" href="/register">Join now</a>
        <?php endif; ?>
    </nav>
</header>
<?php endif; ?>
<main class="container<?= $mainClass !== '' ? ' ' . e($mainClass) : '' ?>">
