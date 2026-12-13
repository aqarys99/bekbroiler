<?php
/** Видео новости. @var ?array $video результат VideoLink::parse() @var string $heading */
if (empty($video)) {
    return;
}
?>
<div class="news-video" data-testid="news-video">
<?php if ($video['kind'] === 'youtube'): ?>
  <?= video_embed(['source' => 'youtube', 'youtube_id' => $video['id'], 'title' => $heading, 'poster_url' => \App\Core\YouTube::posterUrl($video['id'])]) ?>
<?php else: ?>
  <a class="btn btn-primary" href="<?= e($video['url']) ?>" target="_blank" rel="noopener noreferrer" data-testid="news-video-instagram"><?= e(tt('news.video_instagram')) ?> ↗</a>
<?php endif; ?>
</div>
