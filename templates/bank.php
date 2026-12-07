<?php
use Regnskab\Domaene\Beloeb;
use Regnskab\Ur;
/** @var list<array> $konti @var ?array $konto */
?>
<?php if (!$konti): ?>
<div class="panel"><div class="pb">
  <h2>Opret foreningens bankkonto</h2>
  <p class="prose">Knyt bankkontoen til en konto i kontoplanen (normalt 5000 Bank). Herefter kan du importere kontoudtog og afstemme.</p>
  <?php if ($kan_skrive): ?><?php require __DIR__ . '/_bankkonto_form.php'; ?><?php endif; ?>
</div></div>
<?php elseif (!$aar): ?>
<div class="panel"><div class="pb">Opret først et regnskabsår.</div></div>
<?php else: ?>

<div class="btns">
  <?php if (count($konti) > 1): ?><span class="seg"><?php foreach ($konti as $k): ?><a href="/bank?konto=<?= e($k['id']) ?>"><span class="<?= $k['id'] === $konto['id'] ? 'on' : '' ?>"><?= e($k['navn']) ?></span></a><?php endforeach; ?></span><?php endif; ?>
  <span class="muted small"><?= e($konto['navn']) ?> · konto <?= (int) $konto['nummer'] ?><?= $konto['kontonr_maskeret'] ? ' · ' . e($konto['kontonr_maskeret']) : '' ?></span>
  <span class="flex1"></span>
  <?php if ($kan_skrive): ?>
  <form method="post" action="/bank/import" enctype="multipart/form-data" class="btns"><?= csrf($bruger) ?>
    <input type="hidden" name="bankkonto_id" value="<?= e($konto['id']) ?>">
    <input type="file" name="fil" required accept=".csv,.txt,.xlsx,text/csv,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" aria-label="Kontoudtog">
    <button class="btn pri" type="submit">Importer kontoudtog</button>
  </form>
  <?php endif; ?>
</div>

<div class="kpis">
  <div class="kpi"><div class="k">Bankens primosaldo</div><div class="v"><?= $o['bank_primo'] !== null ? kr($o['bank_primo']) : '–' ?></div><div class="d">Fra første import i året</div></div>
  <div class="kpi"><div class="k">Bankens saldo <?= dato($pr_dato) ?></div><div class="v"><?= $o['bank_saldo'] !== null ? kr($o['bank_saldo']) : '–' ?></div><div class="d">Fra kontoudtog</div></div>
  <div class="kpi"><div class="k">Regnskabets saldo</div><div class="v"><?= kr($o['regnskab_saldo']) ?></div><div class="d">Bogført på konto <?= (int) $konto['nummer'] ?></div></div>
  <div class="kpi"><div class="k">Difference</div><div class="v"><?= $o['difference'] !== null ? kr($o['difference']) : '–' ?></div><div class="d"><?= $o['uforklaret'] === 0 ? 'Fuldt forklaret' : ($o['uforklaret'] === null ? '' : '<span class="neg">Uforklaret ' . kr($o['uforklaret']) . '</span>') ?></div></div>
  <div class="kpi"><div class="k">Afstemte / uafstemte</div><div class="v"><?= (int) $o['afstemte'] ?> / <span class="<?= count($o['uafstemte']) ? 'neg' : '' ?>"><?= count($o['uafstemte']) ?></span></div></div>
  <div class="kpi"><div class="k">Seneste afstemning</div><div class="v small"><?= $o['seneste_afstemning'] ? dato($o['seneste_afstemning']['pr_dato']) : 'Ingen' ?></div><div class="d"><?= $o['seneste_afstemning'] ? 'af ' . e($o['seneste_afstemning']['udfoert_af_navn']) : '' ?></div></div>
</div>

