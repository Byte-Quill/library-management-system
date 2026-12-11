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

$navLinks = [];
$navRole = AuthorizationMiddleware::currentUser()['role'] ?? '';
if ($navRole === 'member') {
    $navLinks = [
        ['href' => '/', 'label' => 'Catalog'],
        ['href' => '/loans', 'label' => 'My loans'],
        ['href' => '/reservations', 'label' => 'Reservations'],
        ['href' => '/profile', 'label' => 'Profile'],
    ];
} elseif (in_array($navRole, ['librarian', 'administrator'], true)) {
    $navLinks = [
        ['href' => '/', 'label' => 'Catalog'],
        ['href' => '/manage/returns', 'label' => 'Returns'],
        ['href' => '/manage/reservations', 'label' => 'Reservations'],
        ['href' => '/manage/books', 'label' => 'Books'],
        ['href' => '/manage/copies', 'label' => 'Copies'],
        ['href' => '/manage/categories', 'label' => 'Categories'],
        ['href' => '/manage/authors', 'label' => 'Authors'],
        ['href' => '/manage/members', 'label' => 'Members'],
    ];
    if ($navRole === 'administrator') {
        $navLinks[] = ['href' => '/admin/audit', 'label' => 'Audit log'];
    }
    $navLinks[] = ['href' => '/profile', 'label' => 'Profile'];
}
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
<?php if ($headerNav === 'staff' || $headerNav === 'member'): ?>
<header class="site-header">
    <a class="brand" href="/dashboard">Digital Library</a>
    <nav aria-label="<?= $headerNav === 'staff' ? 'Staff navigation' : 'Account navigation' ?>">
        <?php foreach ($navLinks as $link): ?>
            <a href="<?= e($link['href']) ?>"><?= e($link['label']) ?></a>
        <?php endforeach; ?>
        <form method="post" action="/logout"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><button type="submit">Log out</button></form>
    </nav>
</header>
<?php elseif ($headerNav === 'legal'): ?>
<header class="site-header"><a class="brand" href="/">Digital Library</a><nav><a href="/">Catalog</a></nav></header>
<?php elseif ($headerNav === 'dashboard'): ?>
<header class="site-header">
    <a class="brand" href="/">Digital Library</a>
    <nav aria-label="Account navigation">
        <?php foreach ($navLinks as $link): ?>
            <a href="<?= e($link['href']) ?>"><?= e($link['label']) ?></a>
        <?php endforeach; ?>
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
            <?php foreach (array_filter($navLinks, static fn (array $link): bool => in_array($link['href'], ['/loans', '/reservations', '/profile', '/manage/returns', '/manage/books', '/manage/members', '/admin/audit'], true)) as $link): ?>
                <a href="<?= e($link['href']) ?>"><?= e($link['label']) ?></a>
            <?php endforeach; ?>
            <a class="nav-button" href="/dashboard">My dashboard</a>
        <?php else: ?>
            <a href="/login">Log in</a>
            <a class="nav-button" href="/register">Join now</a>
        <?php endif; ?>
    </nav>
</header>
<?php endif; ?>
<main class="container<?= $mainClass !== '' ? ' ' . e($mainClass) : '' ?>">
