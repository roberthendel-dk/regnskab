<?php $rn = ['administrator' => 'administrator', 'kasserer' => 'kasserer', 'formand' => 'formand', 'revisor' => 'revisor', 'medlem' => 'medlem']; ?>
<form class="authbox" method="post" action="/invitation/<?= e($token) ?>">
  <?php require __DIR__ . '/_logo.php'; ?>
  <h1>Velkommen, <?= e($inv['navn']) ?></h1>
  <p class="small">Du er inviteret af <b><?= e($inviterer) ?></b> som <b><?= e($rn[$inv['rolle_kode']] ?? '') ?></b>. Din e-mail er <b><?= e($inv['email']) ?></b>.</p>
  <?php if (in_array($inv['rolle_kode'], ['administrator', 'kasserer', 'formand', 'revisor'], true)): ?>
    <div class="small muted">Rollen kræver totrinslogin. Efter første login skal du forbinde en godkenderapp på din telefon, fx Microsoft Authenticator eller Google Authenticator.</div>
  <?php endif; ?>
  <?php if (!empty($fejl)): ?><div class="msg-fejl"><?= e($fejl) ?></div><?php endif; ?>
  <input type="hidden" name="_pre" value="<?= e($pre) ?>">
  <?php require __DIR__ . '/_ny_kode.php'; ?>
  <button class="btn pri" type="submit">Opret min adgang</button>
</form>
