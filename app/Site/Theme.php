<?php
declare(strict_types=1);

namespace App\Site;

/**
 * Темы сайта: themes/<имя>/{theme.json, layout.php, *.php, assets/, lang/}.
 * Тема может наследовать другую ("extends" в theme.json): шаблоны, строки и CSS берутся по цепочке.
 */
final class Theme
{
    public const DEFAULT = 'solnyshko';
    /** значение настройки «theme» -> папка */
    public const MAP = ['sun' => 'solnyshko'];
    private const ASSET_EXT = [
        'css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'woff2' => 'font/woff2', 'ico' => 'image/x-icon',
    ];

    private static ?string $root = null;

    public static function setRoot(?string $root): void
    {
        self::$root = $root === null ? null : rtrim($root, '/');
    }

    public static function root(): string
    {
        return self::$root ?? ROOT . '/themes';
    }

    private static function valid(string $name): bool
    {
        return preg_match('/^[a-z0-9_-]{1,40}$/', $name) === 1 && is_file(self::root() . '/' . $name . '/theme.json');
    }

    /** Папка активной темы (по настройке; нет такой — тема по умолчанию). */
    public static function name(): string
    {
        $s = (string)setting('theme', 'sun');
        $name = self::MAP[$s] ?? $s;
        return self::valid($name) ? $name : self::DEFAULT;
    }

    /** @return array<string,mixed> */
    public static function meta(string $name): array
    {
        $d = json_decode((string)@file_get_contents(self::root() . '/' . $name . '/theme.json'), true);
        return is_array($d) ? $d : [];
    }

    /** Тема и её предки: [тема, родитель, ...]. @return string[] */
    public static function chain(?string $name = null): array
    {
        $name ??= self::name();
        $chain = [];
        while ($name !== null && self::valid($name) && !in_array($name, $chain, true) && count($chain) < 5) {
            $chain[] = $name;
            $p = self::meta($name)['extends'] ?? null;
            $name = is_string($p) ? $p : null;
        }
        return $chain ?: [self::DEFAULT];
    }

    public static function find(string $tpl): ?string
    {
        if (!preg_match('/^[a-z0-9_\/-]+$/', $tpl) || str_contains($tpl, '..')) {
            return null;
        }
        foreach (self::chain() as $t) {
            $f = self::root() . '/' . $t . '/' . $tpl . '.php';
            if (is_file($f)) {
                return $f;
            }
        }
        return null;
    }

    /** Шаблон страницы внутри layout. */
    public static function render(string $tpl, array $data = []): string
    {
        $content = self::capture($tpl, $data);
        return self::capture('layout', $data + ['content' => $content]);
    }

    private static function capture(string $tpl, array $data): string
    {
        $file = self::find($tpl);
        if ($file === null) {
            throw new \RuntimeException('Шаблон темы не найден: ' . $tpl);
        }
        return (static function (string $__file, array $__data): string {
            extract($__data, EXTR_SKIP);
            ob_start();
            try {
                require $__file;
            } catch (\Throwable $e) {
                ob_end_clean();
                throw $e;
            }
            return (string)ob_get_clean();
        })($file, $data);
    }

    /** @var array<string,array<string,string>> */
    private static array $strings = [];

    /** Сброс кэша строк (после сохранения в «Переводах», в тестах). */
    public static function resetStringCache(): void
    {
        self::$strings = [];
    }

    /** Строки темы для языка: файлы по цепочке (потомок перекрывает предка), поверх — правки из БД. */
    private static function stringsFor(string $lang): array
    {
        $theme = self::name();
        $k = self::root() . '|' . $theme . ':' . $lang;
        if (!isset(self::$strings[$k])) {
            $all = \App\Models\ThemeString::fileStrings($lang, $theme);
            self::$strings[$k] = \App\Models\ThemeString::overrides($theme, $lang) + $all;
        }
        return self::$strings[$k];
    }

