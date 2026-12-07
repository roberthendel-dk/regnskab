<?php use Regnskab\Domaene\Kontoplan; $gruppe = null; ?>
<div class="grid-21 bred">
<div class="panel">
  <div class="ph"><h2>Kontoplan</h2><a href="/kontoplan<?= $vis_inaktive ? '' : '?inaktive=1' ?>"><?= $vis_inaktive ? 'Skjul deaktiverede' : 'Vis deaktiverede' ?></a></div>
  <table class="tbl">
    <tr><th>Nr.</th><th>Navn</th><th>Type</th><th class="n">Saldo <?= e($valgt_aar['navn'] ?? '') ?></th><th>Status</th><?php if ($kan_skrive): ?><th></th><?php endif; ?></tr>
    <?php foreach ($konti as $k): if (!$vis_inaktive && !(int) $k['aktiv']) { continue; } ?>
    <?php if ($k['gruppe_navn'] !== $gruppe): $gruppe = $k['gruppe_navn']; ?><tr class="grp"><td colspan="6"><?= e($gruppe ?? 'Uden gruppe') ?></td></tr><?php endif; ?>
    <tr class="<?= (int) $k['aktiv'] ? '' : 'muted' ?>">
      <td class="mono"><?= (int) $k['nummer'] ?></td>
      <td><?= e($k['navn']) ?><?= (int) $k['er_betalingskonto'] ? ' <span class="bdg">Betalingskonto</span>' : '' ?><?= $k['systemrolle'] === 'aarets_resultat' ? ' <span class="muted small">beregnes automatisk</span>' : '' ?></td>
      <td><?= e(Kontoplan::TYPER[$k['type']]) ?></td>
      <td class="n"><?= kr(in_array($k['type'], ['indtaegt', 'passiv'], true) ? -(int) $k['saldo'] : (int) $k['saldo']) ?></td>
      <td><?= (int) $k['aktiv'] ? '<span class="bdg ok">Aktiv</span>' : '<span class="bdg">Deaktiveret</span>' ?></td>
      <?php if ($kan_skrive): ?>
      <td class="nw">
        <details class="handling"><summary>Redigér</summary>
          <form method="post" action="/kontoplan/<?= e($k['id']) ?>"><?= csrf($bruger) ?>
            <input name="nummer" value="<?= (int) $k['nummer'] ?>" aria-label="Nummer"><input name="navn" value="<?= e($k['navn']) ?>" aria-label="Navn">
            <button class="btn sm" type="submit">Gem</button>
            <span class="muted small">Historiske rapporter bevarer det gamle nummer i historikken.</span>
          </form>
          <form method="post" action="/kontoplan/<?= e($k['id']) ?>/aktiv"><?= csrf($bruger) ?>
            <input type="hidden" name="aktiv" value="<?= (int) $k['aktiv'] ? '0' : '1' ?>">
            <button class="btn sm" type="submit"><?= (int) $k['aktiv'] ? 'Deaktivér' : 'Genaktivér' ?></button>
          </form>
          <form method="post" action="/kontoplan/<?= e($k['id']) ?>/flyt" class="btns"><?= csrf($bruger) ?>
            <button class="btn sm" name="retning" value="op" type="submit">↑ Flyt op</button><button class="btn sm" name="retning" value="ned" type="submit">↓ Flyt ned</button>
          </form>
        </details>
      </td>
      <?php endif; ?>
    </tr>
    <?php endforeach; ?>
  </table>
  <div class="tblfoot"><span>Konti med posteringer kan ikke slettes – kun deaktiveres.</span></div>
</div>
<div class="stak s18">
<?php if ($kan_skrive): ?>
<div class="panel"><div class="ph"><h2>Ny konto</h2></div><div class="pb">
  <form method="post" action="/kontoplan" class="form en"><?= csrf($bruger) ?>
    <div class="field"><label for="nummer">Kontonummer</label><input id="nummer" name="nummer" required inputmode="numeric" placeholder="fx 4250"></div>
    <div class="field"><label for="knavn">Navn</label><input id="knavn" name="navn" required></div>
    <div class="field"><label for="type">Type</label><select id="type" name="type"><?php foreach (Kontoplan::TYPER as $kk => $v): ?><option value="<?= e($kk) ?>"><?= e($v) ?></option><?php endforeach; ?></select></div>
    <label class="small"><input type="checkbox" name="betalingskonto" value="1"> Betalingskonto (fx en ekstra bankkonto eller kasse)</label>
    <button class="btn pri" type="submit">Opret konto</button>
  </form>
</div></div>
<?php endif; ?>
<div class="panel"><div class="ph"><h2>Ændringer af kontonumre</h2></div><table class="tbl small">
  <?php foreach ($historik as $h): ?><tr><td><?= e(Regnskab\Ur::dansk($h['aendret_tid'], false)) ?></td><td><?= (int) $h['gammelt_nummer'] ?> <?= e($h['gammelt_navn']) ?> → <?= (int) $h['nyt_nummer'] ?> <?= e($h['nyt_navn']) ?></td><td class="muted"><?= e($h['bruger_navn']) ?></td></tr><?php endforeach; ?>
  <?php if (!$historik): ?><tr><td class="muted">Ingen ændringer endnu.</td></tr><?php endif; ?>
</table></div>
</div>
</div>
