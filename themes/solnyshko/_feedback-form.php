<?php
/**
 * Форма обратной связи (страница «Контакты»). Работает без JS: CSRF, honeypot, арифметическая капча.
 * @var array $form [action, sent, errors(key=>tt-key), old, q[a,b]]
 */
$err = static fn(string $k): string => isset($form['errors'][$k]) ? '<span class="fb-err" role="alert" data-testid="feedback-error-' . e($k) . '">' . e(tt((string)$form['errors'][$k])) . '</span>' : '';
?>
<section class="fb" id="feedback" data-testid="feedback">
  <div class="fb-head">
    <h2><?= e(tt('contacts.form_title')) ?></h2>
    <p><?= e(tt('contacts.form_lead')) ?></p>
  </div>
  <?php if (!empty($form['sent'])): ?>
    <p class="fb-ok" role="status" data-testid="feedback-sent"><?= e(tt('form.sent')) ?></p>
  <?php else: ?>
  <?php if (isset($form['errors']['form'])): ?><p class="fb-err fb-err--box" role="alert" data-testid="feedback-error-form"><?= e(tt((string)$form['errors']['form'])) ?></p><?php endif; ?>
  <form method="post" action="<?= e($form['action']) ?>" class="fb-form" data-testid="feedback-form" novalidate>
    <?= csrf_field() ?>
    <div class="fb-hp" aria-hidden="true"><label>Website <input type="text" name="website" value="" tabindex="-1" autocomplete="off" data-testid="feedback-website"></label></div>
    <div class="fb-field">
      <label for="fb-name"><?= e(tt('form.name')) ?></label>
      <input id="fb-name" name="name" type="text" maxlength="100" autocomplete="name" required value="<?= e($form['old']['name']) ?>"<?= isset($form['errors']['name']) ? ' aria-invalid="true"' : '' ?> data-testid="feedback-name">
      <?= $err('name') ?>
    </div>
    <div class="fb-field">
      <label for="fb-phone"><?= e(tt('form.phone')) ?></label>
      <input id="fb-phone" name="phone" type="tel" maxlength="30" autocomplete="tel" inputmode="tel" required value="<?= e($form['old']['phone']) ?>"<?= isset($form['errors']['phone']) ? ' aria-invalid="true"' : '' ?> data-testid="feedback-phone">
      <?= $err('phone') ?>
    </div>
    <div class="fb-field fb-field--wide">
      <label for="fb-message"><?= e(tt('form.message')) ?></label>
      <textarea id="fb-message" name="message" rows="5" maxlength="2000" required<?= isset($form['errors']['message']) ? ' aria-invalid="true"' : '' ?> data-testid="feedback-message"><?= e($form['old']['message']) ?></textarea>
      <?= $err('message') ?>
    </div>
    <div class="fb-field">
      <label for="fb-captcha"><?= e(tt('form.captcha', ['a' => $form['q']['a'], 'b' => $form['q']['b']])) ?></label>
      <input id="fb-captcha" name="captcha" type="text" inputmode="numeric" maxlength="3" autocomplete="off" required<?= isset($form['errors']['captcha']) ? ' aria-invalid="true"' : '' ?> data-testid="feedback-captcha">
      <?= $err('captcha') ?>
    </div>
    <div class="fb-field fb-field--act"><button type="submit" class="btn btn-primary" data-testid="feedback-submit"><?= e(tt('form.submit')) ?></button></div>
  </form>
  <?php endif; ?>
</section>
