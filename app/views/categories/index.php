<?php
$pageTitle = 'Categories';
$headerNav = 'staff';
require dirname(__DIR__) . '/partials/layout-top.php';
?>
    <p class="eyebrow">Collection management</p>
    <h1>Categories</h1>
    <?php if ($error): ?><p class="form-error" role="alert"><?= e($error) ?></p><?php endif; ?>
    <?php if ($success): ?><p class="form-success" role="status"><?= e($success) ?></p><?php endif; ?>
    <form method="post" class="catalog-filters">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <label for="name">Category name</label>
        <input id="name" name="name" required maxlength="120">
        <button type="submit">Add category</button>
    </form>
    <section class="catalog" aria-labelledby="category-list">
        <div class="section-heading"><h2 id="category-list">Categories</h2><span class="muted"><?= e((string) count($categories)) ?> total</span></div>
        <?php if ($categories === []): ?><div class="empty-state"><h3>No categories yet</h3></div><?php else: ?>
            <div class="book-grid">
                <?php foreach ($categories as $category): ?>
                    <article class="book-card"><h3><?= e($category['name']) ?></h3><?php if ($category['status'] === 'archived'): ?><p class="muted">Archived</p><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="unarchive"><input type="hidden" name="id" value="<?= e((string) $category['id']) ?>"><button type="submit" class="btn-ghost btn-block">Reactivate</button></form><?php else: ?><form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="rename"><input type="hidden" name="id" value="<?= e((string) $category['id']) ?>"><label for="rename-category-<?= e((string) $category['id']) ?>">Name</label><input id="rename-category-<?= e((string) $category['id']) ?>" name="name" value="<?= e($category['name']) ?>" required maxlength="120"><button type="submit" class="btn-block">Save</button></form><form method="post" data-confirm="Archive this category?"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="archive"><input type="hidden" name="id" value="<?= e((string) $category['id']) ?>"><button type="submit" class="btn-danger btn-block">Archive</button></form><?php endif; ?></article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php require dirname(__DIR__) . '/partials/layout-bottom.php'; ?>
