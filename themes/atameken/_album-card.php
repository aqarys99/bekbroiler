<?php
/** Карточка альбома. @var array $a строка Album::published() */
use App\Site\Theme;

require_once Theme::find('_helpers');
$apic = is_array($a['cover']) ? media_picture($a['cover'], 'medium', ['alt' => '', 'sizes' => '(max-width: 600px) 45vw, 280px']) : '';
?>
<a class="at-acard" href="<?= e(surl('/fotogalereya/' . $a['slug'])) ?>" data-testid="gallery-album">
  <span class="at-acard__pic"><?= $apic !== '' ? $apic : atm_icon('camera', 44) ?></span>
  <b><?= e(loc($a, 'title')) ?></b>
  <small><?= e(tt('gallery.photos', ['n' => (int)$a['photo_count']])) ?><?= !empty($a['event_date']) ? ' · ' . e(atm_date((string)$a['event_date'])) : '' ?></small>
</a>
