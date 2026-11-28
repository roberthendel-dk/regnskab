<form class="authbox" method="post" action="/glemt">
  <?php require __DIR__ . '/_logo.php'; ?>
  <h1>Glemt adgangskode</h1>
  <p class="small muted">Skriv din e-mail. Hvis den findes i systemet, sender vi et link, så du selv kan vælge en ny adgangskode. Linket virker i 1 time.</p>
  <input type="hidden" name="_pre" value="<?= e($pre) ?>">
  <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required autocomplete="username"></div>
  <button class="btn pri" type="submit">Send link</button>
  <a class="small" href="/login">Tilbage til log ind</a>
</form>
