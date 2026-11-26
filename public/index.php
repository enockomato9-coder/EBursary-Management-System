<?php

declare(strict_types=1);

use App\Core\Router;

try {
    require dirname(__DIR__) . '/app/bootstrap.php';

    $router = new Router();
    $router->get('/', static function (): void {
        echo render('home');
    });

    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/'
    );
} catch (Throwable $exception) {
    error_log((string) $exception);
    http_response_code(500);

    $config = $GLOBALS['app_config'] ?? [];
    if (($config['debug'] ?? false) === true) {
        echo '<h1>Application error</h1><pre>' .
            htmlspecialchars($exception->getMessage(), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') .
            '</pre>';
    } else {
        echo '<h1>Something went wrong</h1><p>Please try again later.</p>';
    }
}
