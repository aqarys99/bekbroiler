<?php
declare(strict_types=1);

namespace App\Controllers\Site;

use App\Core\Captcha;
use App\Core\Clock;
use App\Core\Session;
use App\Core\HttpException;
use App\Core\SiteCache;
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Document;
use App\Models\Feedback;
use App\Models\Group;
use App\Models\Media;
use App\Models\News;
use App\Models\NewsRubric;
use App\Models\Page;
use App\Models\Review;
use App\Models\Staff;
use App\Models\Video;
use App\Site\Ctx;
use App\Site\Sections;
use App\Site\Theme;

/** Страницы публичного сайта. Один экземпляр на язык (маршруты регистрируются для / и /kk). */
final class SiteController
{
    public const NEWS_PER_PAGE = 9;
    public const PDFJS_VERSION = '6.5.438';
    public const PAGEFLIP_VERSION = '2.0.7';
    public const DOCXPREVIEW_VERSION = '0.4.1';
    public const JSZIP_VERSION = '3.10.1';

    /** Действие страницы => раздел, который можно выключить (Sections::TOGGLEABLE). Просмотр и скачивание документа не выключаются. */
    private const SECTION_OF = [
        'staff' => 'staff', 'staffView' => 'staff', 'groups' => 'groups', 'groupView' => 'groups',
        'newsList' => 'news', 'newsItem' => 'news', 'gallery' => 'gallery', 'album' => 'gallery',
        'videos' => 'videos', 'documents' => 'documents', 'achievements' => 'achievements', 'reviews' => 'reviews',
    ];

    public function __construct(private readonly string $lang)
    {
    }

    /** Общий вход: язык, кэш (I-13), заголовки. */
    public function dispatch(string $action, array $params = []): string
    {
        Ctx::init($this->lang);
        $path = $this->requestPath();
        if ($this->lang === 'kk' && !Ctx::kkEnabled()) {
            // казахская версия выключена в настройках (I-11) — на русскую страницу
            redirect(Ctx::url($path, [], 'ru'), 302);
        }
        if (($section = self::SECTION_OF[$action] ?? null) !== null && !Sections::isOn($section)) {
            throw new HttpException(404); // раздел выключен в настройках
        }
        $pageNo = $action === 'newsList' ? max(1, min(100000, (int)($_GET['page'] ?? 1))) : 1;
        $key = implode('|', [Ctx::origin(), $this->lang, $path, $pageNo, Ctx::$a11y ? 'a11y' : '-', Theme::name(), $this->filterKey($action)]);
        $this->headers();
        if ($action === 'contacts') {
            // в странице форма с CSRF-токеном и капчей: не кэшируем и не даём кэшировать браузеру
            if (!headers_sent()) {
                header('Cache-Control: no-store');
            }
            return $this->contacts($params);
        }
        if ($action === 'documentDownload') {
            return $this->documentDownload($params); // файл отдаётся без кэша страниц
        }
        $cached = SiteCache::get($key);
        if ($cached !== null) {
            return $cached;
        }
        $html = $this->$action($params);
        SiteCache::put($key, $html);
        return $html;
    }

    /** Страница 404 в оформлении темы (вызывает ErrorHandler для адресов вне админки). */
    public static function notFound(): string
    {
        [$lang, $path] = Ctx::pathOf((string)($_SERVER['REQUEST_URI'] ?? '/'));
        $self = new self($lang === 'kk' && \App\Site\Ctx::kkEnabled() ? 'kk' : 'ru');
        Ctx::init($self->lang);
        return $self->page('404', [], ['key' => '404', 'path' => '/', 'title' => tt('404.title'), 'description' => '', 'noindex' => true]);
    }

    /** Фильтры списка педагогов (GET) входят в ключ кэша страницы. */
    private function filterKey(string $action): string
    {
        if ($action === 'newsList') {
            return 'r:' . $this->rubricParam();
        }
        if ($action !== 'staff') {
            return '';
        }
        [$pos, $cat] = $this->staffFilters(Staff::published());
        return 'f:' . $pos . '|' . $cat;
    }

