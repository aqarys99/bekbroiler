<?php
/** @var string $address @var array $phones @var string $email @var string $whatsapp @var string $hours @var array $socials @var string $map */
use App\Site\Theme;

require_once Theme::find('_helpers');
$socials = atm_socials(); // с YouTube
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
?>
<div class="at-phead"><div class="at-wrap"><span class="at-eyebrow"><?= e(tt('contacts.eyebrow')) ?></span><h1><?= e(tt('nav.contacts')) ?></h1></div></div>
<div class="at-wrap at-pbody">
  <div class="at-contacts<?= $map === '' ? ' at-contacts--nomap' : '' ?>">
    <?php include Theme::find('_contact-card'); ?>
    <?php if ($map !== ''): ?>
      <div class="at-map" data-testid="contacts-map">
        <iframe src="<?= e($map) ?>" title="<?= e(tt('contacts.map')) ?>" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
        <?php if ($mapOpen !== ''): ?>
        <div class="at-map__act">
          <a class="at-btn at-btn--white at-btn--sm" href="<?= e($mapOpen) ?>" target="_blank" rel="noopener" data-testid="contacts-map-open"><?= atm_icon('external', 16) ?><?= e(tt('map.open')) ?></a>
          <a class="at-btn at-btn--navy at-btn--sm" href="<?= e($mapRoute) ?>" target="_blank" rel="noopener" data-testid="contacts-map-route"><?= atm_icon('route', 16) ?><?= e(tt('map.route')) ?></a>
        </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</div>
