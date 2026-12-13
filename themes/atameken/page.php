<?php
/** Текстовая страница и страница аттестации. @var array $row @var string $heading @var string $body @var array $docs */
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
  <?php if ($docs || $isAtt || !$hasBody): ?>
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
        </span>
        <span class="at-dcard__act">
          <?php if ($d['can_view']): ?>
            <a class="at-btn at-btn--accent at-btn--sm" href="<?= e(surl('/dokumenty/' . (int)$d['id'])) ?>" data-testid="page-doc-open"><?= atm_icon($d['view_mode'] === 'book' && $d['ext'] === 'PDF' ? 'book' : 'reader', 18) ?><?= e(tt('page.doc_open')) ?></a>
          <?php else: ?>
            <a class="at-btn at-btn--accent at-btn--sm" href="<?= e($d['url']) ?>" target="_blank" rel="noopener" data-testid="page-doc-open"><?= atm_icon('external', 18) ?><?= e(tt('page.doc_open')) ?></a>
          <?php endif; ?>
          <a class="at-btn at-btn--soft at-btn--sm" href="<?= e($d['url']) ?>" download data-testid="page-doc-download"><?= atm_icon('download', 18) ?><?= e(tt('page.doc_download')) ?></a>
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
