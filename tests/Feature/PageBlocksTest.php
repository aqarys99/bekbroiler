<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use App\Core\DocumentUploader;
use App\Core\HtmlSanitizer;
use App\Core\Installer;
use App\Core\Router;
use App\Media\MediaInUseException;
use App\Models\Attestation;
use App\Models\Document;
use App\Models\Media;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\StarterContent;
use App\Site\SiteMenu;
use Tests\TestCase;

/** Блоки файлов (описание, способ показа, запрет скачивания, PDF-версия), фотогалерея страницы, раздел «Аттестация», стартовый набор. */
final class PageBlocksTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->freshDatabase();
        \App\Core\Config::set(['base_path' => '']);
        \App\Site\Ctx::init('ru');
    }

    private function uploader(): DocumentUploader
    {
        return new DocumentUploader($this->tempDir(), static fn(string $f): bool => is_file($f), static fn(string $a, string $b): bool => copy($a, $b));
    }

    private function file(string $ext, string $name = 'doc'): array
    {
        $f = $this->tempDir() . '/' . bin2hex(random_bytes(4)) . '.' . $ext;
        if ($ext === 'pdf') {
            file_put_contents($f, "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF " . bin2hex(random_bytes(4)));
        } else {
            $z = new \ZipArchive();
            $z->open($f, \ZipArchive::CREATE);
            $z->addFromString('[Content_Types].xml', '<Types/>');
            $z->addFromString($ext === 'xlsx' ? 'xl/workbook.xml' : 'word/document.xml', '<w/>');
            $z->close();
        }
        return ['name' => $name . '.' . $ext, 'type' => '', 'tmp_name' => $f, 'error' => UPLOAD_ERR_OK, 'size' => filesize($f)];
    }

    private function pageId(string $title = 'Страница'): int
    {
        return Page::create(['slug' => Page::uniqueSlug(Page::slugFromTitle($title)), 'title' => $title, 'title_kk' => '', 'body' => '', 'body_kk' => '', 'is_published' => 1]);
    }

    private function data(int $pageId, array $over = []): array
    {
        return Document::prepare($over + ['title' => 'Файл', 'page_id' => (string)$pageId], true)['data'];
    }

    public function testPrepareDescriptionModeAndDownloadSwitch(): void
    {
        $pid = $this->pageId();
        $d = Document::prepare(['title' => 'A', 'page_id' => (string)$pid, 'description' => ' Кратко ', 'description_kk' => 'Қысқа', 'view_mode' => 'book', 'allow_download' => '0'], true);
        $this->assertSame([], $d['errors']);
        $this->assertSame(['Кратко', 'Қысқа', 'book', 0], [$d['data']['description'], $d['data']['description_kk'], $d['data']['view_mode'], $d['data']['allow_download']]);
        $this->assertSame(1, Document::prepare(['title' => 'A', 'page_id' => (string)$pid], true)['data']['allow_download'], 'по умолчанию скачивание включено');
        $this->assertSame(1, Document::prepare(['title' => 'A', 'page_id' => (string)$pid, 'view_mode' => 'download', 'allow_download' => '0'], true)['data']['allow_download'], '«Только скачать» — скачивание всегда включено');
        $long = Document::prepare(['title' => 'A', 'page_id' => (string)$pid, 'description' => str_repeat('я', 501)], true);
        $this->assertArrayHasKey('description', $long['errors']);
    }

    public function testWordWithoutPdfIsDownloadOnlyAndPdfVersionEnablesViewing(): void
    {
        $pid = $this->pageId();
        $id = Document::createFromUpload($this->data($pid, ['view_mode' => 'book', 'allow_download' => '0']), $this->file('docx'), null, null, $this->uploader());
        $row = Document::find($id);
        $this->assertSame('download', $row['view_mode']);
        $this->assertSame(1, (int)$row['allow_download']);
        $this->assertNull(Document::findPublishedViewable($id));
        $this->assertNotNull(Document::findDownloadable($id));

        $pdf = $this->uploader()->handle($this->file('pdf'), null, ['pdf']);
        Document::setPdfVersion($id, (int)$pdf['id']);
        Document::update($id, ['view_mode' => 'book', 'allow_download' => 0], true);
        $view = Document::findPublishedViewable($id);
        $this->assertNotNull($view);
        $this->assertStringEndsWith('.pdf', $view['url']);
        $this->assertSame((string)$pdf['path'], substr($view['url'], -strlen((string)$pdf['path'])));
        $this->assertNull(Document::findDownloadable($id), 'скачивание запрещено — оригинал не отдаётся');

        // снимаем PDF-версию: снова только скачать
        Document::setPdfVersion($id, null);
        $row = Document::find($id);
        $this->assertSame(['download', 1], [$row['view_mode'], (int)$row['allow_download']]);
    }

    public function testCreateWithPdfVersionAndMediaUsage(): void
    {
        $pid = $this->pageId();
        $id = Document::createFromUpload($this->data($pid, ['view_mode' => 'reader']), $this->file('xlsx'), $this->file('pdf'), null, $this->uploader());
        $row = Document::find($id);
        $this->assertSame('reader', $row['view_mode']);
        $this->assertNotNull($row['pdf_media_id']);
        $usages = Media::usages((int)$row['pdf_media_id']);
        $this->assertCount(1, $usages);
        $this->assertSame('documents', $usages[0]['source']);
        $this->expectException(MediaInUseException::class);
        Media::delete((int)$row['pdf_media_id']);
    }

    public function testDeleteDocumentDropsBothFiles(): void
    {
        $pid = $this->pageId();
        $id = Document::createFromUpload($this->data($pid), $this->file('docx'), $this->file('pdf'), null, $this->uploader());
        $row = Document::find($id);
        Document::delete($id);
        $this->assertNull(Media::find((int)$row['media_id']));
        $this->assertNull(Media::find((int)$row['pdf_media_id']));
    }

    public function testSiteListingHidesDownloadWhenForbidden(): void
    {
        $pid = $this->pageId();
        $id = Document::createFromUpload($this->data($pid, ['view_mode' => 'reader', 'allow_download' => '0']), $this->file('pdf'), null, null, $this->uploader());
        $docs = Document::publishedForPage($pid);
        $this->assertCount(1, $docs);
        $this->assertFalse($docs[0]['can_download']);
        $this->assertSame('', $docs[0]['url']);
        $this->assertTrue($docs[0]['can_view']);
        $this->assertNull(Document::findDownloadable($id));
    }

    public function testPageGalleryAlbumAndPhotosAndUsage(): void
    {
        $m1 = Media::create(['type' => 'image', 'original_name' => 'a.jpg', 'path' => 'images/a.jpg', 'mime' => 'image/jpeg', 'size' => 1, 'source_size' => 1, 'variants' => '{}']);
        $m2 = Media::create(['type' => 'image', 'original_name' => 'b.jpg', 'path' => 'images/b.jpg', 'mime' => 'image/jpeg', 'size' => 1, 'source_size' => 1, 'variants' => '{}']);
        $prep = Page::prepare(['title' => 'Галерея', 'is_published' => '1', 'photos' => [(string)$m1, (string)$m2, '999999', (string)$m1]], false);
        $this->assertSame([], $prep['errors']);
        $this->assertSame([$m1, $m2], $prep['data']['photos']);
        $id = Page::create($prep['data']);
        $this->assertSame([$m1, $m2], Page::photoIds($id));
        $this->assertCount(2, Page::gallery(Page::find($id)));
        $this->assertSame('pages', Media::usages($m1)[0]['source']);
        // порядок меняется при сохранении
        Page::setPhotos($id, [$m2]);
        $this->assertSame([$m2], Page::photoIds($id));
        $this->assertSame([], Media::usages($m1));
        // неопубликованный альбом на сайте не показывается
        Database::query("INSERT INTO albums (title, slug, is_published) VALUES ('Альбом', 'alb', 0)");
        $aid = (int)Database::fetchValue("SELECT id FROM albums WHERE slug = 'alb'");
        Database::query('UPDATE pages SET album_id = ? WHERE id = ?', [$aid, $id]);
        $this->assertCount(1, Page::gallery(Page::find($id)));
    }

    public function testBodyImageUsageAndTablesInBody(): void
    {
        $m = Media::create(['type' => 'image', 'original_name' => 'a.jpg', 'path' => 'images/a2.jpg', 'mime' => 'image/jpeg', 'size' => 1, 'source_size' => 1, 'variants' => '{}']);
        $html = HtmlSanitizer::clean('<p>Текст</p><table onclick="x()"><thead><tr><th>Имя</th></tr></thead><tbody><tr><td><a href="https://example.kz">ссылка</a></td></tr></tbody></table><p><img data-media-id="' . $m . '" src="x"></p>');
        $this->assertStringContainsString('<table>', $html);
        $this->assertStringNotContainsString('onclick', $html);
        $this->assertStringContainsString('<th>Имя</th>', $html);
        $this->assertStringContainsString('data-media-id="' . $m . '"', $html);
        $pid = Page::create(['slug' => 'tbl', 'title' => 'Т', 'title_kk' => '', 'body' => $html, 'body_kk' => '', 'is_published' => 1]);
        $u = Media::usages($m);
        $this->assertCount(1, $u);
        $this->assertStringContainsString('/pages/' . $pid, $u[0]['url']);
    }

    public function testMigrationRemovedEmptyDuplicateAndAttestationRouteReserved(): void
    {
        $this->assertNull(Database::fetchValue("SELECT id FROM pages WHERE slug = 'attestatsiya'"));
        $this->assertTrue(Page::slugTaken('attestatsiya'));
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        $res = $r->resolve('GET', '/ru/attestatsiya');
        $this->assertNotNull($res);
        $res = $r->resolve('GET', '/kk/dokumenty/5/skachat');
        $this->assertNotNull($res);
    }

    public function testAttestationMenuGroupLinksToSectionPage(): void
    {
        $menu = SiteMenu::build('main', [], '');
        $att = null;
        foreach ($menu as $it) {
            if ($it['label'] === 'Аттестация') {
                $att = $it;
            }
        }
        $this->assertNotNull($att);
        $this->assertSame('/ru/attestatsiya', $att['url']);
        $this->assertFalse($att['group']);
        $this->assertNotEmpty($att['children']);
    }

    public function testStarterContentOnlyForNewInstall(): void
    {
        // свежая база после миграций стартовых страниц «О садике» не содержит
        $this->assertNull(Database::fetchValue("SELECT id FROM pages WHERE slug = 'istoriya'"));
        StarterContent::apply();
        foreach (['istoriya', 'missiya-i-celi', 'dokumenty-uchrezhdeniya', 'gossimvolika'] as $slug) {
            $this->assertNotNull(Database::fetchValue('SELECT id FROM pages WHERE slug = ?', [$slug]), $slug);
        }
        $titles = array_column(Attestation::pages(), 'title');
        $this->assertSame(['Самооценка', 'Нормативные документы', 'Учебные планы', 'Материально-техническая база', 'Кадровое обеспечение', 'Отчёты'], $titles);
        $about = null;
        foreach (MenuItem::tree('main') as $it) {
            if ($it['type'] === 'group' && $it['title_ru'] === 'О садике') {
                $about = $it;
            }
        }
        $this->assertNotNull($about);
        $this->assertCount(5, $about['children']);
        // повторный вызов ничего не дублирует среди страниц «О садике»
        StarterContent::apply();
        $this->assertSame(1, (int)Database::fetchValue("SELECT COUNT(*) FROM pages WHERE slug = 'istoriya'"));
    }

    public function testAttestationDescriptionSaved(): void
    {
        $prep = Attestation::prepare(['title' => 'Раздел', 'description' => 'Описание', 'description_kk' => 'Сипаттама', 'is_published' => '1']);
        $id = Attestation::create($prep['data'], true);
        $this->assertSame(['Описание', 'Сипаттама'], [Page::find($id)['description'], Page::find($id)['description_kk']]);
        Attestation::update($id, Attestation::prepare(['title' => 'Раздел', 'description' => 'Новое', 'is_published' => '1'], Page::find($id))['data']);
        $this->assertSame('Новое', Page::find($id)['description']);
        $card = null;
        foreach (Page::publishedAttestation() as $p) {
            if ((int)$p['id'] === $id) {
                $card = $p;
            }
        }
        $this->assertNotNull($card);
    }
}
