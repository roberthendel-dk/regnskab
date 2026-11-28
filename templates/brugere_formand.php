<?php
use Regnskab\Ur;
$rn = ['administrator' => 'Administrator', 'kasserer' => 'Kasserer', 'formand' => 'Formand', 'revisor' => 'Revisor', 'medlem' => 'Medlem'];
?>
<div class="banner info" style="margin:0">Som formand kan du se brugerne og deaktivere en konto med det samme, fx hvis den er kompromitteret. Nye brugere og rolleskift håndteres af administratoren og godkendes af dig under <a href="/godkendelser">Godkendelser</a>.</div>
<div class="panel"><table class="tbl">
  <tr><th>Navn</th><th>E-mail</th><th>Rolle</th><th>Status</th><th>Seneste login</th><th></th></tr>
  <?php foreach ($brugere as $u): ?>
  <tr><td><b><?= e($u['navn']) ?></b></td><td><?= e($u['email']) ?></td><td><?= e($rn[$u['rolle']] ?? '–') ?></td>
    <td><span class="bdg <?= $u['status'] === 'aktiv' ? 'ok' : 'neg' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
    <td><?= e(Ur::dansk($u['sidste_login_tid'])) ?></td>
    <td><?php if ($u['status'] === 'aktiv' && $u['id'] !== $bruger['id']): ?>
      <details class="handling"><summary>Deaktivér</summary><form method="post" action="/brugere/<?= e($u['id']) ?>/deaktiver">
        <input type="hidden" name="_csrf" value="<?= e($bruger['csrf']) ?>"><input name="begrundelse" placeholder="Begrundelse" required>
        <button class="btn sm danger" type="submit">Deaktivér straks</button></form></details>
    <?php endif; ?></td></tr>
  <?php endforeach; ?>
</table></div>
