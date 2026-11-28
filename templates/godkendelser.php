<?php
use Regnskab\Ur;
$rn = ['administrator' => 'administrator', 'kasserer' => 'kasserer', 'formand' => 'formand', 'revisor' => 'revisor', 'medlem' => 'medlem'];
$tn = ['tildel_rolle' => 'Tildel rolle', 'aendr_email' => 'Ændr e-mail', 'nulstil_mfa' => 'Nulstil totrinslogin', 'fjern_rolle' => 'Fjern rolle', 'genaabn_aar' => 'Genåbn regnskabsår'];
?>
<div class="banner info" style="margin:0">Følsomme ændringer kræver uafhængig godkendelse. Du kan aldrig godkende din egen anmodning eller ændringer af din egen konto.</div>
<div class="panel"><table class="tbl">
  <tr><th>Anmodning</th><th>Vedrører</th><th>Begrundelse</th><th>Anmodet af</th><th></th></tr>
  <?php foreach ($anmodninger as $a): ?>
  <tr>
    <td><b><?= e($tn[$a['type']] ?? $a['type']) ?></b><?php if ($a['type'] === 'tildel_rolle'): ?><div class="small">som <?= e($rn[$a['rolle_kode']] ?? '') ?></div><?php endif; ?><?php if ($a['type'] === 'aendr_email'): ?><div class="small">ny: <?= e($a['ny_email']) ?></div><?php endif; ?></td>
    <td><?= e($a['bruger_navn'] ?? 'Ny bruger') ?><div class="muted small"><?= e($a['bruger_email'] ?? $a['ny_email'] ?? '') ?></div></td>
    <td class="small"><?= e($a['begrundelse']) ?></td>
    <td class="small"><?= e($a['anmoder_navn']) ?><div class="muted"><?= e(Ur::dansk($a['anmodet_tid'])) ?></div></td>
    <td><form method="post" action="/godkendelser/<?= e($a['id']) ?>" class="btns">
      <input type="hidden" name="_csrf" value="<?= e($bruger['csrf']) ?>">
      <button class="btn sm pri" name="valg" value="godkend" type="submit">Godkend</button>
      <button class="btn sm" name="valg" value="afvis" type="submit">Afvis</button>
    </form></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$anmodninger): ?><tr><td colspan="5" class="muted">Ingen anmodninger afventer dig.</td></tr><?php endif; ?>
</table></div>
