<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Database;
use App\Core\Guard;
use App\Core\Router;
use App\Media\HomeUsageProvider;
use App\Models\HomePage;
use App\Models\HomeSlide;
use Tests\TestCase;

/** Главная страница из блоков: порядок, показ, слайды, приветствие, цифры, ссылки, связь с медиатекой. */
final class HomePageTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->freshDatabase();
    }

    private function image(string $name = 'a.jpg'): int
    {
        $name = bin2hex(random_bytes(4)) . $name;
        return Database::insert('media', ['type' => 'image', 'original_name' => $name, 'path' => 'x/' . $name, 'mime' => 'image/jpeg',
            'size' => 5, 'source_size' => 5, 'variants' => '{}']);
    }

    private function slide(array $over = []): array
    {
        return HomeSlide::prepare($over + ['photo_media_id' => (string)$this->image(), 'title' => 'Заголовок', 'is_published' => '1']);
    }

    public function testDefaultBlocks(): void
    {
        $keys = array_column(HomePage::blocks(), 'key');
        $this->assertSame(array_keys(HomePage::BLOCKS), array_values(array_intersect(array_keys(HomePage::BLOCKS), $keys)));
        $this->assertCount(10, $keys);
        $this->assertSame(3, HomePage::newsCount());
        $this->assertCount(3, HomePage::links());
    }

    public function testToggleAndOrder(): void
    {
        $this->assertTrue(HomePage::setEnabled('groups', false));
        $this->assertNotContains('groups', HomePage::forSite()['order']);
        $this->assertFalse(HomePage::setEnabled('nope', false));
        $this->assertTrue(HomePage::move('contacts', -1));
        $keys = array_column(HomePage::blocks(), 'key');
        $this->assertSame(['contacts', 'albums'], array_slice($keys, -2));
        $this->assertFalse(HomePage::move('slider', -1));
        $this->assertTrue(HomePage::setOrder(['contacts', 'slider', 'bogus']));
        $keys = array_column(HomePage::blocks(), 'key');
        $this->assertSame(['contacts', 'slider'], array_slice($keys, 0, 2));
        $this->assertCount(10, $keys);
    }

    public function testSlideValidationAndLimit(): void
    {
        $this->assertSame([], $this->slide()['errors']);
        $this->assertArrayHasKey('photo_media_id', HomeSlide::prepare(['title' => 'x'])['errors']);
        $this->assertArrayHasKey('title', $this->slide(['title' => ''])['errors']);
        $this->assertArrayHasKey('btn_url', $this->slide(['btn_text' => 'Go'])['errors']);
        $this->assertArrayHasKey('btn_url', $this->slide(['btn_url' => 'javascript:alert(1)'])['errors']);
        $this->assertSame([], $this->slide(['btn_text' => 'Go', 'btn_url' => '/novosti'])['errors']);
        for ($i = 0; $i < HomeSlide::MAX; $i++) {
            HomeSlide::create($this->slide()['data']);
        }
        $this->assertFalse(HomeSlide::canAdd());
        $this->expectException(\RuntimeException::class);
        HomeSlide::create($this->slide()['data']);
    }

    public function testUnpublishedSlidesHiddenFromSite(): void
    {
        HomeSlide::create($this->slide()['data']);
        HomeSlide::create($this->slide(['is_published' => '0'])['data']);
        $this->assertCount(1, HomePage::forSite()['slides']);
        HomePage::setEnabled('slider', false);
        $this->assertSame([], HomePage::forSite()['slides']);
    }

    public function testGreeting(): void
    {
        $this->assertArrayHasKey('body', HomePage::prepareGreeting(['name' => 'X'])['errors']);
        $mid = $this->image('g.jpg');
        $res = HomePage::prepareGreeting(['body' => '<p>Привет</p><script>alert(1)</script>', 'photo_media_id' => (string)$mid, 'more_url' => '/o-nas']);
        $this->assertSame([], $res['errors']);
        $this->assertStringNotContainsString('script', $res['data']['body']);
        HomePage::saveGreeting($res['data']);
        $this->assertNotNull(HomePage::forSite()['greeting']);
        $this->assertArrayHasKey('more_url', HomePage::prepareGreeting(['body' => 'a', 'more_url' => 'ftp://x'])['errors']);
        $this->assertArrayHasKey('photo_media_id', HomePage::prepareGreeting(['body' => 'a', 'photo_media_id' => '99999'])['errors']);
    }

    public function testAboutNumbers(): void
    {
        $row = static fn(string $v, string $l): array => [$v, $l];
        $in = ['text' => 'Текст', 'num_value' => ['1', '2'], 'num_label' => ['а', 'б']];
        $this->assertArrayHasKey('numbers', HomePage::prepareAbout($in)['errors']);
        $in = ['num_value' => ['1', '2', '3', '4', '5'], 'num_label' => ['а', 'б', 'в', 'г', 'д']];
        $this->assertArrayHasKey('numbers', HomePage::prepareAbout($in)['errors']);
        $in = ['num_value' => ['1', '2', '', '4'], 'num_label' => ['а', '', '', 'г']];
        $res = HomePage::prepareAbout($in);
        $this->assertArrayHasKey('numbers', $res['errors']);
        $this->assertSame([1 => t('home.about.error.row')], $res['row_errors']);
        $ok = HomePage::prepareAbout(['text' => 'T', 'num_value' => ['18', '437', '62'], 'num_label' => ['групп', 'детей', 'человек'], 'num_label_kk' => ['топ', '', '']]);
        $this->assertSame([], $ok['errors']);
        HomePage::saveAbout($ok['text'], $ok['text_kk'], $ok['rows']);
        $site = HomePage::forSite();
        $this->assertCount(3, $site['numbers']);
        $this->assertSame('T', $site['about']['text']);
    }

    public function testLinks(): void
    {
        $res = HomePage::prepareLinks(['link_title' => ['A', 'B'], 'link_title_kk' => ['', ''], 'link_url' => ['/a', 'https://x.kz/y'], 'link_icon' => ['book', 'bogus']]);
        $this->assertSame([], $res['errors']);
        $this->assertSame('file', $res['rows'][1]['icon']);
        HomePage::saveLinks($res['rows']);
        $this->assertSame(['A', 'B'], array_column(HomePage::links(), 'title'));
        $bad = HomePage::prepareLinks(['link_title' => ['A'], 'link_url' => ['javascript:x']]);
        $this->assertNotSame([], $bad['errors']);
        $many = array_fill(0, 7, 'x');
        $this->assertArrayHasKey('links', HomePage::prepareLinks(['link_title' => $many, 'link_url' => array_fill(0, 7, '/x')])['errors']);
        HomePage::saveLinks([]);
        $this->assertSame([], HomePage::links());
    }

    public function testNewsCount(): void
    {
        $this->assertArrayHasKey('count', HomePage::prepareNews(['count' => '0'])['errors']);
        $this->assertArrayHasKey('count', HomePage::prepareNews(['count' => '99'])['errors']);
        $this->assertArrayHasKey('count', HomePage::prepareNews(['count' => 'x'])['errors']);
        HomePage::saveNewsCount(5);
        $this->assertSame(5, HomePage::forSite()['news_count']);
    }

    public function testMediaUsage(): void
    {
        $mid = $this->image('s.jpg');
        $gid = $this->image('g.jpg');
        HomeSlide::create(HomeSlide::prepare(['photo_media_id' => (string)$mid, 'title' => 'Слайд'])['data']);
        HomePage::saveGreeting(HomePage::prepareGreeting(['body' => 'x', 'photo_media_id' => (string)$gid])['data']);
        $u = (new HomeUsageProvider())->find([$mid, $gid, 999]);
        $this->assertCount(1, $u[$mid]);
        $this->assertCount(1, $u[$gid]);
        $this->assertArrayNotHasKey(999, $u);
        $this->expectException(\PDOException::class);
        Database::query('DELETE FROM media WHERE id = ?', [$mid]);
    }

    public function testRoutesOwnerOnly(): void
    {
        $router = new Router();
        (require dirname(__DIR__, 2) . '/app/routes.php')($router);
        $found = 0;
        foreach ($router->routes() as $r) {
            if (str_contains($r['pattern'], '/home')) {
                $found++;
                $this->assertSame('home', Guard::sectionOf($r['handler']), $r['pattern']);
            }
        }
        $this->assertGreaterThan(15, $found);
    }
}
