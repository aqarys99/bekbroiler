<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HtmlSanitizer;

/** Главная страница из блоков: порядок и показ блоков, приветствие, «Коротко о садике», быстрые ссылки. */
final class HomePage
{
    /** Блоки: ключ => [страница настройки в админке (null — данные берутся из другого раздела), раздел-источник]. */
    public const BLOCKS = [
        'slider'      => ['config' => '/home/slides', 'source' => null],
        'links'       => ['config' => '/home/links', 'source' => null],
        'greeting'    => ['config' => '/home/greeting', 'source' => null],
        'about'       => ['config' => '/home/about', 'source' => null],
        'groups'      => ['config' => null, 'source' => '/groups'],
        'attestation' => ['config' => null, 'source' => '/attestation'],
        'staff'       => ['config' => null, 'source' => '/staff'],
        'news'        => ['config' => '/home/news', 'source' => null],
        'albums'      => ['config' => null, 'source' => '/gallery'],
        'contacts'    => ['config' => null, 'source' => '/settings'],
    ];
    public const ICONS = ['file', 'book', 'users', 'smile', 'news', 'camera', 'pin', 'phone', 'mail', 'award', 'shield', 'globe'];
    public const NUMBERS_MIN = 3;
    public const NUMBERS_MAX = 4;
    public const LINKS_MAX = 6;
    public const NEWS_MAX = 12;
    public const NEWS_DEFAULT = 3;
    public const BODY_MAX = 20000;

    // ------------------------------------------------------------------ блоки

    /** @return array<int,array{key:string,sort:int,is_enabled:int,data:array}> все блоки по порядку */
    public static function blocks(): array
    {
        $out = [];
        foreach (Database::fetchAll('SELECT block_key, sort, is_enabled, data FROM home_blocks ORDER BY sort, block_key') as $r) {
            if (!isset(self::BLOCKS[$r['block_key']])) {
                continue;
            }
            $data = json_decode((string)$r['data'], true);
            $out[] = ['key' => (string)$r['block_key'], 'sort' => (int)$r['sort'], 'is_enabled' => (int)$r['is_enabled'], 'data' => is_array($data) ? $data : []];
        }
        return $out;
    }

    public static function setEnabled(string $key, bool $on): bool
    {
        if (!isset(self::BLOCKS[$key])) {
            return false;
        }
        Database::query('UPDATE home_blocks SET is_enabled = ? WHERE block_key = ?', [$on ? 1 : 0, $key]);
        return true;
    }

    /** Сдвиг блока на одну позицию: -1 вверх, +1 вниз. */
    public static function move(string $key, int $dir): bool
    {
        return (bool)Database::immediate(static function () use ($key, $dir): bool {
            $keys = array_column(self::blocks(), 'key');
            $i = array_search($key, $keys, true);
            $j = $i === false ? false : $i + ($dir < 0 ? -1 : 1);
            if ($i === false || $j < 0 || $j >= count($keys)) {
                return false;
            }
            [$keys[$i], $keys[$j]] = [$keys[$j], $keys[$i]];
            self::writeOrder($keys);
            return true;
        });
    }

    /** Новый порядок (перетаскивание): список ключей; неизвестные отбрасываются, пропущенные уходят в конец. */
    public static function setOrder(array $keys): bool
    {
        $clean = [];
        foreach ($keys as $k) {
            if (is_string($k) && isset(self::BLOCKS[$k]) && !in_array($k, $clean, true)) {
                $clean[] = $k;
            }
        }
        if (count($clean) < 2) {
            return false;
        }
        Database::immediate(static function () use ($clean): void {
            foreach (array_column(self::blocks(), 'key') as $k) {
                if (!in_array($k, $clean, true)) {
                    $clean[] = $k;
                }
            }
            self::writeOrder($clean);
        });
        return true;
    }

    private static function writeOrder(array $keys): void
    {
        foreach (array_values($keys) as $pos => $k) {
            Database::query('UPDATE home_blocks SET sort = ? WHERE block_key = ?', [$pos + 1, $k]);
        }
    }

