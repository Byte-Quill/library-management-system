<?php
$pageTitle = 'Reservation queue';
$headerNav = 'staff';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
<p class="eyebrow">Circulation desk</p><h1>Reservation queue</h1><?php if ($reservations === []): ?><div class="empty-state"><h2>No reservations in queue</h2></div><?php else: ?><div class="book-grid"><?php foreach ($reservations as $reservation): ?><article class="book-card"><p class="eyebrow"><?= e($reservation['status']) ?></p><h2><?= e($reservation['title']) ?></h2><p><?= e($reservation['member_name']) ?></p><p class="muted"><?= e($reservation['created_at']) ?></p></article><?php endforeach; ?></div><?php endif; ?><?php if (($listPages ?? 1) > 1): ?><nav class="pagination" aria-label="Reservation queue pages"><?php if ($listPage > 1): ?><a href="/manage/reservations?page=<?= e((string) ($listPage - 1)) ?>">Previous</a><?php endif; ?><span class="muted">Page <?= e((string) $listPage) ?> of <?= e((string) $listPages) ?> (<?= e((string) ($listTotal ?? 0)) ?> reservations)</span><?php if ($listPage < $listPages): ?><a href="/manage/reservations?page=<?= e((string) ($listPage + 1)) ?>">Next</a><?php endif; ?></nav><?php endif; ?>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
