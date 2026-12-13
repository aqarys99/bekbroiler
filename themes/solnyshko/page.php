<?php
/** Текстовая страница (о нас, программа, режим, питание, условия). @var array $row @var string $heading @var string $body @var array $docs @var array $gallery */
use App\Site\Ctx;
$isAtt = ($row['kind'] ?? 'regular') === 'attestation'; // страница аттестации: заголовок и карточки файлов, без текста
?>
<section class="page">
  <div class="container narrow">
    <h1 data-testid="page-title"><?= e($heading) ?></h1>
    <?php if (!$isAtt && trim(strip_tags($body, '<img><div>')) !== ''): ?><div class="prose" data-testid="page-body"><?= $body /* санитизировано при сохранении */ ?></div><?php endif; ?>
    <?php if (!empty($row['schedule'])): ?>
      <div class="schedule" data-testid="page-schedule">
        <?php foreach ($row['schedule'] as $it): ?>
          <div class="slot"><time><?= e($it['time_range']) ?></time><span><?= e(loc($it, 'text')) ?></span></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($gallery)): ?>
    <div class="page-gallery" data-testid="page-gallery">
      <h2><?= e(tt('page.gallery')) ?></h2>
      <div class="photo-grid">
        <?php foreach ($gallery as $ph): $cap = trim((string)($ph['caption'] ?? '')) !== '' ? (string)$ph['caption'] : (string)$ph['alt']; ?>
          <a class="ph" href="<?= e(media_url($ph, 'large', 'jpg')) ?>" data-lb="page" data-caption="<?= e($cap) ?>" data-testid="page-gallery-photo"><?= media_picture($ph, 'thumb', ['alt' => $cap, 'sizes' => '(max-width: 600px) 50vw, 260px']) ?></a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
    <?php if ($docs || $isAtt || trim(strip_tags($body, '<img><div>')) === ''): ?>
    <div class="page-docs<?= $isAtt ? ' page-docs--att' : '' ?>" data-testid="page-docs">
      <?php if (!$isAtt): ?><h2><?= e(tt('page.docs')) ?></h2><?php endif; ?>
      <?php if (!$docs): ?><p class="empty" data-testid="page-docs-empty"><?= e(tt('page.docs_empty')) ?></p><?php endif; ?>
      <div class="grid grid-2">
      <?php foreach ($docs as $d):
          ?>
        <div class="card doc doc-card" data-testid="page-doc">
          <span class="icon i-y ext" aria-hidden="true" data-testid="page-doc-type"><?= e($d['ext']) ?></span>
          <span class="doc-card__main">
            <b data-testid="page-doc-title"><?= e(loc($d, 'title')) ?></b>
            <small><?= e($d['ext']) ?><?= !empty($d['doc_date']) ? ' · ' . e(date('d.m.Y', (int)strtotime((string)$d['doc_date']))) : '' ?></small>
            <?php $dd = trim(loc($d, 'description')); if ($dd !== ''): ?><small data-testid="page-doc-desc"><?= e($dd) ?></small><?php endif; ?>
          </span>
          <span class="doc-card__act">
            <?php if ($d['can_view']): ?>
              <a class="btn btn-primary btn-sm" href="<?= e($d['view_url']) ?>" data-testid="page-doc-open"><?= e($d['mode'] === 'book' ? tt('page.doc_book') : tt('page.doc_read')) ?></a>
            <?php endif; ?>
            <?php if ($d['can_download']): ?>
              <a class="btn btn-outline btn-sm" href="<?= e($d['url']) ?>" data-testid="page-doc-download"><?= e(tt('page.doc_download')) ?></a>
            <?php endif; ?>
          </span>
        </div>
      <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>
  </div>
</section>