    public static function newsCount(): int
    {
        foreach (self::blocks() as $b) {
            if ($b['key'] === 'news') {
                $n = (int)($b['data']['count'] ?? self::NEWS_DEFAULT);
                return $n >= 1 && $n <= self::NEWS_MAX ? $n : self::NEWS_DEFAULT;
            }
        }
        return self::NEWS_DEFAULT;
    }

    /** @return array{count:int,errors:array<string,string>} */
    public static function prepareNews(array $in): array
    {
        $raw = trim(is_string($in['count'] ?? null) ? (string)$in['count'] : '');
        $err = [];
        if (!preg_match('/^\d{1,2}$/', $raw) || (int)$raw < 1 || (int)$raw > self::NEWS_MAX) {
            $err['count'] = t('home.news.error', ['max' => self::NEWS_MAX]);
        }
        return ['count' => (int)$raw, 'errors' => $err];
    }

    public static function saveNewsCount(int $n): void
    {
        Database::query("UPDATE home_blocks SET data = ? WHERE block_key = 'news'", [json_encode(['count' => $n])]);
    }

    // ------------------------------------------------------------------ приветствие

    public static function greeting(): array
    {
        return Database::fetch('SELECT * FROM home_greeting WHERE id = 1') ?? [
            'id' => 1, 'photo_media_id' => null, 'name' => '', 'name_kk' => '', 'role' => '', 'role_kk' => '', 'body' => '', 'body_kk' => '', 'more_url' => '',
        ];
    }

    /** @return array{data:array,errors:array<string,string>} */
    public static function prepareGreeting(array $in): array
    {
        $err = [];
        $s = static fn(string $k): string => trim(is_string($in[$k] ?? null) ? (string)$in[$k] : '');
        $d = ['name' => $s('name'), 'name_kk' => $s('name_kk'), 'role' => $s('role'), 'role_kk' => $s('role_kk'), 'more_url' => $s('more_url')];
        foreach (['name' => 'home.greeting.field.name', 'name_kk' => 'home.greeting.field.name_kk', 'role' => 'home.greeting.field.role', 'role_kk' => 'home.greeting.field.role_kk'] as $k => $lbl) {
            if (mb_strlen($d[$k]) > 150) {
                $err[$k] = t('sections.error.long', ['field' => t($lbl), 'max' => 150]);
            }
        }
        foreach (['body', 'body_kk'] as $k) {
            $raw = $s($k);
            if (strlen($raw) > self::BODY_MAX * 3) {
                $err[$k] = t('home.greeting.error.body_long');
                $d[$k] = '';
                continue;
            }
            $d[$k] = $raw === '' ? '' : HtmlSanitizer::clean($raw);
            if (strlen($d[$k]) > self::BODY_MAX) {
                $err[$k] = t('home.greeting.error.body_long');
            }
        }
        if (trim(strip_tags($d['body'])) === '' && !isset($err['body'])) {
            $err['body'] = t('home.greeting.error.body');
        }
        if ($d['more_url'] !== '' && !self::validUrl($d['more_url'])) {
            $err['more_url'] = t('home.error.url');
        }
        $d['photo_media_id'] = self::photoId($in['photo_media_id'] ?? null, 'photo_media_id', $err);
        return ['data' => $d, 'errors' => $err];
    }

    public static function saveGreeting(array $data): void
    {
        $set = implode(', ', array_map(static fn(string $c): string => $c . ' = ?', array_keys($data)));
        Database::query('UPDATE home_greeting SET ' . $set . ' WHERE id = 1', array_values($data));
    }

    // ------------------------------------------------------------------ «Коротко о садике»

    public static function about(): array
    {
        return Database::fetch('SELECT text, text_kk FROM home_about WHERE id = 1') ?? ['text' => '', 'text_kk' => ''];
    }

