<?php

declare(strict_types=1);

namespace App\Core;

class View
{
    /**
     * Render a view, optionally inside a layout.
     */
    public static function render(string $view, array $data = [], ?string $layout = 'layouts.app'): string
    {
        $content = self::renderPartial($view, $data);

        if ($layout === null) {
            return $content;
        }

        $data['content'] = $content;

        return self::renderPartial($layout, $data);
    }

    /**
     * Render a view file with no layout.
     */
    public static function renderPartial(string $view, array $data = []): string
    {
        $file = VIEW_PATH . '/' . str_replace('.', '/', $view) . '.php';

        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $view");
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
