<?php
declare(strict_types=1);

namespace App\Core;

class View
{
    private static ?string $basePath = null;

    public static function getBasePath(): string
    {
        if (self::$basePath === null) {
            self::$basePath = resource_path('views/');
        }
        return self::$basePath;
    }

    public static function render(string $template, array $data = [], ?string $layout = 'layouts/main'): string
    {
        $base = self::getBasePath();
        $templatePath = $base . ltrim($template, '/') . '.php';

        if (!file_exists($templatePath)) {
            $bladePath = $base . ltrim($template, '/') . '.blade.php';
            if (file_exists($bladePath)) {
                $templatePath = $bladePath;
            } else {
                return "Template not found: $templatePath";
            }
        }

        // Extract variables to scope
        extract($data, EXTR_SKIP);

        // Capture inner view content
        ob_start();
        require $templatePath;
        $content = ob_get_clean();

        // If no layout is specified, return bare content
        if ($layout === null) {
            return $content;
        }

        $layoutPath = $base . ltrim($layout, '/') . '.php';
        if (!file_exists($layoutPath)) {
            $bladeLayout = $base . ltrim($layout, '/') . '.blade.php';
            if (file_exists($bladeLayout)) {
                $layoutPath = $bladeLayout;
            } else {
                return $content;
            }
        }

        // Render layout with $content available
        ob_start();
        require $layoutPath;
        return ob_get_clean();
    }

    public static function partial(string $partial, array $data = []): string
    {
        return self::render($partial, $data, null);
    }
}
