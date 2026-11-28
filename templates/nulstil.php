<form class="authbox" method="post" action="/nulstil/<?= e($token) ?>">
  <?php require __DIR__ . '/_logo.php'; ?>
  <h1>Vælg ny adgangskode</h1>
  <?php if (!empty($fejl)): ?><div class="msg-fejl"><?= e($fejl) ?></div><?php endif; ?>
  <input type="hidden" name="_pre" value="<?= e($pre) ?>">
  <?php require __DIR__ . '/_ny_kode.php'; ?>
  <button class="btn pri" type="submit">Gem ny adgangskode</button>
</form>
