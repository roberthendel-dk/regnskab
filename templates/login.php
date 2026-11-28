<form class="authbox" method="post" action="/login" autocomplete="on">
  <?php require __DIR__ . '/_logo.php'; ?>
  <h1>Log ind</h1>
  <?php if (!empty($besked)): ?><div class="msg-ok"><?= e($besked) ?></div><?php endif; ?>
  <?php if (!empty($fejl)): ?><div class="msg-fejl"><?= e($fejl) ?></div><?php endif; ?>
  <input type="hidden" name="_pre" value="<?= e($pre) ?>">
  <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username" value="<?= e($email ?? '') ?>"></div>
  <div class="field"><label for="adgangskode">Adgangskode</label><input id="adgangskode" name="adgangskode" type="password" required autocomplete="current-password"></div>
  <button class="btn pri" type="submit">Log ind</button>
  <div class="small muted"><a href="/glemt">Glemt adgangskode?</a> Du får et link til din egen e-mail. Ingen andre – heller ikke administratoren – kan se eller vælge din adgangskode.</div>
</form>