    /** @return array<int,array{id:int,value:string,label:string,label_kk:string}> */
    public static function numbers(): array
    {
        return Database::fetchAll('SELECT id, value, label, label_kk FROM home_numbers ORDER BY sort, id');
    }

    /**
     * @return array{text:string,text_kk:string,rows:array<int,array>,errors:array<string,string>,row_errors:array<int,string>}
     */
    public static function prepareAbout(array $in): array
    {
        $err = [];
        $rowErr = [];
        $s = static fn(string $k): string => trim(is_string($in[$k] ?? null) ? (string)$in[$k] : '');
        $text = $s('text');
        $textKk = $s('text_kk');
        foreach (['text' => $text, 'text_kk' => $textKk] as $k => $v) {
            if (mb_strlen($v) > 1500) {
                $err[$k] = t('sections.error.long', ['field' => t('home.about.field.' . $k), 'max' => 1500]);
            }
        }
        $rows = [];
        $vals = self::list($in, 'num_value');
        $labels = self::list($in, 'num_label');
        $labelsKk = self::list($in, 'num_label_kk');
        $n = max(count($vals), count($labels), count($labelsKk));
        for ($i = 0; $i < min($n, 20); $i++) {
            $row = ['value' => $vals[$i] ?? '', 'label' => $labels[$i] ?? '', 'label_kk' => $labelsKk[$i] ?? ''];
            if ($row['value'] === '' && $row['label'] === '' && $row['label_kk'] === '') {
                continue;
            }
            $pos = count($rows);
            if ($row['value'] === '' || $row['label'] === '') {
                $rowErr[$pos] = t('home.about.error.row');
            } elseif (mb_strlen($row['value']) > 12 || mb_strlen($row['label']) > 40 || mb_strlen($row['label_kk']) > 40) {
                $rowErr[$pos] = t('home.about.error.row_long');
            }
            $rows[] = $row;
        }
        if (count($rows) < self::NUMBERS_MIN || count($rows) > self::NUMBERS_MAX) {
            $err['numbers'] = t('home.about.error.count', ['min' => self::NUMBERS_MIN, 'max' => self::NUMBERS_MAX]);
        }
        if ($rowErr) {
            $err['numbers'] ??= t('home.about.error.rows');
        }
        return ['text' => $text, 'text_kk' => $textKk, 'rows' => $rows, 'errors' => $err, 'row_errors' => $rowErr];
    }

    public static function saveAbout(string $text, string $textKk, array $rows): void
    {
        Database::immediate(static function () use ($text, $textKk, $rows): void {
            Database::query('UPDATE home_about SET text = ?, text_kk = ? WHERE id = 1', [$text, $textKk]);
            Database::query('DELETE FROM home_numbers');
            foreach (array_values($rows) as $i => $r) {
                Database::insert('home_numbers', ['value' => $r['value'], 'label' => $r['label'], 'label_kk' => $r['label_kk'], 'sort' => $i + 1]);
            }
        });
    }

    // ------------------------------------------------------------------ быстрые ссылки

    /** @return array<int,array{id:int,title:string,title_kk:string,url:string,icon:string}> */
    public static function links(): array
    {
        return Database::fetchAll('SELECT id, title, title_kk, url, icon FROM home_links ORDER BY sort, id');
    }