    /** Строка интерфейса темы (правка из БД, иначе themes/<тема>/lang/<язык>.php по цепочке), нет — русская, нет — ключ. */
    public static function string(string $key, array $replace = []): string
    {
        foreach ([Ctx::$lang, 'ru'] as $lang) {
            $strings = self::stringsFor($lang);
            if (isset($strings[$key])) {
                $pairs = [];
                foreach ($replace as $n => $v) {
                    $pairs[':' . $n] = (string)$v;
                }
                return $pairs ? strtr((string)$strings[$key], $pairs) : (string)$strings[$key];
            }
        }
        return $key;
    }

    /** Файл ресурса темы по цепочке: [тема-владелец, путь] или null. */
    public static function assetPath(string $theme, string $file): ?array
    {
        if (!self::valid($theme) || $file === '' || str_contains($file, '..') || str_contains($file, "\0")
            || !preg_match('/^[A-Za-z0-9_.\/-]+$/', $file)) {
            return null;
        }
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (!isset(self::ASSET_EXT[$ext])) {
            return null;
        }
        $dir = realpath(self::root() . '/' . $theme . '/assets');
        $path = $dir !== false ? realpath($dir . '/' . $file) : false;
        if ($dir === false || $path === false || !is_file($path) || !str_starts_with($path, $dir . DIRECTORY_SEPARATOR)) {
            return null;
        }
        return [$path, self::ASSET_EXT[$ext]];
    }

    /** Адрес ресурса (ищется по цепочке тем) с версией по времени файла. */
    public static function assetUrl(string $file): string
    {
        foreach (self::chain() as $t) {
            $a = self::assetPath($t, $file);
            if ($a !== null) {
                return url('/theme/' . $t . '/' . $file, ['v' => filemtime($a[0])]);
            }
        }
        return '';
    }

    /** CSS всех тем цепочки: сначала предки, затем сама тема (она переопределяет). @return string[] */
    public static function cssUrls(): array
    {
        $out = [];
        foreach (array_reverse(self::chain()) as $t) {
            $a = self::assetPath($t, 'style.css');
            if ($a !== null) {
                $out[] = url('/theme/' . $t . '/style.css', ['v' => filemtime($a[0])]);
            }
        }
        return $out;
    }

    /** Шрифты, которые можно выбрать в настройках (файлы лежат на сервере). */
    public const FONTS = [
        'nunito' => '"Nunito", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
        'montserrat' => '"Montserrat", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif',
    ];

    /** Возможности настройки темы из theme.json ("options"): secondary, fonts. @return array<string,mixed> */
    public static function options(?string $name = null): array
    {
        $o = self::meta($name ?? self::name())['options'] ?? [];
        return is_array($o) ? $o : [];
    }

    /** @return string[] шрифты, поддерживаемые активной темой (пусто — тема шрифт не меняет) */
    public static function fonts(?string $name = null): array
    {
        $f = self::options($name)['fonts'] ?? [];
        return is_array($f) ? array_values(array_intersect(array_keys(self::FONTS), array_map('strval', $f))) : [];
    }

    /** Выбранный шрифт темы ('' — тема без выбора шрифта). */
    public static function font(): string
    {
        $list = self::fonts();
        if (!$list) {
            return '';
        }
        $v = (string)setting('theme_font', '');
        $def = (string)(self::options()['font_default'] ?? $list[0]);
        return in_array($v, $list, true) ? $v : (in_array($def, $list, true) ? $def : $list[0]);
    }

    /** Подключаемый CSS шрифта (общий для сайта и админки) или ''. */
    public static function fontCssUrl(): string
    {
        return self::font() === 'montserrat' ? asset('fonts/montserrat.css') : '';
    }

    /** Относительная яркость #RRGGBB (WCAG). */
    public static function luminance(string $hex): float
    {
        $lin = static function (int $c): float {
            $c /= 255;
            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };
        return 0.2126 * $lin((int)hexdec(substr($hex, 1, 2))) + 0.7152 * $lin((int)hexdec(substr($hex, 3, 2))) + 0.0722 * $lin((int)hexdec(substr($hex, 5, 2)));
    }

