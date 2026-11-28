<div class="smal panel"><div class="stak s12 pb">
  <h2>Indtast kode fra din godkenderapp</h2>
  <?php if (!empty($fejl)): ?><div class="msg-fejl"><?= e($fejl) ?></div><?php endif; ?>
  <form class="stak s10" method="post" action="/login/totp">
    <input type="hidden" name="_csrf" value="<?= e($bruger['csrf']) ?>">
    <input class="kode" name="kode" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9 ]{6,7}" maxlength="7" required autofocus placeholder="000 000">
    <button class="btn pri" type="submit">Bekræft</button>
  </form>
  <div class="small muted">Har du mistet telefonen? Kontakt administratoren. Nulstilling af totrinslogin skal godkendes af formanden.</div>
</div></div>