    /**
     * Нормализованные фильтры педагогов: неизвестные значения -> '' (без фильтра), чтобы мусорный параметр не плодил кэш.
     * @return array{0:string,1:string}
     */
    private function staffFilters(array $all): array
    {
        $reqPos = is_string($_GET['position'] ?? null) ? (string)$_GET['position'] : '';
        $reqCat = is_string($_GET['category'] ?? null) ? (string)$_GET['category'] : '';
        $pos = '';
        $cat = '';
        foreach ($all as $s) {
            if ($reqPos !== '' && (string)$s['position'] === $reqPos) {
                $pos = $reqPos;
            }
            if ($reqCat !== '' && $s['category'] === $reqCat && in_array($reqCat, Staff::CATEGORIES, true)) {
                $cat = $reqCat;
            }
        }
        return [$pos, $cat];
    }

    private function headers(): void
    {
        if (!headers_sent()) {
            header('Content-Type: text/html; charset=utf-8');
            header('X-Content-Type-Options: nosniff');
            header('Content-Language: ' . $this->lang);
        }
    }

    private function requestPath(): string
    {
        return Ctx::pathOf((string)($_SERVER['REQUEST_URI'] ?? '/'))[1];
    }

    // ---------------------------------------------------------------- страницы

    protected function home(array $p): string
    {
        $home = \App\Models\HomePage::forSite();
        $news = Sections::isOn('news') ? News::published(1, $home['news_count'])['items'] : [];
        $staff = Sections::isOn('staff') ? Staff::published() : [];
        $groups = Sections::isOn('groups') ? Group::published() : [];
        $hero = ($id = (int)setting('hero_media_id', 0)) > 0 ? Media::find($id) : null;
        $founded = (int)setting('founded_year', 0);
        $children = 0;
        $groupCount = 0;
        foreach ($groups as $g) {
            $children += (int)($g['children_count'] ?? 0);
            $groupCount += (int)($g['groups_count'] ?? 1) ?: 1;
        }
        if ($children === 0) {
            $children = (int)setting('capacity', 0);
        }
        $years = $founded > 0 ? max(0, (int)Clock::nowUtc()->format('Y') - $founded) : 0;
        $stats = array_filter([
            ['n' => $years, 'label' => tt('stats.years')],
            ['n' => $children, 'label' => tt('stats.children')],
            ['n' => $groupCount, 'label' => tt('stats.groups')],
            ['n' => count($staff), 'label' => tt('stats.staff')],
        ], static fn(array $s): bool => $s['n'] > 0);
        $about = Page::published('o-nas');
        $first = $home['slides'][0]['photo'] ?? null;
        $ogImage = $first !== null ? media_url($first, 'large', 'jpg') : ($hero !== null ? media_url($hero, 'large', 'jpg') : '');
        return $this->page('home', [
            'hero' => $hero, 'stats' => $stats, 'news' => $news,
            'staff' => array_slice($staff, 0, 4), 'groups' => array_slice($groups, 0, 4),
            'about' => $about, 'aboutBody' => $about !== null ? News::renderBody(loc($about, 'body'), 'large', tt('news.video_missing')) : '',
            'info' => $this->info(), 'home' => $home,
        ], [
            'key' => 'home', 'path' => '/', 'title' => '',
            'description' => tt('home.description', ['name' => $this->siteName()]),
            'og_image' => $ogImage,
        ]);
    }

