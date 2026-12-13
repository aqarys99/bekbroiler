<?php
/**
 * Каркас страницы темы «Атамекен». Данные: $site (name, logo, flags, nav, contacts, kk, a11y_enabled, switch, year),
 * $meta (title, description, canonical, alternates, og_type, og_image, noindex), $content.
 *
 * @var array $site
 * @var array $meta
 * @var string $content
 */
use App\Site\Ctx;
use App\Site\Theme;

require_once Theme::find('_helpers');

$lang = Ctx::$lang;
$navMain = $site['nav']['main'];
$navFoot = $site['nav']['footer'];
$phones = array_values(array_filter((array)$site['contacts']['phones'], 'is_string'));
$address = (string)$site['contacts']['address'];
$email = (string)$site['contacts']['email'];
$fullName = Ctx::pick(['a' => (string)setting('full_name', ''), 'a_kk' => (string)setting('full_name_kk', '')], 'a', null, false);
$bin = trim((string)setting('bin', ''));
$socials = atm_socials();
$navAttr = static fn(array $it): string => ($it['blank'] ? ' target="_blank" rel="noopener"' : '');

$logo = static function (string $cls) use ($site): string {
    if ($site['logo'] !== null && ($pic = media_picture($site['logo'], 'thumb', ['alt' => '', 'loading' => 'eager', 'class' => 'at-logo-img'])) !== '') {
        return '<span class="at-logo-pic ' . $cls . '">' . $pic . '</span>';
    }
    return atm_logo_mark($cls === 'is-small' ? 40 : 46);
};

/** Меню: $pfx — префикс id и data-testid (десктоп / мобильное). */
$renderMenu = static function (string $pfx) use ($navMain, $navAttr): void {
    foreach ($navMain as $i => $it) {
        $hasUrl = $it['url'] !== '' && !$it['group'];
        if ($it['children']) {
            $sid = $pfx . '-sub-' . $i; ?>
        <li class="at-has-sub<?= $it['active'] ? ' is-active' : '' ?>" data-testid="<?= e($pfx) ?>-group-<?= (int)$i ?>">
          <?php if ($hasUrl): ?>
            <span class="at-sub-row"><a href="<?= e($it['url']) ?>"<?= $navAttr($it) ?><?= $it['active'] ? ' aria-current="page"' : '' ?>><?= e($it['label']) ?></a>
            <button type="button" class="at-sub-toggle" aria-expanded="false" aria-controls="<?= e($sid) ?>" aria-label="<?= e(tt('menu.sub')) ?>: <?= e($it['label']) ?>" data-testid="<?= e($pfx) ?>-toggle-<?= (int)$i ?>"><?= atm_icon('chevron', 16) ?></button></span>
          <?php else: ?>
            <button type="button" class="at-sub-toggle at-sub-toggle--text" aria-expanded="false" aria-controls="<?= e($sid) ?>" data-testid="<?= e($pfx) ?>-toggle-<?= (int)$i ?>"><span><?= e($it['label']) ?></span><?= atm_icon('chevron', 16) ?></button>
          <?php endif; ?>
          <ul class="at-submenu" id="<?= e($sid) ?>">
            <?php foreach ($it['children'] as $sub): ?>
            <li><a href="<?= e($sub['url']) ?>"<?= $navAttr($sub) ?><?= $sub['active'] ? ' aria-current="page"' : '' ?> data-testid="<?= e($pfx) ?>-<?= e($sub['key'] !== '' ? $sub['key'] : 'link') ?>"><?= e($sub['label']) ?></a></li>
            <?php endforeach; ?>
          </ul>
        </li>
        <?php } elseif ($it['url'] !== '') { ?>
        <li><a href="<?= e($it['url']) ?>"<?= $navAttr($it) ?><?= $it['active'] ? ' aria-current="page"' : '' ?> data-testid="<?= e($pfx) ?>-<?= e($it['key'] !== '' ? $it['key'] : 'link') ?>"><?= e($it['label']) ?></a></li>
        <?php }
    }
};