<div class="grid-21 bred">
<div class="panel">
  <div class="ph"><h2>Bankbevægelser <?= e($aar['navn']) ?></h2>
    <span class="seg"><?php foreach (['uafstemte' => 'Uafstemte', 'afstemte' => 'Afstemte', 'alle' => 'Alle'] as $k => $v): ?><a href="/bank?konto=<?= e($konto['id']) ?>&amp;vis=<?= $k ?>"><span class="<?= $filter === $k ? 'on' : '' ?>"><?= $v ?></span></a><?php endforeach; ?></span></div>
  <?php if ($kan_skrive && $filter === 'uafstemte' && $forslag): ?>
  <form method="post" action="/bank/match/masse" id="massematch" class="bulk"><?= csrf($bruger) ?>
    <input type="hidden" name="bankkonto_id" value="<?= e($konto['id']) ?>">
    <button class="btn sm pri" type="submit">Godkend valgte forslag</button>
    <span class="muted">Kun sikre forslag (samme beløb, højst 3 dages forskel) godkendes samlet. Resten godkendes enkeltvis.</span>
  </form>
  <?php endif; ?>
  <table class="tbl">
    <tr><th></th><th>Dato</th><th>Banktekst</th><th class="n">Beløb</th><th>Status</th><th>Match</th></tr>
    <?php foreach ($bev as $x): $fs = $forslag[$x['id']] ?? []; ?>
    <tr>
      <td class="chk"><?php if ($kan_skrive && $fs && $fs[0]['type'] === '1:1'): ?><input type="checkbox" name="bev[]" value="<?= e($x['id']) ?>" form="massematch"<?= $fs[0]['dage'] <= 3 && count($fs) === 1 ? ' checked' : '' ?> aria-label="Vælg"><?php endif; ?></td>
      <td class="nw"><?= dato($x['dato']) ?></td>
      <td><?= e($x['tekst']) ?><?= $x['reference'] ? '<div class="muted small">Ref. ' . e($x['reference']) . '</div>' : '' ?></td>
      <td class="n <?= (int) $x['beloeb_oere'] < 0 ? 'neg' : '' ?>"><?= kr($x['beloeb_oere']) ?></td>
      <td><?= $x['status'] === 'afstemt' ? '<span class="bdg ok">Afstemt</span>' : ($fs ? '<span class="bdg acc">Forslag</span>' : '<span class="bdg warn">Uafstemt</span>') ?></td>
      <td class="small">
        <?php if ($x['status'] === 'afstemt'): ?>
          <?php if ($kan_skrive): ?><details class="handling"><summary>Ophæv</summary><form method="post" action="/bank/bevaegelser/<?= e($x['id']) ?>/ophaev"><?= csrf($bruger) ?><input name="begrundelse" placeholder="Begrundelse"><button class="btn sm" type="submit">Ophæv afstemning</button></form></details><?php endif; ?>
        <?php else: ?>
          <?php foreach ($fs as $f): ?>
          <form method="post" action="/bank/match" class="btns"><?= csrf($bruger) ?><input type="hidden" name="bevaegelse_id" value="<?= e($x['id']) ?>">
            <?php foreach ($f['posteringer'] as $fp): ?><input type="hidden" name="posteringer[]" value="<?= e($fp['id']) ?>"><?php endforeach; ?>
            <span><?= e($f['type']) ?>: <?= implode(' + ', array_map(static fn ($fp) => 'bilag ' . (int) $fp['bilagsnummer'] . ' ' . e(mb_substr($fp['beskrivelse'], 0, 28)) . ' (' . e(Beloeb::vis((int) $fp['rest'])) . ')', $f['posteringer'])) ?></span>
            <?php if ($kan_skrive): ?><button class="btn sm pri" type="submit">Godkend</button><?php endif; ?>
          </form>
          <?php endforeach; ?>
          <?php if ($kan_skrive): ?>
          <details class="handling"><summary>Bogfør fra bevægelsen</summary>
            <form method="post" action="/bank/bevaegelser/<?= e($x['id']) ?>/bogfoer" enctype="multipart/form-data"><?= csrf($bruger) ?>
              <span class="muted">Dato, beløb og tekst overføres automatisk.</span>
              <select name="konto_id" required aria-label="Regnskabskonto"><option value="">Vælg regnskabskonto …</option><?php foreach ($regnskabskonti as $k): ?><option value="<?= e($k['id']) ?>"><?= (int) $k['nummer'] ?> <?= e($k['navn']) ?></option><?php endforeach; ?></select>
              <input name="beskrivelse" value="<?= e($x['tekst']) ?>" aria-label="Beskrivelse">
              <input type="file" name="filer[]" accept="application/pdf,image/jpeg,image/png,image/heic,.heic" aria-label="Bilag">
              <?php if ($bakke): ?><select name="bilag_ids[]" aria-label="Fra bilagsbakken"><option value="">… eller bilag fra bakken</option><?php foreach ($bakke as $bb): ?><option value="<?= e($bb['id']) ?>"><?= e($bb['filnavn']) ?></option><?php endforeach; ?></select><?php endif; ?>
              <button class="btn sm pri" type="submit">Bogfør og afstem</button>
            </form></details>
          <?php if ($umatchede): ?>
          <details class="handling"><summary>Match manuelt</summary>
            <form method="post" action="/bank/match"><?= csrf($bruger) ?><input type="hidden" name="bevaegelse_id" value="<?= e($x['id']) ?>"><input type="hidden" name="metode" value="manuel">
              <?php foreach ($umatchede as $u): ?><label class="pill"><input type="checkbox" name="posteringer[]" value="<?= e($u['id']) ?>"> <?= dato($u['dato']) ?> · bilag <?= (int) $u['bilagsnummer'] ?> · <?= e(mb_substr($u['beskrivelse'], 0, 30)) ?> · <?= kr((int) $u['netto'] - (int) $u['matchet']) ?></label><?php endforeach; ?>
              <button class="btn sm" type="submit">Afstem mod valgte</button><span class="muted">Flere posteringer kan tilsammen svare til én bevægelse.</span>
            </form></details>
          <?php endif; ?>
          <?php endif; ?>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
    <?php if (!$bev): ?><tr><td colspan="6" class="muted"><?= $filter === 'uafstemte' ? 'Ingen uafstemte bevægelser.' : 'Ingen bevægelser.' ?></td></tr><?php endif; ?>
  </table>
