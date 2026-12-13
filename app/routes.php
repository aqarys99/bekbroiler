<?php
declare(strict_types=1);

use App\Controllers\Admin\AchievementsController;
use App\Controllers\Admin\AttestationController;
use App\Controllers\Admin\AuditController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\BackupsController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\DocumentsController;
use App\Controllers\Admin\FeedbackController;
use App\Controllers\Admin\GalleryController;
use App\Controllers\Admin\GroupsController;
use App\Controllers\Admin\HomeController;
use App\Controllers\Admin\HomeSlidesController;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\MenusController;
use App\Controllers\Admin\TranslationsController;
use App\Controllers\Admin\NewsController;
use App\Controllers\Admin\NewsRubricsController;
use App\Controllers\Admin\PagesController;
use App\Controllers\Admin\PasswordResetController;
use App\Controllers\Admin\ProfileController;
use App\Controllers\Admin\ReviewsController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\StaffController;
use App\Controllers\Admin\UsersController;
use App\Controllers\Admin\VideosController;
use App\Controllers\Site\SeoController;
use App\Controllers\Site\SiteController;
use App\Controllers\Testing\ClockController;
use App\Controllers\Testing\ErrorController;
use App\Controllers\Testing\MediaPickerController;
use App\Controllers\Testing\MediaUsageController;
use App\Controllers\Testing\SessionController;
use App\Core\Guard;
use App\Core\Router;
use App\Site\Ctx;

