<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\SiteCache;
use App\Site\Theme;

/** Строки интерфейса активной темы: значения из файлов themes/<тема>/lang/<язык>.php и правки из БД (theme_strings). */
final class ThemeString
{
    /** Языки сайта; третий язык добавляется сюда и файлом lang/<код>.php в теме. */
    public const LANGS = ['kk', 'ru'];
    public const MAX_LEN = 2000;

    /** @return array<string,string> значения из файлов темы (по цепочке extends) */
    public static function fileStrings(string $lang, ?string $theme = null): array
    {
        $out = [];
        foreach (array_reverse(Theme::chain($theme)) as $t) {
            $f = Theme::root() . '/' . $t . '/lang/' . $lang . '.php';
            if (is_file($f)) {
                foreach ((array)require $f as $k => $v) {
                    $out[(string)$k] = (string)$v;
                }
            }
        }
        return $out;
    }

    /** @return array<string,string> правки из БД для языка */
    public static function overrides(string $theme, string $lang): array
    {
        $out = [];
        try {
            foreach (Database::fetchAll('SELECT key, value FROM theme_strings WHERE theme = ? AND lang = ?', [$theme, $lang]) as $r) {
                $out[(string)$r['key']] = (string)$r['value'];
            }
        } catch (\Throwable) {
            // таблицы ещё нет (до миграции)
        }
        return $out;
    }

    /**
     * Таблица строк: ключ => [lang => ['file' => из файла, 'value' => итог, 'custom' => правка в БД?]].
     * @return array<string,array<string,array{file:string,value:string,custom:bool}>>
     */
    public static function rows(?string $theme = null, string $q = ''): array
    {
        $theme ??= Theme::name();
        $files = [];
        $over = [];
        $keys = [];
        foreach (self::LANGS as $l) {
            $files[$l] = self::fileStrings($l, $theme);
            $over[$l] = self::overrides($theme, $l);
            $keys += array_fill_keys(array_keys($files[$l]), true);
        }
        $keys = array_keys($keys);
        sort($keys, SORT_NATURAL);
        $q = mb_strtolower(trim($q));
        $out = [];
        foreach ($keys as $k) {
            $row = [];
            foreach (self::LANGS as $l) {
                $file = $files[$l][$k] ?? '';
                $custom = array_key_exists($k, $over[$l]);
                $row[$l] = ['file' => $file, 'value' => $custom ? $over[$l][$k] : $file, 'custom' => $custom];
            }
            if ($q !== '') {
                $hay = mb_strtolower($k . ' ' . implode(' ', array_column($row, 'value')));
                if (!str_contains($hay, $q)) {
                    continue;
                }
            }
            $out[$k] = $row;
        }
        return $out;
    }

    /**
     * Сохраняет значения строки. Пустое значение = вернуть значение из файла.
     * @param array<string,string> $values lang => текст
     * @return string[] коды ошибок (ключи t())
     */
    public static function save(string $key, array $values, ?string $theme = null): array
    {
        $theme ??= Theme::name();
        $errors = [];
        $known = false;
        foreach (self::LANGS as $l) {
            $file = self::fileStrings($l, $theme);
            if (array_key_exists($key, $file)) {
                $known = true;
            }
        }
        if (!$known) {
            return ['translations.error.key'];
        }
        $clean = [];
        foreach (self::LANGS as $l) {
            if (!array_key_exists($l, $values)) {
                continue;
            }
            $v = str_replace("\r", '', trim((string)$values[$l]));
            if (mb_strlen($v) > self::MAX_LEN) {
                $errors[] = 'translations.error.length';
                continue;
            }
            $orig = self::fileStrings($l, $theme)[$key] ?? '';
            preg_match_all('/:[a-z_]+/', $orig, $m);
            foreach (array_unique($m[0]) as $ph) {
                if ($v !== '' && !str_contains($v, $ph)) {
                    $errors[] = 'translations.error.placeholder';
                    continue 2;
                }
            }
            $clean[$l] = $v;
        }
        if ($errors) {
            return array_values(array_unique($errors));
        }
        Database::transaction(static function () use ($theme, $key, $clean): void {
            foreach ($clean as $l => $v) {
                if ($v === '') {
                    Database::query('DELETE FROM theme_strings WHERE theme = ? AND lang = ? AND key = ?', [$theme, $l, $key]);
                } else {
                    Database::query(
                        "INSERT INTO theme_strings (theme, lang, key, value, updated_at) VALUES (?, ?, ?, ?, strftime('%Y-%m-%d %H:%M:%S','now'))
                         ON CONFLICT(theme, lang, key) DO UPDATE SET value = excluded.value, updated_at = excluded.updated_at",
                        [$theme, $l, $key, $v]
                    );
                }
            }
        });
        Theme::resetStringCache();
        SiteCache::flush();
        return [];
    }

    /** «Сбросить»: убрать правки строки на всех языках. */
    public static function reset(string $key, ?string $theme = null): void
    {
        $theme ??= Theme::name();
        Database::query('DELETE FROM theme_strings WHERE theme = ? AND key = ?', [$theme, $key]);
        Theme::resetStringCache();
        SiteCache::flush();
    }
}
