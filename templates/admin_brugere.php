<?php
use Regnskab\Ur;
$rn = ['administrator' => 'Administrator', 'kasserer' => 'Kasserer', 'formand' => 'Formand', 'revisor' => 'Revisor', 'medlem' => 'Medlem'];
$tn = ['tildel_rolle' => 'Tildel rolle', 'aendr_email' => 'Ændr e-mail', 'nulstil_mfa' => 'Nulstil totrinslogin', 'fjern_rolle' => 'Fjern rolle', 'genaabn_aar' => 'Genåbn regnskabsår'];
$csrf = e($bruger['csrf']);
?>
<div class="banner info" style="margin:0">Administratoren har ingen adgang til regnskab, bilag, budget, kontingenter eller revision. Følsomme roller (kasserer, formand, revisor, administrator) kræver godkendelse fra formanden – ændringer af formandsrollen godkendes af en revisor.</div>

<div class="kpis">
  <div class="kpi"><div class="k">Brugere</div><div class="v"><?= (int) $stat['i_alt'] ?></div></div>
  <div class="kpi"><div class="k">Aktive</div><div class="v"><?= (int) $stat['aktive'] ?></div></div>
  <div class="kpi"><div class="k">Deaktiverede</div><div class="v"><?= (int) $stat['deaktiverede'] ?></div></div>
  <div class="kpi"><div class="k">Fordeling på roller</div><div class="v" style="font-size:13px;font-weight:500;line-height:1.5"><?php foreach ($stat['roller'] as $r => $n): ?><?= (int) $n ?> <?= e(mb_strtolower($rn[$r] ?? $r)) ?><br><?php endforeach; ?></div></div>
  <div class="kpi"><div class="k">Åbne invitationer</div><div class="v"><?= count($invitationer) ?></div></div>
</div>

<div class="grid-21" style="grid-template-columns:2fr 1fr">
<div class="panel">
  <div class="ph"><h2>Brugere</h2></div>
  <table class="tbl">
    <tr><th>Navn</th><th>E-mail</th><th>Rolle</th><th>Status</th><th>Totrin</th><th>Seneste login</th><th>Oprettet</th><th></th></tr>
    <?php foreach ($brugere as $u): $egen = $u['id'] === $bruger['id']; ?>
    <tr>
      <td><b><?= e($u['navn']) ?></b><?= $egen ? ' <span class="muted small">(dig)</span>' : '' ?></td>
      <td><?= e($u['email']) ?></td>
      <td><?= $u['rolle'] ? '<span class="bdg acc">' . e($rn[$u['rolle']]) . '</span>' : '<span class="muted small">' . e(($rn[$u['seneste_rolle']] ?? '–') . ' (tidl.)') . '</span>' ?></td>
      <td><span class="bdg <?= $u['status'] === 'aktiv' ? 'ok' : 'neg' ?>"><?= e(ucfirst($u['status'])) ?></span></td>
      <td><?= (int) $u['mfa_aktiv'] ? '<span class="bdg ok">Til</span>' : '<span class="muted small">–</span>' ?></td>
      <td><?= e(Ur::dansk($u['sidste_login_tid'])) ?></td>
      <td><?= e(Ur::dansk($u['oprettet_tid'], false)) ?></td>
      <td>
        <?php if (!$egen): ?>
        <details class="handling"><summary>Handlinger</summary>
          <?php if ($u['status'] === 'aktiv'): ?>
          <form method="post" action="/brugere/<?= e($u['id']) ?>/deaktiver">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <input name="begrundelse" placeholder="Begrundelse (valgfri)">
            <button class="btn sm danger" type="submit">Deaktivér straks</button>
          </form>
          <form method="post" action="/admin/brugere/<?= e($u['id']) ?>/anmod">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="type" value="tildel_rolle">
            <select name="rolle"><?php foreach ($rn as $k => $v): if ($k !== $u['rolle']): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endif; endforeach; ?></select>
            <input name="begrundelse" placeholder="Begrundelse" required>
            <button class="btn sm" type="submit">Anmod om rolleskift</button>
          </form>
          <form method="post" action="/admin/brugere/<?= e($u['id']) ?>/anmod">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="type" value="aendr_email">
            <input name="ny_email" type="email" placeholder="Ny e-mail" required>
            <input name="begrundelse" placeholder="Begrundelse" required>
            <button class="btn sm" type="submit">Anmod om ny e-mail</button>
          </form>
          <?php if ((int) $u['mfa_aktiv']): ?>
          <form method="post" action="/admin/brugere/<?= e($u['id']) ?>/anmod">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>"><input type="hidden" name="type" value="nulstil_mfa">
            <input name="begrundelse" placeholder="Fx mistet telefon" required>
            <button class="btn sm" type="submit">Anmod om nulstilling af totrinslogin</button>
          </form>
          <?php endif; ?>
          <?php else: ?>
          <form method="post" action="/admin/brugere/<?= e($u['id']) ?>/genaktiver">
            <input type="hidden" name="_csrf" value="<?= $csrf ?>">
            <input name="begrundelse" placeholder="Begrundelse" required>
            <button class="btn sm" type="submit">Genaktivér</button>
          </form>
          <?php endif; ?>
        </details>
        <?php endif; ?>
      </td>
    </tr>
    <?php endforeach; ?>
  </table>
  <div class="tblfoot"><span>Adgangskoder og totrinsnøgler kan ikke ses, vælges eller nulstilles af administratoren.</span></div>
