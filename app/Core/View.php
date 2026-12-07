<?php
declare(strict_types=1);

namespace App\Core;

/**
 * PHP-шаблоны из app/Views. Страница рендерится в $content и вставляется в layout.
 * Мета-данные страницы (title, description, canonical, og, хлебные крошки, schema) — в $meta.
 */
final class View
{
    private static array $shared = [];

    public static function share(string $key, mixed $value): void
    {
        self::$shared[$key] = $value;
    }

    public static function shared(string $key, mixed $default = null): mixed
    {
        return self::$shared[$key] ?? $default;
    }

    /** Рендер фрагмента: View::partial('partials/logo', ['variant' => 'light']) */
    public static function partial(string $name, array $data = []): string
    {
        $file = APP . '/Views/' . $name . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Шаблон не найден: $name");
        }
        extract(self::$shared + $data, EXTR_SKIP);
        ob_start();
        try {
            include $file;
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }
        return (string) ob_get_clean();
    }

    /** Полная страница: шаблон + layout. */
    public static function page(string $name, array $data = [], array $meta = [], string $layout = 'layouts/site'): string
    {
        $meta = Meta::fill($meta);
        $content = self::partial($name, $data + ['meta' => $meta]);
        return self::partial($layout, ['content' => $content, 'meta' => $meta] + $data);
    }
}
