<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Controllers\Admin\PasswordResetController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\UsersController;
use App\Core\Auth;
use App\Core\Database;
use App\Core\Guard;
use App\Core\HttpException;
use App\Core\LoginThrottle;
use App\Core\Mailer;
use App\Core\Migrator;
use App\Core\Permissions;
use App\Core\Router;
use App\Models\PasswordReset;
use App\Models\Settings;
use App\Models\User;
use Tests\AuthTestCase;

final class RolesTest extends AuthTestCase
{
    private int $adminId;
    /** @var array<int,array{0:string,1:string,2:string}> */
    private array $mails = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->adminId = User::create('Заведующая', 'admin', 'Admin-pass-2026', 'admin', 'zav@example.kz');
        Database::query('UPDATE users SET email = ? WHERE id = ?', ['edit@example.kz', $this->editorId]);
        $this->mails = [];
        \App\Core\Config::set(['site_url' => 'https://sad.kz']);
        Mailer::setTransport(function (string $to, string $subj, string $body, string $h): bool {
            $this->mails[] = [$to, $subj, (string)base64_decode($body)];
            return true;
        });
    }

    protected function tearDown(): void
    {
        Mailer::setTransport(null);
        parent::tearDown();
    }

    private function as(string $login): void
    {
        $this->resetRequest();
        $pass = ['owner' => 'Owner-pass-2026', 'admin' => 'Admin-pass-2026', 'editor' => 'Editor-pass-2026'][$login];
        $this->loginAs($login, $pass);
    }

    // ---- матрица прав ----

    public function testMatrix(): void
    {
        $this->assertTrue(Permissions::can('editor', 'news', 'edit'));
        $this->assertTrue(Permissions::can('editor', 'gallery', 'edit'));
        $this->assertTrue(Permissions::can('editor', 'media', 'edit'));
        $this->assertTrue(Permissions::can('editor', 'staff', 'view'));
        $this->assertFalse(Permissions::can('editor', 'staff', 'edit'));
        $this->assertFalse(Permissions::can('editor', 'users', 'view'));
        $this->assertFalse(Permissions::can('editor', 'feedback', 'view'));
        $this->assertTrue(Permissions::can('admin', 'users', 'edit'));
        $this->assertTrue(Permissions::can('admin', 'settings', 'edit'));
        $this->assertFalse(Permissions::can('admin', 'settings_tech', 'edit'));
        $this->assertFalse(Permissions::can('admin', 'backups', 'view'));
        $this->assertFalse(Permissions::can('admin', 'audit', 'view'));
        foreach (Permissions::sections() as $s) {
            $this->assertTrue(Permissions::can('superadmin', $s, 'edit'), $s);
        }
        $this->assertFalse(Permissions::can('owner', 'news', 'view'), 'старой роли нет');
        $this->assertFalse(Permissions::can(null, '*', 'view'));
        $this->assertSame([], Permissions::assignableRoles('editor'));
        $this->assertSame(['editor'], Permissions::assignableRoles('admin'));
    }

    /** @return array<string,array{0:string,1:string,2:array<string,int>}> роль => код ответа по маршрутам */
    public static function routeCases(): array
    {
        // [метод, путь, [роль => ожидаемо пропущен (1) или 403 (0)]]
        $rows = [
            ['GET', '/admin/news', ['superadmin' => 1, 'admin' => 1, 'editor' => 1]],
            ['POST', '/admin/news/autosave', ['superadmin' => 1, 'admin' => 1, 'editor' => 1]],
            ['POST', '/admin/gallery', ['superadmin' => 1, 'admin' => 1, 'editor' => 1]],
            ['POST', '/admin/media/upload', ['superadmin' => 1, 'admin' => 1, 'editor' => 1]],
            ['GET', '/admin/staff', ['superadmin' => 1, 'admin' => 1, 'editor' => 1]],
            ['GET', '/admin/staff/new', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/staff', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/documents/5/delete', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/home/order', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/menus', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/translations', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['GET', '/admin/feedback', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['GET', '/admin/settings', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/settings', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['GET', '/admin/users', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['POST', '/admin/users', ['superadmin' => 1, 'admin' => 1, 'editor' => 0]],
            ['GET', '/admin/backups', ['superadmin' => 1, 'admin' => 0, 'editor' => 0]],
            ['POST', '/admin/backups/create', ['superadmin' => 1, 'admin' => 0, 'editor' => 0]],
            ['GET', '/admin/audit', ['superadmin' => 1, 'admin' => 0, 'editor' => 0]],
        ];
        $out = [];
        foreach ($rows as [$m, $p, $roles]) {
            foreach ($roles as $role => $allowed) {
                $out["$role $m $p"] = [$role, $m . ' ' . $p, $allowed];
            }
        }
        return $out;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('routeCases')]
    public function testRouteMatrix(string $role, string $route, int $allowed): void
    {
        [$method, $path] = explode(' ', $route);
        $router = new Router();
        (require ROOT . '/app/routes.php')($router);
        $res = $router->resolve($method, $path);
        $this->as($role === 'superadmin' ? 'owner' : $role);
        $_SERVER['REQUEST_METHOD'] = $method;
        if ($method === 'POST') {
            $_POST = ['_csrf' => csrf_token()];
        }
        // обработчик подменяем заглушкой, но охрана настоящая: проверяем раздел и действие из маршрута
        $section = (string)Guard::sectionOf($res['handler']);
        $action = Guard::actionOf($res['handler']) ?? ($method === 'GET' ? 'view' : 'edit');
        $this->assertSame((bool)$allowed, Permissions::can(Auth::user(), $section, $action), $route);
        if (!$allowed) {
            $this->expectException(HttpException::class);
            try {
                $res['handler']($res['params']);
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
                throw $e;
            }
        }
    }

    public function testEditorForbiddenJsonIs403(): void
    {
        $this->as('editor');
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_SERVER['HTTP_X_REQUESTED_WITH'] = 'fetch';
        $_POST = ['_csrf' => csrf_token()];
        $r = json_decode(Guard::wrap(static fn() => 'ok', 'staff')([]), true);
        $this->assertSame('forbidden', $r['code'] ?? null);
        $this->assertSame(403, http_response_code());
        $_SERVER['HTTP_X_REQUESTED_WITH'] = '';
    }

    public function testReadOnlyStripsEditControls(): void
    {
        $html = '<a data-testid="staff-add" href="/x">Добавить</a><form method="post" action="/y"><button>x</button></form><p>Список</p>';
        $out = Permissions::stripEditControls($html);
        $this->assertSame('<p>Список</p>', $out);
        $this->as('editor');
        Guard::wrap(static fn() => 'ok', 'staff')([]);
        $this->assertSame('staff', Guard::readOnlySection(Auth::user()));
        Guard::wrap(static fn() => 'ok', 'news')([]);
        $this->assertNull(Guard::readOnlySection(Auth::user()));
    }

    // ---- эскалация ролей ----

    private function usersPost(array $data, string $method, array $params = []): void
    {
        $this->nextRequest();
        $this->post($data);
        (new UsersController())->$method($params);
    }

    public function testAdminCannotCreateAdminOrSuperadmin(): void
    {
        $this->as('admin');
        foreach (['admin', 'superadmin'] as $role) {
            $this->nextRequest();
            $this->post(['name' => 'Хак', 'login' => 'hack-' . $role, 'role' => $role, 'password' => 'Teacher-pass-1']);
            try {
                (new UsersController())->store();
                $this->fail('403 для ' . $role);
            } catch (HttpException $e) {
                $this->assertSame(403, $e->getStatusCode());
            }
            $this->assertNull(User::findByLogin('hack-' . $role));
        }
    }

    public function testAdminCreatesEditorWithEmail(): void
    {
        $this->as('admin');
        $this->post(['name' => 'Новая', 'login' => 'novaya', 'email' => ' Novaya@Example.KZ ', 'role' => 'editor', 'password' => 'Teacher-pass-1']);
        $this->redirectOf(fn() => (new UsersController())->store());
        $u = User::findByLogin('novaya');
        $this->assertSame('editor', $u['role']);
        $this->assertSame('novaya@example.kz', $u['email']);
    }

    public function testEmailUniqueAndValid(): void
    {
        $this->as('admin');
        $this->post(['name' => 'Дубль', 'login' => 'dubl', 'email' => 'EDIT@example.kz', 'role' => 'editor', 'password' => 'Teacher-pass-1']);
        (new UsersController())->store();
        $this->assertSame(422, http_response_code());
        $this->assertNull(User::findByLogin('dubl'));
        $this->nextRequest();
        $this->post(['name' => 'Дубль', 'login' => 'dubl', 'email' => 'не-адрес', 'role' => 'editor', 'password' => 'Teacher-pass-1']);
        (new UsersController())->store();
        $this->assertSame(422, http_response_code());
    }

    public function testAdminCannotPromoteEditorOrTouchHigherRoles(): void
    {
        $this->as('admin');
        $this->post(['name' => 'Петрова Анна', 'login' => 'editor', 'role' => 'admin']);
        $this->expectHttp403(fn() => (new UsersController())->update(['id' => (string)$this->editorId]));
        $this->assertSame('editor', User::find($this->editorId)['role']);

        foreach ([$this->ownerId, $this->adminId] as $victim) {
            foreach (['update', 'block', 'unblock', 'edit', 'passwordForm', 'resetPassword'] as $m) {
                $this->nextRequest();
                $this->post(['name' => 'X', 'login' => 'x-x', 'role' => 'editor', 'password' => 'Teacher-pass-1']);
                $this->expectHttp403(fn() => (new UsersController())->$m(['id' => (string)$victim]), "$m #$victim");
            }
            $this->assertSame(1, (int)User::find($victim)['is_active']);
        }
        $this->assertSame('superadmin', User::find($this->ownerId)['role']);
    }

    public function testAdminBlocksEditor(): void
    {
        $this->as('admin');
        $this->post([]);
        $this->redirectOf(fn() => (new UsersController())->block(['id' => (string)$this->editorId]));
        $this->assertSame(0, (int)User::find($this->editorId)['is_active']);
    }

    public function testEditorHasNoUsersAccess(): void
    {
        $this->as('editor');
        $this->post(['name' => 'X', 'login' => 'xxx', 'role' => 'editor', 'password' => 'Teacher-pass-1']);
        $this->expectHttp403(fn() => (new UsersController())->store());
        $this->expectHttp403(fn() => (new UsersController())->index());
    }

    public function testSuperadminAssignsAnyRoleButNotLastDemotion(): void
    {
        $this->as('owner');
        $this->post(['name' => 'Гл', 'login' => 'glavny', 'role' => 'superadmin', 'password' => 'Teacher-pass-1']);
        $this->redirectOf(fn() => (new UsersController())->store());
        $this->assertSame('superadmin', User::findByLogin('glavny')['role']);
        $this->assertSame(2, User::countActiveSuperadmins());

        // понизить второго можно, последнего — нельзя
        $second = (int)User::findByLogin('glavny')['id'];
        $this->nextRequest();
        $this->post(['name' => 'Гл', 'login' => 'glavny', 'role' => 'admin']);
        $this->redirectOf(fn() => (new UsersController())->update(['id' => (string)$second]));
        $this->assertSame('admin', User::find($second)['role']);
        $this->assertSame(1, User::countActiveSuperadmins());

        // последний superadmin: блокировать и понижать нельзя (другим superadmin)
        User::update($second, 'Гл', 'glavny', 'superadmin', '');
        $this->resetRequest();
        $this->loginAs('glavny', 'Teacher-pass-1');
        Database::query("UPDATE users SET role='admin' WHERE id = ?", [$this->ownerId]);
        $this->nextRequest();
        // единственный superadmin — он сам: self-защита
        $this->post(['name' => 'Гл', 'login' => 'glavny', 'role' => 'editor']);
        (new UsersController())->update(['id' => (string)$second]);
        $this->assertSame(422, http_response_code());
        $this->assertSame('superadmin', User::find($second)['role']);
    }

    public function testMigrationOwnerBecomesSuperadminKeepingRelations(): void
    {
        $dir = $this->tempDir() . '/mig';
        mkdir($dir);
        foreach (glob(ROOT . '/migrations/*.sql') as $f) {
            if (basename($f) < '021') {
                copy($f, $dir . '/' . basename($f));
            }
        }
        $pdo = Database::open($this->tempDir() . '/old.sqlite');
        (new Migrator($pdo, $dir))->migrate();
        $pdo->exec("INSERT INTO users (id, name, login, password_hash, role) VALUES (1,'A','a','h','owner'), (2,'B','b','h','editor'), (3,'C','c','h','owner')");
        $pdo->exec("INSERT INTO audit_log (user_id, action, entity, entity_id) VALUES (1,'create','user',1)");
        $pdo->exec("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (2,'s','h','2099-01-01 00:00:00')");
        copy(ROOT . '/migrations/021_roles_email_reset.sql', $dir . '/021_roles_email_reset.sql');
        $this->assertSame(['021_roles_email_reset.sql'], (new Migrator($pdo, $dir))->migrate());
        $roles = $pdo->query('SELECT id, role FROM users ORDER BY id')->fetchAll(\PDO::FETCH_KEY_PAIR);
        $this->assertSame([1 => 'superadmin', 2 => 'editor', 3 => 'superadmin'], $roles);
        $this->assertSame(1, (int)$pdo->query('SELECT COUNT(*) FROM remember_tokens')->fetchColumn(), 'каскад не сработал');
        $this->assertSame(1, (int)$pdo->query('SELECT user_id FROM audit_log')->fetchColumn());
        $this->assertSame('1', (string)$pdo->query('PRAGMA foreign_keys')->fetchColumn());
    }

    // ---- технические настройки ----

    public function testAdminCannotChangeThemeOrQuota(): void
    {
        Settings::setMany(['theme' => 'sun', 'site_name' => 'Старое']);
        $dir = $this->tempDir();
        mkdir($dir . '/settings');
        file_put_contents($dir . '/settings/index.php', 'tpl');
        $this->as('admin');
        $this->post(['site_name' => 'Новое имя', 'theme' => 'atameken', 'disk_quota_mb' => '5', 'default_lang' => 'ru', 'kk_enabled' => '1', 'color_preset' => '#C2410C']);
        $this->redirectOf(fn() => (new SettingsController())->save());
        $this->assertSame('Новое имя', Settings::get('site_name'));
        $this->assertSame('sun', Settings::get('theme'));
        $this->assertNull(Settings::get('disk_quota_mb'));

        $this->as('owner');
        $this->post(['site_name' => 'Новое имя', 'theme' => 'atameken', 'disk_quota_mb' => '5', 'default_lang' => 'ru', 'kk_enabled' => '1', 'color_preset' => '#C2410C']);
        $this->redirectOf(fn() => (new SettingsController())->save());
        $this->assertSame('atameken', Settings::get('theme'));
    }

    // ---- восстановление пароля ----

    private function forgot(string $email, string $ip = '10.0.0.1'): string
    {
        $this->resetRequest();
        $_SERVER['REMOTE_ADDR'] = $ip;
        $this->post(['email' => $email]);
        return (new PasswordResetController())->sendLink();
    }

    private function tokenFromMail(): string
    {
        $this->assertNotEmpty($this->mails);
        $this->assertMatchesRegularExpression('~/admin/reset/([a-f0-9]{48})~', end($this->mails)[2]);
        preg_match('~/admin/reset/([a-f0-9]{48})~', end($this->mails)[2], $m);
        return $m[1];
    }

    public function testForgotSameAnswerForKnownAndUnknownEmail(): void
    {
        $a = $this->forgot('zav@example.kz');
        $codeA = http_response_code();
        $b = $this->forgot('nobody@example.kz');
        $this->assertSame($codeA, http_response_code());
        $this->assertSame($a, $b);
        $this->assertCount(1, $this->mails);
        $this->assertSame('zav@example.kz', $this->mails[0][0]);
        $this->assertSame(1, (int)Database::fetchValue('SELECT COUNT(*) FROM password_resets'));
        // в базе только хэш
        $token = $this->tokenFromMail();
        $this->assertNull(Database::fetch('SELECT 1 FROM password_resets WHERE token_hash = ?', [$token]));
        $this->assertNotNull(Database::fetch('SELECT 1 FROM password_resets WHERE token_hash = ?', [hash('sha256', $token)]));
    }

    public function testBlockedUserGetsNoMail(): void
    {
        User::setActive($this->adminId, false);
        $this->forgot('zav@example.kz');
        $this->assertSame([], $this->mails);
    }

    public function testForgotThrottled(): void
    {
        for ($i = 0; $i < LoginThrottle::MAX_PER_LOGIN; $i++) {
            $this->forgot('zav@example.kz');
            $this->assertSame(200, http_response_code());
        }
        $this->forgot('zav@example.kz');
        $this->assertSame(429, http_response_code());
        $this->forgot('nobody@example.kz'); // другой адрес с того же IP — пока можно
        $this->assertSame(200, http_response_code());
        $this->assertCount(LoginThrottle::MAX_PER_LOGIN, $this->mails);
    }

    private function reset(string $token, string $pass, ?string $confirm = null): void
    {
        $this->resetRequest();
        $this->post(['new_password' => $pass, 'new_password_confirm' => $confirm ?? $pass]);
        (new PasswordResetController())->reset(['token' => $token]);
    }

    public function testResetFlowOneTimeAndRevokesSessions(): void
    {
        $this->forgot('zav@example.kz');
        $token = $this->tokenFromMail();
        // токен живой: форма открывается
        $this->resetRequest();
        (new PasswordResetController())->showReset(['token' => $token]);
        $this->assertSame(200, http_response_code());
        // у пользователя есть remember-токен и сессия
        \App\Core\RememberMe::issue($this->adminId);
        $before = (int)User::find($this->adminId)['auth_version'];

        $this->resetRequest();
        $this->post(['new_password' => 'Brand-new-pass-1', 'new_password_confirm' => 'Brand-new-pass-1']);
        $r = $this->redirectOf(fn() => (new PasswordResetController())->reset(['token' => $token]));
        $this->assertSame('/admin/login', $r->url);
        $this->assertTrue(password_verify('Brand-new-pass-1', (string)User::find($this->adminId)['password_hash']));
        $this->assertGreaterThan($before, (int)User::find($this->adminId)['auth_version']);
        $this->assertSame(0, (int)Database::fetchValue('SELECT COUNT(*) FROM remember_tokens WHERE user_id = ?', [$this->adminId]));
        $this->assertContains("password_reset_done:{$this->adminId}:{$this->adminId}", $this->audit());

        // повторное использование — отказ, пароль не меняется
        $this->reset($token, 'Another-pass-2026');
        $this->assertSame(410, http_response_code());
        $this->assertTrue(password_verify('Brand-new-pass-1', (string)User::find($this->adminId)['password_hash']));
    }

    public function testResetInvalidAndExpiredAndWeak(): void
    {
        $this->reset(str_repeat('a', 48), 'Brand-new-pass-1');
        $this->assertSame(410, http_response_code());

        $this->forgot('zav@example.kz');
        $token = $this->tokenFromMail();
        $this->assertNull(PasswordReset::findValid($token, time() + PasswordReset::TTL + 5));
        $this->assertNotNull(PasswordReset::findValid($token, time() + PasswordReset::TTL - 5));
        Database::query('UPDATE password_resets SET expires_at = ?', [gmdate('Y-m-d H:i:s', time() - 5)]);
        $this->reset($token, 'Brand-new-pass-1');
        $this->assertSame(410, http_response_code());

        $this->forgot('zav@example.kz');
        $token = $this->tokenFromMail();
        $this->reset($token, 'short');
        $this->assertSame(422, http_response_code());
        $this->reset($token, 'Brand-new-pass-1', 'Different-pass-1');
        $this->assertSame(422, http_response_code());
        $this->assertTrue(password_verify('Admin-pass-2026', (string)User::find($this->adminId)['password_hash']));
        $this->assertNotNull(PasswordReset::findValid($token), 'токен не сгорел от ошибки в форме');
    }

    public function testNewRequestKeepsOldTokenValid(): void
    {
        $this->forgot('zav@example.kz');
        $old = $this->tokenFromMail();
        $this->forgot('zav@example.kz');
        $new = $this->tokenFromMail();
        $this->assertNotSame($old, $new);
        $this->assertNotNull(PasswordReset::findValid($old), 'чужой повторный запрос не гасит ссылку из письма');
        $this->assertNotNull(PasswordReset::findValid($new));
    }

    public function testResetWithBadCsrfIs400(): void
    {
        $this->forgot('zav@example.kz');
        $token = $this->tokenFromMail();
        $this->resetRequest();
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST = ['_csrf' => 'bad', 'new_password' => 'Brand-new-pass-1', 'new_password_confirm' => 'Brand-new-pass-1'];
        (new PasswordResetController())->reset(['token' => $token]);
        $this->assertSame(400, http_response_code());
        $this->assertTrue(password_verify('Admin-pass-2026', (string)User::find($this->adminId)['password_hash']));
    }

    public function testResetRoutesAreNotGuarded(): void
    {
        $r = new Router();
        (require ROOT . '/app/routes.php')($r);
        foreach ([['GET', '/admin/forgot'], ['POST', '/admin/forgot'], ['GET', '/admin/reset/' . str_repeat('a', 48)], ['POST', '/admin/reset/' . str_repeat('a', 48)]] as [$m, $p]) {
            $this->assertNull(Guard::sectionOf($r->resolve($m, $p)['handler']), "$m $p");
        }
    }

    private function expectHttp403(callable $fn, string $msg = ''): void
    {
        try {
            $fn();
        } catch (HttpException $e) {
            $this->assertSame(403, $e->getStatusCode(), $msg);
            return;
        }
        $this->fail('Ожидался 403 ' . $msg);
    }
}
