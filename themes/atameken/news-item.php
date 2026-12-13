<?php
/** @var array $row @var string $heading @var string $body @var ?array $cover @var array $photos @var string $date */
use App\Site\Theme;

require_once Theme::find('_helpers');
?>
<article>
  <div class="at-phead at-phead--article">
    <div class="at-wrap at-wrap--narrow">
      <a class="at-back" href="<?= e(surl('/novosti')) ?>"><?= atm_icon('back', 18) ?><?= e(tt('news.back')) ?></a>
      <time class="at-pill" datetime="<?= e(substr((string)$row['published_at'], 0, 10)) ?>"><?= e($date !== '' ? atm_local_date((string)$row['published_at']) : '') ?></time>
      <h1 data-testid="news-title"><?= e($heading) ?></h1>
    </div>
  </div>
  <div class="at-wrap at-wrap--narrow at-pbody">
    <?php if ($cover !== null && ($pic = media_picture($cover, 'large', ['alt' => $heading, 'loading' => 'eager', 'sizes' => '(max-width: 800px) 100vw, 800px'])) !== ''): ?>
      <div class="at-hero-img" data-testid="news-cover"><?= $pic ?></div>
    <?php endif; ?>
    <div class="at-prose" data-testid="news-body"><?= $body /* санитизировано при сохранении */ ?></div>
    <?php if ($photos): ?>
      <h2 class="at-subh"><?= e(tt('news.photos')) ?></h2>
      <div class="at-photos" data-testid="news-photos">
        <?php foreach ($photos as $ph): ?>
          <a href="<?= e(media_url($ph, 'large', 'jpg')) ?>" data-lb="news" data-caption="<?= e((string)$ph['alt']) ?>"><?= media_picture($ph, 'thumb', ['alt' => (string)$ph['alt'], 'sizes' => '(max-width: 600px) 50vw, 260px']) ?></a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</article>