</div>

<div style="display:flex;flex-direction:column;gap:18px">
<div class="panel"><div class="ph"><h2>Invitér bruger</h2></div><div class="pb">
  <form method="post" action="/admin/inviter" class="form" style="grid-template-columns:1fr">
    <input type="hidden" name="_csrf" value="<?= $csrf ?>">
    <div class="field"><label for="navn">Navn</label><input id="navn" name="navn" required></div>
    <div class="field"><label for="email">E-mail</label><input id="email" name="email" type="email" required></div>
    <div class="field"><label for="rolle">Rolle</label><select id="rolle" name="rolle"><?php foreach ($rn as $k => $v): ?><option value="<?= e($k) ?>"<?= $k === 'medlem' ? ' selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="begrundelse">Begrundelse <span class="muted">(krævet for følsomme roller)</span></label><input id="begrundelse" name="begrundelse" placeholder="Fx valgt på generalforsamlingen 14.03.2026"></div>
    <button class="btn pri" type="submit">Send invitation</button>
  </form>
</div></div>

<div class="panel"><div class="ph"><h2>Afventende invitationer</h2></div>
  <table class="tbl">
  <?php foreach ($invitationer as $i): ?>
    <tr><td><?= e($i['email']) ?><div class="muted small"><?= e($rn[$i['rolle_kode']]) ?></div></td>
      <td><span class="bdg <?= $i['status'] === 'sendt' ? 'info' : 'warn' ?>"><?= $i['status'] === 'sendt' ? 'Sendt · udløber ' . e(Ur::dansk($i['udloeber_tid'], false)) : 'Afventer godkendelse' ?></span></td>
      <td><form method="post" action="/admin/invitationer/<?= e($i['id']) ?>/annuller"><input type="hidden" name="_csrf" value="<?= $csrf ?>"><button class="btn sm" type="submit">Annullér</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$invitationer): ?><tr><td class="muted small">Ingen.</td></tr><?php endif; ?>
  </table></div>

<div class="panel"><div class="ph"><h2>Anmodninger til godkendelse</h2></div>
  <table class="tbl">
  <?php foreach ($anmodninger as $a): ?>
    <tr><td><?= e($tn[$a['type']] ?? $a['type']) ?>: <b><?= e($a['bruger_navn'] ?? $a['ny_email']) ?></b><div class="muted small"><?= e($rn[$a['rolle_kode']] ?? '') ?> · <?= e(Ur::dansk($a['anmodet_tid'])) ?></div></td>
      <td><span class="bdg warn">Afventer <?= $a['rolle_kode'] === 'formand' ? 'revisor' : 'formand' ?></span></td></tr>
  <?php endforeach; ?>
  <?php if (!$anmodninger): ?><tr><td class="muted small">Ingen.</td></tr><?php endif; ?>
  </table></div>
</div>
</div>

<div class="panel"><div class="ph"><h2>Ændringshistorik – brugeradministration</h2><a href="/admin/log">Hele adgangsloggen</a></div>
  <table class="tbl small">
  <?php foreach ($historik as $h): ?>
    <tr><td style="white-space:nowrap"><?= e(Ur::dansk($h['tid'])) ?></td><td><?= e($h['bruger_navn'] ?? 'System') ?></td><td><?= e($h['handling']) ?></td><td class="muted"><?= e($h['begrundelse'] ?? '') ?></td></tr>
  <?php endforeach; ?>
  </table></div>
