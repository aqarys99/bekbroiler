<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Core\Config;
use App\Core\Database;
use App\Core\Menu;
use App\Core\Migrator;
use App\Core\Permissions;
use App\Core\SettingsValidator;
use App\Models\Media;
use App\Models\Page;
use App\Models\Settings;
use App\Site\Ctx;
use App\Site\Sections;
use App\Site\Theme;
use Tests\TestCase;

/** Задача H: SEO, цвета и шрифт темы, разделы сайта, неиспользуемые файлы, миграции. */
final class SiteSettingsExtrasTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Config::reset();
        Config::set(['base_path' => '']);
        $this->freshDatabase();
        Settings::reset();
        Ctx::init('ru');
    }

    private function valid(array $over = []): array
    {
        return $over + ['site_name' => 'Садик', 'default_lang' => 'ru', 'kk_enabled' => '1'];
    }

    public function testSeoAndFooterSettingsValidation(): void
    {
        $r = SettingsValidator::validate($this->valid(['seo_title' => 'T', 'seo_description_kk' => 'D', 'footer_text' => 'F']));
        $this->assertSame([], $r['errors']);
        $this->assertSame('T', $r['values']['seo_title']);
        $this->assertSame('F', $r['values']['footer_text']);
        $long = SettingsValidator::validate($this->valid(['seo_title' => str_repeat('a', 121)]));
        $this->assertArrayHasKey('seo_title', $long['errors']);
    }

    public function testColorAndFontValidation(): void
    {
        $this->assertArrayHasKey('color2', SettingsValidator::validate($this->valid(['color2_custom' => 'red']))['errors']);
        $this->assertArrayHasKey('theme_font', SettingsValidator::validate($this->valid(['theme_font' => 'comic']))['errors']);
        $ok = SettingsValidator::validate($this->valid(['color2_custom' => '#0e8079', 'theme_font' => 'montserrat']));
        $this->assertSame('#0E8079', $ok['values']['color2']);
        $this->assertSame([], $ok['errors']);
    }

    public function testSectionsOffOnlyWhenFormSent(): void
    {
        $this->assertArrayNotHasKey('sections_off', SettingsValidator::validate($this->valid())['values']);
        $r = SettingsValidator::validate($this->valid(['sections_form' => '1', 'sections_on' => ['news', 'staff']]));
        $this->assertContains('videos', $r['values']['sections_off']);
        $this->assertNotContains('news', $r['values']['sections_off']);
    }

    public function testContrast(): void
    {
        $this->assertGreaterThan(20, Theme::contrast('#000000', '#FFFFFF'));
        $this->assertLessThan(4.5, Theme::contrast('#FFC531', '#FFFFFF'));
        $this->assertGreaterThanOrEqual(4.5, Theme::contrast('#C9441A', '#FFFFFF'));
    }

    public function testAtamekenCssVarsFollowSettings(): void
    {
        Settings::setMany(['theme' => 'atameken', 'color' => '#112233', 'color2' => '#445566', 'theme_font' => 'montserrat']);
        $css = Theme::cssVars();
        $this->assertStringContainsString('--accent:#112233', $css);
        $this->assertStringContainsString('--teal:#445566', $css);
        $this->assertStringContainsString('Montserrat', $css);
        $this->assertNotSame('', Theme::fontCssUrl());
        // тема без опций цвет2/шрифт не получает
        Settings::setMany(['theme' => 'sun']);
        $this->assertStringNotContainsString('--teal', Theme::cssVars());
        $this->assertSame('', Theme::fontCssUrl());
    }

    public function testSectionsOffHidesFromFlagsAndAdminMenu(): void
    {
        $this->assertTrue(Sections::isOn('videos'));
        Settings::set('sections_off', ['videos', 'achievements', 'bogus']);
        $this->assertSame(['videos', 'achievements'], Sections::off());
        $this->assertFalse(Sections::flags()['videos']);
        $menu = Menu::build(['id' => 1, 'role' => Permissions::SUPERADMIN], '/admin');
        $keys = [];
        foreach ($menu as $g) {
            foreach ($g['items'] as $i) {
                $keys[] = $i['key'];
            }
        }
        $this->assertNotContains('videos', $keys);
        $this->assertNotContains('achievements', $keys);
        $this->assertContains('news', $keys);
    }

    public function testPageSeoSavedAndLimited(): void
    {
        $prep = Page::prepare(['title' => 'Стр', 'seo_title' => 'SEO', 'seo_description_kk' => 'Сипаттама'], false);
        $this->assertSame([], $prep['errors']);
        $id = Page::create($prep['data']);
        $row = Page::find($id);
        $this->assertSame('SEO', $row['seo_title']);
        $this->assertSame('Сипаттама', $row['seo_description_kk']);
        $bad = Page::prepare(['title' => 'Стр', 'seo_title' => str_repeat('я', 121)], false);
        $this->assertArrayHasKey('seo_title', $bad['errors']);
    }

    private function image(): int
    {
        $n = bin2hex(random_bytes(4)) . '.jpg';
        return Database::insert('media', ['type' => 'image', 'original_name' => $n, 'path' => 'x/' . $n, 'mime' => 'image/jpeg',
            'size' => 5, 'source_size' => 5, 'variants' => '{}']);
    }

    public function testUnusedMediaListAndBulkDelete(): void
    {
        $used = $this->image();
        $free = $this->image();
        Settings::set('logo_media_id', $used);
        $list = Media::listUnused();
        $ids = array_map(static fn(array $r): int => (int)$r['id'], $list['items']);
        $this->assertContains($free, $ids);
        $this->assertNotContains($used, $ids);
        $res = Media::deleteUnused([$used, $free]);
        $this->assertSame(['deleted' => 1, 'skipped' => 1], $res);
        $this->assertNotNull(Media::find($used));
        $this->assertNull(Media::find($free));
    }

    public function testMigratorReportsPendingBeforeApply(): void
    {
        $dir = $this->tempDir();
        copy(ROOT . '/migrations/001_core.sql', $dir . '/001_core.sql');
        $pdo = new \PDO('sqlite::memory:');
        $m = new Migrator($pdo, $dir);
        $this->assertSame(['001_core.sql'], $m->pending());
        $m->migrate();
        $this->assertSame([], $m->pending());
    }
}