    protected function staticPage(array $p): string
    {
        $row = Page::published((string)($p['slug'] ?? ''));
        if ($row === null) {
            throw new HttpException(404);
        }
        $slug = (string)$row['slug'];
        $title = loc($row, 'title');
        $body = News::renderBody(loc($row, 'body'), 'large', tt('news.video_missing'));
        $docs = Document::publishedForPage((int)$row['id']);
        $gallery = ($row['kind'] ?? 'regular') === 'regular' ? Page::gallery($row) : [];
        return $this->page('page', ['row' => $row, 'heading' => $title, 'body' => $body, 'docs' => $docs, 'gallery' => $gallery], [
            'key' => $slug, 'path' => '/' . $slug, 'title' => $title,
            'description' => $this->excerpt($body) ?: tt('home.description', ['name' => $this->siteName()]),
            'seo_title' => $this->seoOf($row, 'seo_title'), 'seo_description' => $this->seoOf($row, 'seo_description'),
        ]);
    }

    protected function staff(array $p): string
    {
        $all = Staff::published();
        $positions = [];
        $cats = [];
        foreach ($all as $s) {
            $positions[(string)$s['position']] = loc($s, 'position', null, false);
            if (in_array($s['category'], Staff::CATEGORIES, true)) {
                $cats[(string)$s['category']] = tt('staff.cat.' . $s['category']);
            }
        }
        [$pos, $cat] = $this->staffFilters($all);
        $leaders = [];
        $teachers = [];
        foreach ($all as $s) {
            if (($pos !== '' && (string)$s['position'] !== $pos) || ($cat !== '' && (string)$s['category'] !== $cat)) {
                continue;
            }
            if ((int)$s['is_leader'] === 1) {
                $leaders[] = $s;
            } else {
                $teachers[] = $s;
            }
        }
        $query = array_filter(['position' => $pos, 'category' => $cat], static fn(string $v): bool => $v !== '');
        return $this->page('staff', [
            'staff' => [...$leaders, ...$teachers], 'leaders' => $leaders, 'teachers' => $teachers,
            'positions' => $positions, 'categories' => $cats, 'selPosition' => $pos, 'selCategory' => $cat,
            'filtered' => $query !== [], 'hasStaff' => $all !== [],
        ], [
            'key' => 'pedagogi', 'path' => '/pedagogi', 'query' => $query, 'title' => tt('nav.staff'), 'description' => tt('staff.lead'),
        ]);
    }

    protected function staffView(array $p): string
    {
        $row = Staff::publishedById((int)($p['id'] ?? 0));
        if ($row === null) {
            throw new HttpException(404);
        }
        $name = loc($row, 'full_name', null, false);
        $kk = Ctx::isKk();
        $pick = static fn(string $f): string => $kk && trim((string)$row[$f . '_kk']) !== '' ? (string)$row[$f . '_kk'] : (string)$row[$f];
        $pos = loc($row, 'position', null, false);
        return $this->page('staff-view', [
            'row' => $row, 'heading' => $name, 'position' => $pos,
            'courses' => Staff::lines($pick('courses')), 'awards' => Staff::lines($pick('awards')),
            'education' => loc($row, 'education', null, false),
        ], [
            'key' => 'pedagogi', 'path' => '/pedagogi/' . (int)$row['id'], 'title' => $name,
            'description' => $pos !== '' ? $pos : tt('staff.lead'),
            'og_image' => is_array($row['photo']) ? media_url($row['photo'], 'large', 'jpg') : '',
        ]);
    }

    protected function groups(array $p): string
    {
        return $this->page('groups', ['groups' => Group::published()], [
            'key' => 'gruppy', 'path' => '/gruppy', 'title' => tt('nav.groups'), 'description' => tt('groups.lead'),
        ]);
    }

    protected function groupView(array $p): string
    {
        $g = Group::publishedById((int)($p['id'] ?? 0));
        if ($g === null) {
            throw new HttpException(404);
        }
        $name = loc($g, 'name', null, false);
        $desc = News::renderBody(loc($g, 'description'), 'large', tt('news.video_missing'));
        return $this->page('group-view', ['g' => $g, 'heading' => $name, 'body' => $desc], [
            'key' => 'gruppy', 'path' => '/gruppy/' . (int)$g['id'], 'title' => $name,
            'description' => $this->excerpt($desc) ?: tt('groups.lead'),
            'og_image' => is_array($g['photo']) ? media_url($g['photo'], 'large', 'jpg') : '',
        ]);
    }

