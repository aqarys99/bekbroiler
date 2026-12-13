<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Clock;
use App\Core\Database;

final class Document
{
    public const TITLE_MAX = 200;
    public const WARN_DAYS = 30;
    public const ATTESTATION_CATEGORY = 1;
    public const VIEW_MODES = ['reader', 'book', 'download'];
    public const DESC_MAX = 500;

    public static function today(): string
    {
        return Clock::nowUtc()->setTimezone(Clock::timezone())->format('Y-m-d');
    }

    /** @return array<int,array> */
    public static function categories(): array
    {
        return Database::fetchAll('SELECT * FROM document_categories ORDER BY sort, id');
    }

    public static function category(int $id): ?array
    {
        return Database::fetch('SELECT * FROM document_categories WHERE id = ?', [$id]);
    }

    /** @return array<int,array> */
    public static function checklistItems(): array
    {
        return Database::fetchAll('SELECT * FROM attestation_checklist ORDER BY sort, key');
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(self::baseSql() . ' WHERE d.id = ?', [$id]);
    }

    /** @return array<int,array> документы страницы (0 — все) с данными файла и статусом срока */
    public static function all(int $pageId = 0): array
    {
        $rows = $pageId > 0
            ? Database::fetchAll(self::baseSql() . ' WHERE d.page_id = ? ORDER BY d.sort, d.id', [$pageId])
            : Database::fetchAll(self::baseSql() . ' ORDER BY p.sort, d.page_id, d.sort, d.id');
        $today = self::today();
        foreach ($rows as &$r) {
            $r += self::statusOf($r, $today);
        }
        return $rows;
    }

    /** @return array<int,int> page_id => число документов */
    public static function counts(): array
    {
        $out = [];
        foreach (Database::fetchAll('SELECT page_id, COUNT(*) AS n FROM documents WHERE page_id IS NOT NULL GROUP BY page_id') as $r) {
            $out[(int)$r['page_id']] = (int)$r['n'];
        }
        return $out;
    }

    private static function baseSql(): string
    {
        return 'SELECT d.*, p.title AS page_title, p.title_kk AS page_title_kk, p.slug AS page_slug, p.is_published AS page_published,
                       m.path AS file_path, m.original_name AS file_name, m.size AS file_size, m.mime AS file_mime,
                       pm.path AS pdf_path, pm.original_name AS pdf_name, pm.size AS pdf_size
                FROM documents d LEFT JOIN pages p ON p.id = d.page_id JOIN media m ON m.id = d.media_id
                LEFT JOIN media pm ON pm.id = d.pdf_media_id';
    }

    /**
     * Статус по сроку (I-05): ok | warn (<30 дней) | expired. days_left — до даты «действует до» (null без срока).
     * @return array{state:string,days_left:?int}
     */
    public static function statusOf(array $row, ?string $today = null): array
    {
        $until = (string)($row['valid_until'] ?? '');
        if ($until === '') {
            return ['state' => 'ok', 'days_left' => null];
        }
        $today ??= self::today();
        $days = (int)((strtotime($until . ' UTC') - strtotime($today . ' UTC')) / 86400);
        $state = $days < 0 ? 'expired' : ($days < self::WARN_DAYS ? 'warn' : 'ok');
        return ['state' => $state, 'days_left' => $days];
    }

    public static function fileUrl(array $row): string
    {
        return url('/uploads/' . ltrim((string)($row['file_path'] ?? ''), '/'));
    }

    public static function ext(array $row): string
    {
        return strtoupper(pathinfo((string)($row['file_path'] ?? ''), PATHINFO_EXTENSION));
    }

