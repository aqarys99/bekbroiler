<?php /** @var string $siteName @var string $token @var array $errors @var bool $valid @var ?string $generalError */ ?>
<div class="auth__head">
  <h1><?= e(t('auth.reset.new_title')) ?></h1>
  <p><?= e($siteName) ?></p>
</div>
<?php if (!$valid): ?>
<div class="alert alert--danger" role="alert" data-testid="reset-invalid"><?= e(t('auth.reset.invalid')) ?></div>
<p><a href="<?= e(admin_url('/forgot')) ?>" data-testid="reset-again"><?= e(t('auth.reset.again')) ?></a></p>
<?php else: ?>
<form class="form" method="post" action="<?= e(admin_url('/reset/' . $token)) ?>" novalidate data-once data-testid="reset-form">
  <?= csrf_field() ?>
  <?php if ($generalError): ?>
  <div class="alert alert--danger" role="alert"><?= e($generalError) ?></div>
  <?php endif; ?>
  <?php
  $f = ['name' => 'new_password', 'type' => 'password', 'label' => t('profile.new_password'), 'testid' => 'reset-password', 'toggle' => 'reset-password-toggle', 'error' => $errors['new_password'] ?? null, 'autocomplete' => 'new-password', 'autofocus' => true, 'hint' => t('auth.reset.password_hint')];
  include __DIR__ . '/../partials/field.php';
  $f = ['name' => 'new_password_confirm', 'type' => 'password', 'label' => t('profile.new_password_confirm'), 'testid' => 'reset-password-confirm', 'error' => $errors['new_password_confirm'] ?? null, 'autocomplete' => 'new-password'];
  include __DIR__ . '/../partials/field.php';
  ?>
  <button class="btn" type="submit" data-testid="reset-submit"><?= e(t('auth.reset.save')) ?></button>
</form>
<?php endif; ?>
