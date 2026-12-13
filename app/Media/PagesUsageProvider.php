<?php
declare(strict_types=1);

namespace App\Media;

use App\Core\Database;

/** Страницы сайта как потребитель медиа: фото страницы и фото в тексте (I-02, I-25). */
final class PagesUsageProvider implements UsageProvider
{
    public function key(): string
    {
        return 'pages';
    }

    public function find(array $mediaIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));
        if (!$ids) {
            return [];
        }
        $want = array_flip($ids);
        $hits = []; // media_id => [page_id => [title, role]]
        $in = implode(',', array_fill(0, count($ids), '?'));
        foreach (Database::fetchAll("SELECT pp.media_id, p.id AS page_id, p.title, p.kind FROM page_photos pp JOIN pages p ON p.id = pp.page_id WHERE pp.media_id IN ($in)", $ids) as $r) {
            $hits[(int)$r['media_id']][(int)$r['page_id']] = [(string)$r['title'], 'gallery', (string)$r['kind']];
        }
        foreach (Database::fetchAll("SELECT id, title, kind, body, body_kk FROM pages WHERE body LIKE '%data-media-id=%' OR body_kk LIKE '%data-media-id=%'") as $p) {
            if (preg_match_all('/<img\b[^>]*\bdata-media-id="(\d+)"/i', $p['body'] . $p['body_kk'], $m)) {
                foreach (array_unique($m[1]) as $mid) {
                    if (isset($want[(int)$mid]) && !isset($hits[(int)$mid][(int)$p['id']])) {
                        $hits[(int)$mid][(int)$p['id']] = [(string)$p['title'], 'body', (string)$p['kind']];
                    }
                }
            }
        }
        $out = [];
        foreach ($hits as $mid => $pages) {
            foreach ($pages as $pid => [$title, $role]) {
                $out[$mid][] = [
                    'label' => t('pages.usage.' . $role, ['title' => $title]),
                    'url'   => admin_url('/pages/' . $pid),
                ];
            }
        }
        return $out;
    }
}