    /** ?rubric=ID — только существующая рубрика, иначе 0 (без фильтра). */
    private function rubricParam(): int
    {
        $v = $_GET['rubric'] ?? '';
        $id = is_string($v) && preg_match('/^\d{1,9}$/', $v) ? (int)$v : 0;
        return $id > 0 && NewsRubric::find($id) !== null ? $id : 0;
    }

    protected function newsList(array $p): string
    {
        $pageNo = max(1, min(100000, (int)($_GET['page'] ?? 1)));
        $rubric = $this->rubricParam();
        $res = News::published($pageNo, self::NEWS_PER_PAGE, $rubric > 0 ? $rubric : null);
        $query = ($rubric > 0 ? ['rubric' => $rubric] : []) + ($res['page'] > 1 ? ['page' => $res['page']] : []);
        $rubrics = array_values(array_filter(NewsRubric::all(), static fn(array $r): bool => $r['news_count'] > 0));
        return $this->page('news-list', ['news' => $res, 'rubrics' => $rubrics, 'rubric' => $rubric], [
            'key' => 'novosti', 'path' => '/novosti', 'query' => $query,
            'title' => tt('nav.news') . ($res['page'] > 1 ? ' — ' . tt('news.page', ['n' => $res['page']]) : ''),
            'description' => tt('news.lead'),
        ]);
    }

    protected function newsItem(array $p): string
    {
        $row = News::findPublishedBySlug((string)($p['slug'] ?? ''));
        if ($row === null) {
            throw new HttpException(404);
        }
        $kk = Ctx::isKk() && News::isTranslated($row);
        if (Ctx::isKk() && !$kk) {
            Ctx::$missing = true;
        }
        $title = $kk ? (string)$row['kk_title'] : (string)$row['title'];
        $excerpt = $kk && trim((string)$row['kk_excerpt']) !== '' ? (string)$row['kk_excerpt'] : (string)$row['excerpt'];
        $bodyHtml = $kk ? (string)$row['kk_body'] : (string)$row['body'];
        $body = News::renderBody($bodyHtml, 'large', tt('news.video_missing'));
        $cover = is_array($row['effective_cover']) ? $row['effective_cover'] : null;
        return $this->page('news-item', [
            'row' => $row, 'heading' => $title, 'body' => $body, 'cover' => $cover, 'photos' => $row['photos'],
            'video' => $row['video'], 'rubric' => $row['rubric'], 'albums' => Album::publishedForNews((int)$row['id']),
            'date' => $this->date((string)$row['published_at']),
        ], [
            'key' => 'novosti', 'path' => '/novosti/' . $row['slug'], 'title' => $title, 'og_type' => 'article',
            'description' => $excerpt !== '' ? $this->cut($excerpt) : $this->excerpt($body),
            'seo_title' => $this->seoOf($row, 'seo_title'), 'seo_description' => $this->seoOf($row, 'seo_description'),
            'og_image' => $cover !== null ? media_url($cover, 'large', 'jpg') : '',
        ]);
    }

    protected function gallery(array $p): string
    {
        return $this->page('gallery', ['albums' => Album::published()], [
            'key' => 'fotogalereya', 'path' => '/fotogalereya', 'title' => tt('nav.gallery'), 'description' => tt('gallery.lead'),
        ]);
    }

    protected function album(array $p): string
    {
        $a = Album::publishedBySlug((string)($p['slug'] ?? ''));
        if ($a === null) {
            throw new HttpException(404);
        }
        $title = loc($a, 'title');
        return $this->page('album', ['album' => $a, 'heading' => $title, 'text' => loc($a, 'description')], [
            'key' => 'fotogalereya', 'path' => '/fotogalereya/' . $a['slug'], 'title' => $title,
            'description' => $this->cut(loc($a, 'description')) ?: tt('gallery.lead'),
            'og_image' => is_array($a['cover']) ? media_url($a['cover'], 'large', 'jpg') : '',
        ]);
    }

