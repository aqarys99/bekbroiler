<?php /** @var array $rows @var string $q @var array $langs @var string $themeName @var array $errors @var ?string $errKey @var array $old */ ?>
<div class="page-head">
  <h1><?= e(t('translations.title')) ?></h1>
</div>
<p class="muted"><?= e(t('translations.lead', ['theme' => $themeName])) ?></p>

<form class="toolbar" method="get" action="<?= e(admin_url('/translations')) ?>" role="search" data-testid="translations-search-form">
  <div class="field field--type">
    <label for="tr-q"><?= e(t('translations.search')) ?></label>
    <input class="input" id="tr-q" type="search" name="q" value="<?= e($q) ?>" maxlength="100" data-testid="translations-search">
  </div>
  <button type="submit" class="btn btn--md" data-testid="translations-search-apply"><?= e(t('translations.search.apply')) ?></button>
  <?php if ($q !== ''): ?><a class="btn btn--md btn--ghost" href="<?= e(admin_url('/translations')) ?>" data-testid="translations-search-reset"><?= e(t('audit.filter.reset')) ?></a><?php endif; ?>
</form>

<?php if ($errors): ?>
<div class="alert alert--danger" role="alert" data-testid="translations-errors"><ul><?php foreach ($errors as $m): ?><li><?= e(t($m)) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<div class="table-card" style="margin-top:16px">
  <?php if (!$rows): ?>
  <p style="padding:20px;margin:0" data-testid="translations-empty"><?= e(t('translations.empty')) ?></p>
  <?php else: ?>
  <table class="table" data-testid="translations-list">
    <thead><tr>
      <th scope="col"><?= e(t('translations.col.key')) ?></th>
      <?php foreach ($langs as $l): ?><th scope="col"><?= e(t('translations.col.' . $l)) ?></th><?php endforeach; ?>
      <th scope="col"><?= e(t('translations.col.actions')) ?></th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $key => $row):
      $custom = false;
      foreach ($row as $c) { $custom = $custom || $c['custom']; }
      $fid = 'tr-f-' . preg_replace('/[^A-Za-z0-9_-]/', '-', $key);
    ?>
      <tr id="k-<?= e(preg_replace('/[^A-Za-z0-9_.-]/', '', $key)) ?>" data-testid="translations-row" data-key="<?= e($key) ?>">
        <td data-label="<?= e(t('translations.col.key')) ?>"><code><?= e($key) ?></code><?php if ($custom): ?> <span class="badge" data-testid="translations-custom"><?= e(t('translations.custom')) ?></span><?php endif; ?></td>
        <?php foreach ($langs as $l):
          $val = ($errKey === $key && isset($old[$l])) ? (string)$old[$l] : $row[$l]['value'];
        ?>
        <td data-label="<?= e(t('translations.col.' . $l)) ?>">
          <textarea class="input" form="<?= e($fid) ?>" name="v_<?= e($l) ?>" rows="2" maxlength="2000" lang="<?= e($l) ?>" aria-label="<?= e($key . ' — ' . t('translations.col.' . $l)) ?>" data-testid="translations-value-<?= e($l) ?>"><?= e($val) ?></textarea>
        </td>
        <?php endforeach; ?>
        <td class="cell-actions"><div class="row-actions">
          <form id="<?= e($fid) ?>" method="post" action="<?= e(admin_url('/translations')) ?>" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($key) ?>">
            <input type="hidden" name="q" value="<?= e($q) ?>">
            <button type="submit" class="btn btn--sm" data-testid="translations-save"><?= e(t('translations.save')) ?></button>
          </form>
          <?php if ($custom): ?>
          <form method="post" action="<?= e(admin_url('/translations/reset')) ?>" data-confirm="<?= e(t('translations.reset.confirm')) ?>" data-once>
            <?= csrf_field() ?>
            <input type="hidden" name="key" value="<?= e($key) ?>">
            <input type="hidden" name="q" value="<?= e($q) ?>">
            <button type="submit" class="btn btn--sm btn--ghost" data-testid="translations-reset"><?= e(t('translations.reset')) ?></button>
          </form>
          <?php endif; ?>
        </div></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
  <?php endif; ?>
</div>