    /** @return array{rows:array<int,array>,errors:array<string,string>,row_errors:array<int,string>} */
    public static function prepareLinks(array $in): array
    {
        $err = [];
        $rowErr = [];
        $rows = [];
        $titles = self::list($in, 'link_title');
        $titlesKk = self::list($in, 'link_title_kk');
        $urls = self::list($in, 'link_url');
        $icons = self::list($in, 'link_icon');
        $n = max(count($titles), count($titlesKk), count($urls));
        for ($i = 0; $i < min($n, 30); $i++) {
            $row = [
                'title' => $titles[$i] ?? '', 'title_kk' => $titlesKk[$i] ?? '', 'url' => $urls[$i] ?? '',
                'icon' => in_array($icons[$i] ?? '', self::ICONS, true) ? $icons[$i] : 'file',
            ];
            if ($row['title'] === '' && $row['title_kk'] === '' && $row['url'] === '') {
                continue;
            }
            $pos = count($rows);
            if ($row['title'] === '' || $row['url'] === '') {
                $rowErr[$pos] = t('home.links.error.row');
            } elseif (mb_strlen($row['title']) > 60 || mb_strlen($row['title_kk']) > 60) {
                $rowErr[$pos] = t('home.links.error.long');
            } elseif (!self::validUrl($row['url'])) {
                $rowErr[$pos] = t('home.error.url');
            }
            $rows[] = $row;
        }
        if (count($rows) > self::LINKS_MAX) {
            $err['links'] = t('home.links.error.count', ['max' => self::LINKS_MAX]);
        } elseif ($rowErr) {
            $err['links'] = t('home.links.error.rows');
        }
        return ['rows' => $rows, 'errors' => $err, 'row_errors' => $rowErr];
    }

    public static function saveLinks(array $rows): void
    {
        Database::immediate(static function () use ($rows): void {
            Database::query('DELETE FROM home_links');
            foreach (array_values($rows) as $i => $r) {
                Database::insert('home_links', ['title' => $r['title'], 'title_kk' => $r['title_kk'], 'url' => $r['url'], 'icon' => $r['icon'], 'sort' => $i + 1]);
            }
        });
    }

    // ------------------------------------------------------------------ для сайта

    /**
     * Данные главной для темы: ключи включённых блоков по порядку и содержимое блоков.
     * @return array{order:string[],slides:array,greeting:?array,about:array,numbers:array,links:array,news_count:int}
     */
    public static function forSite(): array
    {
        $order = [];
        foreach (self::blocks() as $b) {
            if ($b['is_enabled'] === 1) {
                $order[] = $b['key'];
            }
        }
        $g = self::greeting();
        $greeting = null;
        if (trim(strip_tags((string)$g['body'] . (string)$g['body_kk'])) !== '' || (string)$g['name'] !== '') {
            $g['photo'] = $g['photo_media_id'] !== null ? Media::find((int)$g['photo_media_id']) : null;
            $greeting = $g;
        }
        $about = self::about();
        $links = self::links();
        foreach ($links as &$l) {
            // «Аттестация» по умолчанию ведёт на первую страницу аттестации, если страницы с таким адресом нет
            if ($l['url'] === '/attestatsiya' && Page::published('attestatsiya') === null) {
                $att = Page::publishedAttestation();
                if ($att) {
                    $l['url'] = '/' . $att[0]['slug'];
                }
            }
        }
        unset($l);
        return [
            'order' => $order,
            'slides' => in_array('slider', $order, true) ? HomeSlide::published() : [],
            'greeting' => $greeting,
            'about' => $about,
            'numbers' => self::numbers(),
            'links' => $links,
            'news_count' => self::newsCount(),
        ];
    }

    // ------------------------------------------------------------------ помощники

    /** Ссылка: путь сайта («/dokumenty») или https/http-адрес без пробелов. */
    public static function validUrl(string $u): bool
    {
        if ($u === '' || strlen($u) > 300 || preg_match('/[\s\x00-\x1f<>"\']/u', $u)) {
            return false;
        }
        return (bool)preg_match('~^(/(?!/)|https?://[^/\s]+)~i', $u);
    }

    /** @return string[] */
    private static function list(array $in, string $k): array
    {
        $v = $in[$k] ?? [];
        return is_array($v) ? array_values(array_map(static fn($x): string => is_string($x) ? trim($x) : '', $v)) : [];
    }

    private static function photoId(mixed $raw, string $k, array &$err): ?int
    {
        $id = Media::parseIds($raw)[0] ?? null;
        if ($id === null) {
            return null;
        }
        $m = Media::findMany([$id])[$id] ?? null;
        if ($m === null || $m['type'] !== 'image') {
            $err[$k] = t('sections.error.photo');
            return null;
        }
        return $id;
    }
}