    /**
     * Проверка полей формы.
     * @return array{data:array<string,mixed>,errors:array<string,string>}
     */
    public static function prepare(array $post, bool $needFile): array
    {
        $errors = [];
        $s = static fn(string $k): string => is_string($post[$k] ?? null) ? trim(preg_replace('/[\x00-\x1f\x7f]/u', '', $post[$k]) ?? '') : '';
        $title = $s('title');
        $titleKk = $s('title_kk');
        if ($title === '') {
            $errors['title'] = t('documents.error.title_required');
        } elseif (mb_strlen($title) > self::TITLE_MAX) {
            $errors['title'] = t('documents.error.title_long', ['max' => self::TITLE_MAX]);
        }
        if (mb_strlen($titleKk) > self::TITLE_MAX) {
            $errors['title_kk'] = t('documents.error.title_long', ['max' => self::TITLE_MAX]);
        }
        $pageId = preg_match('/^\d{1,9}$/', $s('page_id')) ? (int)$s('page_id') : 0;
        if (Page::find($pageId) === null) {
            $errors['page_id'] = t('documents.error.page');
        }
        $key = $s('checklist_key');
        if ($key !== '' && Database::fetchValue('SELECT 1 FROM attestation_checklist WHERE key = ?', [$key]) === null) {
            $errors['checklist_key'] = t('documents.error.checklist');
        }
        $dates = [];
        foreach (['doc_date', 'valid_until'] as $f) {
            $v = $s($f);
            if ($v !== '') {
                $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
                if ($d === false || $d->format('Y-m-d') !== $v) {
                    $errors[$f] = t('documents.error.date');
                }
            }
            $dates[$f] = $v;
        }
        if (!isset($errors['doc_date']) && !isset($errors['valid_until']) && $dates['doc_date'] !== '' && $dates['valid_until'] !== '' && $dates['valid_until'] < $dates['doc_date']) {
            $errors['valid_until'] = t('documents.error.valid_before');
        }
        $desc = $s('description');
        $descKk = $s('description_kk');
        foreach (['description' => $desc, 'description_kk' => $descKk] as $k => $v) {
            if (mb_strlen($v) > self::DESC_MAX) {
                $errors[$k] = t('documents.error.desc_long', ['max' => self::DESC_MAX]);
            }
        }
        $mode = $s('view_mode');
        $mode = in_array($mode, self::VIEW_MODES, true) ? $mode : 'reader';
        // «Только скачать» — скачивание всегда включено; иначе по переключателю (поля нет в запросе — включено)
        $allow = $mode === 'download' || $s('allow_download') !== '0' ? 1 : 0;
        return ['errors' => $errors, 'data' => [
            'view_mode' => $mode, 'allow_download' => $allow, 'description' => $desc, 'description_kk' => $descKk,
            'title' => $title, 'title_kk' => $titleKk, 'page_id' => $pageId,
            'checklist_key' => $key !== '' ? $key : null,
            'doc_date' => $dates['doc_date'] !== '' ? $dates['doc_date'] : null,
            'valid_until' => $dates['valid_until'] !== '' ? $dates['valid_until'] : null,
        ]];
    }

