<?php
declare(strict_types=1);

/** Shared footer and closing tags paired with partials/layout-top.php. */
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
?>
</main>
<footer class="site-footer">
    <span>Digital Library</span>
    <nav aria-label="Legal navigation">
        <a href="/privacy-policy"<?= $currentPath === '/privacy-policy' ? ' aria-current="page"' : '' ?>>Privacy</a>
        <a href="/terms"<?= $currentPath === '/terms' ? ' aria-current="page"' : '' ?>>Terms</a>
        <a href="/contact"<?= $currentPath === '/contact' ? ' aria-current="page"' : '' ?>>Contact</a>
        <a href="/accessibility"<?= $currentPath === '/accessibility' ? ' aria-current="page"' : '' ?>>Accessibility</a>
    </nav>
</footer>
</body>
</html>
