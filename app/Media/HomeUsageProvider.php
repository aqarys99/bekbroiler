<?php
declare(strict_types=1);

namespace App\Media;

use App\Core\Database;

/** Главная страница как потребитель медиа: фото слайдов и фото заведующей (I-25). */
final class HomeUsageProvider implements UsageProvider
{
    public function key(): string
    {
        return 'home';
    }

    public function find(array $mediaIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $out = [];
        foreach (Database::fetchAll("SELECT id, title, photo_media_id AS mid FROM home_slides WHERE photo_media_id IN ($in) ORDER BY id", $ids) as $r) {
            $out[(int)$r['mid']][] = ['label' => t('slides.usage', ['title' => (string)$r['title']]), 'url' => admin_url('/home/slides/' . (int)$r['id'])];
        }
        foreach (Database::fetchAll("SELECT photo_media_id AS mid FROM home_greeting WHERE photo_media_id IN ($in)", $ids) as $r) {
            $out[(int)$r['mid']][] = ['label' => t('home.greeting.usage'), 'url' => admin_url('/home/greeting')];
        }
        return $out;
    }
}
