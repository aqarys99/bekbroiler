<?php
/** Текстовая страница и страница аттестации. @var array $row @var string $heading @var string $body @var array $docs @var array $gallery */
use App\Models\Page;
use App\Site\Theme;

require_once Theme::find('_helpers');
$isAtt = ($row['kind'] ?? 'regular') === 'attestation';
$hasBody = !$isAtt && trim(strip_tags($body, '<img><div>')) !== '';
$siblings = [];
if ($isAtt) {
    foreach (Page::publishedAttestation() as $ap) {
        if ((int)$ap['id'] !== (int)$row['id']) { $siblings[] = $ap; }
    }
}
?>
<div class="at-phead">
  <div class="at-wrap">
    <?php if ($isAtt): ?><span class="at-eyebrow"><?= e(tt('att.eyebrow')) ?></span><?php endif; ?>
    <h1 data-testid="page-title"><?= e($heading) ?></h1>
  </div>
</div>
<div class="at-wrap at-pbody<?= $hasBody ? ' at-pbody--narrow' : '' ?>">
  <?php if ($hasBody): ?><div class="at-prose" data-testid="page-body"><?= $body /* санитизировано при сохранении */ ?></div><?php endif; ?>
  <?php if (!empty($row['schedule'])): ?>
    <div class="at-schedule" data-testid="page-schedule">
      <?php foreach ($row['schedule'] as $it): ?>
        <div class="at-slot"><time><?= e($it['time_range']) ?></time><span><?= e(loc($it, 'text')) ?></span></div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if (!empty($gallery)): ?>
  <div class="at-pgallery" data-testid="page-gallery">
    <h2><?= e(tt('page.gallery')) ?></h2>
    <div class="at-photos at-photos--album">
      <?php foreach ($gallery as $ph): $cap = trim((string)($ph['caption'] ?? '')) !== '' ? (string)$ph['caption'] : (string)$ph['alt']; ?>
        <a href="<?= e(media_url($ph, 'large', 'jpg')) ?>" data-lb="page" data-caption="<?= e($cap) ?>" data-testid="page-gallery-photo"><?= media_picture($ph, 'thumb', ['alt' => $cap, 'sizes' => '(max-width: 600px) 50vw, 280px']) ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($docs || $isAtt || (!$hasBody && empty($gallery))): ?>
  <div class="at-docs" data-testid="page-docs">
    <?php if (!$isAtt && $docs): ?><h2><?= e(tt('page.docs')) ?></h2><?php endif; ?>
    <?php if (!$docs): ?><p class="at-empty" data-testid="page-docs-empty"><?= e(tt('page.docs_empty')) ?></p><?php endif; ?>
    <div class="at-docgrid">
    <?php foreach ($docs as $di => $d): [$tBg, $tFg] = atm_tint($di); ?>
      <div class="at-dcard" data-testid="page-doc">
        <span class="at-dcard__ext" style="background:<?= e($tBg) ?>;color:<?= e($tFg) ?>" aria-hidden="true" data-testid="page-doc-type"><?= e($d['ext']) ?></span>
        <span class="at-dcard__main">
          <b data-testid="page-doc-title"><?= e(loc($d, 'title')) ?></b>
          <small><?= e($d['ext']) ?><?= !empty($d['doc_date']) ? ' · ' . e(atm_date((string)$d['doc_date'])) : '' ?></small>
          <?php $dd = trim(loc($d, 'description')); if ($dd !== ''): ?><span class="at-dcard__desc" data-testid="page-doc-desc"><?= e($dd) ?></span><?php endif; ?>
        </span>
        <span class="at-dcard__act">
          <?php if ($d['can_view']): ?>
            <a class="at-btn at-btn--accent at-btn--sm" href="<?= e($d['view_url']) ?>" data-testid="page-doc-open"><?= atm_icon($d['mode'] === 'book' ? 'book' : 'reader', 18) ?><?= e($d['mode'] === 'book' ? tt('att.book') : tt('att.read')) ?></a>
          <?php endif; ?>
          <?php if ($d['can_download']): ?>
            <a class="at-btn at-btn--soft at-btn--sm" href="<?= e($d['url']) ?>" data-testid="page-doc-download"><?= atm_icon('download', 18) ?><?= e(tt('page.doc_download')) ?></a>
          <?php endif; ?>
        </span>
      </div>
    <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
  <?php if ($siblings): ?>
  <div class="at-subsec" data-testid="page-att-sections">
    <h2><?= e(tt('att.eyebrow')) ?></h2>
    <div class="at-grid at-grid--3">
      <?php foreach ($siblings as $si => $sp): [$tBg, $tFg] = atm_tint($si); ?>
        <a class="at-scard" href="<?= e(surl('/' . $sp['slug'])) ?>" data-testid="page-att-card">
          <span class="at-scard__ico" style="background:<?= e($tBg) ?>;color:<?= e($tFg) ?>"><?= atm_icon('file', 26) ?></span>
          <b><?= e(loc($sp, 'title')) ?></b>
          <small><?= e(tt('att.docs', ['n' => (int)$sp['docs_count']])) ?></small>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
