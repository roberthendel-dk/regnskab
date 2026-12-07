<?php
use Regnskab\Domaene\Bogfoering;
use Regnskab\Domaene\Dato;
use Regnskab\Ur;
/** @var array $p @var list<array> $linjer @var list<array> $bilag */
$aktive = array_values(array_filter($bilag, static fn ($x) => $x['fjernet_tid'] === null));
$foerste = $aktive[0] ?? null;
$sumD = array_sum(array_column($linjer, 'debet_oere'));
$bet = null;
$andenKonto = null;
foreach ($linjer as $l) {
    foreach ($betalingskonti as $bk) {
        if ($bk['id'] === $l['konto_id']) {
            $bet = $l;
        }
    }
}
foreach ($linjer as $l) {
    if ($bet === null || $l['id'] !== $bet['id']) {
        $andenKonto = $l;
    }
}
?>
<?php if ($p['status'] === 'kladde'): ?>
<div class="banner warn m0">Kladde – ikke bogført endnu. Kladder kan redigeres og slettes.</div>
<?php else: ?>
<div class="banner info m0">Bogført som bilag <b><?= (int) $p['bilagsnummer'] ?></b> den <?= e(Ur::dansk($p['bogfoert_tid'])) ?> af <?= e($p['bogfoert_af_navn']) ?>. Bogførte posteringer kan ikke ændres eller slettes – fejl rettes med en rettelsespostering.</div>
<?php endif; ?>

<div class="grid-21 bred">
<div class="stak s18">
  <div class="panel"><div class="ph"><h2><?= e($p['beskrivelse']) ?></h2><span class="bdg <?= $p['type'] === 'rettelse' ? 'info' : '' ?>"><?= e(Bogfoering::TYPER[$p['type']] ?? $p['type']) ?></span></div>
    <div class="pb"><dl class="kv">
      <dt>Bilagsnummer</dt><dd><?= $p['bilagsnummer'] ? (int) $p['bilagsnummer'] : '<span class="muted">tildeles ved bogføring</span>' ?></dd>
      <dt>Dato</dt><dd><?= dato($p['dato']) ?></dd>
      <dt>Regnskabsår</dt><dd><?= e($p['aar_navn']) ?></dd>
      <dt>Beløb</dt><dd><b><?= kr($sumD) ?> kr.</b></dd>
      <?php if ($p['modpart']): ?><dt>Modpart</dt><dd><?= e($p['modpart']) ?></dd><?php endif; ?>
      <?php if ($p['interne_bemaerkninger']): ?><dt>Intern bemærkning</dt><dd><?= e($p['interne_bemaerkninger']) ?></dd><?php endif; ?>
      <dt>Oprettet</dt><dd><?= e(Ur::dansk($p['oprettet_tid'])) ?> af <?= e($p['oprettet_af_navn']) ?></dd>
      <?php if ($original): ?><dt>Retter</dt><dd><a href="/posteringer/<?= e($original['id']) ?>">Bilag <?= (int) $original['bilagsnummer'] ?> – <?= e($original['beskrivelse']) ?></a></dd><?php endif; ?>
      <?php foreach ($rettelser as $r): ?><dt>Rettet af</dt><dd><a href="/posteringer/<?= e($r['id']) ?>">Bilag <?= (int) $r['bilagsnummer'] ?> – <?= e($r['beskrivelse']) ?></a></dd><?php endforeach; ?>
    </dl></div>
    <table class="tbl"><tr><th>Konto</th><th>Tekst</th><th class="n">Debet</th><th class="n">Kredit</th></tr>
      <?php foreach ($linjer as $l): ?><tr><td><span class="mono"><?= (int) $l['nummer'] ?></span> <?= e($l['konto_navn']) ?></td><td class="muted small"><?= e($l['tekst'] ?? '') ?></td><td class="n"><?= kr($l['debet_oere'], true) ?></td><td class="n"><?= kr($l['kredit_oere'], true) ?></td></tr><?php endforeach; ?>
      <tr class="sum"><td>I alt</td><td></td><td class="n"><?= kr($sumD) ?></td><td class="n"><?= kr(array_sum(array_column($linjer, 'kredit_oere'))) ?></td></tr>
    </table>
  </div>

  <div class="panel"><div class="ph"><h3>Bankafstemning</h3></div><div class="pb small">
    <?php if ($match): foreach ($match as $m): ?>Afstemt mod bankbevægelse <?= dato($m['dato']) ?> "<?= e($m['tekst']) ?>" (<?= kr($m['bev_beloeb']) ?> kr.)<br><?php endforeach; else: ?><span class="muted">Ikke afstemt mod en bankbevægelse.</span><?php endif; ?>
  </div></div>

  <?php if ($kan_skrive): ?>
  <div class="panel"><div class="ph"><h3>Handlinger</h3></div><div class="pb stak s12">
    <?php if ($p['status'] === 'kladde'): ?>
      <div class="btns">
        <form method="post" action="/posteringer/<?= e($p['id']) ?>/bogfoer"><?= csrf($bruger) ?><button class="btn pri" type="submit">Bogfør endeligt</button></form>
        <a class="btn" href="/posteringer/<?= e($p['id']) ?>/ret">Redigér kladde</a>
        <form method="post" action="/posteringer/<?= e($p['id']) ?>/slet" data-bekraeft="Slet kladden?"><?= csrf($bruger) ?><button class="btn danger" type="submit">Slet kladde</button></form>
      </div>
    <?php else: ?>
      <?php if ($simpel && $andenKonto && $bet): ?>
      <details class="handling"><summary>Ret med rettelsespostering</summary>
        <form method="post" action="/posteringer/<?= e($p['id']) ?>/korriger"><?= csrf($bruger) ?>
          <span class="small muted">Den oprindelige postering modposteres, og den korrekte bogføres – i én rettelsespostering. Begge bevares.</span>
          <label class="small">Korrekt regnskabskonto<select name="konto_id"><?php foreach ($regnskabskonti as $k): ?><option value="<?= e($k['id']) ?>"<?= $k['id'] === $andenKonto['konto_id'] ? ' selected' : '' ?>><?= (int) $k['nummer'] ?> <?= e($k['navn']) ?></option><?php endforeach; ?></select></label>
          <label class="small">Korrekt beløb<input name="beloeb" value="<?= kr($sumD) ?>" inputmode="decimal"></label>
          <label class="small">Korrekt betalingskonto<select name="betalingskonto_id"><?php foreach ($betalingskonti as $k): ?><option value="<?= e($k['id']) ?>"<?= $k['id'] === $bet['konto_id'] ? ' selected' : '' ?>><?= (int) $k['nummer'] ?> <?= e($k['navn']) ?></option><?php endforeach; ?></select></label>
          <label class="small">Dato for rettelsen<input name="dato" value="<?= dato(Dato::idag()) ?>"></label>
          <label class="small">Begrundelse<input name="begrundelse" required placeholder="fx Forkert konto – skulle være forsikring"></label>
          <button class="btn pri sm" type="submit">Bogfør rettelse</button>
        </form></details>
      <?php endif; ?>
      <details class="handling"><summary>Tilbagefør hele posteringen</summary>
        <form method="post" action="/posteringer/<?= e($p['id']) ?>/tilbagefoer" data-bekraeft="Tilbagefør posteringen med en rettelsespostering?"><?= csrf($bruger) ?>
          <label class="small">Dato<input name="dato" value="<?= dato(Dato::idag()) ?>"></label>
          <label class="small">Begrundelse<input name="begrundelse" required></label>
          <button class="btn sm" type="submit">Bogfør tilbageførsel</button>
        </form></details>
    <?php endif; ?>
  </div></div>
  <?php endif; ?>

  <div class="panel"><div class="ph"><h3>Historik</h3></div><table class="tbl small">
    <?php foreach ($historik as $h): ?><tr><td class="nw"><?= e(Ur::dansk($h['tid'])) ?></td><td><?= e($h['bruger_navn'] ?? 'System') ?></td><td><?= e($h['handling']) ?></td><td class="muted"><?= e($h['begrundelse'] ?? '') ?></td></tr><?php endforeach; ?>
  </table></div>
