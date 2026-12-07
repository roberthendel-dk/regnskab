<?php
use Regnskab\Domaene\Bilagsarkiv;
use Regnskab\Ur;
?>
<div class="btns"><span class="seg">
  <?php if ($kan_skrive): ?><a href="/bilag?fane=bakke"><span class="<?= $fane === 'bakke' ? 'on' : '' ?>">Bilagsbakke (<?= count($bakke) ?>)</span></a><?php endif; ?>
  <a href="/bilag?fane=arkiv"><span class="<?= $fane === 'arkiv' ? 'on' : '' ?>">Bilagsarkiv</span></a>
  <a href="/bilag?fane=uden"><span class="<?= $fane === 'uden' ? 'on' : '' ?>">Posteringer uden bilag (<?= count($uden) ?>)</span></a>
</span></div>

<?php if ($fane === 'bakke' && $kan_skrive): ?>
<div class="grid-21 bred">
<div class="panel"><div class="ph"><h2>Bilagsbakke</h2><span class="muted">Dokumenter, der endnu ikke er bogført</span></div>
  <table class="tbl">
    <tr><th>Filnavn</th><th>Uploadet</th><th class="n">Beløb</th><th>Status</th><th></th></tr>
    <?php foreach ($bakke as $x): ?>
    <tr><td><a href="/bilag/<?= e($x['id']) ?>"><?= e($x['filnavn']) ?></a><div class="muted small"><?= e(Bilagsarkiv::DOKUMENTTYPER[$x['dokumenttype']] ?? '') ?><?= ($x['beskrivelse'] ?? '') !== '' ? ' · ' . e($x['beskrivelse']) : '' ?></div></td>
      <td class="nw"><?= e(Ur::dansk($x['uploadet_tid'])) ?><div class="muted small"><?= e($x['uploadet_af_navn']) ?></div></td><td class="n"><?= kr($x['beloeb_oere']) ?></td>
      <td><?= $x['status'] === 'tilknyttet_kladde' ? '<a href="/posteringer/' . e($x['postering_id']) . '"><span class="bdg acc">Tilknyttet kladde</span></a>' : '<span class="bdg warn">Afventer bogføring</span>' ?></td>
      <td class="nw"><?php if ($x['status'] === 'afventer'): ?><a class="btn sm" href="/posteringer/ny?type=udgift&amp;bilag=<?= e($x['id']) ?>">Bogfør udgift</a> <a class="btn sm" href="/posteringer/ny?type=indtaegt&amp;bilag=<?= e($x['id']) ?>">Indtægt</a><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$bakke): ?><tr><td colspan="5" class="muted">Bilagsbakken er tom.</td></tr><?php endif; ?>
  </table></div>
<div class="panel"><div class="ph"><h2>Upload bilag</h2><span class="muted">PDF, JPG, PNG, HEIC · maks. 20 MB</span></div><div class="pb">
  <form method="post" action="/bilag" enctype="multipart/form-data" class="form en"><?= csrf($bruger) ?>
    <div class="drop"><b>Vælg eller træk filer hertil</b><input type="file" name="filer[]" multiple accept="application/pdf,image/jpeg,image/png,image/heic,image/heif,.heic" aria-label="Filer"></div>
    <div class="field"><label for="kamera">På mobilen</label><input id="kamera" type="file" name="filer[]" accept="image/*" capture="environment"><span class="hint">Åbner kameraet, så du kan fotografere kvitteringen.</span></div>
    <div class="field"><label for="dokumenttype">Dokumenttype</label><select id="dokumenttype" name="dokumenttype"><?php foreach (Bilagsarkiv::DOKUMENTTYPER as $k => $v): if ($k === 'kontoudtog') { continue; } ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="beskrivelse">Beskrivelse <span class="muted">(valgfri)</span></label><input id="beskrivelse" name="beskrivelse"></div>
    <div class="field"><label for="beloeb">Beløb <span class="muted">(valgfrit)</span></label><input id="beloeb" name="beloeb" inputmode="decimal"></div>
    <button class="btn pri" type="submit">Læg i bilagsbakken</button>
    <span class="small muted">Filtypen kontrolleres ud fra filens indhold. Bilag gemmes privat og kan kun hentes af brugere med adgang.</span>
  </form>
</div></div>
</div>

<?php elseif ($fane === 'uden'): ?>
<div class="panel"><div class="ph"><h2>Bogførte posteringer uden bilag</h2></div>
  <?php $raekker = $uden; $valgbar = false; require __DIR__ . '/_posteringstabel.php'; ?></div>

<?php else: ?>
<div class="panel">
  <form method="get" class="toolbar"><input type="hidden" name="fane" value="arkiv">
    <div class="search"><input name="soeg" value="<?= e($soeg) ?>" placeholder="Søg i filnavn, beskrivelse eller bilagsnr." aria-label="Søg"></div>
    <select name="type" aria-label="Dokumenttype"><option value="">Alle typer</option><?php foreach (Bilagsarkiv::DOKUMENTTYPER as $k => $v): ?><option value="<?= e($k) ?>"<?= $doktype === $k ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select>
    <button class="btn" type="submit">Søg</button></form>
  <table class="tbl">
    <tr><th>Bilagsnr.</th><th>Dato</th><th>Fil</th><th>Type</th><th>Postering</th><th class="n">Beløb</th><th>Historik</th><th></th></tr>
    <?php foreach ($arkiv as $x): ?>
    <tr><td class="mono"><a href="/posteringer/<?= e($x['postering_id']) ?>"><?= (int) $x['bilagsnummer'] ?></a></td><td><?= dato($x['dato']) ?></td>
      <td><a href="/bilag/<?= e($x['id']) ?>"><?= e($x['filnavn']) ?></a></td><td><?= e(Bilagsarkiv::DOKUMENTTYPER[$x['dokumenttype']] ?? '') ?></td>
      <td><?= e($x['postering_beskrivelse']) ?></td><td class="n"><?= kr($x['beloeb']) ?></td>
      <td><?= (int) $x['fjernede'] ? '<span class="bdg info">Har historik</span>' : '' ?></td>
      <td class="nw"><a href="/bilag/<?= e($x['id']) ?>">Vis</a> · <a href="/bilag/<?= e($x['id']) ?>/fil">Download</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$arkiv): ?><tr><td colspan="8" class="muted">Ingen bogførte bilag i <?= e($valgt_aar['navn'] ?? 'det valgte år') ?>.</td></tr><?php endif; ?>
  </table>
  <div class="tblfoot"><span>Originale filer bevares uændret. Bogførte bilag kan kun fjernes med begrundelse – historikken bevares.</span></div>
</div>
<?php endif; ?>
