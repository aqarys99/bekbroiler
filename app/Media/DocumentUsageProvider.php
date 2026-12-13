<?php
declare(strict_types=1);

namespace App\Media;

use App\Core\Database;

/** Документы как потребитель медиа (I-02, I-25). */
final class DocumentUsageProvider implements UsageProvider
{
    public function key(): string
    {
        return 'documents';
    }

    public function find(array $mediaIds): array
    {
        $ids = array_values(array_unique(array_map('intval', $mediaIds)));
        if (!$ids) {
            return [];
        }
        $in = implode(',', array_fill(0, count($ids), '?'));
        $rows = Database::fetchAll(
            "SELECT media_id, title, 0 AS is_pdf FROM documents WHERE media_id IN ($in)
             UNION ALL SELECT pdf_media_id, title, 1 FROM documents WHERE pdf_media_id IN ($in) ORDER BY 1, 2",
            [...$ids, ...$ids]
        );
        $out = [];
        foreach ($rows as $r) {
            $out[(int)$r['media_id']][] = [
                'label' => t((int)$r['is_pdf'] === 1 ? 'documents.usage.pdf_label' : 'documents.usage.label', ['title' => (string)$r['title']]),
                'url'   => admin_url('/documents'),
            ];
        }
        return $out;
    }
}