    protected function videos(array $p): string
    {
        $items = [];
        foreach (Video::published() as $v) {
            $title = loc($v, 'title');
            $items[] = ['title' => $title, 'html' => video_embed(['title' => $title] + $v)];
        }
        return $this->page('videos', ['items' => $items], [
            'key' => 'video', 'path' => '/video', 'title' => tt('nav.videos'), 'description' => tt('videos.lead'),
        ]);
    }

    protected function documents(array $p): string
    {
        return $this->page('documents', ['groups' => Document::publishedByPage()], [
            'key' => 'dokumenty', 'path' => '/dokumenty', 'title' => tt('nav.documents'), 'description' => tt('documents.lead'),
        ]);
    }

    /** Раздел «Аттестация»: карточки всех опубликованных подразделов по порядку меню. */
    protected function attestation(array $p): string
    {
        return $this->page('attestation', ['sections' => Page::publishedAttestation()], [
            'key' => 'attestatsiya', 'path' => '/attestatsiya', 'title' => tt('att.eyebrow'), 'description' => tt('att.lead'),
        ]);
    }

    /**
     * Скачивание оригинала через маршрут сайта: файл отдаётся, только если скачивание разрешено.
     * Ограничение: сами файлы лежат в public/uploads/docs под случайными именами; ссылка на оригинал нигде не показывается,
     * но PDF, который открывается в читалке/книге, браузер получает по прямому адресу.
     */
    protected function documentDownload(array $p): string
    {
        $doc = Document::findDownloadable((int)($p['id'] ?? 0));
        if ($doc === null) {
            throw new HttpException(404);
        }
        $path = rtrim(\App\Core\DiskUsage::uploadsDir(), '/') . '/' . ltrim((string)$doc['file_path'], '/');
        if (str_contains((string)$doc['file_path'], '..') || !is_file($path)) {
            throw new HttpException(404);
        }
        $name = (string)$doc['file_name'] !== '' ? (string)$doc['file_name'] : basename($path);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: ' . ((string)$doc['file_mime'] !== '' ? (string)$doc['file_mime'] : 'application/octet-stream'));
        header('Content-Length: ' . (string)filesize($path));
        header("Content-Disposition: attachment; filename=\"" . preg_replace('/[^A-Za-z0-9._-]/', '_', $name) . "\"; filename*=UTF-8''" . rawurlencode($name));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, max-age=0');
        readfile($path);
        exit;
    }

    protected function documentView(array $p): string
    {
        $doc = Document::findPublishedViewable((int)($p['id'] ?? 0));
        if ($doc === null) {
            throw new HttpException(404);
        }
        $title = loc($doc, 'title');
        $cat = $doc['page_id'] !== null ? loc($doc, 'page_title', 'page_title_kk', false) : '';
        return $this->page('document-view', [
            'doc' => $doc, 'heading' => $title, 'category' => $cat,
            'date' => !empty($doc['doc_date']) ? date('d.m.Y', (int)strtotime((string)$doc['doc_date'])) : '',
            'mode' => (string)$doc['view_mode'] === 'book' ? 'book' : 'reader',
            'vendor' => [
                'docx' => url('/assets/vendor/docx-preview/' . self::DOCXPREVIEW_VERSION . '/docx-preview.min.js'),
                'jszip' => url('/assets/vendor/jszip/' . self::JSZIP_VERSION . '/jszip.min.js'),
                'pdfjs' => url('/assets/vendor/pdfjs/' . self::PDFJS_VERSION . '/'),
                'pageflip' => url('/assets/vendor/page-flip/' . self::PAGEFLIP_VERSION . '/page-flip.browser.js'),
            ],
            'listUrl' => !empty($doc['page_slug']) ? surl('/' . $doc['page_slug']) : surl('/dokumenty'),
            'backLabel' => $cat !== '' ? $cat : tt('docview.back'),
        ], [
            'key' => 'dokumenty', 'path' => '/dokumenty/' . (int)$doc['id'], 'title' => $title,
            'description' => tt('docview.description', ['title' => $title]),
        ]);
    }

