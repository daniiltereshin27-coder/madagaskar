<?php
declare(strict_types=1);

namespace App\Admin;

use GdImage;
use RuntimeException;

/**
 * Логотип арендатора без фона: однотонная подложка (белый «квадрат», цветная плашка) становится прозрачной,
 * пустые поля обрезаются, результат — WebP с прозрачностью до 800×400.
 *
 * Фон убирается методом «цвет в прозрачность»: чем ближе пиксель к цвету фона, тем он прозрачнее,
 * поэтому сглаженные края букв остаются гладкими. Если после этого логотип оказался светлым
 * (белые буквы на цветной плашке), он перекрашивается в цвет плашки — иначе на белой карточке его не видно.
 *
 * Опции (для «трудных» логотипов, см. scripts/import/logos.php):
 *   remove  — список цветов фона ['#ffffff', '#c8187d'] вместо автоопределения по краям
 *   tint    — перекрасить светлые части в этот цвет ('#5b3a6e'); 'auto' — в цвет плашки
 *   circle  — оставить только круг: доля от меньшей стороны (0.46), центр — центр картинки
 *   dark    — оставить только тёмное (текст на светлой плашке с рамкой): порог светлоты 0…1
 *   keep    — ничего не убирать (логотип уже на прозрачном фоне и сам по себе цельный)
 */
final class Logo
{
    private const MAX_W = 800;
    private const MAX_H = 400;
    private const WORK = 1200;   // обрабатываем в этом размере: быстрее и достаточно для 2x-экранов

    /** @return string краткое описание того, что сделано */
    public static function process(string $src, string $dst, array $opt = []): string
    {
        $img = @imagecreatefromstring((string) file_get_contents($src));
        if (!$img) {
            throw new RuntimeException('не читается картинка ' . basename($src));
        }
        $img = self::truecolor($img);
        $img = self::fit($img, self::WORK, self::WORK);
        if (!empty($opt['precrop'])) {
            $img = self::crop($img, (int) $opt['precrop']);  // край картинки другого цвета (шов JPEG)
        }
        $notes = [];
        if (isset($opt['plate'])) {
            // Логотип — плашка на белом поле: оставляем только плашку, дальше убираем её цвет
            $img = self::cropToColor($img, self::hex($opt['plate']));
            $opt['remove'] = [$opt['plate']];
            $notes[] = 'плашка';
        }

        if (isset($opt['circle'])) {
            self::circle($img, (float) $opt['circle']);
            $notes[] = 'круг';
        }

        $plate = null;
        if (empty($opt['keep']) && !isset($opt['dark'])) {
            $colors = isset($opt['remove']) ? array_map([self::class, 'hex'], (array) $opt['remove']) : array_filter([self::borderColor($img)]);
            foreach ($colors as $c) {
                self::colorToAlpha($img, $c);
                $plate = $c;
                $notes[] = 'фон ' . self::toHex($c);
            }
        }
        if (isset($opt['dark'])) {
            self::keepDark($img, (float) $opt['dark']);
            $notes[] = 'только тёмное';
        }

        $tint = $opt['tint'] ?? null;
        if ($tint === null && $plate !== null && !self::isLight($plate) && self::contentLuminance($img) > 0.8) {
            $tint = 'auto';  // белые буквы на цветной плашке
        }
        if ($tint !== null) {
            $color = $tint === 'auto' ? self::darkEnough($plate ?? [60, 60, 60]) : self::hex($tint);
            self::tintLight($img, $color, $tint !== 'auto');
            $notes[] = 'цвет ' . self::toHex($color);
        }

        $img = self::trim($img);
        if (!empty($opt['inset'])) {
            $img = self::trim(self::crop($img, (int) $opt['inset']));  // срезать рамку плашки
            $notes[] = 'без рамки';
        }
        $img = self::fit($img, self::MAX_W, self::MAX_H);
        imagesavealpha($img, true);
        if (!imagewebp($img, $dst, 90)) {
            throw new RuntimeException('не удалось записать ' . $dst);
        }
        $out = imagesx($img) . '×' . imagesy($img);
        imagedestroy($img);
        return $out . ($notes ? ' (' . implode(', ', $notes) . ')' : ' (фон уже прозрачный)');
    }

    // ------------------------------------------------------------------ шаги обработки

