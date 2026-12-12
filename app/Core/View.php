<?php
declare(strict_types=1);

namespace OviLink\Core;

/**
 * Plain-PHP templates. Every template must escape output with e().
 */
final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function render(string $template, array $data = [], ?string $layout = null): string
    {
        $exported = [];
        $content = self::partial($template, $data, $exported);
        if ($layout === null) {
            return $content;
        }
        // Templates may set $title for the layout's <title>.
        if (isset($exported['title']) && !isset($data['title'])) {
            $data['title'] = $exported['title'];
        }
        return self::partial($layout, $data + ['content' => $content]);
    }

    public static function partial(string $template, array $data = [], ?array &$exported = null): string
    {
        if (!preg_match('#^[a-z0-9_/-]+$#', $template)) {
            throw new \InvalidArgumentException('Bad template name');
        }
        $file = OVILINK_ROOT . '/views/' . $template . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("View not found: $template");
        }
        $vars = array_merge(self::$shared, $data);
        ob_start();
        try {
            $exported = (static function (string $__file, array $__vars): array {
                extract($__vars, EXTR_SKIP);
                require $__file;
                return isset($title) ? ['title' => $title] : [];
            })($file, $vars);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }
}
