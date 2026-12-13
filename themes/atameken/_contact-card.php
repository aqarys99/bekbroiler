<?php
/**
 * Белая карточка контактов (главная и страница «Контакты»).
 * @var string $address @var array $phones @var string $email @var string $hours @var array $socials [[key,url],...] @var string $whatsapp
 */
use App\Site\Theme;

require_once Theme::find('_helpers');
$wa = preg_replace('/\D+/', '', (string)($whatsapp ?? '')) ?? '';
?>
<div class="at-ccard" data-testid="contacts-info">
  <?php if ($address !== ''): ?>
  <div class="at-crow"><span class="at-crow__ico"><?= atm_icon('pin', 22) ?></span><span><small><?= e(tt('contacts.address')) ?></small><b><?= e($address) ?></b></span></div>
  <?php endif; ?>
  <?php if ($phones): ?>
  <div class="at-crow"><span class="at-crow__ico"><?= atm_icon('phone', 22) ?></span><span><small><?= e(tt('contacts.phone')) ?></small>
    <?php foreach ($phones as $ph): ?><a href="tel:<?= e(atm_tel((string)$ph)) ?>"><?= e($ph) ?></a><?php endforeach; ?></span></div>
  <?php endif; ?>
  <?php if ($email !== ''): ?>
  <div class="at-crow"><span class="at-crow__ico"><?= atm_icon('mail', 22) ?></span><span><small><?= e(tt('contacts.email')) ?></small><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></span></div>
  <?php endif; ?>
  <?php if (($hours ?? '') !== ''): ?>
  <div class="at-crow"><span class="at-crow__ico"><?= atm_icon('clock', 22) ?></span><span><small><?= e(tt('contacts.hours')) ?></small><b><?= e($hours) ?></b></span></div>
  <?php endif; ?>
  <?php if ($socials || $wa !== ''): ?>
  <div class="at-crow at-crow--col"><small><?= e(tt('contacts.socials')) ?></small>
    <div class="at-socbtns" data-testid="contacts-socials">
      <?php if ($wa !== ''): ?><a class="at-sb at-sb--wa" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener">WhatsApp</a><?php endif; ?>
      <?php foreach ($socials as [$k, $u]): ?><a class="at-sb at-sb--<?= e($k) ?>" href="<?= e($u) ?>" target="_blank" rel="noopener" data-testid="contacts-social-<?= e($k) ?>"><?= atm_icon($k === 'twogis' ? 'globe' : $k, 18) ?><?= e(tt('social.' . $k)) ?></a><?php endforeach; ?>
    </div>
  </div>
  <?php endif; ?>
</div>
