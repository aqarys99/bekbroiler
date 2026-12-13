<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

/** Слайд баннера главной страницы (до MAX штук). */
final class HomeSlide extends SectionModel
{
    protected const TABLE = 'home_slides';
    public const MAX = 5;

    public static function prepare(array $in): array
    {
        $err = [];
        $d = [
            'photo_media_id' => self::photoId($in, 'photo_media_id', $err),
            'title'          => self::text($in, 'title', 120, $err, t('slides.field.title'), true),
            'title_kk'       => self::text($in, 'title_kk', 120, $err, t('slides.field.title_kk')),
            'subtitle'       => self::text($in, 'subtitle', 220, $err, t('slides.field.subtitle')),
            'subtitle_kk'    => self::text($in, 'subtitle_kk', 220, $err, t('slides.field.subtitle_kk')),
            'btn_text'       => self::text($in, 'btn_text', 40, $err, t('slides.field.btn_text')),
            'btn_text_kk'    => self::text($in, 'btn_text_kk', 40, $err, t('slides.field.btn_text_kk')),
            'btn_url'        => self::text($in, 'btn_url', 300, $err, t('slides.field.btn_url')),
            'is_published'   => !empty($in['is_published']) ? 1 : 0,
        ];
        if ($d['photo_media_id'] === null && !isset($err['photo_media_id'])) {
            $err['photo_media_id'] = t('slides.error.photo');
        }
        if ($d['btn_url'] !== '' && !HomePage::validUrl($d['btn_url'])) {
            $err['btn_url'] = t('home.error.url');
        }
        if (($d['btn_text'] !== '' || $d['btn_text_kk'] !== '') && $d['btn_url'] === '' && !isset($err['btn_url'])) {
            $err['btn_url'] = t('slides.error.url_required');
        }
        return ['data' => $d, 'errors' => $err];
    }

    public static function count(): int
    {
        return (int)Database::fetchValue('SELECT COUNT(*) FROM home_slides');
    }

    public static function canAdd(): bool
    {
        return self::count() < self::MAX;
    }

    public static function create(array $data): int
    {
        if (!self::canAdd()) {
            throw new \RuntimeException('Слишком много слайдов');
        }
        return parent::create($data);
    }

    /** Показанные слайды с фото (media-строка в ключе photo). */
    public static function published(): array
    {
        $rows = self::publishedRows();
        $media = Media::findMany(array_map(static fn(array $r): int => (int)$r['photo_media_id'], $rows));
        $out = [];
        foreach ($rows as $r) {
            $r['photo'] = $media[(int)$r['photo_media_id']] ?? null;
            if ($r['photo'] !== null) {
                $out[] = $r;
            }
        }
        return array_slice($out, 0, self::MAX);
    }
}
