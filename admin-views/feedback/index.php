<?php /** @var array $rows @var string $status @var int $countNew @var string $base */
$tab = static fn(string $key, string $label, string $href): string =>
    '<a class="tab" role="tab" style="display:inline-flex;align-items:center;text-decoration:none" aria-selected="' . ($status === $key ? 'true' : 'false') . '" href="' . e($href) . '" data-testid="feedback-filter-' . ($key === '' ? 'all' : $key) . '">' . e($label) . '</a>';
?>
<div class="page-head"><div><h1><?= e(t('feedback.title')) ?></h1><p><?= e(t('feedback.lead')) ?></p></div></div>
<div class="tabs" role="tablist" style="margin-bottom:16px" data-testid="feedback-filter">
  <?= $tab('', t('feedback.filter.all'), $base) ?>
  <?= $tab('new', t('feedback.filter.new') . ($countNew > 0 ? ' (' . $countNew . ')' : ''), $base . '?status=new') ?>
  <?= $tab('done', t('feedback.filter.done'), $base . '?status=done') ?>
</div>
<?php if (!$rows): ?>
<p class="empty" data-testid="feedback-empty"><?= e(t($status === '' ? 'feedback.empty' : 'feedback.empty.filtered')) ?></p>
<?php else: ?>
<div class="table-card" data-testid="feedback-list">
  <table class="table">
    <thead><tr>
      <th scope="col"><?= e(t('feedback.col.date')) ?></th>
      <th scope="col"><?= e(t('feedback.col.name')) ?></th>
      <th scope="col"><?= e(t('feedback.col.phone')) ?></th>
      <th scope="col"><?= e(t('feedback.col.message')) ?></th>
      <th scope="col"><?= e(t('feedback.col.status')) ?></th>
      <th scope="col"></th>
    </tr></thead>
    <tbody>
    <?php foreach ($rows as $r): $id = (int)$r['id']; $done = $r['status'] === 'done'; ?>
      <tr data-testid="feedback-row" data-id="<?= $id ?>" data-status="<?= e($r['status']) ?>">
        <td data-label="<?= e(t('feedback.col.date')) ?>" style="white-space:nowrap"><?= e(\App\Core\Clock::toLocal((string)$r['created_at'])->format('d.m.Y H:i')) ?></td>
        <td data-label="<?= e(t('feedback.col.name')) ?>"><b data-testid="feedback-row-name"><?= e($r['name']) ?></b></td>
        <td data-label="<?= e(t('feedback.col.phone')) ?>" style="white-space:nowrap"><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string)$r['phone'])) ?>" data-testid="feedback-row-phone"><?= e($r['phone']) ?></a></td>
        <td data-label="<?= e(t('feedback.col.message')) ?>" style="min-width:260px;max-width:420px;white-space:pre-line;overflow-wrap:anywhere" data-testid="feedback-row-text"><?= e($r['message']) ?></td>
        <td data-label="<?= e(t('feedback.col.status')) ?>"><span class="pill-state <?= $done ? 'pill-state--published' : 'pill-state--scheduled' ?>" data-testid="feedback-row-status"><?= e(t('feedback.status.' . $r['status'])) ?></span></td>
        <td style="white-space:nowrap">
          <form method="post" action="<?= e($base . '/' . $id . '/status') ?>" style="display:inline" data-once>
            <?= csrf_field() ?><input type="hidden" name="done" value="<?= $done ? '0' : '1' ?>"><input type="hidden" name="status" value="<?= e($status) ?>">
            <button type="submit" class="btn btn--sm" data-testid="<?= $done ? 'feedback-row-reopen' : 'feedback-row-done' ?>"><?= e(t($done ? 'feedback.mark_new' : 'feedback.mark_done')) ?></button>
          </form>
          <form method="post" action="<?= e($base . '/' . $id . '/delete') ?>" style="display:inline" data-confirm="<?= e(t('feedback.delete.confirm', ['name' => $r['name']])) ?>" data-once>
            <?= csrf_field() ?><input type="hidden" name="status" value="<?= e($status) ?>">
            <button type="submit" class="btn btn--sm is-danger" data-testid="feedback-row-delete"><?= e(t('feedback.delete')) ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<?php endif; ?>
