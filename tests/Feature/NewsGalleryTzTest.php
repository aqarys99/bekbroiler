<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\Admin\GalleryController;
use App\Controllers\Admin\NewsRubricsController;
use App\Core\Config;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Router;
use App\Core\SiteCache;
use App\Core\VideoLink;
use App\Models\Album;
use App\Models\News;
use App\Models\NewsRubric;
use App\Models\Settings;
use App\Site\Ctx;
use App\Site\Theme;
use Tests\AuthTestCase;
use Tests\Support\NewsHelpers;

/** ТЗ разд. 6–7: рубрики, видео, привязка альбомов к новости, лимит 100 фото, порядок альбомов, страницы сайта. */
final class NewsGalleryTzTest extends AuthTestCase
{
    use NewsHelpers;

    protected function setUp(): void
    {
        parent::setUp();
        Config::set(['base_path' => '']);
        Theme::resetStringCache();
        Settings::set('theme', 'atameken');
        Ctx::init('ru');
        $_GET = [];
    }

    protected function tearDown(): void
    {
        $_GET = [];
        $this->clock(null);
        Theme::resetStringCache();
        Ctx::init('ru');
        parent::tearDown();
    }

    private function site(string $path): string
    {
        $_SERVER['REQUEST_URI'] = $path;
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        SiteCache::flush();
        $res = $r->resolve('GET', explode('?', $path)[0]);
        return (string)($res['handler'])($res['params'] ?? []);
    }

    public function testDefaultRubricsSeededAndCrud(): void
    {
        $this->assertSame(['Мероприятия', 'Объявления', 'Достижения'], array_values(NewsRubric::options()));
        $bad = NewsRubric::prepare(['name' => ' мероприятия ']);
        $this->assertArrayHasKey('name', $bad['errors']); // дубль без учёта регистра
        $this->assertArrayHasKey('name', NewsRubric::prepare(['name' => ''])['errors']);
        $ok = NewsRubric::prepare(['name' => 'Конкурсы', 'name_kk' => 'Байқаулар']);
        $this->assertSame([], $ok['errors']);
        $id = NewsRubric::create($ok['data']);
        NewsRubric::update($id, ['name' => 'Конкурсы!', 'name_kk' => 'Байқау']);
        $this->assertSame('Конкурсы!', NewsRubric::find($id)['name']);
        $this->assertSame('Байқау', NewsRubric::label(NewsRubric::find($id), true));
        $this->assertTrue(NewsRubric::delete($id));
    }

    public function testRubricInUseCannotBeDeletedAndFilterWorks(): void
    {
        $rid = array_key_first(NewsRubric::options());
        $other = array_key_last(NewsRubric::options());
        $a = $this->create(['title_ru' => 'Про праздник', 'rubric_id' => (string)$rid]);
        $this->create(['title_ru' => 'Про объявление', 'rubric_id' => (string)$other]);
        $this->create(['title_ru' => 'Без рубрики']);
        $this->assertFalse(NewsRubric::delete($rid));
        $this->assertSame(1, NewsRubric::usageCount($rid));
        $this->assertSame($rid, (int)News::find($a['id'])['rubric_id']);

        $this->assertSame(3, News::published()['total']);
        $res = News::published(1, 9, $rid);
        $this->assertSame(1, $res['total']);
        $this->assertSame('Про праздник', $res['items'][0]['title']);
        // неизвестная рубрика сохраняется как «без рубрики»
        $b = $this->create(['title_ru' => 'Левая', 'rubric_id' => '99999']);
        $this->assertNull(News::find($b['id'])['rubric_id']);
    }

    public function testVideoLinkValidation(): void
    {
        $yt = VideoLink::parse('https://youtu.be/dQw4w9WgXcQ');
        $this->assertSame('youtube', $yt['kind']);
        $ig = VideoLink::parse('instagram.com/reel/Cabc123XYZ/?igsh=1');
        $this->assertSame(['instagram', 'https://www.instagram.com/reel/Cabc123XYZ/'], [$ig['kind'], $ig['url']]);
        $this->assertNull(VideoLink::parse('https://evil.example/watch?v=dQw4w9WgXcQ'));
        $this->assertNull(VideoLink::parse('javascript:alert(1)'));
        $this->assertNull(VideoLink::parse('https://www.youtube.com/@Atameken.baqshasy'));

        $prep = News::prepare($this->form(['video_url' => 'https://evil.example/x']), null);
        $this->assertArrayHasKey('video_url', $prep['errors']);
        $prep = News::prepare($this->form(['video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5']), null);
        $this->assertSame('https://www.youtube.com/watch?v=dQw4w9WgXcQ', $prep['data']['video_url']);
        // автосохранение молча отбрасывает мусор
        $auto = News::prepare($this->form(['video_url' => 'мусор']), null, false, 'draft');
        $this->assertSame([], $auto['errors']);
        $this->assertSame('', $auto['data']['video_url']);
    }

