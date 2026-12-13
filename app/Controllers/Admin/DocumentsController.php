<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\DocumentUploader;
use App\Core\ErrorHandler;
use App\Core\Flash;
use App\Core\UploadException;
use App\Models\Checklist;
use App\Models\Document;
use App\Models\Page;

final class DocumentsController extends BaseController
{
    public function index(array $params = []): string
    {
        $pages = Page::options();
        $pageId = $this->pageParam($pages);
        $docs = self::decorate(Document::all($pageId));
        $check = Checklist::status();
        $missingRows = [];
        foreach ($check['items'] as $it) {
            if ($it['state'] === 'missing' && $pageId === 0) {
                $missingRows[] = $it + ['upload_url' => self::uploadUrl($it['key'])];
            }
        }
        return $this->page('documents/index', t('documents.title'), [
            $this->home(),
            ['label' => t('documents.title'), 'url' => null],
        ], [
            'docs' => $docs, 'missingRows' => $missingRows, 'check' => $check, 'pages' => $pages, 'pageId' => $pageId,
            'base' => admin_url('/documents'),
        ]);
    }

    /** Старый адрес «Загрузить» у пункта чек-листа: теперь выбор страницы в разделе «Аттестация». */
    public function choose(array $params = []): string
    {
        $key = is_string($_GET['checklist'] ?? null) ? $_GET['checklist'] : '';
        redirect(self::uploadUrl($key));
    }

    /** Ссылка на форму добавления файла на экране страницы (с предвыбранным пунктом чек-листа). */
    public static function addUrl(int $pageId, string $checklist = ''): string
    {
        $page = Page::find($pageId);
        if (Page::isAttestation($page)) {
            return admin_url('/attestation/' . $pageId) . ($checklist !== '' ? '?' . http_build_query(['checklist' => $checklist]) : '') . '#att-add';
        }
        return admin_url('/pages/' . $pageId) . ($checklist !== '' ? '?' . http_build_query(['checklist' => $checklist]) : '') . '#page-docs-form';
    }

    /** «Загрузить» у пункта чек-листа: раздел «Аттестация» -> выбор страницы -> форма с предвыбранным пунктом. */
    public static function uploadUrl(string $checklist): string
    {
        return admin_url('/attestation/choose') . ($checklist !== '' ? '?' . http_build_query(['checklist' => $checklist]) : '');
    }

    /** Подписи и ссылки строк списка документов (для экрана документов и экрана страницы). */
    public static function decorate(array $docs): array
    {
        $byPage = [];
        foreach ($docs as $d) {
            $byPage[(int)$d['page_id']][] = (int)$d['id'];
        }
        foreach ($docs as &$d) {
            $list = $byPage[(int)$d['page_id']];
            $d['first'] = $list[0] === (int)$d['id'];
            $d['last'] = end($list) === (int)$d['id'];
            $d['ext'] = Document::ext($d);
            $d['url'] = Document::fileUrl($d);
            $d['required'] = $d['checklist_key'] !== null;
            $d['mode'] = Document::effectiveMode($d);
            $d['can_download'] = (int)$d['allow_download'] === 1 || $d['mode'] === 'download';
            $meta = [];
            $meta[] = $d['doc_date'] ? t('documents.meta.date', ['date' => self::fmt((string)$d['doc_date'])]) : t('documents.meta.uploaded', ['date' => self::fmt(substr((string)$d['created_at'], 0, 10))]);
            if ($d['valid_until']) {
                $meta[] = t('documents.meta.until', ['date' => self::fmt((string)$d['valid_until'])]);
            }
            $meta[] = format_bytes((int)$d['file_size']);
            $d['meta'] = implode(' · ', $meta);
            $d['status_label'] = match ($d['state']) {
                'warn' => t('documents.status.warn', ['n' => (int)$d['days_left']]),
                'expired' => t('documents.status.expired'),
                default => t('documents.status.ok'),
            };
        }
        return $docs;
    }

