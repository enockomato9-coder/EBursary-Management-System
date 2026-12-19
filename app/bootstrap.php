<?php

declare(strict_types=1);

use App\Support\Env;

define('APP_ROOT', dirname(__DIR__));

require_once APP_ROOT . '/app/Support/Env.php';
Env::load(APP_ROOT . '/.env');

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }

    $relativeClass = substr($class, strlen($prefix));
    $classPath = APP_ROOT . '/app/' . str_replace('\\', DIRECTORY_SEPARATOR, $relativeClass) . '.php';

    if (is_file($classPath)) {
        require_once $classPath;
    }
});

require_once APP_ROOT . '/app/Support/view.php';

$config = require APP_ROOT . '/config/app.php';
$config['database'] = require APP_ROOT . '/config/database.php';
$GLOBALS['app_config'] = $config;

date_default_timezone_set($config['timezone']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('EBURSARY_SESSION');

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    if (!session_start()) {
        throw new RuntimeException('Unable to start a secure session.');
    }
}
