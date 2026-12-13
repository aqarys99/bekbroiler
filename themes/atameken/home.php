<?php
/**
 * Главная «Атамекен». Каждый блок выводится только при наличии данных.
 * @var array $site @var ?array $hero @var array $news @var array $staff @var array $groups
 * @var ?array $about @var string $aboutBody @var array $info
 */
use App\Models\Achievement;
use App\Models\Album;
use App\Models\Document;
use App\Models\Group;
use App\Models\Page;
use App\Models\Staff;
use App\Site\Ctx;
use App\Site\Theme;

require_once Theme::find('_helpers');

$flags = $site['flags'];
$name = (string)$site['name'];
$founded = (int)setting('founded_year', 0);
$director = Ctx::pick(['a' => (string)setting('director', ''), 'a_kk' => (string)setting('director_kk', '')], 'a', null, false);

// данные, которых нет в $data контроллера
$allGroups = Group::published();
$allStaff = Staff::published();
$albums = array_slice(Album::published(), 0, 4);
$attPages = Page::publishedAttestation();
$achievements = array_slice(Achievement::published(), 0, 3);
$attLink = '';
foreach ($attPages as $ap) {
    if ($ap['slug'] === 'attestatsiya') { $attLink = surl('/' . $ap['slug']); }
}
if ($attLink === '' && $attPages) { $attLink = surl('/' . $attPages[0]['slug']); }
$aboutLink = isset($site['pages']['o-nas']) ? surl('/o-nas') : '';

// цифры: группы и дети — из таблицы групп, педагоги — из списка педагогов, год — из настроек
$children = 0;
$groupCount = 0;
foreach ($allGroups as $g) {
    $children += (int)($g['children_count'] ?? 0);
    $groupCount += (int)($g['groups_count'] ?? 0) ?: 1;
}
$numbers = array_values(array_filter([
    ['n' => $groupCount, 'label' => tt('stats.groups')],
    ['n' => $children, 'label' => tt('stats.children')],
    ['n' => count($allStaff), 'label' => tt('stats.staff')],
    ['n' => $founded, 'label' => tt('stats.founded')],
], static fn(array $s): bool => $s['n'] > 0));

