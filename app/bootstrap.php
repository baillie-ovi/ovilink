<?php
declare(strict_types=1);

/*
 * OviLink bootstrap: autoloading, environment and error handling.
 * Returns nothing; use OviLink\App::create() afterwards.
 */

if (PHP_VERSION_ID < 80200) {
    http_response_code(500);
    exit("OviLink requires PHP 8.2 or newer. This server runs PHP " . PHP_VERSION . ".\n");
}

define('OVILINK_ROOT', dirname(__DIR__));
define('OVILINK_VERSION', trim((string) @file_get_contents(OVILINK_ROOT . '/VERSION')) ?: '0.0.0-dev');

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'OviLink\\')) {
        return;
    }
    $path = OVILINK_ROOT . '/app/' . str_replace('\\', '/', substr($class, 8)) . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require_once OVILINK_ROOT . '/app/helpers.php';

OviLink\Core\Env::load(getenv('OVILINK_ENV_FILE') ?: OVILINK_ROOT . '/.env');

date_default_timezone_set('UTC');
mb_internal_encoding('UTF-8');
ini_set('display_errors', OviLink\Core\Env::bool('APP_DEBUG', false) ? '1' : '0');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    if (!(error_reporting() & $severity)) {
        return false;
    }
    throw new ErrorException($message, 0, $severity, $file, $line);
});
