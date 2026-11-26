<?php

declare(strict_types=1);

/**
 * Escape dynamic values before placing them in HTML.
 */
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Render a page template inside the shared application layout.
 *
 * @param array<string, mixed> $data
 */
function render(string $view, array $data = []): string
{
    $viewsPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR;
    $viewPath = $viewsPath . str_replace('/', DIRECTORY_SEPARATOR, $view) . '.php';

    if (!is_file($viewPath)) {
        throw new RuntimeException('The requested view could not be found.');
    }

    extract($data, EXTR_SKIP);

    ob_start();
    require $viewPath;
    $content = ob_get_clean();

    if ($content === false) {
        throw new RuntimeException('Unable to render the requested view.');
    }

    ob_start();
    require $viewsPath . 'layouts' . DIRECTORY_SEPARATOR . 'main.php';
    $layout = ob_get_clean();

    if ($layout === false) {
        throw new RuntimeException('Unable to render the application layout.');
    }

    return $layout;
}
