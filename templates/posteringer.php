<?php
$q = static fn (array $ekstra = []) => e(http_build_query(array_filter($ekstra + $f, static fn ($v) => $v !== '')));
$sumInd = array_sum(array_map(static fn ($r) => (int) $r['indtaegt'], $raekker));
$sumUdg = array_sum(array_map(static fn ($r) => (int) $r['udgift'], $raekker));
?>
<?php if ($kan_skrive): ?>
<div class="btns">
  <a class="btn pri" href="/posteringer/ny?type=indtaegt">+ Indtægt</a>
  <a class="btn pri" href="/posteringer/ny?type=udgift">− Udgift</a>
  <a class="btn" href="/posteringer/ny?type=overfoersel">Overførsel</a>
  <a class="btn" href="/posteringer/ny?type=tilbagebetaling">Tilbagebetaling</a>
  <a class="btn" href="/posteringer/ny?type=sammensat">Sammensat / åbningsbalance</a>
</div>
<?php endif; ?>
<div class="panel">
  <form method="get" class="toolbar">
    <div class="search"><input name="soeg" value="<?= e($f['soeg']) ?>" placeholder="Søg i beskrivelse, modpart eller bilagsnr." aria-label="Søg"></div>
    <select name="konto_id" aria-label="Konto"><option value="">Alle konti</option><?php foreach ($konti as $k): ?><option value="<?= e($k['id']) ?>"<?= $f['konto_id'] === $k['id'] ? ' selected' : '' ?>><?= (int) $k['nummer'] ?> <?= e($k['navn']) ?></option><?php endforeach; ?></select>
    <input name="fra" value="<?= e($f['fra']) ?>" placeholder="Fra dd.mm.åååå" size="11" aria-label="Fra dato">
    <input name="til" value="<?= e($f['til']) ?>" placeholder="Til dd.mm.åååå" size="11" aria-label="Til dato">
    <input name="min" value="<?= e($f['min']) ?>" placeholder="Min. beløb" size="8" aria-label="Mindste beløb">
    <input name="max" value="<?= e($f['max']) ?>" placeholder="Maks. beløb" size="8" aria-label="Største beløb">
    <select name="bilag" aria-label="Bilagsstatus"><option value="">Bilag: alle</option><option value="med"<?= $f['bilag'] === 'med' ? ' selected' : '' ?>>Med bilag</option><option value="uden"<?= $f['bilag'] === 'uden' ? ' selected' : '' ?>>Mangler bilag</option></select>
    <select name="afstemning" aria-label="Afstemning"><option value="">Afstemning: alle</option><option value="afstemt"<?= $f['afstemning'] === 'afstemt' ? ' selected' : '' ?>>Afstemt</option><option value="uafstemt"<?= $f['afstemning'] === 'uafstemt' ? ' selected' : '' ?>>Uafstemt</option><option value="ikke_bank"<?= $f['afstemning'] === 'ikke_bank' ? ' selected' : '' ?>>Ikke bank</option></select>
    <select name="status" aria-label="Status"><option value="">Kladder og bogførte</option><option value="bogfoert"<?= $f['status'] === 'bogfoert' ? ' selected' : '' ?>>Kun bogførte</option><option value="kladde"<?= $f['status'] === 'kladde' ? ' selected' : '' ?>>Kun kladder</option></select>
    <select name="sorter" aria-label="Sortering"><option value="nr_ned">Nyeste bilag først</option><option value="nr_op"<?= $f['sorter'] === 'nr_op' ? ' selected' : '' ?>>Ældste bilag først</option><option value="dato_ned"<?= $f['sorter'] === 'dato_ned' ? ' selected' : '' ?>>Nyeste dato først</option><option value="dato_op"<?= $f['sorter'] === 'dato_op' ? ' selected' : '' ?>>Ældste dato først</option><option value="beloeb_ned"<?= $f['sorter'] === 'beloeb_ned' ? ' selected' : '' ?>>Største beløb først</option></select>
    <button class="btn" type="submit">Filtrér</button>
    <a class="btn ghost" href="/posteringer">Nulstil</a>
    <span class="flex1"></span>
    <a class="btn" href="/posteringer/eksport?<?= $q() ?>">Eksportér (Excel/CSV)</a>
  </form>
  <?php if ($kan_skrive): ?>
  <form method="post" action="/posteringer/masse" id="masseform" class="bulk">
    <?= csrf($bruger) ?>
    <b>Valgte:</b>
    <button class="btn sm" name="handling" value="bogfoer" type="submit">Bogfør valgte kladder</button>
    <button class="btn sm" name="handling" value="eksport" type="submit">Eksportér valgte</button>
    <select name="bilag_id" aria-label="Bilag fra bakken"><option value="">Vælg bilag fra bakken …</option><?php foreach ($bakke as $bb): ?><option value="<?= e($bb['id']) ?>"><?= e($bb['filnavn']) ?></option><?php endforeach; ?></select>
    <button class="btn sm" name="handling" value="tilknyt" type="submit">Tilknyt bilag</button>
    <span class="muted">Massehandlinger kræver de samme kontroller som enkeltposteringer.</span>
  </form>
  <?php endif; ?>
  <?php $valgbar = $kan_skrive; require __DIR__ . '/_posteringstabel.php'; ?>
  <div class="tblfoot"><span><?= count($raekker) ?> posteringer</span><span>Sum indtægter <?= kr($sumInd) ?> · sum udgifter <?= kr($sumUdg) ?></span></div>
</div>