    /** Контраст двух цветов #RRGGBB (1..21). */
    public static function contrast(string $a, string $b): float
    {
        [$x, $y] = [self::luminance($a), self::luminance($b)];
        return (max($x, $y) + 0.05) / (min($x, $y) + 0.05);
    }

    /** Смешивание цвета с белым: $k — доля цвета (0..1). */
    private static function tint(string $hex, float $k): string
    {
        $o = '#';
        foreach ([1, 3, 5] as $i) {
            $o .= str_pad(dechex((int)round(hexdec(substr($hex, $i, 2)) * $k + 255 * (1 - $k))), 2, '0', STR_PAD_LEFT);
        }
        return strtoupper($o);
    }

    private static function shade(string $hex, float $k): string
    {
        $o = '#';
        foreach ([1, 3, 5] as $i) {
            $o .= str_pad(dechex((int)round(hexdec(substr($hex, $i, 2)) * $k)), 2, '0', STR_PAD_LEFT);
        }
        return strtoupper($o);
    }

    /** Основной цвет сайта: настройка, иначе цвет темы; '' если нет. */
    public static function primaryColor(): string
    {
        $color = (string)setting('color', '');
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $color)) {
            $color = (string)(self::meta(self::name())['colors']['primary'] ?? '');
        }
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $color) ? strtoupper($color) : '';
    }

    /** Дополнительный цвет (если тема его поддерживает): настройка, иначе цвет темы; '' если нет. */
    public static function secondaryColor(): string
    {
        $opt = self::options()['secondary'] ?? null;
        if (!is_array($opt)) {
            return '';
        }
        $c = (string)setting('color2', '');
        if (!preg_match('/^#[0-9A-Fa-f]{6}$/', $c)) {
            $c = (string)($opt['default'] ?? '');
        }
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $c) ? strtoupper($c) : '';
    }

    /**
     * Переменные CSS из настроек: основной и дополнительный цвет, шрифт. Все значения проверены
     * (#RRGGBB, шрифт из белого списка), поэтому безопасны для вставки в <style>.
     */
    public static function cssVars(): string
    {
        $color = self::primaryColor();
        $vars = [];
        if ($color !== '') {
            $lum = self::luminance($color);
            // текст кнопки: тот из двух цветов, у которого выше контраст с основным (белый или тёмно-синий #1c1f2e)
            $on = (1.05 / ($lum + 0.05)) >= (($lum + 0.05) / 0.064) ? '#ffffff' : '#1c1f2e';
            $vars = ['--primary' => $color, '--on-primary' => $on];
            $extra = self::options()['primary_vars'] ?? [];
            if (is_array($extra) && $extra) {
                $vars['--primary-dark'] = self::shade($color, 0.84);
                $vars['--soft-a'] = self::tint($color, 0.15);
                foreach ($extra as $v) {
                    if (is_string($v) && preg_match('/^--[a-z0-9-]{1,30}$/', $v)) {
                        $vars[$v] = $color;
                    }
                }
            }
        }
        $second = self::secondaryColor();
        if ($second !== '') {
            foreach ((array)(self::options()['secondary']['vars'] ?? []) as $v) {
                if (is_string($v) && preg_match('/^--[a-z0-9-]{1,30}$/', $v)) {
                    $vars[$v] = $second;
                }
            }
            $vars['--teal-dark'] = self::shade($second, 0.75);
            $vars['--soft-b'] = self::tint($second, 0.15);
        }
        if (($font = self::font()) !== '') {
            $vars['--font'] = self::FONTS[$font];
        }
        if (!$vars) {
            return '';
        }
        $css = ':root{';
        foreach ($vars as $k => $v) {
            $css .= $k . ':' . $v . ';';
        }
        return $css . '}';
    }

    /** Список установленных тем (для проверки и тестов). @return string[] */
    public static function installed(): array
    {
        $out = [];
        foreach (glob(self::root() . '/*/theme.json') ?: [] as $f) {
            $out[] = basename(dirname($f));
        }
        return $out;
    }
}
