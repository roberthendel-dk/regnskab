<div class="medium panel"><div class="stak s12 pb">
  <h2>Slå totrinslogin til</h2>
  <p class="small">Din rolle giver adgang til foreningens økonomi. Derfor skal du logge ind med både adgangskode og en kode fra en app på din telefon.</p>
  <ol class="trin small">
    <li>Installér en godkenderapp, fx <b>Microsoft Authenticator</b> eller <b>Google Authenticator</b>.</li>
    <li>Vælg "Tilføj konto" → "Indtast nøgle manuelt", og skriv nøglen herunder. På telefonen kan du i stedet trykke på knappen.</li>
    <li>Skriv den 6-cifrede kode, appen viser.</li>
  </ol>
  <div class="hemmelighed"><?= e($hemmelighed) ?></div>
  <a class="btn" href="<?= e($uri) ?>">Åbn i godkenderapp (på telefonen)</a>
  <?php if (!empty($fejl)): ?><div class="msg-fejl"><?= e($fejl) ?></div><?php endif; ?>
  <form class="stak s10" method="post" action="/totp/opsaet">
    <input type="hidden" name="_csrf" value="<?= e($bruger['csrf']) ?>">
    <label class="small" for="kode">Kode fra appen</label>
    <input id="kode" class="kode" name="kode" inputmode="numeric" autocomplete="one-time-code" maxlength="7" required placeholder="000 000">
    <button class="btn pri" type="submit">Slå totrinslogin til</button>
  </form>
</div></div>