return static function (Router $r): void {
    $a = '/' . trim((string)config('admin_path', 'admin'), '/');

    // Публичный сайт: каждая страница на /ru и /kk (казахская версия, если включена в настройках)
    foreach (['ru', 'kk'] as $lang) {
        $pre = '/' . $lang;
        $site = static fn(string $action, array $fixed = []): \Closure
            => static fn(array $p = []) => (new SiteController($lang))->dispatch($action, $fixed + $p);
        $r->get($pre, $site('home'));
        $r->get($pre . '/pedagogi', $site('staff'));
        $r->get($pre . '/pedagogi/{id:\d+}', $site('staffView'));
        $r->get($pre . '/gruppy', $site('groups'));
        $r->get($pre . '/gruppy/{id:\d+}', $site('groupView'));
        $r->get($pre . '/novosti', $site('newsList'));
        $r->get($pre . '/novosti/{slug:[A-Za-z0-9_-]+}', $site('newsItem'));
        $r->get($pre . '/fotogalereya', $site('gallery'));
        $r->get($pre . '/fotogalereya/{slug:[A-Za-z0-9_-]+}', $site('album'));
        $r->get($pre . '/video', $site('videos'));
        $r->get($pre . '/dokumenty', $site('documents'));
        $r->get($pre . '/dokumenty/{id:\d+}', $site('documentView'));
        $r->get($pre . '/dokumenty/{id:\d+}/skachat', $site('documentDownload'));
        $r->get($pre . '/attestatsiya', $site('attestation'));
        $r->get($pre . '/dostizheniya', $site('achievements'));
        $r->get($pre . '/otzyvy', $site('reviews'));
        $r->get($pre . '/kontakty', $site('contacts'));
        $r->post($pre . '/kontakty', static fn(array $p = []) => (new SiteController($lang))->submitContact($p));
    }
    // Корень: язык по умолчанию (302)
    $r->get('/', static function (array $p = []): string {
        redirect(Ctx::url('/', [], Ctx::defaultLang()), 302);
    });
    $r->get('/sitemap.xml', [SeoController::class, 'sitemap']);
    $r->get('/robots.txt', [SeoController::class, 'robots']);
    $r->get('/theme/{theme:[a-z0-9_-]+}/{file:[A-Za-z0-9_./-]+}', [SeoController::class, 'asset']);

    // Вход: единственные маршруты админки без Guard
    $r->get($a . '/login', [AuthController::class, 'showLogin']);
    $r->post($a . '/login', [AuthController::class, 'login']);
    // Восстановление пароля по email (без входа)
    $r->get($a . '/forgot', [PasswordResetController::class, 'showForgot']);
    $r->post($a . '/forgot', [PasswordResetController::class, 'sendLink']);
    $r->get($a . '/reset/{token:[A-Za-z0-9]+}', [PasswordResetController::class, 'showReset']);
    $r->post($a . '/reset/{token:[A-Za-z0-9]+}', [PasswordResetController::class, 'reset']);

    $r->post($a . '/lang', [AuthController::class, 'setLang']);
    $r->post($a . '/logout', Guard::wrap([AuthController::class, 'logout']));
    $r->get($a, Guard::wrap([DashboardController::class, 'index']));
    $r->get($a . '/profile', Guard::wrap([ProfileController::class, 'show']));
    $r->post($a . '/profile/password', Guard::wrap([ProfileController::class, 'changePassword']));

    $r->get($a . '/media', Guard::wrap([MediaController::class, 'index'], 'media'));
    $r->post($a . '/media/upload', Guard::wrap([MediaController::class, 'upload'], 'media'));
    $r->post($a . '/media/delete-unused', Guard::wrap([MediaController::class, 'deleteUnused'], 'media'));
    $r->get($a . '/media/picker', Guard::wrap([MediaController::class, 'picker'], 'media'));
    $r->get($a . '/media/{id:\d+}', Guard::wrap([MediaController::class, 'show'], 'media'));
    $r->post($a . '/media/{id:\d+}', Guard::wrap([MediaController::class, 'update'], 'media'));
    $r->post($a . '/media/{id:\d+}/delete', Guard::wrap([MediaController::class, 'delete'], 'media'));

    $r->get($a . '/news', Guard::wrap([NewsController::class, 'index'], 'news'));
    $r->get($a . '/news/new', Guard::wrap([NewsController::class, 'create'], 'news'));
    $r->post($a . '/news', Guard::wrap([NewsController::class, 'store'], 'news'));
    $r->post($a . '/news/autosave', Guard::wrap([NewsController::class, 'autosave'], 'news'));
    $r->post($a . '/news/preview', Guard::wrap([NewsController::class, 'previewDraft'], 'news'));
    $r->get($a . '/news/rubrics', Guard::wrap([NewsRubricsController::class, 'index'], 'news'));
    $r->post($a . '/news/rubrics', Guard::wrap([NewsRubricsController::class, 'store'], 'news'));
    $r->post($a . '/news/rubrics/{id:\d+}', Guard::wrap([NewsRubricsController::class, 'update'], 'news'));
    $r->post($a . '/news/rubrics/{id:\d+}/delete', Guard::wrap([NewsRubricsController::class, 'delete'], 'news'));
    $r->get($a . '/news/slug', Guard::wrap([NewsController::class, 'slug'], 'news'));
    $r->get($a . '/news/{id:\d+}/edit', Guard::wrap([NewsController::class, 'edit'], 'news'));
    $r->get($a . '/news/{id:\d+}/preview', Guard::wrap([NewsController::class, 'preview'], 'news'));
    $r->post($a . '/news/{id:\d+}', Guard::wrap([NewsController::class, 'update'], 'news'));
    $r->post($a . '/news/{id:\d+}/delete', Guard::wrap([NewsController::class, 'delete'], 'news'));

    $r->get($a . '/gallery', Guard::wrap([GalleryController::class, 'index'], 'gallery'));
    $r->post($a . '/gallery/order', Guard::wrap([GalleryController::class, 'orderAlbums'], 'gallery'));
    $r->get($a . '/gallery/new', Guard::wrap([GalleryController::class, 'create'], 'gallery'));
    $r->post($a . '/gallery', Guard::wrap([GalleryController::class, 'store'], 'gallery'));
    $r->get($a . '/gallery/{id:\d+}', Guard::wrap([GalleryController::class, 'show'], 'gallery'));
    $r->post($a . '/gallery/{id:\d+}', Guard::wrap([GalleryController::class, 'update'], 'gallery'));
    $r->post($a . '/gallery/{id:\d+}/publish', Guard::wrap([GalleryController::class, 'publish'], 'gallery'));
    $r->post($a . '/gallery/{id:\d+}/delete', Guard::wrap([GalleryController::class, 'delete'], 'gallery'));
    $r->post($a . '/gallery/{id:\d+}/photos', Guard::wrap([GalleryController::class, 'addPhotos'], 'gallery'));
    $r->post($a . '/gallery/{id:\d+}/order', Guard::wrap([GalleryController::class, 'order'], 'gallery'));
    $r->post($a . '/gallery/{id:\d+}/photo/{mid:\d+}/{act:move|cover|remove|caption}', Guard::wrap([GalleryController::class, 'photoAction'], 'gallery'));

    $r->get($a . '/documents', Guard::wrap([DocumentsController::class, 'index'], 'documents'));
    $r->get($a . '/documents/new', Guard::wrap([DocumentsController::class, 'choose'], 'documents', 'edit'));
    $r->get($a . '/documents/{id:\d+}/edit', Guard::wrap([DocumentsController::class, 'edit'], 'documents', 'edit'));
    $r->post($a . '/documents/{id:\d+}', Guard::wrap([DocumentsController::class, 'update'], 'documents'));
    $r->post($a . '/documents/{id:\d+}/replace', Guard::wrap([DocumentsController::class, 'replace'], 'documents'));
    $r->post($a . '/documents/{id:\d+}/pdf', Guard::wrap([DocumentsController::class, 'attachPdf'], 'documents'));
    $r->post($a . '/documents/{id:\d+}/pdf/delete', Guard::wrap([DocumentsController::class, 'removePdf'], 'documents'));
    $r->post($a . '/documents/{id:\d+}/delete', Guard::wrap([DocumentsController::class, 'delete'], 'documents'));
    $r->post($a . '/documents/{id:\d+}/move', Guard::wrap([DocumentsController::class, 'move'], 'documents'));

    $r->get($a . '/videos', Guard::wrap([VideosController::class, 'index'], 'videos'));
    $r->post($a . '/videos/youtube', Guard::wrap([VideosController::class, 'youtube'], 'videos'));
    $r->post($a . '/videos/upload/init', Guard::wrap([VideosController::class, 'uploadInit'], 'videos'));
    $r->post($a . '/videos/upload/status', Guard::wrap([VideosController::class, 'uploadStatus'], 'videos'));
    $r->post($a . '/videos/upload/chunk', Guard::wrap([VideosController::class, 'uploadChunk'], 'videos'));
    $r->post($a . '/videos/upload/finish', Guard::wrap([VideosController::class, 'uploadFinish'], 'videos'));
    $r->post($a . '/videos/{id:\d+}', Guard::wrap([VideosController::class, 'update'], 'videos'));
    $r->post($a . '/videos/{id:\d+}/publish', Guard::wrap([VideosController::class, 'publish'], 'videos'));
    $r->post($a . '/videos/{id:\d+}/move', Guard::wrap([VideosController::class, 'move'], 'videos'));
    $r->post($a . '/videos/{id:\d+}/delete', Guard::wrap([VideosController::class, 'delete'], 'videos'));

    $r->get($a . '/attestation', Guard::wrap([AttestationController::class, 'index'], 'attestation'));
    $r->get($a . '/attestation/new', Guard::wrap([AttestationController::class, 'create'], 'attestation', 'edit'));
    $r->get($a . '/attestation/choose', Guard::wrap([AttestationController::class, 'choose'], 'attestation', 'edit'));
    $r->post($a . '/attestation', Guard::wrap([AttestationController::class, 'store'], 'attestation'));
    $r->get($a . '/attestation/{id:\d+}', Guard::wrap([AttestationController::class, 'edit'], 'attestation', 'edit'));
    $r->post($a . '/attestation/{id:\d+}', Guard::wrap([AttestationController::class, 'update'], 'attestation'));
    $r->post($a . '/attestation/{id:\d+}/publish', Guard::wrap([AttestationController::class, 'publish'], 'attestation'));
    $r->post($a . '/attestation/{id:\d+}/move', Guard::wrap([AttestationController::class, 'move'], 'attestation'));
    $r->post($a . '/attestation/{id:\d+}/delete', Guard::wrap([AttestationController::class, 'delete'], 'attestation'));
    $r->post($a . '/attestation/{id:\d+}/files', Guard::wrap([AttestationController::class, 'addFiles'], 'attestation'));
    $r->post($a . '/attestation/{id:\d+}/uploaded', Guard::wrap([AttestationController::class, 'uploaded'], 'attestation'));

    $r->get($a . '/pages', Guard::wrap([PagesController::class, 'index'], 'pages'));
    $r->get($a . '/pages/new', Guard::wrap([PagesController::class, 'create'], 'pages', 'edit'));
    $r->post($a . '/pages', Guard::wrap([PagesController::class, 'store'], 'pages'));
    $r->get($a . '/pages/slug', Guard::wrap([PagesController::class, 'slug'], 'pages', 'edit'));
    $r->post($a . '/pages/{id:\d+}/delete', Guard::wrap([PagesController::class, 'delete'], 'pages'));
    $r->post($a . '/pages/{id:\d+}/documents', Guard::wrap([PagesController::class, 'addDocument'], 'pages'));
    $r->post($a . '/pages/{id:\d+}/documents/order', Guard::wrap([PagesController::class, 'orderDocuments'], 'pages'));
    $r->get($a . '/pages/{id:\d+}', Guard::wrap([PagesController::class, 'edit'], 'pages', 'edit'));
    $r->post($a . '/pages/{id:\d+}', Guard::wrap([PagesController::class, 'update'], 'pages'));
    $r->post($a . '/pages/{id:\d+}/publish', Guard::wrap([PagesController::class, 'publish'], 'pages'));

    $r->get($a . '/staff', Guard::wrap([StaffController::class, 'index'], 'staff'));
    $r->get($a . '/staff/new', Guard::wrap([StaffController::class, 'create'], 'staff', 'edit'));
    $r->post($a . '/staff', Guard::wrap([StaffController::class, 'store'], 'staff'));
    $r->get($a . '/staff/{id:\d+}', Guard::wrap([StaffController::class, 'edit'], 'staff', 'edit'));
    $r->post($a . '/staff/{id:\d+}', Guard::wrap([StaffController::class, 'update'], 'staff'));
    $r->post($a . '/staff/{id:\d+}/publish', Guard::wrap([StaffController::class, 'publish'], 'staff'));
    $r->post($a . '/staff/{id:\d+}/move', Guard::wrap([StaffController::class, 'move'], 'staff'));
    $r->post($a . '/staff/{id:\d+}/delete', Guard::wrap([StaffController::class, 'delete'], 'staff'));

    $r->get($a . '/home', Guard::wrap([HomeController::class, 'index'], 'home'));
    $r->post($a . '/home/order', Guard::wrap([HomeController::class, 'order'], 'home'));
    $r->get($a . '/home/greeting', Guard::wrap([HomeController::class, 'greeting'], 'home', 'edit'));
    $r->post($a . '/home/greeting', Guard::wrap([HomeController::class, 'saveGreeting'], 'home'));
    $r->get($a . '/home/about', Guard::wrap([HomeController::class, 'about'], 'home', 'edit'));
    $r->post($a . '/home/about', Guard::wrap([HomeController::class, 'saveAbout'], 'home'));
    $r->get($a . '/home/news', Guard::wrap([HomeController::class, 'news'], 'home', 'edit'));
    $r->post($a . '/home/news', Guard::wrap([HomeController::class, 'saveNews'], 'home'));
    $r->get($a . '/home/links', Guard::wrap([HomeController::class, 'links'], 'home', 'edit'));
    $r->post($a . '/home/links', Guard::wrap([HomeController::class, 'saveLinks'], 'home'));
    $r->post($a . '/home/{key:[a-z]+}/toggle', Guard::wrap([HomeController::class, 'toggle'], 'home'));
    $r->post($a . '/home/{key:[a-z]+}/move', Guard::wrap([HomeController::class, 'move'], 'home'));
    $r->get($a . '/home/slides', Guard::wrap([HomeSlidesController::class, 'index'], 'home'));
    $r->get($a . '/home/slides/new', Guard::wrap([HomeSlidesController::class, 'create'], 'home', 'edit'));
    $r->post($a . '/home/slides', Guard::wrap([HomeSlidesController::class, 'store'], 'home'));
    $r->get($a . '/home/slides/{id:\d+}', Guard::wrap([HomeSlidesController::class, 'edit'], 'home', 'edit'));
    $r->post($a . '/home/slides/{id:\d+}', Guard::wrap([HomeSlidesController::class, 'update'], 'home'));
    $r->post($a . '/home/slides/{id:\d+}/publish', Guard::wrap([HomeSlidesController::class, 'publish'], 'home'));
    $r->post($a . '/home/slides/{id:\d+}/move', Guard::wrap([HomeSlidesController::class, 'move'], 'home'));
    $r->post($a . '/home/slides/{id:\d+}/delete', Guard::wrap([HomeSlidesController::class, 'delete'], 'home'));

    $r->get($a . '/groups', Guard::wrap([GroupsController::class, 'index'], 'groups'));
    $r->get($a . '/groups/new', Guard::wrap([GroupsController::class, 'create'], 'groups', 'edit'));
    $r->post($a . '/groups', Guard::wrap([GroupsController::class, 'store'], 'groups'));
    $r->get($a . '/groups/{id:\d+}', Guard::wrap([GroupsController::class, 'edit'], 'groups', 'edit'));
    $r->post($a . '/groups/{id:\d+}', Guard::wrap([GroupsController::class, 'update'], 'groups'));
    $r->post($a . '/groups/{id:\d+}/publish', Guard::wrap([GroupsController::class, 'publish'], 'groups'));
    $r->post($a . '/groups/{id:\d+}/move', Guard::wrap([GroupsController::class, 'move'], 'groups'));
    $r->post($a . '/groups/{id:\d+}/delete', Guard::wrap([GroupsController::class, 'delete'], 'groups'));

    $r->get($a . '/achievements', Guard::wrap([AchievementsController::class, 'index'], 'achievements'));
    $r->get($a . '/achievements/new', Guard::wrap([AchievementsController::class, 'create'], 'achievements', 'edit'));
    $r->post($a . '/achievements', Guard::wrap([AchievementsController::class, 'store'], 'achievements'));
    $r->get($a . '/achievements/{id:\d+}', Guard::wrap([AchievementsController::class, 'edit'], 'achievements', 'edit'));
    $r->post($a . '/achievements/{id:\d+}', Guard::wrap([AchievementsController::class, 'update'], 'achievements'));
    $r->post($a . '/achievements/{id:\d+}/publish', Guard::wrap([AchievementsController::class, 'publish'], 'achievements'));
    $r->post($a . '/achievements/{id:\d+}/move', Guard::wrap([AchievementsController::class, 'move'], 'achievements'));
    $r->post($a . '/achievements/{id:\d+}/delete', Guard::wrap([AchievementsController::class, 'delete'], 'achievements'));

    $r->get($a . '/reviews', Guard::wrap([ReviewsController::class, 'index'], 'reviews'));
    $r->get($a . '/reviews/new', Guard::wrap([ReviewsController::class, 'create'], 'reviews', 'edit'));
    $r->post($a . '/reviews', Guard::wrap([ReviewsController::class, 'store'], 'reviews'));
    $r->get($a . '/reviews/{id:\d+}', Guard::wrap([ReviewsController::class, 'edit'], 'reviews', 'edit'));
    $r->post($a . '/reviews/{id:\d+}', Guard::wrap([ReviewsController::class, 'update'], 'reviews'));
    $r->post($a . '/reviews/{id:\d+}/publish', Guard::wrap([ReviewsController::class, 'publish'], 'reviews'));
    $r->post($a . '/reviews/{id:\d+}/move', Guard::wrap([ReviewsController::class, 'move'], 'reviews'));
    $r->post($a . '/reviews/{id:\d+}/delete', Guard::wrap([ReviewsController::class, 'delete'], 'reviews'));

    $r->get($a . '/feedback', Guard::wrap([FeedbackController::class, 'index'], 'feedback'));
    $r->post($a . '/feedback/{id:\d+}/status', Guard::wrap([FeedbackController::class, 'status'], 'feedback'));
    $r->post($a . '/feedback/{id:\d+}/delete', Guard::wrap([FeedbackController::class, 'delete'], 'feedback'));

    $r->get($a . '/settings', Guard::wrap([SettingsController::class, 'show'], 'settings'));
    $r->post($a . '/settings', Guard::wrap([SettingsController::class, 'save'], 'settings'));
    $r->get($a . '/users', Guard::wrap([UsersController::class, 'index'], 'users'));
    $r->get($a . '/users/new', Guard::wrap([UsersController::class, 'create'], 'users', 'edit'));
    $r->post($a . '/users', Guard::wrap([UsersController::class, 'store'], 'users'));
    $r->get($a . '/users/{id:\d+}/edit', Guard::wrap([UsersController::class, 'edit'], 'users', 'edit'));
    $r->post($a . '/users/{id:\d+}', Guard::wrap([UsersController::class, 'update'], 'users'));
    $r->post($a . '/users/{id:\d+}/block', Guard::wrap([UsersController::class, 'block'], 'users'));
    $r->post($a . '/users/{id:\d+}/unblock', Guard::wrap([UsersController::class, 'unblock'], 'users'));
    $r->get($a . '/users/{id:\d+}/password', Guard::wrap([UsersController::class, 'passwordForm'], 'users', 'edit'));
    $r->post($a . '/users/{id:\d+}/password', Guard::wrap([UsersController::class, 'resetPassword'], 'users'));

    $r->get($a . '/menus', Guard::wrap([MenusController::class, 'index'], 'menus'));
    $r->post($a . '/menus', Guard::wrap([MenusController::class, 'save'], 'menus'));

    $r->get($a . '/translations', Guard::wrap([TranslationsController::class, 'index'], 'translations'));
    $r->post($a . '/translations', Guard::wrap([TranslationsController::class, 'save'], 'translations'));
    $r->post($a . '/translations/reset', Guard::wrap([TranslationsController::class, 'reset'], 'translations'));

    $r->get($a . '/backups', Guard::wrap([BackupsController::class, 'index'], 'backups'));
    $r->post($a . '/backups/archive', Guard::wrap([BackupsController::class, 'archive'], 'backups'));
    $r->post($a . '/backups/create', Guard::wrap([BackupsController::class, 'create'], 'backups'));
    $r->get($a . '/backups/download/{name:[A-Za-z0-9._-]+}', Guard::wrap([BackupsController::class, 'download'], 'backups'));
    $r->post($a . '/backups/delete/{name:[A-Za-z0-9._-]+}', Guard::wrap([BackupsController::class, 'delete'], 'backups'));
    $r->get($a . '/audit', Guard::wrap([AuditController::class, 'index'], 'audit'));

    // Страницы, созданные в админке: /{slug} и /kk/{slug} — строго после всех остальных маршрутов
    foreach (['ru', 'kk'] as $lang) {
        $r->get('/' . $lang . '/{slug:[a-z0-9]+(?:-[a-z0-9]+)*}',
            static fn(array $p = []) => (new SiteController($lang))->dispatch('staticPage', $p));
    }

    // Старые адреса без языка (/novosti, /kontakty, /{slug} ...) — 301 на /ru/...
    $legacy = static function (array $p = []): string {
        $uri = (string)parse_url((string)($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
        $base = rtrim((string)config('base_path', ''), '/');
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $qs = (string)($_SERVER['QUERY_STRING'] ?? '');
        redirect(url('/ru' . '/' . ltrim($uri, '/') . ($qs !== '' ? '?' . $qs : '')), 301);
    };
    foreach (['/pedagogi', '/pedagogi/{id:\d+}', '/gruppy', '/gruppy/{id:\d+}', '/novosti', '/novosti/{slug:[A-Za-z0-9_-]+}', '/fotogalereya',
        '/fotogalereya/{slug:[A-Za-z0-9_-]+}', '/video', '/dokumenty', '/dokumenty/{id:\d+}', '/attestatsiya', '/dostizheniya',
        '/otzyvy', '/kontakty', '/{slug:[a-z0-9]+(?:-[a-z0-9]+)*}'] as $old) {
        $r->get($old, $legacy);
    }

    if (getenv('APP_ENV') === 'testing') {
        $r->get('/__test/error', [ErrorController::class, 'throw']);
        $r->get('/__test/session-age', [SessionController::class, 'age']);
        $r->get('/__test/media-picker', Guard::wrap([MediaPickerController::class, 'show']));
        $r->post('/__test/media-picker', Guard::wrap([MediaPickerController::class, 'echo']));
        $r->post('/__test/clock', [ClockController::class, 'set']);
        $r->post('/__test/media-usage', [MediaUsageController::class, 'set']);
    }
};
