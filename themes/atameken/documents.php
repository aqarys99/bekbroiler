<?php
/** @var array $groups Document::publishedByPage() */
use App\Site\Theme;

require_once Theme::find('_helpers');
?>
<div class="at-phead"><div class="at-wrap"><span class="at-eyebrow"><?= e(tt('documents.eyebrow')) ?></span><h1><?= e(tt('nav.documents')) ?></h1><p><?= e(tt('documents.lead')) ?></p></div></div>
<div class="at-wrap at-pbody">
  <?php if (!$groups): ?><p class="at-empty"><?= e(tt('empty')) ?></p><?php endif; ?>
  <?php foreach ($groups as $g): ?>
    <h2 class="at-subh" data-testid="documents-category"><a href="<?= e(surl('/' . $g['page']['slug'])) ?>"><?= e(loc($g['page'], 'title')) ?></a></h2>
    <div class="at-docgrid">
      <?php foreach ($g['documents'] as $di => $d):
          $isPdf = $d['can_view'];
          $img = in_array($d['ext'], ['JPG', 'JPEG', 'PNG'], true);
          [$tBg, $tFg] = atm_tint($di); ?>
        <a class="at-dcard" href="<?= e($isPdf ? surl('/dokumenty/' . (int)$d['id']) : $d['url']) ?>" data-testid="documents-item"
           <?= $isPdf ? '' : ($img ? 'target="_blank" rel="noopener"' : 'download') ?>>
          <span class="at-dcard__ext" style="background:<?= e($tBg) ?>;color:<?= e($tFg) ?>" aria-hidden="true"><?= e($d['ext']) ?></span>
          <span class="at-dcard__main">
            <b><?= e(loc($d, 'title')) ?></b>
            <small><?= e($d['ext']) ?><?= !empty($d['doc_date']) ? ' · ' . e(atm_date((string)$d['doc_date'])) : '' ?> · <?= e($isPdf || $img ? tt('documents.open') : tt('documents.download')) ?></small>
          </span>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endforeach; ?>
</div>
