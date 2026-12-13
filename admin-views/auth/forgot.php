<?php /** @var string $siteName @var string $email @var ?string $generalError @var bool $sent @var ?string $fieldError */ ?>
<div class="auth__head">
  <h1><?= e(t('auth.reset.title')) ?></h1>
  <p><?= e($siteName) ?></p>
</div>
<?php if ($sent): ?>
<div class="alert alert--success" role="status" data-testid="forgot-sent"><?= e(t('auth.reset.sent')) ?></div>
<p><a href="<?= e(admin_url('/login')) ?>" data-testid="forgot-back"><?= e(t('auth.reset.back')) ?></a></p>
<?php else: ?>
<form class="form" method="post" action="<?= e(admin_url('/forgot')) ?>" novalidate data-once data-testid="forgot-form">
  <?= csrf_field() ?>
  <p class="field__hint"><?= e(t('auth.reset.hint')) ?></p>
  <?php if ($generalError): ?>
  <div class="alert alert--danger" role="alert" data-testid="forgot-error"><?= e($generalError) ?></div>
  <?php endif; ?>
  <div class="field">
    <label for="f-email"><?= e(t('auth.reset.email')) ?></label>
    <input class="input" id="f-email" name="email" type="email" value="<?= e($email) ?>" autocomplete="email" autocapitalize="none" spellcheck="false" autofocus data-testid="forgot-email"<?= $fieldError ? ' aria-invalid="true" aria-describedby="f-email-error"' : '' ?>>
    <?php if ($fieldError): ?><span class="field__error" id="f-email-error"><?= e(t($fieldError)) ?></span><?php endif; ?>
  </div>
  <button class="btn" type="submit" data-testid="forgot-submit"><?= e(t('auth.reset.send')) ?></button>
  <p><a href="<?= e(admin_url('/login')) ?>" data-testid="forgot-back"><?= e(t('auth.reset.back')) ?></a></p>
</form>
<?php endif; ?>