    /** Создать документ (файл уже загружен в media). */
    public static function create(array $data, int $mediaId, ?int $userId): int
    {
        $now = gmdate('Y-m-d H:i:s');
        return (int)Database::immediate(static function () use ($data, $mediaId, $userId, $now): int {
            $sort = (int)Database::fetchValue('SELECT COALESCE(MAX(sort), 0) FROM documents WHERE page_id = ?', [$data['page_id']]) + 1;
            return Database::insert('documents', $data + [
                'media_id' => $mediaId, 'sort' => $sort, 'is_published' => 1, 'created_by' => $userId,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        });
    }

    /**
     * Создать документ из загруженных файлов: основной (PDF/Word/Excel) и, для Word/Excel, необязательная PDF-версия.
     * При сбое загруженные файлы удаляются. @throws \App\Core\UploadException
     */
    public static function createFromUpload(array $data, ?array $file, ?array $pdfFile, ?int $userId, ?\App\Core\DocumentUploader $uploader = null): int
    {
        $uploader ??= new \App\Core\DocumentUploader();
        $media = null;
        $pdf = null;
        try {
            $media = $uploader->handle($file, $userId, \App\Core\DocumentUploader::PAGE_TYPES);
            $isPdf = strtolower(pathinfo((string)$media['path'], PATHINFO_EXTENSION)) === 'pdf';
            if (!$isPdf && $pdfFile !== null && (int)($pdfFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $pdf = $uploader->handle($pdfFile, $userId, ['pdf']);
            }
            $data = self::normalizeData($data, $isPdf || $pdf !== null);
            $data['pdf_media_id'] = $pdf !== null ? (int)$pdf['id'] : null;
            return self::create($data, (int)$media['id'], $userId);
        } catch (\Throwable $e) {
            foreach ([$media, $pdf] as $m) {
                if ($m !== null) {
                    self::dropMedia((int)$m['id']);
                }
            }
            throw $e;
        }
    }

    /** Изменить поля документа (без файла и порядка). */
    public static function update(int $id, array $data, bool $published): bool
    {
        $data['is_published'] = $published ? 1 : 0;
        $data['updated_at'] = gmdate('Y-m-d H:i:s');
        $sets = implode(', ', array_map(static fn(string $k): string => $k . ' = ?', array_keys($data)));
        return Database::query('UPDATE documents SET ' . $sets . ' WHERE id = ?', array_merge(array_values($data), [$id]))->rowCount() > 0;
    }

    public static function isPdf(array $row): bool
    {
        return self::ext($row) === 'PDF';
    }

    /** Есть PDF для показа: сам файл PDF или прикреплённая PDF-версия Word/Excel. */
    public static function hasPdfSource(array $row): bool
    {
        return self::ext($row) === 'PDF' || !empty($row['pdf_media_id']);
    }

    /** Режим с учётом возможностей: без PDF-источника — только «Только скачать». */
    public static function effectiveMode(array $row): string
    {
        $m = (string)($row['view_mode'] ?? 'reader');
        if (!in_array($m, self::VIEW_MODES, true) || !self::hasPdfSource($row)) {
            return 'download';
        }
        return $m;
    }

    /** Исправить данные формы под возможности файла. */
    public static function normalizeData(array $data, bool $hasPdfSource): array
    {
        if (!$hasPdfSource || ($data['view_mode'] ?? '') === 'download') {
            $data['view_mode'] = 'download';
            $data['allow_download'] = 1;
        }
        return $data;
    }

    /** Адрес PDF для показа (оригинал-PDF или PDF-версия). */
    public static function viewUrl(array $row): string
    {
        return self::ext($row) === 'PDF' || empty($row['pdf_path'])
            ? self::fileUrl($row)
            : url('/uploads/' . ltrim((string)$row['pdf_path'], '/'));
    }

    /** Адрес скачивания оригинала через маршрут сайта (без прямой ссылки на файл). */
    public static function downloadUrl(array $row): string
    {
        return surl('/dokumenty/' . (int)$row['id'] . '/skachat');
    }

    /** Для маршрута скачивания: опубликованный документ показанной страницы с разрешённым скачиванием. */
    public static function findDownloadable(int $id): ?array
    {
        $row = self::find($id);
        if ($row === null || (int)$row['is_published'] !== 1 || ($row['page_id'] !== null && (int)$row['page_published'] !== 1)
            || ((int)$row['allow_download'] !== 1 && self::effectiveMode($row) !== 'download')) {
            return null;
        }
        return $row;
    }

    /** Для страницы просмотра: опубликованный документ с PDF для показа (оригинал-PDF или PDF-версия) и режимом «Читалка»/«Книга». */
    public static function findPublishedViewable(int $id): ?array
    {
        $row = self::find($id);
        if ($row === null || (int)$row['is_published'] !== 1 || ($row['page_id'] !== null && (int)$row['page_published'] !== 1)) {
            return null;
        }
        if (self::effectiveMode($row) === 'download') {
            return null;
        }
        $row['kind'] = 'pdf';
        $row['url'] = self::viewUrl($row);
        $row['can_download'] = (int)$row['allow_download'] === 1;
        $row['download_url'] = self::downloadUrl($row);
        return $row;
    }

    /** Прикрепить/снять PDF-версию; возвращает id прежнего media (его удаляет вызывающий). Без PDF-версии у Word/Excel остаётся «Только скачать». */
    public static function setPdfVersion(int $id, ?int $mediaId): ?int
    {
        return Database::immediate(static function () use ($id, $mediaId): ?int {
            $old = Database::fetchValue('SELECT pdf_media_id FROM documents WHERE id = ?', [$id]);
            Database::query('UPDATE documents SET pdf_media_id = ?, updated_at = ? WHERE id = ?', [$mediaId, gmdate('Y-m-d H:i:s'), $id]);
            if ($mediaId === null) {
                Database::query("UPDATE documents SET view_mode = 'download', allow_download = 1 WHERE id = ? AND (SELECT lower(substr(path, -4)) FROM media WHERE id = documents.media_id) != '.pdf'", [$id]);
            }
            return $old !== null ? (int)$old : null;
        });
    }

    /** Подменить файл; возвращает id старого media (его удаляет вызывающий). */
    public static function replaceFile(int $id, int $mediaId): ?int
    {
        return Database::immediate(static function () use ($id, $mediaId): ?int {
            $old = Database::fetchValue('SELECT media_id FROM documents WHERE id = ?', [$id]);
            if ($old === null) {
                return null;
            }
            Database::query('UPDATE documents SET media_id = ?, updated_at = ? WHERE id = ?', [$mediaId, gmdate('Y-m-d H:i:s'), $id]);
            // новый файл не PDF и PDF-версии нет — остаётся только скачивание
            Database::query("UPDATE documents SET view_mode = 'download', allow_download = 1 WHERE id = ? AND pdf_media_id IS NULL AND (SELECT lower(substr(path, -4)) FROM media WHERE id = documents.media_id) != '.pdf'", [$id]);
            return (int)$old;
        });
    }

    /**
     * Удалить документ и его файл (если файл больше нигде не используется).
     * @param callable|null $audit вызывается внутри транзакции со строкой документа
     */
    public static function delete(int $id, ?callable $audit = null): ?array
    {
        $row = Database::immediate(static function () use ($id, $audit): ?array {
            $row = self::find($id);
            if ($row === null) {
                return null;
            }
            Database::query('DELETE FROM documents WHERE id = ?', [$id]);
            if ($audit !== null) {
                $audit($row);
            }
            return $row;
        });
        if ($row !== null) {
            self::dropMedia((int)$row['media_id']);
            if (!empty($row['pdf_media_id'])) {
                self::dropMedia((int)$row['pdf_media_id']);
            }
        }
        return $row;
    }

    /** Удалить файл, если он уже не нужен; сбой не критичен (останется в медиатеке). */
    public static function dropMedia(int $mediaId): void
    {
        try {
            Media::delete($mediaId);
        } catch (\Throwable $e) {
            \App\Core\Logger::warning('Файл документа не удалён', ['media_id' => $mediaId, 'error' => $e->getMessage()]);
        }
    }

    /** Порядок: сдвиг на одну позицию внутри страницы. dir = -1 (вверх) | 1 (вниз). */
    public static function move(int $id, int $dir): bool
    {
        return (bool)Database::immediate(static function () use ($id, $dir): bool {
            $row = Database::fetch('SELECT id, page_id FROM documents WHERE id = ?', [$id]);
            if ($row === null) {
                return false;
            }
            $ids = array_map('intval', array_column(
                Database::fetchAll('SELECT id FROM documents WHERE page_id IS ? ORDER BY sort, id', [$row['page_id']]),
                'id'
            ));
            $i = array_search($id, $ids, true);
            $j = $i + ($dir < 0 ? -1 : 1);
            if ($i === false || !isset($ids[$j])) {
                return false;
            }
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            foreach ($ids as $n => $docId) {
                Database::query('UPDATE documents SET sort = ? WHERE id = ?', [$n + 1, $docId]);
            }
            return true;
        });
    }

    /** Новый порядок документов страницы: $ids — id документов этой страницы в нужном порядке. */
    public static function reorder(int $pageId, array $ids): bool
    {
        return (bool)Database::immediate(static function () use ($pageId, $ids): bool {
            $own = array_map('intval', array_column(Database::fetchAll('SELECT id FROM documents WHERE page_id = ?', [$pageId]), 'id'));
            $ids = array_values(array_unique(array_map('intval', $ids)));
            if (!$ids || array_diff($ids, $own)) {
                return false;
            }
            $rest = array_values(array_diff($own, $ids));
            foreach (array_merge($ids, $rest) as $n => $docId) {
                Database::query('UPDATE documents SET sort = ? WHERE id = ?', [$n + 1, $docId]);
            }
            return true;
        });
    }

    /** Опубликованные документы страницы для сайта (url, ext, can_view = есть просмотрщик). */
    public static function publishedForPage(int $pageId): array
    {
        $out = [];
        foreach (Database::fetchAll(self::baseSql() . ' WHERE d.page_id = ? AND d.is_published = 1 ORDER BY d.sort, d.id', [$pageId]) as $r) {
            $out[] = self::forSite($r);
        }
        return $out;
    }

    private static function forSite(array $r): array
    {
        $r['ext'] = self::ext($r);
        $r['mode'] = self::effectiveMode($r);
        $r['can_view'] = $r['mode'] !== 'download';
        $r['can_download'] = (int)$r['allow_download'] === 1 || $r['mode'] === 'download';
        $r['url'] = $r['can_download'] ? self::downloadUrl($r) : '';
        $r['view_url'] = $r['can_view'] ? surl('/dokumenty/' . (int)$r['id']) : '';
        return $r;
    }

    /**
     * Для общего списка /dokumenty (I-06): опубликованные документы показанных страниц, по страницам.
     * @return array<int,array{page:array,documents:array<int,array>}>
     */
    public static function publishedByPage(): array
    {
        $groups = [];
        $rows = Database::fetchAll(self::baseSql() . ' WHERE d.is_published = 1 AND p.is_published = 1 ORDER BY p.sort, p.id, d.sort, d.id');
        foreach ($rows as $r) {
            $pid = (int)$r['page_id'];
            $groups[$pid]['page'] ??= ['id' => $pid, 'slug' => $r['page_slug'], 'title' => $r['page_title'], 'title_kk' => $r['page_title_kk']];
            $groups[$pid]['documents'][] = self::forSite($r);
        }
        return array_values($groups);
    }
}
