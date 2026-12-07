<form method="post" action="/bank/konti" class="form en"><?= csrf($bruger) ?>
  <div class="field"><label for="bk_navn">Navn</label><input id="bk_navn" name="navn" placeholder="fx Nordbank driftskonto"></div>
  <div class="field"><label for="bk_konto">Konto i kontoplanen</label><select id="bk_konto" name="konto_id" required><?php foreach ($aktivkonti as $k): ?><option value="<?= e($k['id']) ?>"><?= (int) $k['nummer'] ?> <?= e($k['navn']) ?></option><?php endforeach; ?></select></div>
  <div class="field"><label for="bk_nr">Kontonummer <span class="muted">(kun de sidste fire cifre gemmes)</span></label><input id="bk_nr" name="kontonr" inputmode="numeric"></div>
  <button class="btn pri" type="submit">Opret bankkonto</button>
</form>
