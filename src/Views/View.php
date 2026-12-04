<?php

declare(strict_types=1);

namespace App\Views;

use RuntimeException;

final class View
{
    /** @param array<string, mixed> $data */
    public static function render(string $template, array $data = [], ?string $layout = 'layout'): string
    {
        $viewPath = __DIR__ . '/' . $template . '.php';
        if (!is_file($viewPath)) {
            throw new RuntimeException("View not found: {$template}");
        }

        extract($data, EXTR_SKIP);
        ob_start();
        require $viewPath;
        $content = (string) ob_get_clean();

        if ($layout === null) {
            return $content;
        }

        $layoutPath = __DIR__ . '/' . $layout . '.php';
        if (!is_file($layoutPath)) {
            throw new RuntimeException("Layout not found: {$layout}");
        }

        ob_start();
        require $layoutPath;
        return (string) ob_get_clean();
    }
}