// слово руководителя: начало страницы «о нас» (до ~480 знаков, по границе предложения)
$greet = '';
if ($about !== null) {
    $plain = trim((string)preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($aboutBody), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    if (mb_strlen($plain) > 480) {
        $cut = mb_substr($plain, 0, 480);
        $dot = max((int)mb_strrpos($cut, '. '), (int)mb_strrpos($cut, '! '), (int)mb_strrpos($cut, '? '));
        $plain = $dot > 200 ? mb_substr($cut, 0, $dot + 1) : rtrim($cut, " ,;:-") . '…';
    }
    $greet = $plain;
}

// быстрые карточки
$quick = [];
if ($attLink !== '') { $quick[] = [$attLink, 'file', tt('att.eyebrow'), tt('home.quick_att')]; }
if ($flags['staff']) { $quick[] = [surl('/pedagogi'), 'users', tt('home.quick_staff_title'), tt('home.quick_staff')]; }
if ($flags['groups']) { $quick[] = [surl('/gruppy'), 'smile', tt('nav.groups'), tt('home.quick_groups')]; }
if ($flags['news']) { $quick[] = [surl('/novosti'), 'news', tt('nav.news'), tt('home.quick_news')]; }
if ($flags['gallery']) { $quick[] = [surl('/fotogalereya'), 'camera', tt('nav.gallery'), tt('home.quick_gallery')]; }
$quick = array_slice($quick, 0, 4);

// документ для показа в блоке аттестации
$featured = null;
foreach (Document::publishedByPage() as $grp) {
    foreach ($grp['documents'] as $d) {
        if ($d['can_view']) { $featured = $d + ['page_title_loc' => loc($grp['page'], 'title')]; break 2; }
    }
}

// карта и маршрут (только Яндекс: координаты берутся из адреса виджета)
$map = (string)setting('map_src', '');
$map = preg_match('~^https://~i', $map) ? $map : '';
$mapOpen = '';
$mapRoute = '';
if ($map !== '' && preg_match('~^https://([a-z0-9.-]+\.)?yandex\.(kz|ru)/~i', $map)) {
    parse_str((string)parse_url($map, PHP_URL_QUERY), $q);
    $host = (string)parse_url($map, PHP_URL_HOST);
    if (isset($q['ll']) && preg_match('/^(-?\d+(\.\d+)?),(-?\d+(\.\d+)?)$/', (string)$q['ll'], $m)) {
        $mapOpen = 'https://' . $host . '/maps/?' . http_build_query(['ll' => $q['ll'], 'z' => $q['z'] ?? '16', 'pt' => $q['ll']]);
        $mapRoute = 'https://' . $host . '/maps/?' . http_build_query(['rtext' => '~' . $m[3] . ',' . $m[1], 'rtt' => 'auto']);
    }
}
$phones = array_values(array_filter((array)$site['contacts']['phones'], 'is_string'));
$address = (string)$site['contacts']['address'];
$email = (string)$site['contacts']['email'];
$hours = (string)setting('work_hours', '');
$socials = atm_socials();
$hasContacts = $address !== '' || $phones || $email !== '' || $socials || $map !== '';
$heroPic = $hero !== null ? media_picture($hero, 'large', ['alt' => $name, 'loading' => 'eager', 'fetchpriority' => 'high', 'sizes' => '(max-width: 900px) 90vw, 520px']) : '';
?>
<div class="at-hero">
  <span class="at-deco at-deco--a" aria-hidden="true"></span><span class="at-deco at-deco--b" aria-hidden="true"></span><span class="at-deco at-deco--c" aria-hidden="true"></span>
  <div class="at-wrap at-hero__in">
    <div class="at-hero__text">
      <span class="at-pill"><?= e($name) ?><?= $founded > 0 ? ' · ' . e(tt('home.since', ['n' => $founded])) : '' ?></span>
      <h1 data-testid="home-title"><?= e(tt('home.hero_title')) ?></h1>
      <p class="at-lead"><?= e(tt('home.hero_lead')) ?></p>
      <?php if ($attLink !== '' || $aboutLink !== ''): ?>
      <div class="at-btns">
        <?php if ($attLink !== ''): ?><a class="at-btn at-btn--accent" href="<?= e($attLink) ?>" data-testid="home-btn-att"><?= e(tt('home.btn_att')) ?></a><?php endif; ?>
        <?php if ($aboutLink !== ''): ?><a class="at-btn at-btn--line" href="<?= e($aboutLink) ?>" data-testid="home-btn-about"><?= e(tt('home.btn_about')) ?></a><?php endif; ?>
      </div>
      <?php endif; ?>
    </div>
    <div class="at-hero__art">
      <div class="at-blob" data-testid="<?= $heroPic !== '' ? 'home-hero-image' : 'home-hero-art' ?>">
        <?php if ($heroPic !== ''): ?><?= $heroPic ?><?php else: ?><?= atm_logo_mark(160) ?><?php endif; ?>
      </div>
      <div class="at-badge">
        <span class="at-badge__ico"><?= atm_icon('shield', 22) ?></span>
        <span><b><?= e(tt('home.badge_title')) ?></b><small><?= e(tt('home.badge_text')) ?></small></span>
      </div>
    </div>
  </div>
</div>

<?php if ($quick): ?>
<div class="at-wrap at-quick" data-testid="home-quick-list">
  <?php foreach ($quick as $i => [$href, $ico, $label, $text]): [$bg, $fg] = atm_tint($i); ?>
    <a class="at-qcard" href="<?= e($href) ?>" data-testid="home-quick">
      <span class="at-qcard__ico" style="background:<?= e($bg) ?>;color:<?= e($fg) ?>"><?= atm_icon($ico, 26) ?></span>
      <b><?= e($label) ?></b>
      <small><?= e($text) ?></small>
    </a>
  <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($greet !== '' || $director !== ''): ?>
<div class="at-wrap at-greet" data-testid="home-greeting">
  <div class="at-greet__art" aria-hidden="true"><span><?= atm_icon('smile', 72) ?></span></div>
  <div class="at-greet__text">
    <span class="at-eyebrow"><?= e(tt('home.greet_eyebrow')) ?></span>
    <h2><?= e(tt('home.greet_title')) ?></h2>
    <?php if ($greet !== ''): ?><p><?= e($greet) ?></p><?php endif; ?>
    <?php if ($director !== ''): ?>
    <div class="at-sign"><i></i><span><b data-testid="home-director"><?= e($director) ?></b><small><?= e(tt('home.director_role')) ?></small></span></div>
    <?php endif; ?>
    <?php if ($aboutLink !== ''): ?><a class="at-btn at-btn--navy" href="<?= e($aboutLink) ?>" data-testid="home-greet-more"><?= e(tt('home.greet_more')) ?></a><?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($numbers || $achievements): ?>
<div class="at-wrap at-numbers">
  <?php if ($numbers): ?>
  <div class="at-numbers__band" data-testid="home-stats">
    <?php foreach ($numbers as $st): ?><div><b><?= e($st['n']) ?></b><span><?= e($st['label']) ?></span></div><?php endforeach; ?>
  </div>
  <?php endif; ?>
  <?php if ($achievements): ?>
  <div class="at-chips" data-testid="home-achievements">
    <?php foreach ($achievements as $a): ?><span class="at-chip"><?= atm_icon('award', 18) ?><?= e(loc($a, 'title')) ?></span><?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($groups): ?>
<div class="at-wrap at-sec" id="groups">
  <div class="at-sec__head at-sec__head--center"><span class="at-eyebrow"><?= e(tt('groups.eyebrow')) ?></span><h2><?= e(tt('groups.title')) ?></h2></div>
  <div class="at-grid at-grid--4" data-testid="home-groups">
    <?php foreach ($groups as $gi => $g): include Theme::find('_group-card'); endforeach; ?>
  </div>
  <p class="at-more at-more--center"><a class="at-link" href="<?= e(surl('/gruppy')) ?>"><?= e(tt('groups.all')) ?> →</a></p>
</div>
<?php endif; ?>

<?php if ($attPages): ?>
<div class="at-att" id="attestation" data-testid="home-attestation">
  <div class="at-wrap at-att__in">
    <div class="at-att__text">
      <span class="at-eyebrow at-eyebrow--yellow"><?= e(tt('att.eyebrow')) ?></span>
      <h2><?= e(tt('att.title')) ?></h2>
      <p><?= e(tt('att.lead')) ?></p>
      <div class="at-att__pills">
        <?php foreach ($attPages as $ap): ?><a href="<?= e(surl('/' . $ap['slug'])) ?>" data-testid="home-att-link"><?= e(loc($ap, 'title')) ?></a><?php endforeach; ?>
      </div>
      <?php if ($attLink !== ''): ?><a class="at-btn at-btn--yellow" href="<?= e($attLink) ?>" data-testid="home-att-all"><?= e(tt('att.all')) ?></a><?php endif; ?>
    </div>
    <?php if ($featured !== null): ?>
    <div class="at-doc" data-testid="home-featured-doc">
      <div class="at-doc__book" aria-hidden="true">
        <div class="at-doc__page"><i style="width:70%;height:10px;background:#22284A"></i><i style="width:100%"></i><i style="width:92%"></i><i style="width:96%"></i><i style="width:60%"></i></div>
        <div class="at-doc__page"><i style="width:100%"></i><i style="width:88%"></i><i style="width:100%;height:56px;background:#FFE8DC;border-radius:6px"></i><i style="width:94%"></i></div>
      </div>
      <div class="at-doc__meta"><b><?= e(loc($featured, 'title')) ?></b><small><?= e($featured['ext']) ?><?= !empty($featured['doc_date']) ? ' · ' . e(atm_date((string)$featured['doc_date'])) : '' ?></small></div>
      <div class="at-doc__act">
        <?php if ($featured['view_mode'] === 'book' && $featured['ext'] === 'PDF'): ?><a class="at-btn at-btn--accent at-btn--sm" href="<?= e(surl('/dokumenty/' . (int)$featured['id'])) ?>" data-testid="home-doc-book"><?= atm_icon('book', 18) ?><?= e(tt('att.book')) ?></a><?php endif; ?>
        <a class="at-btn at-btn--teal at-btn--sm" href="<?= e(surl('/dokumenty/' . (int)$featured['id'])) ?>" data-testid="home-doc-read"><?= atm_icon('reader', 18) ?><?= e(tt('att.read')) ?></a>
        <a class="at-btn at-btn--soft at-btn--sm" href="<?= e($featured['url']) ?>" download data-testid="home-doc-download"><?= atm_icon('download', 18) ?><?= e(tt('att.download')) ?></a>
      </div>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($staff): ?>
<div class="at-wrap at-sec" id="teachers">
  <div class="at-sec__head at-sec__head--row">
    <div><span class="at-eyebrow"><?= e(tt('staff.eyebrow')) ?></span><h2><?= e(tt('staff.title')) ?></h2></div>
    <a class="at-link" href="<?= e(surl('/pedagogi')) ?>"><?= e(tt('staff.all')) ?> →</a>
  </div>
  <div class="at-grid at-grid--4" data-testid="home-staff">
    <?php foreach ($staff as $i => $s): include Theme::find('_staff-card'); endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($news): ?>
<div class="at-wrap at-sec" id="news">
  <div class="at-sec__head at-sec__head--row">
    <div><span class="at-eyebrow"><?= e(tt('news.eyebrow')) ?></span><h2><?= e(tt('news.title')) ?></h2></div>
    <a class="at-link" href="<?= e(surl('/novosti')) ?>"><?= e(tt('news.all')) ?> →</a>
  </div>
  <div class="at-grid at-grid--3" data-testid="home-news">
    <?php foreach ($news as $ni => $n): include Theme::find('_news-card'); endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($albums): ?>
<div class="at-wrap at-sec" id="gallery">
  <div class="at-sec__head at-sec__head--row">
    <div><span class="at-eyebrow"><?= e(tt('gallery.eyebrow')) ?></span><h2><?= e(tt('gallery.title')) ?></h2></div>
    <a class="at-link" href="<?= e(surl('/fotogalereya')) ?>"><?= e(tt('gallery.all')) ?> →</a>
  </div>
  <div class="at-grid at-grid--4 at-grid--albums" data-testid="home-albums">
    <?php foreach ($albums as $a): include Theme::find('_album-card'); endforeach; ?>
  </div>
</div>
<?php endif; ?>

<?php if ($hasContacts): ?>
<div class="at-wrap at-sec at-sec--last" id="contacts" data-testid="home-contacts">
  <div class="at-sec__head"><span class="at-eyebrow"><?= e(tt('contacts.eyebrow')) ?></span><h2><?= e(tt('contacts.title')) ?></h2></div>
  <div class="at-contacts<?= $map === '' ? ' at-contacts--nomap' : '' ?>">
    <?php include Theme::find('_contact-card'); ?>
    <?php if ($map !== ''): ?>
    <div class="at-map" data-testid="home-map">
      <iframe src="<?= e($map) ?>" title="<?= e(tt('contacts.map')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
      <?php if ($mapOpen !== ''): ?>
      <div class="at-map__act">
        <a class="at-btn at-btn--white at-btn--sm" href="<?= e($mapOpen) ?>" target="_blank" rel="noopener" data-testid="home-map-open"><?= atm_icon('external', 16) ?><?= e(tt('map.open')) ?></a>
        <a class="at-btn at-btn--navy at-btn--sm" href="<?= e($mapRoute) ?>" target="_blank" rel="noopener" data-testid="home-map-route"><?= atm_icon('route', 16) ?><?= e(tt('map.route')) ?></a>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>
  </div>
</div>
<?php endif; ?>
