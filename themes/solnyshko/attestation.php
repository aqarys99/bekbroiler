<?php /** Раздел «Аттестация»: карточки подразделов. @var array $sections Page::publishedAttestation() */ ?>
<section class="page">
  <div class="container">
    <div class="section-head"><span class="eyebrow"><?= e(tt('att.eyebrow')) ?></span><h1 data-testid="att-title"><?= e(tt('att.title')) ?></h1><p><?= e(tt('att.lead')) ?></p></div>
    <?php if (!$sections): ?><p class="empty" data-testid="att-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
    <div class="grid grid-2" data-testid="att-sections">
      <?php foreach ($sections as $sp): $desc = trim(loc($sp, 'description')); ?>
        <a class="card doc" href="<?= e(surl('/' . $sp['slug'])) ?>" data-testid="att-card">
          <span class="icon i-y ext" aria-hidden="true">DOC</span>
          <span>
            <b data-testid="att-card-title"><?= e(loc($sp, 'title')) ?></b>
            <?php if ($desc !== ''): ?><small data-testid="att-card-desc"><?= e($desc) ?></small><?php endif; ?>
            <small data-testid="att-card-count"><?= e(tt('att.docs', ['n' => (int)$sp['docs_count']])) ?></small>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
