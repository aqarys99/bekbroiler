<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\Admin\PasswordResetController;
use App\Controllers\Site\SiteController;
use App\Core\Config;
use App\Core\Database;
use App\Core\LoginThrottle;
use App\Core\Mailer;
use App\Core\Migrator;
use App\Core\Router;
use App\Core\SettingsValidator;
use App\Core\SiteCache;
use App\Core\SiteUrl;
use App\Models\HomePage;
use App\Models\MenuItem;
use App\Models\PasswordReset;
use App\Models\Settings;
use App\Models\Staff;
use App\Models\User;
use Tests\AuthTestCase;

/** Исправления по отчёту ревьюера: ссылка сброса, токены, ключ кэша, миграции, проверка ссылок. */
final class ReviewFixesTest extends AuthTestCase
{
    /** @var list<array{0:string,1:string,2:string}> */
    private array $mails = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->mails = [];
        Mailer::setTransport(function (string $to, string $subj, string $body): bool {
            $this->mails[] = [$to, $subj, (string)base64_decode($body)];
            return true;
        });
        User::create('Заведующая', 'zav', 'Admin-pass-2026', 'admin', 'zav@example.kz');
    }

    protected function tearDown(): void
    {
        Mailer::setTransport(null);
        unset($_SERVER['HTTP_HOST']);
        $_GET = [];
        parent::tearDown();
    }

    private function forgot(string $email): void
    {
        $this->resetRequest();
        $_SERVER['REMOTE_ADDR'] = '10.9.9.' . random_int(1, 250);
        $this->post(['email' => $email]);
        (new PasswordResetController())->sendLink();
    }

    // ---- п.1 ссылка сброса ----

    public function testLinkIgnoresForgedHost(): void
    {
        Config::set(['site_url' => 'https://sad.kz']);
        $_SERVER['HTTP_HOST'] = 'evil.example';
        $this->forgot('zav@example.kz');
        $this->assertCount(1, $this->mails);
        $this->assertStringContainsString('https://sad.kz/admin/reset/', $this->mails[0][2]);
        $this->assertStringNotContainsString('evil.example', $this->mails[0][2]);
    }

    public function testSettingOverridesConfigAndNoUrlMeansNoMail(): void
    {
        Config::set(['site_url' => '', 'allowed_hosts' => []]);
        $_SERVER['HTTP_HOST'] = 'evil.example';
        $this->forgot('zav@example.kz');
        $this->assertSame([], $this->mails);

        Config::set(['allowed_hosts' => ['good.kz']]);
        $this->assertNull(SiteUrl::base());
        $_SERVER['HTTP_HOST'] = 'good.kz';
        $this->assertSame('http://good.kz', SiteUrl::base());

        Settings::set('site_url', 'https://moy.kz');
        $this->forgot('zav@example.kz');
        $this->assertStringContainsString('https://moy.kz/admin/reset/', $this->mails[0][2]);
    }

    public function testSiteUrlValidation(): void
    {
        $this->assertSame('https://a.kz', SiteUrl::normalize('HTTPS://A.kz/'));
        $this->assertNull(SiteUrl::normalize('javascript:alert(1)'));
        $this->assertNull(SiteUrl::normalize('https://a.kz/path'));
        $this->assertNull(SiteUrl::normalize('https://u:p@a.kz'));
        $r = SettingsValidator::validate(['site_name' => 'Садик', 'site_url' => 'ftp://a.kz']);
        $this->assertArrayHasKey('site_url', $r['errors']);
    }

    // ---- п.2 токены ----

    public function testSecondRequestKeepsEarlierTokenValid(): void
    {
        $uid = (int)User::findByEmail('zav@example.kz')['id'];
        $t1 = PasswordReset::issue($uid);
        $t2 = PasswordReset::issue($uid);
        $this->assertNotNull(PasswordReset::findValid($t1));
        $this->assertNotNull(PasswordReset::findValid($t2));
        for ($i = 0; $i < 10; $i++) {
            PasswordReset::issue($uid);
        }
        $this->assertLessThanOrEqual(PasswordReset::MAX_ACTIVE, (int)Database::fetchValue('SELECT COUNT(*) FROM password_resets WHERE user_id = ?', [$uid]));
        $this->assertNull(PasswordReset::findValid($t1)); // самые старые вытесняются
    }

    // ---- п.3 ключ кэша педагогов ----

    public function testRandomFilterParamDoesNotCreateCacheFile(): void
    {
        $this->freshDatabase();
        Config::set(['base_path' => '']);
        Settings::set('theme', 'atameken');
        $p = Staff::prepare(['full_name' => 'Иванова', 'position' => 'Воспитатель', 'category' => 'master', 'is_published' => '1']);
        Staff::create($p['data']);
        $count = function (string $qs): int {
            SiteCache::flush();
            $_GET = [];
            parse_str($qs, $_GET);
            $_SERVER['REQUEST_URI'] = '/ru/pedagogi?' . $qs;
            $r = new Router();
            (require ROOT . '/app/routes.php')($r);
            $res = $r->resolve('GET', '/ru/pedagogi');
            $this->assertNotNull($res);
            ($res['handler'])($res['params'] ?? []);
            return count(glob(Config::storageDir() . '/cache/site-*.html') ?: []);
        };
        $this->assertSame(1, $count(''));
        $base = glob(Config::storageDir() . '/cache/site-*.html');
        $this->assertSame(1, $count('position=' . bin2hex(random_bytes(4)) . '&category=zzz'));
        $this->assertSame($base, glob(Config::storageDir() . '/cache/site-*.html'));
        SiteCache::flush();
    }

    // ---- п.4, п.5 миграции ----

    private function migrateInSteps(callable $between): \PDO
    {
        $dir = $this->tempDir();
        foreach (glob(ROOT . '/migrations/*.sql') as $f) {
            if ((int)basename($f) <= 16) {
                copy($f, $dir . '/' . basename($f));
            }
        }
        $pdo = Database::open($this->tempDir() . '/m.sqlite');
        (new Migrator($pdo, $dir))->migrate();
        $between($pdo, $dir, 16);
        return $pdo;
    }

    public function testStaffOldCategoryIsKept(): void
    {
        $pdo = $this->migrateInSteps(function (\PDO $pdo, string $dir): void {
            $pdo->exec("INSERT INTO staff (full_name, position, category) VALUES ('А','В','высшая'), ('Б','В','первая'), ('Г','В','Педагог-модератор')");
            foreach (glob(ROOT . '/migrations/*.sql') as $f) {
                if ((int)basename($f) >= 17 && (int)basename($f) <= 19) {
                    copy($f, $dir . '/' . basename($f));
                }
            }
            (new Migrator($pdo, $dir))->migrate();
        });
        $rows = $pdo->query('SELECT full_name, category, courses FROM staff ORDER BY id')->fetchAll(\PDO::FETCH_ASSOC);
        $this->assertSame('', $rows[0]['category']);
        $this->assertSame('Категория (старая): высшая', $rows[0]['courses']);
        $this->assertSame('Категория (старая): первая', $rows[1]['courses']);
        $this->assertSame('moderator', $rows[2]['category']);
        $this->assertSame('', $rows[2]['courses']);
    }

    public function testAttestationSlugGetsFreeAddress(): void
    {
        $pdo = $this->migrateInSteps(function (\PDO $pdo, string $dir): void {
            $pdo->exec("INSERT INTO pages (slug, title, body) VALUES ('attestatsiya-dokumenty','Д','текст')");
            $pdo->exec("UPDATE pages SET body = 'важный текст' WHERE slug = 'attestatsiya'");
            foreach (glob(ROOT . '/migrations/*.sql') as $f) {
                if ((int)basename($f) >= 17 && (int)basename($f) <= 20) {
                    copy($f, $dir . '/' . basename($f));
                }
            }
            (new Migrator($pdo, $dir))->migrate();
        });
        $slugs = $pdo->query("SELECT slug FROM pages WHERE body = 'важный текст'")->fetchAll(\PDO::FETCH_COLUMN);
        $this->assertCount(1, $slugs);
        $this->assertStringStartsWith('attestatsiya-dokumenty-', $slugs[0]);
        $this->assertSame(0, (int)$pdo->query("SELECT COUNT(*) FROM pages WHERE slug = 'attestatsiya'")->fetchColumn());
    }

    // ---- п.7 ссылки ----

    public function testLinkValidatorsRejectBackslashAndProtocolRelative(): void
    {
        foreach (['/\\evil.com', '//evil.com', '/a\\b', 'https://', 'javascript:alert(1)', 'https:\\\\evil.com'] as $bad) {
            $this->assertFalse(HomePage::validUrl($bad), $bad);
            $this->assertFalse(MenuItem::validUrl($bad), $bad);
        }
        foreach (['/dokumenty', '/', 'https://sad.kz/x?y=1', 'http://sad.kz'] as $ok) {
            $this->assertTrue(HomePage::validUrl($ok), $ok);
            $this->assertTrue(MenuItem::validUrl($ok), $ok);
        }
    }

    public function testHomeUrlRejectsUserinfo(): void
    {
        $this->assertFalse(HomePage::validUrl('http://u@x.kz'));
    }

    public function testYandexCspMatchesBuild(): void
    {
        $csp = \App\Core\SecurityHeaders::build(false, true, null, false, true)['Content-Security-Policy'];
        foreach (['kz', 'ru', 'com', 'by', 'uz'] as $tld) {
            $m = \App\Core\YandexMap::build('https://yandex.' . $tld . '/maps/org/123456/', '123456');
            $this->assertNotNull($m);
            $this->assertStringContainsString('https://yandex.' . $tld, $csp);
        }
    }
}