</div>

<div class="stak s18">
  <div class="panel"><div class="ph"><h3>Bilag (<?= count($aktive) ?>)</h3></div>
    <?php if ($foerste): ?>
      <?php $bilagRef = $foerste; require __DIR__ . '/_bilagsviser.php'; ?>
    <?php else: ?>
      <div class="pb"><span class="bdg warn">Mangler bilag</span></div>
    <?php endif; ?>
    <table class="tbl small">
      <?php foreach ($bilag as $x): ?>
      <tr class="<?= $x['fjernet_tid'] ? 'muted' : '' ?>"><td><a href="/bilag/<?= e($x['id']) ?>"><?= e($x['filnavn']) ?></a><?php if ($x['fjernet_tid']): ?><div>Fjernet <?= e(Ur::dansk($x['fjernet_tid'])) ?>: <?= e($x['fjernet_begrundelse']) ?></div><?php endif; ?></td>
        <td><a href="/bilag/<?= e($x['id']) ?>/fil">Download</a></td>
        <td><?php if ($kan_skrive && !$x['fjernet_tid']): ?>
          <details class="handling"><summary>Fjern</summary><form method="post" action="/posteringer/<?= e($p['id']) ?>/bilag/<?= e($x['id']) ?>/fjern"><?= csrf($bruger) ?>
            <?php if ($p['status'] !== 'kladde'): ?><input name="begrundelse" required placeholder="Begrundelse (bevares i historikken)"><?php endif; ?>
            <button class="btn sm" type="submit">Fjern bilag</button></form></details>
        <?php endif; ?></td></tr>
      <?php endforeach; ?>
    </table>
    <?php if ($kan_skrive): ?>
    <form method="post" action="/posteringer/<?= e($p['id']) ?>/bilag" enctype="multipart/form-data" class="pb stak s10"><?= csrf($bruger) ?>
      <label class="small" for="filer">Tilføj bilag</label>
      <input id="filer" type="file" name="filer[]" multiple accept="application/pdf,image/jpeg,image/png,image/heic,image/heif,.heic" capture="environment">
      <?php if ($bakke): ?><select name="bilag_ids[]" aria-label="Fra bilagsbakken"><option value="">… eller vælg fra bilagsbakken</option><?php foreach ($bakke as $bb): ?><option value="<?= e($bb['id']) ?>"><?= e($bb['filnavn']) ?></option><?php endforeach; ?></select><?php endif; ?>
      <button class="btn sm" type="submit">Tilknyt</button>
    </form>
    <?php endif; ?>
  </div>
</div>
</div>
