<?php
use App\Middleware\AuthorizationMiddleware;

$book = $detail['book'];
$pageTitle = (string) $book['title'];
$headerNav = 'catalog';
$mainClass = 'page-shell';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
    <article class="book-card">
        <p class="eyebrow book-category"><?= e($book['category'] ?: 'Uncategorized') ?></p>
        <h1><?= e($book['title']) ?></h1>
        <p class="book-author"><?= e($book['authors'] ?: 'Author unavailable') ?></p>
        <?php if (!empty($book['description'])): ?>
            <p><?= e((string) $book['description']) ?></p>
        <?php endif; ?>
        <p class="muted">
            <?= e((string) ($book['available_count'] ?? 0)) ?> available · <?= e((string) ($book['copy_count'] ?? 0)) ?> copies
            <?php if (!empty($book['publisher'])): ?>· <?= e((string) $book['publisher']) ?><?php endif; ?>
            <?php if (!empty($book['publication_year'])): ?>· <?= e((string) $book['publication_year']) ?><?php endif; ?>
            <?php if (!empty($book['language'])): ?>· <?= e((string) $book['language']) ?><?php endif; ?>
            <?php if (!empty($book['page_count'])): ?>· <?= e((string) $book['page_count']) ?> pages<?php endif; ?>
            <?php if (!empty($book['isbn'])): ?>· ISBN <?= e((string) $book['isbn']) ?><?php endif; ?>
        </p>
        <?php $currentUser = AuthorizationMiddleware::currentUser(); ?>
        <?php if (($currentUser['role'] ?? '') === 'member'): ?>
            <?php if ($detail['borrowable_copies'] !== []): ?>
                <?php foreach ($detail['borrowable_copies'] as $copy): ?>
                    <form method="post" action="/loans">
                        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                        <input type="hidden" name="copy_id" value="<?= e((string) $copy['id']) ?>">
                        <button type="submit" class="btn-block">Borrow copy <?= e($copy['accession_number']) ?></button>
                    </form>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No copies available to borrow right now.</p>
            <?php endif; ?>
            <form method="post" action="/reservations">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="book_id" value="<?= e((string) $book['id']) ?>">
                <button type="submit" class="btn-ghost btn-block">Reserve this title</button>
            </form>
        <?php else: ?>
            <p><a href="/login" class="text-link">Log in</a> as a member to borrow or reserve this title.</p>
        <?php endif; ?>
    </article>
    <p><a href="/" class="text-link">Back to catalog</a></p>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