    public function testNewsPageShowsVideoRubricAndLinkedAlbum(): void
    {
        $rid = array_key_first(NewsRubric::options());
        $n = $this->create(['title_ru' => 'Видео-новость', 'rubric_id' => (string)$rid, 'video_url' => 'https://youtu.be/dQw4w9WgXcQ', 'photos' => [$this->photo(), $this->photo()]]);
        $aid = Album::create(Album::prepare(['title' => 'Альбом к новости', 'news_id' => (string)$n['id'], 'is_published' => '1'])['data'], null);
        Album::addMedia($aid, [$this->photo()]);
        $this->assertSame((int)$n['id'], (int)Album::find($aid)['news_id']);
        $html = $this->site('/ru/novosti/' . $n['slug']);
        $this->assertStringContainsString('data-video-yt="dQw4w9WgXcQ"', $html);
        $this->assertStringContainsString('data-testid="news-rubric"', $html);
        $this->assertStringContainsString('data-testid="news-albums"', $html);
        $this->assertStringContainsString('Альбом к новости', $html);
        $this->assertStringContainsString('data-lb="news"', $html);

        $ig = $this->create(['title_ru' => 'Инста', 'video_url' => 'https://www.instagram.com/p/Cabc123XYZ/']);
        $this->assertStringContainsString('data-testid="news-video-instagram"', $this->site('/ru/novosti/' . $ig['slug']));
    }

    public function testNewsListFilterAndPaginationKeepRubric(): void
    {
        $rids = array_keys(NewsRubric::options());
        for ($i = 1; $i <= 11; $i++) {
            $this->create(['title_ru' => "Событие $i", 'rubric_id' => (string)$rids[0]]);
        }
        $this->create(['title_ru' => 'Объявление один', 'rubric_id' => (string)$rids[1]]);
        $_GET = [];
        $all = $this->site('/ru/novosti');
        $this->assertSame(9, substr_count($all, 'data-testid="news-card"'));
        $this->assertStringContainsString('data-testid="news-rubrics"', $all);
        $_GET = ['rubric' => (string)$rids[0]];
        $f = $this->site('/ru/novosti?rubric=' . $rids[0]);
        $this->assertSame(9, substr_count($f, 'data-testid="news-card"'));
        $this->assertStringNotContainsString('Объявление один', $f);
        $this->assertStringContainsString('rubric=' . $rids[0] . '&amp;page=2', $f);
        $_GET = ['rubric' => (string)$rids[0], 'page' => '2'];
        $p2 = $this->site('/ru/novosti?rubric=' . $rids[0] . '&page=2');
        $this->assertSame(2, substr_count($p2, 'data-testid="news-card"'));
        $_GET = ['rubric' => (string)$rids[1]];
        $this->assertSame(1, substr_count($this->site('/ru/novosti?rubric=' . $rids[1]), 'data-testid="news-card"'));
        $_GET = ['rubric' => '9999'];   // неизвестная рубрика = без фильтра
        $this->assertSame(9, substr_count($this->site('/ru/novosti?rubric=9999'), 'data-testid="news-card"'));
    }

    public function testNewsCoverFallsBackToFirstPhoto(): void
    {
        $p1 = $this->photo();
        $n = $this->create(['title_ru' => 'Фото', 'photos' => [$p1, $this->photo()]]);
        $this->assertSame($p1, (int)News::find($n['id'])['effective_cover']['id']);
        $this->assertSame($p1, (int)News::published()['items'][0]['cover']['id']);
    }

    public function testAlbumLimit100AndNewsLink(): void
    {
        $aid = Album::create(Album::prepare(['title' => 'Большой'])['data'], null);
        $ids = [];
        for ($i = 0; $i < 102; $i++) {
            $ids[] = $this->photo();
        }
        $added = Album::addMedia($aid, $ids);
        $this->assertCount(Album::MAX_PHOTOS, $added);
        $this->assertSame(0, Album::room($aid));
        $this->assertSame([], Album::addMedia($aid, [$this->photo()]));
        $this->assertSame(Album::MAX_PHOTOS, (int)Database::fetchValue('SELECT COUNT(*) FROM album_media WHERE album_id = ?', [$aid]));
    }

    public function testAlbumsOrderAndNewsAlbumSelection(): void
    {
        $a = Album::create(Album::prepare(['title' => 'А', 'is_published' => '1'])['data'], null);
        $b = Album::create(Album::prepare(['title' => 'Б', 'is_published' => '1'])['data'], null);
        $c = Album::create(Album::prepare(['title' => 'В', 'is_published' => '1'])['data'], null);
        $this->assertSame([$c, $b, $a], array_map(static fn($r) => (int)$r['id'], Album::all())); // новый — первым
        Album::reorderAlbums([$a, $c]);                                                         // пропущенный остаётся в конце
        $this->assertSame([$a, $c, $b], array_map(static fn($r) => (int)$r['id'], Album::all()));
        $this->assertSame([$a, $c, $b], array_map(static fn($r) => (int)$r['id'], Album::published()));
        $n = $this->create(['title_ru' => 'Н']);
        Album::setNewsAlbums((int)$n['id'], [$b, $c]);
        $this->assertSame([$c, $b], array_map(static fn($r) => (int)$r['id'], Album::forNews((int)$n['id'])));
        Album::setNewsAlbums((int)$n['id'], [$a]);
        $this->assertSame([$a], array_map(static fn($r) => (int)$r['id'], Album::forNews((int)$n['id'])));
        // привязка к несуществующей новости отбрасывается
        $this->assertNull(Album::prepare(['title' => 'X', 'news_id' => '9999'])['data']['news_id']);
    }

    public function testRubricRoutesGuardedAsEditor(): void
    {
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        $seen = 0;
        foreach ($r->routes() as $route) {
            if (str_contains($route['pattern'], '/admin/news/rubrics') || str_contains($route['pattern'], '/admin/gallery/order')) {
                $seen++;
                $this->assertContains(Guard::sectionOf($route['handler']), ['news', 'gallery'], $route['pattern']);
            }
        }
        $this->assertSame(5, $seen);
    }
}