    protected function achievements(array $p): string
    {
        return $this->page('achievements', ['items' => Achievement::published()], [
            'key' => 'dostizheniya', 'path' => '/dostizheniya', 'title' => tt('nav.achievements'), 'description' => tt('achievements.lead'),
        ]);
    }

    protected function reviews(array $p): string
    {
        $items = Review::published();
        if ($items === []) {
            throw new HttpException(404);
        }
        return $this->page('reviews', ['items' => $items], [
            'key' => 'otzyvy', 'path' => '/otzyvy', 'title' => tt('nav.reviews'), 'description' => tt('reviews.lead'),
        ]);
    }

    protected function contacts(array $p): string
    {
        $map = (string)setting('map_src', '');
        $ym = \App\Core\YandexMap::fromSettings();
        if ($ym !== null && $ym['widget'] !== '') {
            $map = $ym['widget'];
            $mapOpen = $ym['open'];
            $mapRoute = $ym['route'];
        } elseif ($ym !== null) {
            $map = '';
            $mapOpen = $ym['open'];
            $mapRoute = $ym['route'];
        } else {
            ['open' => $mapOpen, 'route' => $mapRoute] = \App\Core\YandexMap::fromEmbed($map);
        }
        Session::start();
        $state = $_SESSION['_contact_form'] ?? null;
        unset($_SESSION['_contact_form']);
        $state = is_array($state) ? $state : [];
        $q = Captcha::question();
        return $this->page('contacts', [
            'mapOpen' => $mapOpen,
            'mapRoute' => $mapRoute,
            'form' => [
                'action' => Ctx::url('/kontakty'),
                'sent' => !empty($state['sent']),
                'errors' => (array)($state['errors'] ?? []),
                'old' => (array)($state['old'] ?? []) + ['name' => '', 'phone' => '', 'message' => ''],
                'q' => $q,
            ],
            'address' => $this->settingLoc('address'),
            'phones' => array_values(array_filter((array)setting('phones', []), 'is_string')),
            'email' => (string)setting('email', ''),
            'whatsapp' => (string)setting('whatsapp', ''),
            'hours' => (string)setting('work_hours', ''),
            'socials' => $this->socials(),
            'map' => preg_match('~^https://~i', $map) ? $map : '',
        ], [
            'key' => 'kontakty', 'path' => '/kontakty', 'title' => tt('nav.contacts'),
            'description' => tt('contacts.lead', ['name' => $this->siteName()]),
        ]);
    }