$langSwitch = static function (string $cls) use ($site, $lang): void {
    if (!$site['kk']) {
        return;
    } ?>
    <div class="at-lang <?= e($cls) ?>" role="group" aria-label="<?= e(tt('lang.switch')) ?>">
      <a href="<?= e($site['switch']['kk']) ?>" hreflang="kk" lang="kk"<?= $lang === 'kk' ? ' aria-current="true"' : '' ?> data-testid="lang-kk">ҚАЗ</a>
      <a href="<?= e($site['switch']['ru']) ?>" hreflang="ru" lang="ru"<?= $lang === 'ru' ? ' aria-current="true"' : '' ?> data-testid="lang-ru">РУС</a>
    </div>
<?php };
?>
<!doctype html>
<html lang="<?= e($lang) ?>"<?= Ctx::$a11y ? ' class="a11y"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= \App\Site\Favicon::html() ?>
<title><?= e($meta['title']) ?></title>
<?php if ($meta['description'] !== ''): ?><meta name="description" content="<?= e($meta['description']) ?>">
<?php endif; ?>
<?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex">
<?php else: ?><link rel="canonical" href="<?= e($meta['canonical']) ?>">
<?php endif; ?>
<?php foreach ($meta['alternates'] as $l => $href): ?><link rel="alternate" hreflang="<?= e($l) ?>" href="<?= e($href) ?>">
<?php endforeach; ?>
<?php if ($meta['alternates']): ?><link rel="alternate" hreflang="x-default" href="<?= e($meta['alternates'][\App\Site\Ctx::defaultLang()]) ?>">
<?php endif; ?>
<meta property="og:site_name" content="<?= e($site['name']) ?>">
<meta property="og:type" content="<?= e($meta['og_type']) ?>">
<meta property="og:title" content="<?= e($meta['title']) ?>">
<meta property="og:description" content="<?= e($meta['description']) ?>">
<meta property="og:url" content="<?= e($meta['canonical']) ?>">
<meta property="og:locale" content="<?= $lang === 'kk' ? 'kk_KZ' : 'ru_RU' ?>">
<?php if ($meta['og_image'] !== ''): ?><meta property="og:image" content="<?= e($meta['og_image']) ?>">
<meta name="twitter:card" content="summary_large_image">
<?php endif; ?>
<meta name="color-scheme" content="light">
<meta name="theme-color" content="#22284A">
<?php if (Theme::font() === 'nunito'): ?><?php foreach (['400', '800'] as $w): ?><link rel="preload" as="font" type="font/woff2" href="<?= e(Theme::assetUrl('fonts/nunito-cyrillic-' . $w . '-normal.woff2')) ?>" crossorigin>
<?php endforeach; ?><?php endif; ?>
<?php foreach (Theme::cssUrls() as $css): ?><link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; ?>
<?php if (($fontCss = Theme::fontCssUrl()) !== ''): ?><link rel="stylesheet" href="<?= e($fontCss) ?>">
<?php endif; ?>
<?php if (($vars = Theme::cssVars()) !== ''): ?><style><?= $vars /* только проверенные #RRGGBB и шрифт из белого списка */ ?></style>
<?php endif; ?>
</head>
<body class="at">
<a class="at-skip" href="#main"><?= e(tt('skip')) ?></a>

<div class="at-top">
  <div class="at-wrap at-top__in">
    <div class="at-top__info">
      <?php if ($phones): ?><a href="tel:<?= e(atm_tel($phones[0])) ?>" data-testid="top-phone"><?= atm_icon('phone', 16) ?><span><?= e($phones[0]) ?></span></a><?php endif; ?>
      <?php if ($email !== ''): ?><a href="mailto:<?= e($email) ?>" class="at-hide-m" data-testid="top-email"><?= atm_icon('mail', 16) ?><span><?= e($email) ?></span></a><?php endif; ?>
      <?php if ($address !== ''): ?><span class="at-hide-m at-top__addr"><?= atm_icon('pin', 16) ?><span><?= e($address) ?></span></span><?php endif; ?>
    </div>
    <div class="at-top__tools">
      <?php if ($site['a11y_enabled']): ?>
        <button type="button" class="at-a11y" data-a11y-toggle aria-pressed="<?= Ctx::$a11y ? 'true' : 'false' ?>" data-testid="a11y-toggle" title="<?= e(tt('a11y.title')) ?>" aria-label="<?= e(Ctx::$a11y ? tt('a11y.off') : tt('a11y.on')) ?>">
          <?= atm_icon('eye', 18) ?><span class="at-a11y__t"><?= e(Ctx::$a11y ? tt('a11y.off') : tt('a11y.on')) ?></span>
        </button>
      <?php endif; ?>
      <?php $langSwitch('at-lang--top'); ?>
    </div>
  </div>
</div>

<header class="at-header">
  <div class="at-wrap at-header__in">
    <a href="<?= e(surl('/')) ?>" class="at-logo" data-testid="site-logo">
      <?= $logo('') ?>
      <span class="at-logo__t"><b data-testid="site-name"><?= e($site['name']) ?></b><?php if ($fullName !== '' && $fullName !== $site['name']): ?><small><?= e($fullName) ?></small><?php endif; ?></span>
    </a>
    <nav class="at-nav" aria-label="<?= e(tt('menu.label')) ?>">
      <ul class="at-menu" id="menu"><?php $renderMenu('nav'); ?></ul>
    </nav>
    <button class="at-burger" type="button" aria-label="<?= e(tt('menu.open')) ?>" aria-expanded="false" aria-controls="at-drawer" data-testid="site-burger"><?= atm_icon('menu', 26) ?></button>
  </div>
