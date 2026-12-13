<?php
declare(strict_types=1);

namespace App\Admin;

use App\Core\Str;
use RuntimeException;

/**
 * Загрузка файлов из админки.
 * Картинки автоматически конвертируются в WebP нескольких ширин
 * (меньшие исходники не растягиваются). Оригинал сохраняется рядом: {base}.jpg / .png / …
 * В базу пишется «база» пути без суффикса — её понимает helper picture().
 */
final class Uploads
{
    public const WIDTHS = \IMAGE_WIDTHS;
    private const MAX_IMAGE_MB = 20;
    private const QUALITY = 82;

    private const IMAGE_TYPES = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG  => 'png',
        IMAGETYPE_WEBP => 'webp',
        IMAGETYPE_GIF  => 'gif',
    ];

    /** Разрешённые не-картинки: расширение → допустимые MIME (проверяются по содержимому файла). */
    private const FILE_TYPES = [
        'pdf'  => ['application/pdf'],
        'mp4'  => ['video/mp4'],
        'webm' => ['video/webm', 'audio/webm'],
        'doc'  => ['application/msword'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    /** Был ли в форме выбран файл с таким именем поля. */
    public static function has(string $field, ?int $index = null): bool
    {
        $err = $index === null ? ($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) : ($_FILES[$field]['error'][$index] ?? UPLOAD_ERR_NO_FILE);
        return $err !== UPLOAD_ERR_NO_FILE;
    }

    /** Файл из $_FILES в плоском виде (для обычного поля и для поля-массива gallery[]). */
    public static function take(string $field, ?int $index = null): array
    {
        $f = $_FILES[$field] ?? [];
        if ($index === null) {
            return $f;
        }
        return [
            'name'     => $f['name'][$index] ?? '',
            'tmp_name' => $f['tmp_name'][$index] ?? '',
            'error'    => $f['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $f['size'][$index] ?? 0,
        ];
    }

    public static function count(string $field): int
    {
        return is_array($_FILES[$field]['name'] ?? null) ? count($_FILES[$field]['name']) : 0;
    }

    /**
     * Картинка → WebP 640/768/1080/1280/1920 + оригинал. Возвращает базу пути: /uploads/tenants/acoola-3f9a1c
     */
    public static function image(array $file, string $dir): string
    {
        self::checkError($file);
        if ($file['size'] > self::MAX_IMAGE_MB * 1024 * 1024) {
            throw new RuntimeException('Картинка больше ' . self::MAX_IMAGE_MB . ' МБ.');
        }
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset(self::IMAGE_TYPES[$info[2]])) {
            throw new RuntimeException('Это не картинка JPG, PNG, WebP или GIF: «' . $file['name'] . '».');
        }
        [$w, $h] = $info;
        if ($w * $h > 60_000_000) {
            throw new RuntimeException('Слишком большое разрешение картинки (больше 60 Мп).');
        }

        $src = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file['tmp_name']),
            IMAGETYPE_PNG  => @imagecreatefrompng($file['tmp_name']),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file['tmp_name']),
            IMAGETYPE_GIF  => @imagecreatefromgif($file['tmp_name']),
        };
        if (!$src) {
            throw new RuntimeException('Не удалось прочитать картинку «' . $file['name'] . '».');
        }
        if ($info[2] === IMAGETYPE_JPEG) {
            $src = self::fixOrientation($src, $file['tmp_name']);
            $w = imagesx($src);
            $h = imagesy($src);
        }
        if (!imageistruecolor($src)) {
            imagepalettetotruecolor($src);
        }

        [$abs, $base] = self::target($dir, $file['name']);
        foreach (self::WIDTHS as $target) {
            $tw = min($target, $w);
            $th = (int) round($h * $tw / $w);
            $img = imagecreatetruecolor($tw, $th);
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagefill($img, 0, 0, imagecolorallocatealpha($img, 0, 0, 0, 127));
            imagecopyresampled($img, $src, 0, 0, 0, 0, $tw, $th, $w, $h);
            imagewebp($img, $abs . '-' . $target . '.webp', self::QUALITY);
            imagedestroy($img);
        }
        imagedestroy($src);

        // Оригинал — как есть, с расширением по фактическому типу файла (не по имени)
        if (!move_uploaded_file($file['tmp_name'], $abs . '.' . self::IMAGE_TYPES[$info[2]])) {
            copy($file['tmp_name'], $abs . '.' . self::IMAGE_TYPES[$info[2]]);
        }
        return $base;
    }

    /**
     * Логотип: оригинал сохраняется, рядом — WebP без фона и пустых полей (см. Logo).
     * Возвращает путь к WebP: /uploads/logos/acoola-3f9a1c.webp
     */
    public static function logo(array $file): string
    {
        self::checkError($file);
        $info = @getimagesize($file['tmp_name']);
        if (!$info || !isset(self::IMAGE_TYPES[$info[2]])) {
            throw new RuntimeException('Логотип — картинка JPG, PNG, WebP или GIF: «' . $file['name'] . '».');
        }
        [$abs, $base] = self::target('logos', $file['name']);
        $original = $abs . '.' . self::IMAGE_TYPES[$info[2]];
        if (!move_uploaded_file($file['tmp_name'], $original)) {
            copy($file['tmp_name'], $original);
        }
        Logo::process($original, $abs . '.webp');
        return $base . '.webp';
    }

    /** Документ или видео без обработки. Возвращает публичный путь к файлу. */
    public static function file(array $file, string $dir, array $allowed): string
    {
        self::checkError($file);
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowed, true) || !isset(self::FILE_TYPES[$ext])) {
            throw new RuntimeException('Можно загрузить только ' . implode(', ', $allowed) . '.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($mime, self::FILE_TYPES[$ext], true)) {
            throw new RuntimeException('Содержимое файла «' . $file['name'] . '» не похоже на ' . strtoupper($ext) . '.');
        }
        [$abs, $base] = self::target($dir, $file['name']);
        if (!move_uploaded_file($file['tmp_name'], $abs . '.' . $ext)) {
            throw new RuntimeException('Не удалось сохранить файл.');
        }
        return $base . '.' . $ext;
    }

    /** Удалить все файлы картинки (варианты WebP и оригинал) — когда её убрали из галереи. */
    public static function deleteImage(string $base): void
    {
        if (!str_starts_with($base, '/uploads/') || str_contains($base, '..')) {
            return; // демо-картинки из /assets и чужие пути не трогаем
        }
        $variants = array_map(static fn(int $w) => '-' . $w . '.webp', self::WIDTHS);
        foreach (array_merge($variants, ['.jpg', '.png', '.webp', '.gif']) as $suffix) {
            if (is_file(PUB . $base . $suffix)) {
                @unlink(PUB . $base . $suffix);
            }
        }
    }

    /** Путь к варианту для превью в админке и для <img> (логотипы). */
    public static function preview(string $base, int $width = 640): string
    {
        if ($base === '' || preg_match('/\.(webp|jpe?g|png|gif|svg)$/i', $base)) {
            return $base;
        }
        return $base . '-' . $width . '.webp';
    }

    private static function checkError(array $file): void
    {
        $err = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'] ?? '') || $err === UPLOAD_ERR_OK && PHP_SAPI === 'cli') {
            return;
        }
        throw new RuntimeException(match ($err) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Файл больше, чем разрешено на сервере (upload_max_filesize).',
            UPLOAD_ERR_PARTIAL => 'Файл загрузился не полностью, попробуйте ещё раз.',
            UPLOAD_ERR_NO_FILE => 'Файл не выбран.',
            default => 'Ошибка загрузки файла (код ' . $err . ').',
        });
    }

    /** Уникальное имя в /uploads/{dir}/: транслит исходного имени + случайный хвост. */
    private static function target(string $dir, string $original): array
    {
        $dir = trim(preg_replace('/[^a-z0-9-]+/', '', $dir) ?: 'misc', '-');
        $absDir = PUB . '/uploads/' . $dir;
        if (!is_dir($absDir) && !mkdir($absDir, 0775, true) && !is_dir($absDir)) {
            throw new RuntimeException('Нет прав на запись в public/uploads/' . $dir);
        }
        $name = substr(Str::slug(pathinfo($original, PATHINFO_FILENAME)) ?: 'file', 0, 60);
        $name = rtrim($name, '-') . '-' . bin2hex(random_bytes(3));
        return [$absDir . '/' . $name, '/uploads/' . $dir . '/' . $name];
    }

    /** Поворот фото с телефона по EXIF, чтобы оно не легло на бок. */
    private static function fixOrientation(\GdImage $img, string $path): \GdImage
    {
        if (!function_exists('exif_read_data')) {
            return $img;
        }
        $o = (int) (@exif_read_data($path)['Orientation'] ?? 1);
        $rotated = match ($o) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => null,
        };
        return $rotated ?: $img;
    }
}
