<?php
/** @var string $type @var array $v @var ?array $kladde */
$val = static fn (string $k) => e(is_scalar($v[$k] ?? null) ? $v[$k] : '');
$sel = static fn (string $k, string $id) => (($v[$k] ?? '') === $id) ? ' selected' : '';
$valgteBilag = array_map('strval', (array) ($v['bilag_ids'] ?? []));
$handling = $kladde ? '/posteringer/' . e($kladde['id']) . '/ret' : '/posteringer';
$faner = ['indtaegt' => 'Indtægt', 'udgift' => 'Udgift', 'overfoersel' => 'Overførsel', 'tilbagebetaling' => 'Tilbagebetaling', 'sammensat' => 'Sammensat'];
$kontoValg = static function (array $konti, string $felt) use ($sel): string {
    $h = '<option value="">Vælg …</option>';
    foreach ($konti as $k) {
        $h .= '<option value="' . e($k['id']) . '"' . $sel($felt, (string) $k['id']) . '>' . (int) $k['nummer'] . ' ' . e($k['navn']) . '</option>';
    }
    return $h;
};
?>
<?php if (!$kladde): ?>
<div class="btns"><span class="seg"><?php foreach ($faner as $k => $navn): ?><a href="/posteringer/ny?type=<?= e($k) ?>"><span class="<?= $k === $type ? 'on' : '' ?>"><?= e($navn) ?></span></a><?php endforeach; ?></span></div>
<?php endif; ?>

<form method="post" action="<?= $handling ?>" enctype="multipart/form-data" class="grid-21 bred">
<?= csrf($bruger) ?>
<input type="hidden" name="formtype" value="<?= e($type) ?>">
<div class="panel"><div class="pb"><div class="form">
  <?php if ($type !== 'sammensat'): ?>
  <div class="field"><label for="beloeb">Beløb (kr.)</label><input id="beloeb" class="amount" name="beloeb" required inputmode="decimal" value="<?= $val('beloeb') ?>" placeholder="0,00" autofocus></div>
  <?php endif; ?>
  <div class="field"><label for="dato">Dato</label><input id="dato" name="dato" required value="<?= $val('dato') ?>" placeholder="dd.mm.åååå"><span class="hint">Bogføringsdato</span></div>
  <div class="field full"><label for="beskrivelse">Beskrivelse</label><input id="beskrivelse" name="beskrivelse" required maxlength="200" value="<?= $val('beskrivelse') ?>"></div>

  <?php if (in_array($type, ['indtaegt', 'udgift', 'tilbagebetaling'], true)): ?>
    <?php if ($type === 'tilbagebetaling'): ?>
    <div class="field full"><label>Hvilken vej gik pengene?</label>
      <div class="pills"><label class="pill"><input type="radio" name="retning" value="ind"<?= ($v['retning'] ?? 'ind') === 'ind' ? ' checked' : '' ?>> Foreningen fik penge tilbage (fx refusion af en udgift)</label>
      <label class="pill"><input type="radio" name="retning" value="ud"<?= ($v['retning'] ?? '') === 'ud' ? ' checked' : '' ?>> Foreningen betalte penge tilbage (fx refusion af billetter)</label></div></div>
    <div class="field"><label for="konto_id">Hvilken konto vedrører det?</label><select id="konto_id" name="konto_id" required><?= $kontoValg(array_merge($udgiftskonti, $indtaegtskonti), 'konto_id') ?></select></div>
    <?php else: ?>
    <div class="field"><label for="konto_id"><?= $type === 'indtaegt' ? 'Hvad er indtægten?' : 'Hvad gik pengene til?' ?> <span class="muted">(regnskabskonto)</span></label>
      <select id="konto_id" name="konto_id" required><?= $kontoValg($type === 'indtaegt' ? $indtaegtskonti : $udgiftskonti, 'konto_id') ?></select></div>
    <?php endif; ?>
    <div class="field"><label for="betalingskonto_id"><?= $type === 'indtaegt' ? 'Hvor kom pengene ind?' : ($type === 'udgift' ? 'Hvordan blev der betalt?' : 'Betalingskonto') ?></label>
      <select id="betalingskonto_id" name="betalingskonto_id" required><?= $kontoValg($betalingskonti, 'betalingskonto_id') ?></select></div>
  <?php elseif ($type === 'overfoersel'): ?>
    <div class="field"><label for="fra_id">Fra konto</label><select id="fra_id" name="fra_id" required><?= $kontoValg($betalingskonti, 'fra_id') ?></select></div>
    <div class="field"><label for="til_id">Til konto</label><select id="til_id" name="til_id" required><?= $kontoValg($betalingskonti, 'til_id') ?></select></div>
  <?php else: ?>
    <div class="field"><label for="undertype">Type</label><select id="undertype" name="undertype">
      <option value="manuel"<?= ($v['undertype'] ?? '') !== 'aabningsbalance' ? ' selected' : '' ?>>Manuel/sammensat postering</option>
      <option value="aabningsbalance"<?= ($v['undertype'] ?? '') === 'aabningsbalance' ? ' selected' : '' ?>>Åbningsbalance</option></select></div>
    <div class="field full">
      <table class="tbl"><thead><tr><th>Konto</th><th class="n">Debet</th><th class="n">Kredit</th></tr></thead>
      <tbody data-linjer>
      <?php $n = max(3, count((array) ($v['linje_konto'] ?? []))); for ($i = 0; $i < $n; $i++): ?>
        <tr><td><select name="linje_konto[]" aria-label="Konto"><option value="">Vælg konto …</option><?php foreach ($alle_konti as $k): ?><option value="<?= e($k['id']) ?>"<?= (($v['linje_konto'][$i] ?? '') === $k['id']) ? ' selected' : '' ?>><?= (int) $k['nummer'] ?> <?= e($k['navn']) ?></option><?php endforeach; ?></select></td>
          <td class="n"><input name="linje_debet[]" inputmode="decimal" size="10" value="<?= e($v['linje_debet'][$i] ?? '') ?>" aria-label="Debet"></td>
          <td class="n"><input name="linje_kredit[]" inputmode="decimal" size="10" value="<?= e($v['linje_kredit'][$i] ?? '') ?>" aria-label="Kredit"></td></tr>
      <?php endfor; ?>
      </tbody></table>
      <div class="btns"><button class="btn sm" data-ny-linje type="button">+ Tilføj linje</button><span data-balance class="bdg"></span><span class="muted small">Debet og kredit skal give det samme.</span></div>
    </div>
  <?php endif; ?>

  <div class="field"><label for="modpart">Modpart <span class="muted">(valgfri)</span></label><input id="modpart" name="modpart" value="<?= $val('modpart') ?>"></div>
  <div class="field"><label for="bemaerkning">Intern bemærkning <span class="muted">(vises ikke for medlemmer)</span></label><input id="bemaerkning" name="bemaerkning" value="<?= $val('bemaerkning') ?>"></div>
