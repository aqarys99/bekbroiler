<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Config;
use App\Core\Database;
use App\Core\RedirectException;
use App\Core\Router;
use App\Models\Settings;
use App\Models\ThemeString;
use App\Site\Ctx;
use App\Site\Theme;
use Tests\TestCase;

/** Языки сайта: адреса /kk /ru, редиректы, фоллбек и переопределение строк темы («Переводы»). */
final class SiteLangTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::reset();
        Config::set(['base_path' => '']);
        $this->freshDatabase();
        Theme::resetStringCache();
        Ctx::init('ru');
        Settings::set('theme', 'atameken');
    }

    protected function tearDown(): void
    {
        Theme::resetStringCache();
        Ctx::init('ru');
        parent::tearDown();
    }

    private function router(): Router
    {
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        return $r;
    }

    private function redirectOf(string $path, string $query = ''): RedirectException
    {
        $_SERVER['REQUEST_URI'] = $path . ($query !== '' ? '?' . $query : '');
        $_SERVER['QUERY_STRING'] = $query;
        $res = $this->router()->resolve('GET', $path);
        try {
            ($res['handler'])($res['params'] ?? []);
        } catch (RedirectException $e) {
            return $e;
        }
        $this->fail('Ожидался redirect');
    }

    public function testUrlsAlwaysHaveLanguagePrefix(): void
    {
        $this->assertSame('/ru', Ctx::url('/', [], 'ru'));
        $this->assertSame('/kk/novosti', Ctx::url('/novosti', [], 'kk'));
        $this->assertSame('/ru/novosti?page=2', Ctx::url('/novosti', ['page' => 2], 'ru'));
        $this->assertSame(['kk', '/dokumenty/5'], Ctx::pathOf('/kk/dokumenty/5'));
        $this->assertSame(['ru', '/'], Ctx::pathOf('/ru'));
    }

    public function testRootRedirectsToDefaultLanguage(): void
    {
        $e = $this->redirectOf('/');
        $this->assertSame('/kk', $e->url);
        $this->assertSame(302, $e->status);
        Settings::set('default_lang', 'ru');
        $this->assertSame('/ru', $this->redirectOf('/')->url);
        Settings::set('default_lang', 'kk');
        Settings::set('kk_enabled', false);
        $this->assertSame('/ru', $this->redirectOf('/')->url);
    }

    public function testLegacyUrlsRedirectPermanentlyToRu(): void
    {
        $e = $this->redirectOf('/novosti');
        $this->assertSame([301, '/ru/novosti'], [$e->status, $e->url]);
        $this->assertSame('/ru/novosti/abc?page=2', $this->redirectOf('/novosti/abc', 'page=2')->url);
        $this->assertSame('/ru/o-nas', $this->redirectOf('/o-nas')->url);
        $this->assertSame('/ru/kontakty', $this->redirectOf('/kontakty')->url);
    }

    public function testThemeStringOverrideAndReset(): void
    {
        $orig = ThemeString::fileStrings('kk')['nav.news'];
        Ctx::init('kk');
        $this->assertSame($orig, tt('nav.news'));
        $this->assertSame([], ThemeString::save('nav.news', ['kk' => 'Жаңалықтар!', 'ru' => 'Наши новости']));
        $this->assertSame('Жаңалықтар!', tt('nav.news'));
        Ctx::init('ru');
        $this->assertSame('Наши новости', tt('nav.news'));
        $rows = ThemeString::rows(null, 'наши новости');
        $this->assertArrayHasKey('nav.news', $rows);
        $this->assertTrue($rows['nav.news']['ru']['custom']);
        $this->assertSame($orig, $rows['nav.news']['kk']['file']);
        ThemeString::reset('nav.news');
        Ctx::init('kk');
        $this->assertSame($orig, tt('nav.news'));
        $this->assertSame(0, (int)Database::fetchValue('SELECT COUNT(*) FROM theme_strings'));
    }

    public function testThemeStringValidation(): void
    {
        $this->assertSame(['translations.error.key'], ThemeString::save('no.such.key', ['kk' => 'x']));
        $this->assertSame(['translations.error.length'], ThemeString::save('nav.news', ['kk' => str_repeat('я', 2001)]));
        $withPh = array_keys(array_filter(ThemeString::fileStrings('ru'), static fn(string $v): bool => preg_match('/:[a-z_]+/', $v) === 1));
        $this->assertNotEmpty($withPh);
        $this->assertSame(['translations.error.placeholder'], ThemeString::save($withPh[0], ['ru' => 'без подстановки']));
        // пустое значение — сброс правки языка
        ThemeString::save('nav.news', ['kk' => 'A']);
        ThemeString::save('nav.news', ['kk' => '']);
        $this->assertSame(0, (int)Database::fetchValue('SELECT COUNT(*) FROM theme_strings'));
    }

    public function testContentFallbackToMainLanguage(): void
    {
        $row = ['title' => 'Рус', 'title_kk' => ''];
        Ctx::init('kk');
        $this->assertSame('Рус', Ctx::pick($row, 'title'));
        Ctx::init('ru');
        $this->assertSame('Қаз', Ctx::pick(['title' => '', 'title_kk' => 'Қаз'], 'title'));
    }
}
