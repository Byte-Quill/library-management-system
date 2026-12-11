<?php
declare(strict_types=1);

/**
 * Fallback PSR-4 loader for App\ classes (src/), used only when
 * vendor/autoload.php is absent (zero-dependency shared-host deploys).
 * `composer install` generates the real autoloader with the same mapping.
 */
spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = str_replace('\\', '/', substr($class, strlen($prefix)));
    $file = dirname(__DIR__) . '/src/' . $relative . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});
