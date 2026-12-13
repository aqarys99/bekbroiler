<?php
declare(strict_types=1);

namespace App\Site;

use App\Core\DiskUsage;
use App\Core\ImageProcessor;
use App\Models\Media;

/**
 * Фавикон сайта: квадратные PNG 32/180/192 px из фото медиатеки (настройка favicon_media_id;
 * не задан — берётся логотип). Файлы лежат в uploads/favicon и пересоздаются при смене фото.
 */
final class Favicon
{
    public const SIZES = [32, 180, 192];

    /** id фото-источника: фавикон из настроек, иначе логотип; 0 — нет. */
    public static function sourceId(): int
    {
        $id = (int)setting('favicon_media_id', 0);
        return $id > 0 ? $id : (int)setting('logo_media_id', 0);
    }

    private static function dir(): string
    {
        return DiskUsage::uploadsDir() . '/favicon';
    }

    private static function file(int $mediaId, int $size): string
    {
        return self::dir() . '/fav-' . $mediaId . '-' . $size . '.png';
    }

    /** Создать PNG всех размеров из фото; false — не вышло (нет GD, нет файла). */
    public static function generate(int $mediaId): bool
    {
        $row = $mediaId > 0 ? Media::find($mediaId) : null;
        if ($row === null || ($row['type'] ?? '') !== 'image' || !ImageProcessor::available()) {
            return false;
        }
        $variants = media_variants($row);
        $root = DiskUsage::uploadsDir();
        $im = null;
        foreach (['large', 'medium', 'thumb'] as $size) {
            foreach (['webp' => 'imagecreatefromwebp', 'jpg' => 'imagecreatefromjpeg'] as $fmt => $fn) {
                $rel = $variants[$size][$fmt] ?? null;
                if (!is_string($rel) || $rel === '' || str_contains($rel, '..') || !is_file($root . '/' . $rel) || !function_exists($fn)) {
                    continue;
                }
                $im = @$fn($root . '/' . $rel);
                if ($im instanceof \GdImage) {
                    break 2;
                }
            }
        }
        if (!$im instanceof \GdImage) {
            return false;
        }
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return false;
        }
        $w = imagesx($im);
        $h = imagesy($im);
        $side = min($w, $h);
        $sx = intdiv($w - $side, 2);
        $sy = intdiv($h - $side, 2);
        foreach (self::SIZES as $px) {
            $out = imagecreatetruecolor($px, $px);
            imagealphablending($out, false);
            imagesavealpha($out, true);
            imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
            imagecopyresampled($out, $im, 0, 0, $sx, $sy, $px, $px, $side, $side);
            $tmp = self::file($mediaId, $px) . '.tmp';
            if (!imagepng($out, $tmp, 9) || !@rename($tmp, self::file($mediaId, $px))) {
                @unlink($tmp);
                return false;
            }
        }
        return true;
    }

    /** Удалить файлы фавиконов, кроме относящихся к $keepId. */
    public static function purge(int $keepId = 0): void
    {
        foreach (glob(self::dir() . '/fav-*.png') ?: [] as $f) {
            if ($keepId <= 0 || !str_starts_with(basename($f), 'fav-' . $keepId . '-')) {
                @unlink($f);
            }
        }
    }

    /** Адреса PNG [размер => url]; создаёт файлы, если их ещё нет. @return array<int,string> */
    public static function urls(): array
    {
        $id = self::sourceId();
        if ($id <= 0) {
            return [];
        }
        if (!is_file(self::file($id, 32)) || !is_file(self::file($id, 180)) || !is_file(self::file($id, 192))) {
            try {
                if (!self::generate($id)) {
                    return [];
                }
            } catch (\Throwable) {
                return [];
            }
        }
        $out = [];
        foreach (self::SIZES as $px) {
            $out[$px] = url('/uploads/favicon/fav-' . $id . '-' . $px . '.png', ['v' => (int)@filemtime(self::file($id, $px))]);
        }
        return $out;
    }

    /** Теги <link> для <head>. Нет картинки — пустой значок (без запроса /favicon.ico). */
    public static function html(): string
    {
        $u = self::urls();
        if ($u === []) {
            return '<link rel="icon" href="data:,">' . "\n";
        }
        $a = static fn(string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<link rel="icon" type="image/png" sizes="32x32" href="' . $a($u[32]) . '">' . "\n"
            . '<link rel="icon" type="image/png" sizes="192x192" href="' . $a($u[192]) . '">' . "\n"
            . '<link rel="apple-touch-icon" sizes="180x180" href="' . $a($u[180]) . '">' . "\n";
    }
}
