<?php
$pageTitle = 'Authors';
$headerNav = 'staff';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
    <p class="eyebrow">Collection management</p><h1>Authors</h1>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="form-success" role="status"><?= e($success) ?></p><?php endif; ?>
    <form method="post" class="catalog-filters"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><label for="name">Author name</label><input id="name" name="name" required maxlength="180"><button type="submit">Add author</button></form>
    <section class="catalog" aria-labelledby="author-list"><div class="section-heading"><h2 id="author-list">Authors</h2><span class="muted"><?= e((string) count($authors)) ?> total</span></div>
        <?php if ($authors === []): ?><div class="empty-state"><h3>No authors yet</h3></div><?php else: ?><div class="book-grid"><?php foreach ($authors as $author): ?><article class="book-card"><h3><?= e($author['name']) ?></h3><?php if ($author['status'] === 'archived'): ?><p class="muted">Archived</p><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="unarchive"><input type="hidden" name="id" value="<?= e((string) $author['id']) ?>"><button type="submit" class="btn-ghost btn-block">Reactivate</button></form><?php else: ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= e((string) $author['id']) ?>"><label for="rename-author-<?= e((string) $author['id']) ?>">Name</label><input id="rename-author-<?= e((string) $author['id']) ?>" name="name" value="<?= e($author['name']) ?>" required maxlength="180"><button type="submit" class="btn-block">Save</button></form><form method="post" data-confirm="Archive this author?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?= e((string) $author['id']) ?>"><button type="submit" class="btn-danger btn-block">Archive</button></form><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?>
    </section>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
