<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\HtmlSanitizer;
use App\Core\Slug;

/** Страницы сайта: создаются, правятся и удаляются в админке (как в WordPress). */
final class Page
{
    public const BODY_MAX = 60000;
    public const SCHEDULE_MAX = 30;
    public const PHOTOS_MAX = 100;
    /** Адреса, занятые маршрутами сайта и служебными папками. */
    public const RESERVED = ['kk', 'admin', 'theme', 'themes', 'uploads', 'assets', 'storage', 'install', 'novosti', 'pedagogi', 'gruppy',
        'fotogalereya', 'attestatsiya', 'video', 'dokumenty', 'dostizheniya', 'otzyvy', 'kontakty', 'sitemap', 'robots', 'public', 'app', 'vendor'];

    /** Поля «Для поисковиков» (РУС/ҚАЗ) и их предельная длина. */
    public const SEO_FIELDS = ['seo_title' => 120, 'seo_title_kk' => 120, 'seo_description' => 300, 'seo_description_kk' => 300];

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM pages WHERE id = ?', [$id]);
    }

    public static function all(): array
    {
        return Database::fetchAll('SELECT * FROM pages ORDER BY sort, id');
    }

    /** Список для админки: поиск по названию/адресу, статус (all|shown|hidden), число документов. */
    public static function search(string $q = '', string $status = 'all'): array
    {
        $where = ["p.kind = 'regular'"];
        $args = [];
        if ($q !== '') {
            Database::registerLower();
            $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_strtolower($q)) . '%';
            $where[] = "(php_lower(p.title) LIKE ? ESCAPE '\\' OR php_lower(p.title_kk) LIKE ? ESCAPE '\\' OR p.slug LIKE ? ESCAPE '\\')";
            array_push($args, $like, $like, $like);
        }
        if ($status === 'shown' || $status === 'hidden') {
            $where[] = 'p.is_published = ' . ($status === 'shown' ? '1' : '0');
        }
        return Database::fetchAll(
            'SELECT p.*, (SELECT COUNT(*) FROM documents d WHERE d.page_id = p.id) AS docs_count FROM pages p'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY p.sort, p.id',
            $args
        );
    }

    public static function slugTaken(string $slug, ?int $exceptId = null): bool
    {
        return in_array($slug, self::RESERVED, true) || $slug === trim((string)config('admin_path', 'admin'), '/')
            || Database::fetchValue('SELECT 1 FROM pages WHERE slug = ? AND id != ?', [$slug, $exceptId ?? 0]) !== null;
    }

    /** Свободный адрес на основе slug: «-2», «-3»… */
    public static function uniqueSlug(string $slug, ?int $exceptId = null): string
    {
        $base = $slug = $slug === '' ? 'stranitsa' : $slug;
        for ($i = 2; self::slugTaken($slug, $exceptId) && $i < 1000; $i++) {
            $slug = $base . '-' . $i;
        }
        return $slug;
    }

    public static function slugFromTitle(string $title): string
    {
        $s = Slug::make($title, 'stranitsa');
        return $s;
    }

    /** Страницы для выбора (меню, документы). */
    public static function options(): array
    {
        return Database::fetchAll('SELECT id, slug, title, title_kk, is_published, kind FROM pages ORDER BY sort, id');
    }

    public static function isAttestation(?array $row): bool
    {
        return $row !== null && ($row['kind'] ?? 'regular') === 'attestation';
    }

    /** Экран страницы в админке: «Аттестация» или «Страницы». */
    public static function adminUrl(array $row): string
    {
        return admin_url((self::isAttestation($row) ? '/attestation/' : '/pages/') . (int)$row['id']);
    }

    public static function create(array $data): int
    {
        return (int)Database::immediate(static function () use ($data): int {
            $sort = (int)Database::fetchValue('SELECT COALESCE(MAX(sort), 0) FROM pages') + 1;
            $id = Database::insert('pages', [
                'slug' => $data['slug'], 'title' => $data['title'], 'title_kk' => $data['title_kk'],
                'body' => $data['body'], 'body_kk' => $data['body_kk'], 'is_published' => $data['is_published'], 'sort' => $sort,
                'kind' => ($data['kind'] ?? 'regular') === 'attestation' ? 'attestation' : 'regular',
                'description' => (string)($data['description'] ?? ''), 'description_kk' => (string)($data['description_kk'] ?? ''),
                'album_id' => $data['album_id'] ?? null,
                'seo_title' => (string)($data['seo_title'] ?? ''), 'seo_title_kk' => (string)($data['seo_title_kk'] ?? ''),
                'seo_description' => (string)($data['seo_description'] ?? ''), 'seo_description_kk' => (string)($data['seo_description_kk'] ?? ''),
            ]);
            if (!empty($data['photos'])) {
                self::setPhotos($id, $data['photos']);
            }
            return $id;
        });
    }

    /**
     * Удалить страницу: пункты меню убираются (подпункты поднимаются на верхний уровень),
     * документы удаляются вместе со страницей, их файлы освобождаются в медиатеке.
     * @param callable|null $audit вызывается внутри транзакции со строкой страницы
     */
    public static function delete(int $id, ?callable $audit = null): ?array
    {
        $mediaIds = [];
        $row = Database::immediate(static function () use ($id, $audit, &$mediaIds): ?array {
            $row = self::find($id);
            if ($row === null) {
                return null;
            }
            foreach (Database::fetchAll('SELECT media_id, pdf_media_id FROM documents WHERE page_id = ?', [$id]) as $d) {
                $mediaIds[] = (int)$d['media_id'];
                if ($d['pdf_media_id'] !== null) {
                    $mediaIds[] = (int)$d['pdf_media_id'];
                }
            }
            MenuItem::detachPage($id);
            Database::query('DELETE FROM pages WHERE id = ?', [$id]);
            if ($audit !== null) {
                $audit($row);
            }
            return $row;
        });
        foreach ($mediaIds as $mid) {
            Document::dropMedia($mid);
        }
        return $row;
    }

    /** Для сайта (фича 11): показанная страница; у «rezhim» добавлен schedule. */
    public static function published(string $slug): ?array
    {
        $p = Database::fetch('SELECT * FROM pages WHERE slug = ? AND is_published = 1', [$slug]);
        if ($p === null) {
            return null;
        }
        if (!empty($p['has_schedule'])) {
            $p['schedule'] = self::schedule();
        }
        return $p;
    }

    /** Для сайта: показанные страницы (slug, title, title_kk) по порядку — меню и карта сайта. */
    public static function publishedList(): array
    {
        return Database::fetchAll('SELECT id, slug, title, title_kk, updated_at FROM pages WHERE is_published = 1 ORDER BY sort, id');
    }

    /** Для сайта: показанные страницы аттестации по порядку (карточки на главной и в разделе), с числом показанных документов. */
    public static function publishedAttestation(): array
    {
        return Database::fetchAll(
            "SELECT p.id, p.slug, p.title, p.title_kk, p.description, p.description_kk,
                    (SELECT COUNT(*) FROM documents d WHERE d.page_id = p.id AND d.is_published = 1) AS docs_count
             FROM pages p WHERE p.kind = 'attestation' AND p.is_published = 1 ORDER BY p.sort, p.id"
        );
    }

    public static function schedule(): array
    {
        return Database::fetchAll('SELECT * FROM schedule_items ORDER BY sort, id');
    }

    /** @return array{data:array,errors:array<string,string>,schedule:array,schedule_errors:array<int,string>} */
    public static function prepare(array $in, bool $withSchedule, ?int $id = null): array
    {
        $err = [];
        $str = static fn(string $k): string => trim(is_string($in[$k] ?? null) ? (string)$in[$k] : '');
        $d = ['title' => $str('title'), 'title_kk' => $str('title_kk')];
        if ($d['title'] === '') {
            $err['title'] = t('pages.error.title');
        }
        foreach (['title', 'title_kk'] as $k) {
            if (mb_strlen($d[$k]) > 150) {
                $err[$k] = t('pages.error.title_long');
            }
        }
        foreach (['body', 'body_kk'] as $k) {
            $raw = $str($k);
            if (strlen($raw) > self::BODY_MAX * 3) {
                $err[$k] = t('pages.error.body_long');
                $d[$k] = '';
                continue;
            }
            $d[$k] = HtmlSanitizer::clean($raw);
            if (strlen($d[$k]) > self::BODY_MAX) {
                $err[$k] = t('pages.error.body_long');
            }
        }
        foreach (self::SEO_FIELDS as $k => $max) {
            $d[$k] = trim((string)preg_replace('/[\x00-\x1f\x7f]/u', ' ', $str($k)));
            if (mb_strlen($d[$k]) > $max) {
                $err[$k] = t('seo.error.max', ['max' => $max]);
            }
        }
        $d['is_published'] = !empty($in['is_published']) ? 1 : 0;
        $albumId = is_string($in['album_id'] ?? null) && preg_match('/^\d{1,9}$/', $in['album_id']) ? (int)$in['album_id'] : 0;
        $d['album_id'] = $albumId > 0 && Database::fetchValue('SELECT 1 FROM albums WHERE id = ?', [$albumId]) !== null ? $albumId : null;
        $photos = Media::parseIds($in['photos'] ?? []);
        $found = Media::findMany($photos);
        $d['photos'] = array_values(array_filter($photos, static fn(int $m): bool => isset($found[$m]) && $found[$m]['type'] === 'image'));
        if (count($d['photos']) > self::PHOTOS_MAX) {
            $err['photos'] = t('pages.error.photos_many', ['max' => self::PHOTOS_MAX]);
        }
        $slug = strtolower($str('slug'));
        if ($slug === '') {
            $slug = self::uniqueSlug(self::slugFromTitle($d['title']), $id);
        } elseif (strlen($slug) > Slug::MAX || preg_match('/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug) !== 1) {
            $err['slug'] = t('pages.error.slug');
        } elseif (self::slugTaken($slug, $id)) {
            $err['slug'] = t('pages.error.slug_taken');
        }
        $d['slug'] = $slug;

        $rows = [];
        $rowErr = [];
        if ($withSchedule) {
            $times = (array)($in['sched_time'] ?? []);
            $texts = (array)($in['sched_text'] ?? []);
            $kks = (array)($in['sched_text_kk'] ?? []);
            foreach ($times as $i => $time) {
                $t1 = trim(is_string($time) ? $time : '');
                $t2 = trim(is_string($texts[$i] ?? null) ? $texts[$i] : '');
                $t3 = trim(is_string($kks[$i] ?? null) ? $kks[$i] : '');
                if ($t1 === '' && $t2 === '' && $t3 === '') {
                    continue;
                }
                $n = count($rows);
                if ($t1 === '' || $t2 === '') {
                    $rowErr[$n] = t('pages.error.schedule_row');
                } elseif (mb_strlen($t1) > 30 || mb_strlen($t2) > 200 || mb_strlen($t3) > 200) {
                    $rowErr[$n] = t('pages.error.schedule_long');
                }
                $rows[] = ['time_range' => $t1, 'text' => $t2, 'text_kk' => $t3];
            }
            if (count($rows) > self::SCHEDULE_MAX) {
                $err['schedule'] = t('pages.error.schedule_many', ['max' => self::SCHEDULE_MAX]);
            }
        }
        return ['data' => $d, 'errors' => $err, 'schedule' => $rows, 'schedule_errors' => $rowErr];
    }

    public static function update(int $id, array $data, ?array $schedule): void
    {
        Database::immediate(static function () use ($id, $data, $schedule): void {
            Database::query(
                "UPDATE pages SET slug = ?, title = ?, title_kk = ?, body = ?, body_kk = ?, is_published = ?, album_id = ?,
                 seo_title = ?, seo_title_kk = ?, seo_description = ?, seo_description_kk = ?, updated_at = strftime('%Y-%m-%d %H:%M:%S','now') WHERE id = ?",
                [$data['slug'], $data['title'], $data['title_kk'], $data['body'], $data['body_kk'], $data['is_published'], $data['album_id'] ?? null,
                    (string)($data['seo_title'] ?? ''), (string)($data['seo_title_kk'] ?? ''), (string)($data['seo_description'] ?? ''), (string)($data['seo_description_kk'] ?? ''), $id]
            );
            self::setPhotos($id, $data['photos'] ?? []);
            if ($schedule !== null) {
                Database::query('DELETE FROM schedule_items');
                foreach ($schedule as $pos => $r) {
                    Database::insert('schedule_items', $r + ['sort' => $pos + 1]);
                }
            }
        });
    }

    /** Набор фото страницы (из медиатеки) в нужном порядке. */
    public static function setPhotos(int $id, array $mediaIds): void
    {
        Database::query('DELETE FROM page_photos WHERE page_id = ?', [$id]);
        foreach (array_values(array_unique(array_map('intval', $mediaIds))) as $i => $mid) {
            Database::query('INSERT INTO page_photos (page_id, media_id, sort) VALUES (?, ?, ?)', [$id, $mid, $i + 1]);
        }
    }

    /** @return int[] id фото страницы по порядку */
    public static function photoIds(int $id): array
    {
        return array_map('intval', array_column(Database::fetchAll('SELECT media_id FROM page_photos WHERE page_id = ? ORDER BY sort', [$id]), 'media_id'));
    }

    /** Фото для сайта: сначала выбранный (опубликованный) альбом, затем набор фото страницы. @return array<int,array> строки media (+caption) */
    public static function gallery(array $row): array
    {
        $out = [];
        $seen = [];
        if (!empty($row['album_id'])) {
            $a = Database::fetch('SELECT id FROM albums WHERE id = ? AND is_published = 1', [$row['album_id']]);
            foreach ($a !== null ? Album::photos((int)$a['id']) : [] as $ph) {
                $seen[(int)$ph['id']] = true;
                $out[] = $ph;
            }
        }
        foreach (Database::fetchAll('SELECT m.*, \'\' AS caption FROM page_photos pp JOIN media m ON m.id = pp.media_id WHERE pp.page_id = ? ORDER BY pp.sort', [$row['id']]) as $ph) {
            if (!isset($seen[(int)$ph['id']])) {
                $out[] = $ph;
            }
        }
        return $out;
    }

    public static function setPublished(int $id, bool $on): void
    {
        Database::query('UPDATE pages SET is_published = ? WHERE id = ?', [$on ? 1 : 0, $id]);
    }
}
