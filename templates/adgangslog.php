<?php use Regnskab\Ur; ?>
<div class="<?= $kaede['ok'] ? 'msg-ok' : 'msg-fejl' ?>"><?= $kaede['ok'] ? 'Loggens hashkæde er intakt (' . (int) $kaede['antal'] . ' registreringer).' : 'ADVARSEL: Loggens hashkæde er brudt ved registrering ' . (int) $kaede['fejl_ved'] . '. Kontakt revisorerne.' ?></div>
<div class="panel"><div class="ph"><h2>Administrative og tekniske hændelser</h2><span class="muted">Regnskabs- og revisionshændelser vises ikke her</span></div>
<table class="tbl small">
  <tr><th>Tidspunkt</th><th>Bruger</th><th>Område</th><th>Handling</th><th>Objekt</th><th>Begrundelse</th></tr>
  <?php foreach ($raekker as $r): ?>
  <tr><td style="white-space:nowrap"><?= e(Ur::dansk($r['tid'])) ?></td><td><?= e($r['bruger_navn'] ?? 'System') ?></td><td><?= e($r['omraade']) ?></td><td><?= e($r['handling']) ?></td><td class="mono"><?= e($r['objekttype']) ?></td><td><?= e($r['begrundelse'] ?? '') ?></td></tr>
  <?php endforeach; ?>
</table></div>