    public function edit(array $params): string
    {
        $doc = $this->mustFind($params);
        return $this->renderEdit($doc, [
            'title' => (string)$doc['title'], 'title_kk' => (string)$doc['title_kk'], 'page_id' => (int)$doc['page_id'],
            'checklist_key' => (string)($doc['checklist_key'] ?? ''), 'doc_date' => (string)($doc['doc_date'] ?? ''),
            'valid_until' => (string)($doc['valid_until'] ?? ''), 'is_published' => (int)$doc['is_published'] === 1,
            'view_mode' => Document::effectiveMode($doc), 'description' => (string)$doc['description'], 'description_kk' => (string)$doc['description_kk'],
            'allow_download' => (string)(int)$doc['allow_download'],
        ], []);
    }

    public function update(array $params): string
    {
        $user = $this->currentUser();
        $doc = $this->mustFind($params);
        $prep = Document::prepare($_POST, false);
        $published = self::post('is_published') === '1';
        if ($prep['errors']) {
            $values = $this->values() + ['is_published' => $published];
            return $this->renderEdit($doc, $values, $prep['errors'], 422);
        }
        $data = $prep['data'];
        $data = Document::normalizeData($data, Document::hasPdfSource($doc));
        Document::update((int)$doc['id'], $data, $published);
        Audit::log((int)$user['id'], 'documents.update', 'documents', (int)$doc['id']);
        Flash::set('success', 'documents.flash.updated');
        $target = Page::find((int)$data['page_id']);
        redirect($target !== null ? Page::adminUrl($target) . (Page::isAttestation($target) ? '#att-files' : '#page-docs') : admin_url('/documents'));
    }

    private function renderEdit(array $doc, array $values, array $errors, int $status = 200): string
    {
        $own = $doc['page_id'] !== null ? Page::find((int)$doc['page_id']) : null;
        $back = $own !== null ? Page::adminUrl($own) . (Page::isAttestation($own) ? '#att-files' : '#page-docs') : admin_url('/documents');
        return $this->page('documents/edit', t('documents.edit.title'), [
            $this->home(),
            ['label' => t('documents.title'), 'url' => admin_url('/documents')],
            ['label' => t('documents.edit.title'), 'url' => null],
        ], [
            'doc' => $doc, 'isPdf' => Document::ext($doc) === 'PDF', 'ext' => Document::ext($doc), 'hasPdf' => !empty($doc['pdf_media_id']), 'accept' => '.pdf', 'values' => $values, 'errors' => $errors,
            'pages' => Page::options(), 'checkItems' => Document::checklistItems(),
            'action' => admin_url('/documents/' . (int)$doc['id']), 'back' => $back,
        ], $status);
    }

    public function replace(array $params): string
    {
        $user = $this->currentUser();
        $doc = $this->mustFind($params);
        $file = is_array($_FILES['file'] ?? null) ? $_FILES['file'] : null;
        $media = null;
        try {
            $media = (new DocumentUploader())->handle($file, (int)$user['id'], DocumentUploader::PAGE_TYPES);
            $old = Document::replaceFile((int)$doc['id'], (int)$media['id']);
            Audit::log((int)$user['id'], 'documents.replace', 'documents', (int)$doc['id']);
        } catch (UploadException $e) {
            Flash::set('error', 'documents.flash.replace_failed', ['reason' => $e->userMessage()]);
            redirect($this->back());
        } catch (\Throwable $e) {
            ErrorHandler::report($e);
            if ($media !== null) {
                Document::dropMedia((int)$media['id']);
            }
            Flash::set('error', 'documents.flash.replace_failed', ['reason' => t('documents.error.save')]);
            redirect($this->back());
        }
        if ($old !== null) {
            Document::dropMedia($old);
        }
        Flash::set('success', 'documents.flash.replaced');
        redirect($this->back());
    }