</header>

<div class="at-drawer" id="at-drawer" role="dialog" aria-modal="true" aria-label="<?= e(tt('menu.label')) ?>" hidden>
  <div class="at-drawer__head">
    <span class="at-logo"><?= $logo('is-small') ?><span class="at-logo__t"><b><?= e($site['name']) ?></b></span></span>
    <button type="button" class="at-drawer__close" aria-label="<?= e(tt('menu.close')) ?>" data-testid="site-menu-close"><?= atm_icon('close', 24) ?></button>
  </div>
  <nav class="at-drawer__nav" aria-label="<?= e(tt('menu.label')) ?>">
    <ul class="at-menu at-menu--m"><?php $renderMenu('m'); ?></ul>
  </nav>
  <div class="at-drawer__foot">
    <?php $langSwitch('at-lang--drawer'); ?>
    <?php if ($phones): ?><a class="at-btn at-btn--accent at-btn--call" href="tel:<?= e(atm_tel($phones[0])) ?>" data-testid="menu-call"><?= atm_icon('phone', 18) ?><?= e(tt('call')) ?></a><?php endif; ?>
  </div>
</div>

<main id="main">
<?php if (Ctx::$missing): ?>
  <div class="at-notice" role="note" data-testid="site-no-translation"><div class="at-wrap"><?= e(tt('missing')) ?></div></div>
<?php endif; ?>
<?= $content ?>
</main>

<footer class="at-footer">
  <div class="at-wrap at-footer__in">
    <div class="at-footer__cols">
      <div class="at-footer__about">
        <span class="at-logo at-logo--light"><?= $logo('is-small') ?><span class="at-logo__t"><b><?= e($site['name']) ?></b></span></span>
        <?php if ($fullName !== ''): ?><p><?= e($fullName) ?></p><?php endif; ?>
        <?php if (!empty($site['footer_text'])): ?><p class="at-footer__text" data-testid="site-footer-text"><?= e($site['footer_text']) ?></p><?php endif; ?>
        <?php if ($socials): ?>
        <div class="at-soc" aria-label="<?= e(tt('footer.social')) ?>" data-testid="site-footer-socials">
          <?php foreach ($socials as [$k, $u]): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener" aria-label="<?= e(tt('social.' . $k)) ?>" data-testid="footer-social-<?= e($k) ?>"><?= atm_icon($k === 'twogis' ? 'globe' : $k, 20) ?></a><?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php if ($navFoot): ?>
      <div class="at-footer__menu" data-testid="site-footer-nav">
        <h2><?= e(tt('footer.menu')) ?></h2>
        <ul>
          <?php foreach ($navFoot as $it): ?>
            <?php if ($it['children']): ?>
              <?php foreach ($it['children'] as $sub): ?><li><a href="<?= e($sub['url']) ?>"<?= $navAttr($sub) ?>><?= e($sub['label']) ?></a></li><?php endforeach; ?>
            <?php elseif ($it['url'] !== ''): ?>
              <li><a href="<?= e($it['url']) ?>"<?= $navAttr($it) ?>><?= e($it['label']) ?></a></li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </div>
      <?php endif; ?>
      <?php if ($address !== '' || $phones || $email !== ''): ?>
      <div class="at-footer__contacts" data-testid="site-footer-contacts">
        <h2><?= e(tt('footer.contacts')) ?></h2>
        <ul>
          <?php if ($address !== ''): ?><li><?= e($address) ?></li><?php endif; ?>
          <?php foreach ($phones as $ph): ?><li><a href="tel:<?= e(atm_tel($ph)) ?>"><?= e($ph) ?></a></li><?php endforeach; ?>
          <?php if ($email !== ''): ?><li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li><?php endif; ?>
        </ul>
      </div>
      <?php endif; ?>
    </div>
    <div class="at-footer__copy">
      <span>© <?= e($site['year']) ?> <?= e($site['name']) ?>. <?= e(tt('footer.rights')) ?></span>
      <?php if ($bin !== ''): ?><span><?= e(tt('footer.bin', ['n' => $bin])) ?></span><?php endif; ?>
    </div>
  </div>
</footer>
<script src="<?= e(Theme::assetUrl('site.js')) ?>" defer></script>
<script src="<?= e(Theme::assetUrl('atameken.js')) ?>" defer></script>
</body>
</html>
