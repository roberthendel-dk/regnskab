<?php
/** @var array $profil @var list<array> $vis @var list<list<string>> $raa */
$kolValg = static function (string $felt, bool $valgfri) use ($profil, $antal_kolonner, $raa): string {
    $h = $valgfri ? '<option value="">– ingen –</option>' : '';
    for ($i = 0; $i < $antal_kolonner; $i++) {
        $navn = $raa[0][$i] ?? '';
        $h .= '<option value="' . $i . '"' . (($profil[$felt] !== '' && (int) $profil[$felt] === $i) ? ' selected' : '') . '>Kolonne ' . ($i + 1) . ($navn !== '' ? ' «' . e(mb_substr($navn, 0, 20)) . '»' : '') . '</option>';
    }
    return $h;
};
$tael = array_count_values(array_column($vis, 'status'));
$etiket = ['ny' => ['Ny', 'acc'], 'mulig_dublet' => ['Mulig dublet', 'warn'], 'allerede_importeret' => ['Allerede importeret', ''], 'fejl' => ['Fejl', 'neg']];
$enKolonne = $profil['beloeb'] !== '';
?>
<div class="panel"><div class="ph"><h2>Kolonnevalg</h2><span class="muted"><?= e($fil['filnavn']) ?> · <?= e($konto['navn']) ?> · gemmes som dokumentation</span></div>
<div class="pb"><div class="grid2">
  <form method="get" action="/bank/import/<?= e($fil['id']) ?>" class="form">
    <input type="hidden" name="konto" value="<?= e($konto['id']) ?>">
    <div class="field"><label for="overskrift">Første række</label><select id="overskrift" name="overskrift"><option value="1"<?= (int) $profil['overskrift'] === 1 ? ' selected' : '' ?>>Er overskrifter</option><option value="0"<?= (int) $profil['overskrift'] === 0 ? ' selected' : '' ?>>Er data</option></select></div>
    <div class="field"><label for="dato">Dato</label><select id="dato" name="dato"><?= $kolValg('dato', false) ?></select><span class="hint">Danske datoformater genkendes automatisk</span></div>
    <div class="field"><label for="tekst">Tekst</label><select id="tekst" name="tekst"><?= $kolValg('tekst', false) ?></select></div>
    <div class="field"><label for="beloebstype">Beløb</label><select id="beloebstype" name="beloebstype"><option value="en"<?= $enKolonne ? ' selected' : '' ?>>Én beløbskolonne (+/−)</option><option value="to"<?= !$enKolonne ? ' selected' : '' ?>>Separate kolonner for ind og ud</option></select></div>
    <div class="field"><label for="beloeb">Beløbskolonne</label><select id="beloeb" name="beloeb"><?= $kolValg('beloeb', true) ?></select></div>
    <div class="field"><label for="ind">Indbetalinger</label><select id="ind" name="ind"><?= $kolValg('ind', true) ?></select></div>
    <div class="field"><label for="ud">Udbetalinger</label><select id="ud" name="ud"><?= $kolValg('ud', true) ?></select></div>
    <div class="field"><label for="saldo">Saldo <span class="muted">(valgfri)</span></label><select id="saldo" name="saldo"><?= $kolValg('saldo', true) ?></select></div>
    <div class="field"><label for="reference">Reference <span class="muted">(valgfri)</span></label><select id="reference" name="reference"><?= $kolValg('reference', true) ?></select></div>
    <div class="field"><label>&nbsp;</label><button class="btn" type="submit">Opdatér forhåndsvisning</button></div>
  </form>
  <div><h3>Rå fil (første rækker)</h3><div class="vbody"><table class="tbl small"><?php foreach ($raa as $r): ?><tr><?php foreach ($r as $c): ?><td class="mono"><?= e(mb_substr($c, 0, 40)) ?></td><?php endforeach; ?></tr><?php endforeach; ?></table></div></div>
</div></div></div>

<form method="post" action="/bank/import/<?= e($fil['id']) ?>" class="panel"><?= csrf($bruger) ?>
  <input type="hidden" name="bankkonto_id" value="<?= e($konto['id']) ?>">
  <?php foreach (['overskrift', 'dato', 'tekst', 'beloeb', 'ind', 'ud', 'saldo', 'reference'] as $k): ?><input type="hidden" name="<?= $k ?>" value="<?= e((string) $profil[$k]) ?>"><?php endforeach; ?>
  <input type="hidden" name="beloebstype" value="<?= $enKolonne ? 'en' : 'to' ?>">
  <div class="ph"><h2>Forhåndsvisning</h2><span class="muted"><?= (int) ($tael['ny'] ?? 0) ?> nye · <?= (int) ($tael['mulig_dublet'] ?? 0) ?> mulige dubletter · <?= (int) ($tael['allerede_importeret'] ?? 0) ?> allerede importeret · <?= (int) ($tael['fejl'] ?? 0) ?> med fejl</span></div>
  <table class="tbl">
    <tr><th class="chk"><input type="checkbox" data-vaelg-alle="raekker[]" checked aria-label="Vælg alle"></th><th>Række</th><th>Dato</th><th>Tekst</th><th class="n">Beløb</th><th class="n">Saldo</th><th>Status</th></tr>
    <?php foreach ($vis as $r): $kan = in_array($r['status'], ['ny', 'mulig_dublet'], true); ?>
    <tr class="<?= $kan ? '' : 'muted' ?>">
      <td class="chk"><?php if ($kan): ?><input type="checkbox" name="raekker[]" value="<?= (int) $r['nr'] ?>"<?= $r['status'] === 'ny' ? ' checked' : '' ?> aria-label="Importér række"><?php endif; ?></td>
      <td class="muted"><?= (int) $r['nr'] ?></td><td class="nw"><?= dato($r['dato']) ?></td><td><?= e($r['tekst']) ?></td>
      <td class="n"><?= $r['beloeb'] !== null ? kr($r['beloeb']) : '' ?></td><td class="n"><?= $r['saldo'] !== null ? kr($r['saldo']) : '' ?></td>
      <td><span class="bdg <?= $etiket[$r['status']][1] ?>"><?= $etiket[$r['status']][0] ?></span><?= $r['fejl'] ? ' <span class="small neg">' . e($r['fejl']) . '</span>' : '' ?></td>
    </tr>
    <?php endforeach; ?>
  </table>
  <div class="ph"><span class="muted small">Kolonnevalget huskes til næste import. Rækker, der allerede er importeret, springes altid over.</span>
    <div class="btns"><a class="btn ghost" href="/bank?konto=<?= e($konto['id']) ?>">Annullér</a><button class="btn pri" type="submit">Importér valgte</button></div></div>
</form>