    /** Прикрепить или заменить PDF-версию Word/Excel (для показа на сайте; оригинал остаётся для скачивания). */
    public function attachPdf(array $params): string
    {
        $user = $this->currentUser();
        $doc = $this->mustFind($params);
        if (Document::ext($doc) === 'PDF') {
            Flash::set('error', 'documents.flash.pdf_not_needed');
            redirect($this->editUrl($doc));
        }
        $file = is_array($_FILES['pdf_file'] ?? null) ? $_FILES['pdf_file'] : null;
        $media = null;
        try {
            $media = (new DocumentUploader())->handle($file, (int)$user['id'], ['pdf']);
            $old = Document::setPdfVersion((int)$doc['id'], (int)$media['id']);
            Audit::log((int)$user['id'], 'documents.pdf_attach', 'documents', (int)$doc['id']);
        } catch (UploadException $e) {
            Flash::set('error', 'documents.flash.pdf_failed', ['reason' => $e->userMessage()]);
            redirect($this->editUrl($doc));
        } catch (\Throwable $e) {
            ErrorHandler::report($e);
            if ($media !== null) {
                Document::dropMedia((int)$media['id']);
            }
            Flash::set('error', 'documents.flash.pdf_failed', ['reason' => t('documents.error.save')]);
            redirect($this->editUrl($doc));
        }
        if ($old !== null) {
            Document::dropMedia($old);
        }
        Flash::set('success', 'documents.flash.pdf_attached');
        redirect($this->editUrl($doc));
    }

    public function removePdf(array $params): string
    {
        $user = $this->currentUser();
        $doc = $this->mustFind($params);
        $old = Document::setPdfVersion((int)$doc['id'], null);
        if ($old !== null) {
            Document::dropMedia($old);
        }
        Audit::log((int)$user['id'], 'documents.pdf_remove', 'documents', (int)$doc['id']);
        Flash::set('success', 'documents.flash.pdf_removed');
        redirect($this->editUrl($doc));
    }

    private function editUrl(array $doc): string
    {
        return admin_url('/documents/' . (int)$doc['id'] . '/edit');
    }

    public function delete(array $params): string
    {
        $user = $this->currentUser();
        $row = Document::delete((int)($params['id'] ?? 0), static fn(array $r) => Audit::log((int)$user['id'], 'documents.delete', 'documents', (int)$r['id']));
        if ($row === null) {
            abort(404);
        }
        Flash::set('success', 'documents.flash.deleted');
        redirect($this->back());
    }

    public function move(array $params): string
    {
        $user = $this->currentUser();
        $doc = $this->mustFind($params);
        $dir = self::post('dir') === 'up' ? -1 : 1;
        if (Document::move((int)$doc['id'], $dir)) {
            Audit::log((int)$user['id'], 'documents.move', 'documents', (int)$doc['id']);
            Flash::set('success', 'documents.flash.moved');
        }
        redirect($this->back());
    }

    // ------------------------------------------------------------------ служебное

    private function values(): array
    {
        $v = [];
        foreach (['title', 'title_kk', 'description', 'description_kk', 'checklist_key', 'doc_date', 'valid_until', 'view_mode', 'allow_download'] as $k) {
            $v[$k] = self::post($k);
        }
        $v['page_id'] = (int)self::post('page_id');
        return $v;
    }

    private function pageParam(array $pages): int
    {
        $raw = $_GET['page'] ?? '';
        $id = is_string($raw) && preg_match('/^\d{1,9}$/', $raw) ? (int)$raw : 0;
        foreach ($pages as $p) {
            if ((int)$p['id'] === $id) {
                return $id;
            }
        }
        return 0;
    }

    /** Куда вернуться после действия: на экран страницы (back_page) или в общий список. */
    private function back(): string
    {
        $raw = $_POST['back_page'] ?? '';
        $id = is_string($raw) && preg_match('/^\d{1,9}$/', $raw) ? (int)$raw : 0;
        $page = $id > 0 ? Page::find($id) : null;
        if ($page !== null) {
            return Page::adminUrl($page) . (Page::isAttestation($page) ? '#att-files' : '#page-docs');
        }
        return admin_url('/documents');
    }

    private function mustFind(array $params): array
    {
        $row = Document::find((int)($params['id'] ?? 0));
        if ($row === null) {
            abort(404);
        }
        return $row;
    }

    public static function fmt(string $ymd): string
    {
        $d = \DateTimeImmutable::createFromFormat('!Y-m-d', substr($ymd, 0, 10));
        return $d ? $d->format('d.m.Y') : $ymd;
    }
}
