<?php
declare(strict_types=1);

// Built-in PHP server (php -S): let it serve real static files directly.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    if ($file !== __DIR__ . '/' && is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

require dirname(__DIR__) . '/app/bootstrap.php';

$app = new OviLink\App();
$app->handle(OviLink\Core\Request::fromGlobals())->send();
