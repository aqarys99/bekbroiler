<?php
/** Карточка новости. @var array $n строка News::published() @var int $ni номер в списке */
use App\Site\Ctx;
use App\Site\Theme;

require_once Theme::find('_helpers');
$ni = (int)($ni ?? 0);
[$tintBg, $tintFg] = atm_tint($ni);
$kkOk = Ctx::isKk() && !empty($n['kk_ready']);
$ntitle = $kkOk ? (string)$n['kk_title'] : (string)$n['title'];
$nexcerpt = $kkOk && trim((string)$n['kk_excerpt']) !== '' ? (string)$n['kk_excerpt'] : (string)$n['excerpt'];
$nlink = surl('/novosti/' . $n['slug']);
$npic = is_array($n['cover']) ? media_picture($n['cover'], 'medium', ['alt' => '', 'sizes' => '(max-width: 600px) 100vw, 380px']) : '';
?>
<article class="at-ncard" data-testid="news-card">
  <a class="at-ncard__cover" href="<?= e($nlink) ?>" tabindex="-1" aria-hidden="true" style="background:<?= e($tintBg) ?>;color:<?= e($tintFg) ?>"><?= $npic !== '' ? $npic : atm_icon('news', 44) ?></a>
  <div class="at-ncard__body">
    <time style="color:<?= e($tintFg) ?>" datetime="<?= e(substr((string)$n['published_at'], 0, 10)) ?>"><?= e(atm_local_date((string)$n['published_at'])) ?></time>
    <?php if (!empty($n['rubric_name'])): ?><a class="at-tag at-tag--yellow" href="<?= e(surl('/novosti', ['rubric' => (int)$n['rubric_id']])) ?>" data-testid="news-card-rubric"><?= e(Ctx::isKk() && $n['rubric_name_kk'] !== '' ? $n['rubric_name_kk'] : $n['rubric_name']) ?></a><?php endif; ?>
    <h3><a href="<?= e($nlink) ?>" data-testid="news-card-link"><?= e($ntitle) ?></a></h3>
    <?php if ($nexcerpt !== ''): ?><p><?= e($nexcerpt) ?></p><?php endif; ?>
    <?php if (Ctx::isKk() && !$kkOk): ?><span class="at-tag at-tag--soft"><?= e(tt('missing.short')) ?></span><?php endif; ?>
  </div>
</article>