</div>

<div class="stak s18">
  <div class="panel"><div class="ph"><h3>Forklaring af difference</h3></div><table class="tbl small">
    <tr class="sum"><td>Regnskabets saldo</td><td class="n"><?= kr($o['regnskab_saldo']) ?></td></tr>
    <tr><td>+ I banken, ikke bogført/afstemt (<?= count($o['uafstemte']) ?>)</td><td class="n"><?= kr(array_sum(array_map(static fn ($x) => (int) $x['beloeb_oere'], $o['uafstemte']))) ?></td></tr>
    <tr><td>− Bogført, ikke set i banken (<?= count($o['umatchede_posteringer']) ?>)</td><td class="n"><?= kr(-array_sum(array_map(static fn ($p) => (int) $p['netto'] - (int) $p['matchet'], $o['umatchede_posteringer']))) ?></td></tr>
    <tr class="sum"><td>Bankens saldo</td><td class="n"><?= $o['bank_saldo'] !== null ? kr($o['bank_saldo']) : '–' ?></td></tr>
    <tr><td>Uforklaret difference</td><td class="n <?= $o['uforklaret'] ? 'neg' : 'pos' ?>"><?= $o['uforklaret'] !== null ? kr($o['uforklaret']) : '–' ?></td></tr>
  </table></div>

  <div class="panel"><div class="ph"><h3>Posteringer uden bankbevægelse</h3></div><table class="tbl small">
    <?php foreach ($o['umatchede_posteringer'] as $u): ?><tr><td class="nw"><?= dato($u['dato']) ?></td><td><a href="/posteringer/<?= e($u['id']) ?>">Bilag <?= (int) $u['bilagsnummer'] ?></a> <?= e($u['beskrivelse']) ?></td><td class="n"><?= kr((int) $u['netto'] - (int) $u['matchet']) ?></td></tr><?php endforeach; ?>
    <?php if (!$o['umatchede_posteringer']): ?><tr><td class="muted">Ingen.</td></tr><?php endif; ?>
  </table></div>

  <?php if ($kan_skrive): ?>
  <div class="panel"><div class="ph"><h3>Registrér afstemning</h3></div><div class="pb">
    <form method="post" action="/bank/afstem" class="form en"><?= csrf($bruger) ?>
      <input type="hidden" name="bankkonto_id" value="<?= e($konto['id']) ?>">
      <div class="field"><label for="pr_dato">Pr. dato</label><input id="pr_dato" name="pr_dato" value="<?= dato($pr_dato) ?>"></div>
      <div class="field"><label for="forklaring">Forklaring <span class="muted">(krævet ved uforklaret difference)</span></label><input id="forklaring" name="forklaring"></div>
      <button class="btn pri" type="submit">Registrér bankafstemning</button>
    </form></div></div>
  <?php endif; ?>

  <div class="panel"><div class="ph"><h3>Seneste importer</h3></div><table class="tbl small">
    <?php foreach ($importer as $i): ?><tr><td><?= e(Ur::dansk($i['importeret_tid'], false)) ?></td><td><a href="/bilag/<?= e($i['kildefil_bilag_id']) ?>/fil"><?= e($i['filnavn']) ?></a><div class="muted"><?= (int) $i['antal_raekker'] ?> nye · <?= (int) $i['antal_dubletter'] ?> dubletter · <?= e($i['af']) ?></div></td></tr><?php endforeach; ?>
    <?php if (!$importer): ?><tr><td class="muted">Ingen endnu.</td></tr><?php endif; ?>
  </table></div>

  <?php if ($kan_skrive): ?>
  <div class="panel"><div class="ph"><h3>Ny bankkonto</h3></div><div class="pb"><?php require __DIR__ . '/_bankkonto_form.php'; ?></div></div>
  <?php endif; ?>
</div>
</div>
<?php endif; ?>