    /** POST формы обратной связи: CSRF, honeypot, ограничение по IP, капча, сохранение, письмо, PRG. */
    public function submitContact(array $p = []): string
    {
        Ctx::init($this->lang);
        if ($this->lang === 'kk' && !Ctx::kkEnabled()) {
            redirect(Ctx::url('/kontakty', [], 'ru'), 302);
        }
        Session::start();
        $back = Ctx::url('/kontakty') . '#feedback';
        $fail = static function (array $errors, array $old) use ($back): never {
            $_SESSION['_contact_form'] = ['errors' => $errors, 'old' => $old];
            redirect($back);
        };
        $ip = \App\Core\Auth::ip();
        $in = [];
        foreach (['name', 'phone', 'message'] as $k) {
            $in[$k] = is_string($_POST[$k] ?? null) ? $_POST[$k] : '';
        }
        $old = ['name' => mb_substr($in['name'], 0, 100), 'phone' => mb_substr($in['phone'], 0, 30), 'message' => mb_substr($in['message'], 0, 2000)];
        if (!csrf_verify(is_string($_POST['_csrf'] ?? null) ? $_POST['_csrf'] : null)) {
            $fail(['form' => 'form.error.csrf'], $old);
        }
        if (Feedback::throttled($ip)) {
            $fail(['form' => 'form.error.throttled'], $old);
        }
        Feedback::recordAttempt($ip);
        $hp = $_POST['website'] ?? '';
        if (!is_string($hp) || trim($hp) !== '') {
            // honeypot заполнен: бот. Делаем вид, что всё хорошо, ничего не сохраняем.
            $_SESSION['_contact_form'] = ['sent' => true];
            redirect($back);
        }
        $res = Feedback::validate($in);
        $errors = $res['errors'];
        if (!Captcha::check($_POST['captcha'] ?? null)) {
            $errors['captcha'] = 'form.error.captcha';
        }
        if ($errors) {
            $fail($errors, $old);
        }
        $v = $res['values'];
        $id = Feedback::create($v['name'], $v['phone'], $v['message'], $this->lang, $ip);
        Feedback::notify($id, $v['name'], $v['phone'], $v['message'], $this->lang);
        $_SESSION['_contact_form'] = ['sent' => true];
        redirect($back);
    }

    // ---------------------------------------------------------------- сборка страницы

    /** Рендерит шаблон темы с общими данными и мета-тегами. */
    private function page(string $tpl, array $data, array $meta): string
    {
        $name = $this->siteName();
        $title = (string)($meta['title'] ?? '');
        $path = (string)($meta['path'] ?? '/');
        $query = (array)($meta['query'] ?? []);
        $origin = Ctx::origin();
        $alt = [];
        if (Ctx::kkEnabled()) {
            foreach (['ru', 'kk'] as $l) {
                $alt[$l] = $origin . Ctx::url($path, $query, $l);
            }
        }
        $logoId = (int)setting('logo_media_id', 0);
        $flags = Sections::flags();
        $activeKey = (string)($meta['key'] ?? '');
        $site = [
            'name' => $name,
            'logo' => $logoId > 0 ? Media::find($logoId) : null,
            'flags' => $flags,
            'pages' => Sections::pages(),
            'nav' => ['main' => \App\Site\SiteMenu::build('main', $flags, $activeKey), 'footer' => \App\Site\SiteMenu::build('footer', $flags, $activeKey)],
            'contacts' => ['phones' => (array)setting('phones', []), 'email' => (string)setting('email', ''), 'address' => $this->settingLoc('address')],
            'kk' => Ctx::kkEnabled(),
            'a11y_enabled' => (bool)setting('a11y_enabled', true),
            'switch' => [
                'ru' => Ctx::url($path, $query, 'ru'),
                'kk' => Ctx::url($path, $query, 'kk'),
            ],
            'year' => Clock::nowUtc()->format('Y'),
            'footer_text' => $this->seoOf(['footer_text' => (string)setting('footer_text', ''), 'footer_text_kk' => (string)setting('footer_text_kk', '')], 'footer_text'),
        ];
        // SEO: поле страницы (на языке сайта) -> обычный заголовок/описание -> общие настройки сайта
        $siteTitle = $this->seoOf(['seo_title' => (string)setting('seo_title', ''), 'seo_title_kk' => (string)setting('seo_title_kk', '')], 'seo_title');
        $siteDesc = $this->seoOf(['seo_description' => (string)setting('seo_description', ''), 'seo_description_kk' => (string)setting('seo_description_kk', '')], 'seo_description');
        $fullTitle = ($seoT = (string)($meta['seo_title'] ?? '')) !== '' ? $seoT
            : ($title === '' ? ($siteTitle !== '' ? $siteTitle : $name) : $title . ' — ' . $name);
        $description = ($seoD = (string)($meta['seo_description'] ?? '')) !== '' ? $seoD
            : (($meta['key'] ?? '') === 'home' && $siteDesc !== '' ? $siteDesc
                : ((string)($meta['description'] ?? '') !== '' ? (string)$meta['description'] : $siteDesc));
        $m = [
            'title' => $fullTitle,
            'description' => $description,
            'canonical' => $origin . Ctx::url($path, $query),
            'alternates' => $alt,
            'og_type' => (string)($meta['og_type'] ?? 'website'),
            'og_image' => ($img = (string)($meta['og_image'] ?? '')) !== '' ? $origin . $img : '',
            'active' => (string)($meta['key'] ?? ''),
            'noindex' => !empty($meta['noindex']),
        ];
        // Ctx::$missing выставляется при разборе шаблона страницы и читается layout'ом (он рендерится после)
        return Theme::render($tpl, $data + ['site' => $site, 'meta' => $m]);
    }

