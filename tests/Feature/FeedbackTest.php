<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\Admin\FeedbackController;
use App\Controllers\Site\SiteController;
use App\Core\Database;
use App\Core\Guard;
use App\Core\Mailer;
use App\Core\Menu;
use App\Core\RedirectException;
use App\Core\Router;
use App\Core\SecurityHeaders;
use App\Core\SettingsValidator;
use App\Core\YandexMap;
use App\Models\Feedback;
use App\Models\Settings;
use App\Site\Ctx;
use Tests\AuthTestCase;

/** ТЗ разд. 8: форма обратной связи, «Обращения», письмо, Яндекс Карты. */
final class FeedbackTest extends AuthTestCase
{
    /** @var array<int,array{0:string,1:string,2:string,3:string}> */
    private array $mails = [];

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('email', 'garden@example.kz');
        Settings::set('site_name', 'Атамекен');
        $this->mails = [];
        Mailer::setTransport(function (string $to, string $s, string $b, string $h): bool {
            $this->mails[] = [$to, $s, $b, $h];
            return true;
        });
        $_SESSION = [];
        Ctx::init('ru');
    }

    protected function tearDown(): void
    {
        Mailer::setTransport(null);
        parent::tearDown();
    }

    /** Заполнить форму с правильной капчей и отправить. */
    private function submit(array $over = [], bool $captchaOk = true): string
    {
        $q = \App\Core\Captcha::question();
        $this->post($over + [
            'name' => 'Айгерим', 'phone' => '+7 701 234 56 78', 'message' => 'Есть ли места в группе?',
            'website' => '', 'captcha' => (string)($q['a'] + $q['b'] + ($captchaOk ? 0 : 1)),
        ]);
        try {
            (new SiteController('ru'))->submitContact();
        } catch (RedirectException $e) {
            return $e->url;
        }
        $this->fail('Ожидался redirect');
    }

    public function testValidation(): void
    {
        $r = Feedback::validate(['name' => 'А', 'phone' => 'abc', 'message' => 'ок']);
        $this->assertSame(['name', 'phone', 'message'], array_keys($r['errors']));
        $r = Feedback::validate(['name' => " Айгерим\r\n", 'phone' => '8 701 234-56-78', 'message' => 'Привет, есть вопрос']);
        $this->assertSame([], $r['errors']);
        $this->assertSame('Айгерим', $r['values']['name']);
    }

    public function testSubmitSavesAndMails(): void
    {
        $url = $this->submit();
        $this->assertSame('/ru/kontakty#feedback', $url);
        $row = Database::fetch('SELECT * FROM feedback');
        $this->assertSame('Айгерим', $row['name']);
        $this->assertSame('new', $row['status']);
        $this->assertSame(1, (int)$row['mail_sent']);
        $this->assertCount(1, $this->mails);
        $this->assertSame('garden@example.kz', $this->mails[0][0]);
        $this->assertTrue($_SESSION['_contact_form']['sent']);
        // письмо: UTF-8, base64, без Reply-To
        $this->assertStringContainsString('charset=UTF-8', $this->mails[0][3]);
        $this->assertStringNotContainsString('Reply-To', $this->mails[0][3]);
        $this->assertStringContainsString('Айгерим', (string)base64_decode($this->mails[0][2]));
    }

    public function testSeparateFeedbackEmailAndMailFailure(): void
    {
        Settings::set('feedback_email', 'boss@example.kz');
        Mailer::setTransport(fn() => false);
        $this->submit();
        $row = Database::fetch('SELECT * FROM feedback');
        $this->assertNotNull($row);                      // сохранение не сломалось
        $this->assertSame(0, (int)$row['mail_sent']);
        Mailer::setTransport(function (string $to) { $this->mails[] = [$to]; return true; });
        $this->submit();
        $this->assertSame('boss@example.kz', $this->mails[0][0]);
    }

    public function testWrongCaptchaHoneypotAndCsrf(): void
    {
        $this->submit([], false);
        $this->assertSame(0, (int)Database::fetchValue('SELECT COUNT(*) FROM feedback'));
        $this->assertSame('form.error.captcha', $_SESSION['_contact_form']['errors']['captcha']);
        $this->assertSame('Айгерим', $_SESSION['_contact_form']['old']['name']);

        $this->submit(['website' => 'http://spam.example']);
        $this->assertSame(0, (int)Database::fetchValue('SELECT COUNT(*) FROM feedback'));
        $this->assertCount(0, $this->mails);

        $this->submit(['_csrf' => 'bad']);
        $this->assertSame(0, (int)Database::fetchValue('SELECT COUNT(*) FROM feedback'));
        $this->assertSame('form.error.csrf', $_SESSION['_contact_form']['errors']['form']);
    }

    public function testThrottleByIp(): void
    {
        for ($i = 0; $i < Feedback::MAX_ATTEMPTS_PER_HOUR; $i++) {
            $this->submit();
        }
        $this->assertSame(Feedback::MAX_ATTEMPTS_PER_HOUR, (int)Database::fetchValue('SELECT COUNT(*) FROM feedback'));
        $this->submit();
        $this->assertSame(Feedback::MAX_ATTEMPTS_PER_HOUR, (int)Database::fetchValue('SELECT COUNT(*) FROM feedback'));
        $this->assertSame('form.error.throttled', $_SESSION['_contact_form']['errors']['form']);
        $_SERVER['REMOTE_ADDR'] = '10.0.0.77';           // другой адрес не блокируется
        $this->submit();
        $this->assertSame(Feedback::MAX_ATTEMPTS_PER_HOUR + 1, (int)Database::fetchValue('SELECT COUNT(*) FROM feedback'));
    }

    public function testMailerHeaderInjectionAndReplyTo(): void
    {
        $h = Mailer::headers("Садик\r\nBcc: evil@example.com", "a@b.kz\r\nBcc: evil@example.com");
        $this->assertSame(1, preg_match_all('/^From:/m', $h));
        $this->assertStringNotContainsString('Bcc', $h);
        $this->assertStringNotContainsString('Reply-To', $h);
        $this->assertStringContainsString('Reply-To: a@b.kz', Mailer::headers('X', 'a@b.kz'));
        $this->assertFalse(Mailer::send("x@y.kz\r\nBcc: z@y.kz", 's', 'b'));
        $_SERVER['HTTP_HOST'] = 'sad.example.kz:8080';
        $this->assertSame('noreply@sad.example.kz', Mailer::fromAddress());
        Settings::set('mail_from', 'info@sad.kz');
        $this->assertSame('info@sad.kz', Mailer::fromAddress());
        $this->assertFalse(Mailer::validEmail("a@b.kz\nBcc: c@d.kz"));
    }

    public function testAdminStatusDeleteAuditAndBadge(): void
    {
        $id = Feedback::create('Данияр', '+7 707 111 22 33', 'Вопрос по оплате', 'kk', '1.1.1.1');
        $this->assertSame(1, Feedback::countNew());
        $this->loginAs('owner');
        $items = array_merge(...array_column(Menu::build(['role' => 'admin']), 'items'));
        $fb = array_values(array_filter($items, fn($i) => $i['key'] === 'feedback'))[0];
        $this->assertSame(1, $fb['badge']);

        $this->post(['done' => '1']);
        $this->redirectOf(fn() => (new FeedbackController())->status(['id' => (string)$id]));
        $this->assertSame('done', Feedback::find($id)['status']);
        $this->assertNotNull(Feedback::find($id)['handled_at']);
        $this->assertSame(0, Feedback::countNew());
        $this->assertSame(['done' => 1], ['done' => count(Feedback::all('done'))]);

        $this->post(['done' => '0']);
        $this->redirectOf(fn() => (new FeedbackController())->status(['id' => (string)$id]));
        $this->assertSame('new', Feedback::find($id)['status']);

        $this->post([]);
        $this->redirectOf(fn() => (new FeedbackController())->delete(['id' => (string)$id]));
        $this->assertNull(Feedback::find($id));
        $acts = array_values(array_filter($this->audit(), fn($a) => str_starts_with($a, 'feedback.')));
        $this->assertSame(["feedback.done:{$this->ownerId}:$id", "feedback.new:{$this->ownerId}:$id", "feedback.delete:{$this->ownerId}:$id"], $acts);
    }

    public function testRoutesRequireRole(): void
    {
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        foreach (['GET /admin/feedback', 'POST /admin/feedback/5/status', 'POST /admin/feedback/5/delete'] as $rt) {
            [$m, $p] = explode(' ', $rt);
            $res = $r->resolve($m, $p);
            $this->assertSame(Feedback::SECTION, Guard::sectionOf($res['handler']), $rt);
        }
        // публичная форма — POST без Guard
        $this->assertNull(Guard::sectionOf($r->resolve('POST', '/kk/kontakty')['handler']));
    }

    public function testYandexMap(): void
    {
        $y = YandexMap::build('https://yandex.kz/maps/org/atameken/30032490973/', '', '69.656243,42.353242');
        $this->assertStringStartsWith('https://yandex.kz/map-widget/v1/?', $y['widget']);
        $this->assertStringContainsString('oid=30032490973', $y['widget']);
        $this->assertStringContainsString('rtext=%7E42.353242%2C69.656243', $y['route']);
        $short = YandexMap::build('https://yandex.kz/maps/-/CXTSJQKj');
        $this->assertSame('', $short['widget']);
        $this->assertSame('https://yandex.kz/maps/-/CXTSJQKj', $short['open']);
        $this->assertSame('https://yandex.kz/maps/-/CXTSJQKj', $short['route']);
        $withOid = YandexMap::build('https://yandex.kz/maps/-/CXTSJQKj', '30032490973');
        $this->assertStringContainsString('oid=30032490973', $withOid['widget']);
        $this->assertNull(YandexMap::build('https://evil.example/maps/org/x/30032490973/'));
        $this->assertFalse(YandexMap::isYandexUrl('https://yandex.kz.evil.com/x'));
        $this->assertFalse(YandexMap::isYandexUrl('http://yandex.kz/x'));
    }

    public function testSettingsValidationYandexYoutubeEmail(): void
    {
        $base = ['site_name' => 'Садик', 'default_lang' => 'ru', 'yandex_url' => 'https://yandex.kz/maps/org/atameken/30032490973/', 'youtube' => 'https://youtube.com/@x', 'feedback_email' => 'a@b.kz'];
        $ok = SettingsValidator::validate($base);
        $this->assertSame([], $ok['errors']);
        $this->assertSame('30032490973', $ok['values']['yandex_oid']);
        $this->assertSame('https://youtube.com/@x', $ok['values']['youtube']);
        $bad = SettingsValidator::validate(['site_name' => 'Садик', 'yandex_url' => 'https://evil.com/x', 'yandex_oid' => '12', 'yandex_ll' => 'abc', 'youtube' => 'javascript:alert(1)', 'feedback_email' => "a@b.kz\nBcc: x@y.kz", 'mail_from' => 'nope']);
        foreach (['yandex_url', 'yandex_oid', 'yandex_ll', 'youtube', 'feedback_email', 'mail_from'] as $k) {
            $this->assertArrayHasKey($k, $bad['errors'], $k);
        }
    }

    public function testCspAllowsYandexWidgetOnlyWhenConfigured(): void
    {
        $this->assertStringNotContainsString('yandex.kz', SecurityHeaders::build(false, false)['Content-Security-Policy']);
        $csp = SecurityHeaders::build(false, false, null, false, true)['Content-Security-Policy'];
        $this->assertStringContainsString('https://yandex.kz', $csp);
        $this->assertStringContainsString('https://yandex.ru', $csp);
    }
}
