<?php
/** @var array $rubrics @var array $new @var array $errors @var ?array $editing */
$base = admin_url('/news/rubrics');
$err = static fn(string $k): string => !empty($errors[$k]) ? '<span class="field__error" data-testid="rubric-error">' . e($errors[$k]) . '</span>' : '';
?>
<div class="page-head">
  <div>
    <h1><?= e(t('rubric.title')) ?></h1>
    <p><?= e(t('rubric.lead')) ?></p>
  </div>
  <a class="btn btn--md btn--ghost" href="<?= e(admin_url('/news')) ?>" data-testid="rubric-back"><?= e(t('rubric.back')) ?></a>
</div>

<section class="card stack">
  <h2><?= e(t('rubric.add')) ?></h2>
  <form class="form" method="post" action="<?= e($base) ?>" novalidate data-once data-testid="rubric-form">
    <?= csrf_field() ?>
    <div class="field">
      <label for="r-name"><?= e(t('rubric.field.name')) ?></label>
      <input class="input" type="text" id="r-name" name="name" maxlength="60" value="<?= e((string)$new['name']) ?>" data-testid="rubric-name">
      <?= !$editing ? $err('name') : '' ?>
    </div>
    <div class="field">
      <label for="r-name-kk"><?= e(t('rubric.field.name_kk')) ?></label>
      <input class="input" type="text" id="r-name-kk" name="name_kk" maxlength="60" value="<?= e((string)$new['name_kk']) ?>" data-testid="rubric-name-kk" lang="kk">
      <?= !$editing ? $err('name_kk') : '' ?>
    </div>
    <div class="actions"><button type="submit" class="btn btn--md btn--create" data-testid="rubric-add"><?= e(t('rubric.add_btn')) ?></button></div>
  </form>
</section>

<div class="table-card" data-testid="rubric-list">
  <?php foreach ($rubrics as $r):
    $id = $r['id'];
    $mine = $editing !== null && (int)$editing['id'] === $id;
    $name = $mine ? (string)$editing['name'] : (string)$r['name'];
    $nameKk = $mine ? (string)$editing['name_kk'] : (string)$r['name_kk'];
  ?>
  <div class="rubric-row" data-testid="rubric-row" data-rubric-id="<?= $id ?>">
    <form class="rubric-row__form" method="post" action="<?= e($base . '/' . $id) ?>" novalidate data-once>
      <?= csrf_field() ?>
      <input class="input" type="text" name="name" maxlength="60" value="<?= e($name) ?>" aria-label="<?= e(t('rubric.field.name')) ?>" data-testid="rubric-row-name">
      <input class="input" type="text" name="name_kk" maxlength="60" value="<?= e($nameKk) ?>" aria-label="<?= e(t('rubric.field.name_kk')) ?>" lang="kk" data-testid="rubric-row-name-kk">
      <span class="muted" data-testid="rubric-row-count"><?= e(t('rubric.used', ['n' => $r['news_count']])) ?></span>
      <button type="submit" class="btn btn--md btn--ghost" data-testid="rubric-save"><?= e(t('rubric.save')) ?></button>
      <?= $mine ? $err('name') . $err('name_kk') : '' ?>
    </form>
    <form method="post" action="<?= e($base . '/' . $id . '/delete') ?>" data-confirm="<?= e(t('rubric.delete.confirm', ['name' => (string)$r['name']])) ?>" data-once>
      <?= csrf_field() ?>
      <button type="submit" class="btn btn--md btn--danger" data-testid="rubric-delete"<?= $r['news_count'] > 0 ? ' disabled title="' . e(t('rubric.delete.in_use')) . '"' : '' ?>><?= e(t('rubric.delete')) ?></button>
    </form>
  </div>
  <?php endforeach; ?>
</div>