    // ---------------------------------------------------------------- вспомогательное

    /** SEO-поле на языке сайта: kk — поле _kk, иначе основное; пустое остаётся пустым (дальше работает запасной вариант). */
    private function seoOf(array $row, string $field): string
    {
        return trim((string)($row[Ctx::isKk() ? $field . '_kk' : $field] ?? ''));
    }

    private function siteName(): string
    {
        $n = trim((string)setting('site_name', ''));
        return $n !== '' ? $n : (string)t('app.name');
    }

    private function settingLoc(string $key): string
    {
        $row = [$key => (string)setting($key, ''), $key . '_kk' => (string)setting($key . '_kk', '')];
        return Ctx::pick($row, $key);
    }

    /** @return array<int,array{label:string,value:string}> строки блока «Общая информация» */
    private function info(): array
    {
        $full = Ctx::pick(['a' => (string)setting('full_name', ''), 'a_kk' => (string)setting('full_name_kk', '')], 'a', null, false);
        $dir = Ctx::pick(['a' => (string)setting('director', ''), 'a_kk' => (string)setting('director_kk', '')], 'a', null, false);
        $langs = array_map(static fn($l): string => tt('lang.' . $l), array_filter((array)setting('teach_langs', []), 'is_string'));
        $num = trim((string)setting('license_number', ''));
        $ld = (string)setting('license_date', '');
        $license = $num === '' ? '' : ($ld !== '' && ($ts = strtotime($ld)) !== false
            ? tt('info.license_fmt', ['n' => $num, 'd' => date('d.m.Y', $ts)])
            : '№ ' . $num);
        $rows = [
            [tt('info.full_name'), $full],
            [tt('info.director'), $dir],
            [tt('info.founded'), (string)setting('founded_year', '')],
            [tt('info.capacity'), (int)setting('capacity', 0) > 0 ? tt('info.places', ['n' => (int)setting('capacity')]) : ''],
            [tt('info.languages'), implode(', ', $langs)],
            [tt('info.hours'), (string)setting('work_hours', '')],
            [tt('info.license'), $license],
        ];
        $out = [];
        foreach ($rows as [$l, $v]) {
            if (trim($v) !== '') {
                $out[] = ['label' => $l, 'value' => $v];
            }
        }
        return $out;
    }

    /** @return array<int,array{key:string,url:string}> только http(s)-адреса */
    private function socials(): array
    {
        $out = [];
        foreach (['instagram', 'facebook', 'youtube', 'telegram', 'twogis'] as $k) {
            $u = (string)setting($k, '');
            if (preg_match('~^https?://~i', $u)) {
                $out[] = ['key' => $k, 'url' => $u];
            }
        }
        return $out;
    }

    private function date(string $utc): string
    {
        return $utc === '' ? '' : Clock::toLocal($utc)->format('d.m.Y');
    }

    private function excerpt(string $html): string
    {
        return $this->cut(html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    private function cut(string $text): string
    {
        $text = trim((string)preg_replace('/\s+/u', ' ', $text));
        return mb_strlen($text) > 160 ? rtrim(mb_substr($text, 0, 157)) . '…' : $text;
    }
}
