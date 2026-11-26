<?php

declare(strict_types=1);

namespace App\Core;

final class Router
{
    /** @var array<string, callable(): void> */
    private array $getRoutes = [];

    public function get(string $path, callable $handler): void
    {
        $this->getRoutes[$this->normalizePath($path)] = $handler;
    }

    public function dispatch(string $method, string $uri): void
    {
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) ? $this->normalizePath($path) : '/';

        if (strtoupper($method) === 'GET' && isset($this->getRoutes[$path])) {
            ($this->getRoutes[$path])();
            return;
        }

        http_response_code(404);
        echo render('errors/404');
    }

    private function normalizePath(string $path): string
    {
        $normalized = '/' . trim($path, '/');

        return $normalized === '//' ? '/' : $normalized;
    }
}