    private static function truecolor(GdImage $img): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagealphablending($out, true);
        imagecopy($out, $img, 0, 0, 0, 0, $w, $h);
        imagealphablending($out, false);
        imagedestroy($img);
        return $out;
    }

    private static function fit(GdImage $img, int $maxW, int $maxH): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $k = min(1, $maxW / $w, $maxH / $h);
        if ($k >= 1) {
            return $img;
        }
        $nw = max(1, (int) round($w * $k));
        $nh = max(1, (int) round($h * $k));
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        return $out;
    }

    /** Цвет фона по краям картинки или null, если края прозрачные/пёстрые. */
    private static function borderColor(GdImage $img): ?array
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $px = [];
        $step = max(1, (int) (($w + $h) / 400));
        for ($x = 0; $x < $w; $x += $step) {
            foreach ([0, 1, $h - 2, $h - 1] as $y) {
                $px[] = imagecolorat($img, $x, max(0, $y));
            }
        }
        for ($y = 0; $y < $h; $y += $step) {
            foreach ([0, 1, $w - 2, $w - 1] as $x) {
                $px[] = imagecolorat($img, max(0, $x), $y);
            }
        }
        $opaque = array_values(array_filter($px, static fn ($c) => (($c >> 24) & 0x7F) < 20));
        if (count($opaque) < count($px) * 0.5) {
            return null; // края прозрачные — фона нет
        }
        // Самый частый цвет (с огрублением) и доля похожих на него
        $buckets = [];
        foreach ($opaque as $c) {
            $key = ((($c >> 16) & 0xFF) >> 4) . '-' . ((($c >> 8) & 0xFF) >> 4) . '-' . (($c & 0xFF) >> 4);
            $buckets[$key][] = $c;
        }
        uasort($buckets, static fn ($a, $b) => count($b) <=> count($a));
        $top = reset($buckets);
        $rgb = [0, 0, 0];
        foreach ($top as $c) {
            $rgb[0] += ($c >> 16) & 0xFF;
            $rgb[1] += ($c >> 8) & 0xFF;
            $rgb[2] += $c & 0xFF;
        }
        $rgb = array_map(static fn ($v) => (int) round($v / count($top)), $rgb);
        $similar = 0;
        foreach ($opaque as $c) {
            if (self::dist($rgb, [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF]) < 40) {
                $similar++;
            }
        }
        return $similar >= count($opaque) * 0.7 ? $rgb : null;
    }

    /** «Цвет в прозрачность» относительно фона $bg (как в графических редакторах). */
    private static function colorToAlpha(GdImage $img, array $bg): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $a0 = 1 - ((($c >> 24) & 0x7F) / 127);
                if ($a0 <= 0) {
                    continue;
                }
                $p = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
                $alpha = 0.0;
                for ($i = 0; $i < 3; $i++) {
                    if ($p[$i] > $bg[$i]) {
                        $alpha = max($alpha, ($p[$i] - $bg[$i]) / max(1, 255 - $bg[$i]));
                    } elseif ($p[$i] < $bg[$i]) {
                        $alpha = max($alpha, ($bg[$i] - $p[$i]) / max(1, $bg[$i]));
                    }
                }
                // Шум JPEG вокруг фона не должен давать «грязный» ореол
                $alpha = max(0.0, min(1.0, ($alpha - 0.07) / 0.93));
                if ($alpha <= 0) {
                    imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, 0, 0, 0, 127));
                    continue;
                }
                $n = [];
                for ($i = 0; $i < 3; $i++) {
                    $n[$i] = (int) max(0, min(255, round(($p[$i] - $bg[$i]) / $alpha + $bg[$i])));
                }
                $a = $alpha * $a0;
                imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, $n[0], $n[1], $n[2], (int) round(127 * (1 - $a))));
            }
        }
    }

    /** Оставить только тёмные пиксели (буквы), светлую плашку и её рамку — убрать. */
    private static function keepDark(GdImage $img, float $threshold): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $lo = max(0.0, $threshold - 0.25);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $a0 = 1 - ((($c >> 24) & 0x7F) / 127);
                $l = self::lum([($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF]);
                $a = $a0 * max(0.0, min(1.0, ($threshold - $l) / ($threshold - $lo)));
                imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, ($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF, (int) round(127 * (1 - $a))));
            }
        }
    }

    /**
     * Перекрасить в $color, прозрачность сохраняется.
     * $neutralOnly: только белые и серые части (надпись), цветные (эмблема) не трогаем; иначе — всё.
     */
    private static function tintLight(GdImage $img, array $color, bool $neutralOnly): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $c = imagecolorat($img, $x, $y);
                $alpha = ($c >> 24) & 0x7F;
                if ($alpha >= 127) {
                    continue;
                }
                $p = [($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF];
                $k = 1.0;
                if ($neutralOnly) {
                    // Насыщенность и светлота: серое/белое (sat < 0.12, светлота > 0.45) — целиком, рядом — плавно
                    $sat = (max($p) - min($p)) / 255;
                    $k = min(1.0, max(0.0, (0.2 - $sat) / 0.08)) * min(1.0, max(0.0, (self::lum($p) - 0.35) / 0.1));
                    if ($k <= 0) {
                        continue;
                    }
                }
                $n = [];
                for ($i = 0; $i < 3; $i++) {
                    $n[$i] = (int) round($p[$i] * (1 - $k) + $color[$i] * $k);
                }
                imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, $n[0], $n[1], $n[2], $alpha));
            }
        }
    }

    /** Обрезать по области, где есть цвет $c (плашка), с отступом 2 px внутрь — без сглаженного края. */
    private static function cropToColor(GdImage $img, array $c): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        [$x0, $y0, $x1, $y1] = [$w, $h, -1, -1];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $p = imagecolorat($img, $x, $y);
                if (self::dist($c, [($p >> 16) & 0xFF, ($p >> 8) & 0xFF, $p & 0xFF]) < 50) {
                    $x0 = min($x0, $x);
                    $x1 = max($x1, $x);
                    $y0 = min($y0, $y);
                    $y1 = max($y1, $y);
                }
            }
        }
        if ($x1 - $x0 < 10 || $y1 - $y0 < 10) {
            return $img;
        }
        $nw = $x1 - $x0 - 3;
        $nh = $y1 - $y0 - 3;
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopy($out, $img, 0, 0, $x0 + 2, $y0 + 2, $nw, $nh);
        imagedestroy($img);
        return $out;
    }

    /** Срезать $px пикселей с каждой стороны. */
    private static function crop(GdImage $img, int $px): GdImage
    {
        $w = imagesx($img) - 2 * $px;
        $h = imagesy($img) - 2 * $px;
        if ($w < 10 || $h < 10) {
            return $img;
        }
        $out = imagecreatetruecolor($w, $h);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopy($out, $img, 0, 0, $px, $px, $w, $h);
        imagedestroy($img);
        return $out;
    }

    /** Всё вне круга — прозрачное (эмблема на пёстром фоне). */
    private static function circle(GdImage $img, float $fraction): void
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $cx = $w / 2;
        $cy = $h / 2;
        $r = min($w, $h) * $fraction;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $d = sqrt(($x + 0.5 - $cx) ** 2 + ($y + 0.5 - $cy) ** 2) - $r;
                if ($d <= -1) {
                    continue;
                }
                $c = imagecolorat($img, $x, $y);
                $a = 1 - ((($c >> 24) & 0x7F) / 127);
                $a *= max(0.0, min(1.0, (1 - $d) / 2));  // сглаженный край
                imagesetpixel($img, $x, $y, imagecolorallocatealpha($img, ($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF, (int) round(127 * (1 - $a))));
            }
        }
    }

    /** Обрезать прозрачные поля (оставив 2% воздуха). */
    private static function trim(GdImage $img): GdImage
    {
        $w = imagesx($img);
        $h = imagesy($img);
        [$x0, $y0, $x1, $y1] = [$w, $h, -1, -1];
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) < 115) {
                    $x0 = min($x0, $x);
                    $x1 = max($x1, $x);
                    $y0 = min($y0, $y);
                    $y1 = max($y1, $y);
                }
            }
        }
        if ($x1 < 0) {
            throw new RuntimeException('после удаления фона ничего не осталось');
        }
        $pad = (int) round(max($x1 - $x0, $y1 - $y0) * 0.02);
        $x0 = max(0, $x0 - $pad);
        $y0 = max(0, $y0 - $pad);
        $x1 = min($w - 1, $x1 + $pad);
        $y1 = min($h - 1, $y1 + $pad);
        $nw = $x1 - $x0 + 1;
        $nh = $y1 - $y0 + 1;
        $out = imagecreatetruecolor($nw, $nh);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagecopy($out, $img, 0, 0, $x0, $y0, $nw, $nh);
        imagedestroy($img);
        return $out;
    }

    // ------------------------------------------------------------------ цвет

    /** Средняя светлота непрозрачной части логотипа. */
    private static function contentLuminance(GdImage $img): float
    {
        $w = imagesx($img);
        $h = imagesy($img);
        $sum = 0.0;
        $weight = 0.0;
        $step = max(1, (int) (min($w, $h) / 150));
        for ($y = 0; $y < $h; $y += $step) {
            for ($x = 0; $x < $w; $x += $step) {
                $c = imagecolorat($img, $x, $y);
                $a = 1 - ((($c >> 24) & 0x7F) / 127);
                if ($a > 0.5) {
                    $sum += self::lum([($c >> 16) & 0xFF, ($c >> 8) & 0xFF, $c & 0xFF]) * $a;
                    $weight += $a;
                }
            }
        }
        return $weight > 0 ? $sum / $weight : 0.0;
    }

    private static function lum(array $p): float
    {
        return (0.2126 * $p[0] + 0.7152 * $p[1] + 0.0722 * $p[2]) / 255;
    }

    private static function isLight(array $p): bool
    {
        return self::lum($p) > 0.85;
    }

    /** Цвет плашки, затемнённый до читаемого на белом (светлота не выше 0.45). */
    private static function darkEnough(array $p): array
    {
        $l = self::lum($p);
        if ($l <= 0.45) {
            return $p;
        }
        $k = 0.45 / $l;
        return array_map(static fn ($v) => (int) round($v * $k), $p);
    }

    private static function dist(array $a, array $b): float
    {
        return sqrt(($a[0] - $b[0]) ** 2 + ($a[1] - $b[1]) ** 2 + ($a[2] - $b[2]) ** 2);
    }

    private static function hex(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function toHex(array $p): string
    {
        return sprintf('#%02x%02x%02x', ...$p);
    }
}
