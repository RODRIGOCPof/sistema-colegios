<?php

declare(strict_types=1);

/**
 * Bootstrap de la aplicación.
 * Carga variables de entorno, define rutas y registra el autoloader.
 */

$envFile = __DIR__ . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        [$key, $value] = array_pad(explode('=', $line, 2), 2, '');
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        if ($key !== '' && getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
}

define('BASE_PATH', dirname(__DIR__));
define('PUBLIC_PATH', BASE_PATH . '/public');

require_once BASE_PATH . '/app/Core/helpers.php';

date_default_timezone_set((string) env('APP_TIMEZONE', 'America/Lima'));
ini_set('display_errors', env('APP_DEBUG', true) === true ? '1' : '0');
error_reporting(E_ALL);

define('BASE_URL', rtrim((string) env('APP_URL', ''), '/'));
define('APP_NAME', (string) env('APP_NAME', 'Sistema Escolar'));

require_once BASE_PATH . '/app/Core/Autoload.php';
require_once BASE_PATH . '/app/Core/Session.php';
require_once __DIR__ . '/database.php';

Session::start();