</div></div>
<div class="ph"><span class="muted small">Bilagsnummer tildeles ved bogføring.</span>
  <div class="btns">
    <a class="btn ghost" href="<?= $kladde ? '/posteringer/' . e($kladde['id']) : '/posteringer' ?>">Annullér</a>
    <button class="btn" name="handling" value="kladde" type="submit">Gem som kladde</button>
    <button class="btn pri" name="handling" value="bogfoer" type="submit">Bogfør endeligt</button>
    <?php if (!$kladde): ?><button class="btn pri" name="handling" value="bogfoer_naeste" type="submit">Bogfør og registrér næste</button><?php endif; ?>
  </div></div>
</div>

<?php if (!$kladde): ?>
<div class="stak s18">
<div class="panel"><div class="ph"><h3>Bilag</h3></div><div class="pb stak s10">
  <label class="small" for="filer">Upload eller fotografér</label>
  <input id="filer" type="file" name="filer[]" multiple accept="application/pdf,image/jpeg,image/png,image/heic,image/heif,.heic" capture="environment">
  <?php if ($bakke): ?>
  <div class="small">Eller vælg fra bilagsbakken:</div>
  <?php foreach ($bakke as $bb): ?>
    <label class="small"><input type="checkbox" name="bilag_ids[]" value="<?= e($bb['id']) ?>"<?= in_array((string) $bb['id'], $valgteBilag, true) ? ' checked' : '' ?>> <?= e($bb['filnavn']) ?><?= $bb['beloeb_oere'] !== null ? ' · ' . kr($bb['beloeb_oere']) . ' kr.' : '' ?> <a href="/bilag/<?= e($bb['id']) ?>" target="_blank">vis</a></label>
  <?php endforeach; ?>
  <?php endif; ?>
</div></div>
<div class="panel"><div class="pb small muted">Du behøver ikke tænke i debet og kredit. Systemet danner selv modposteringen ud fra, hvad pengene gik til, og hvordan de blev betalt.</div></div>
</div>
<?php else: ?>
<div class="panel"><div class="pb small muted">Bilag til kladden tilknyttes på posteringens side.</div></div>
<?php endif; ?>
</form>
