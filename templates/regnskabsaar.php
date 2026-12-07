<?php use Regnskab\Domaene\Regnskabsaar; ?>
<div class="grid-21 bred">
<div class="panel"><div class="ph"><h2>Regnskabsår</h2></div>
<table class="tbl">
  <tr><th>Navn</th><th>Periode</th><th>Status</th><th></th></tr>
  <?php foreach ($alle as $a): ?>
  <tr><td><b><?= e($a['navn']) ?></b></td><td><?= dato($a['startdato']) ?> – <?= dato($a['slutdato']) ?></td>
    <td><span class="bdg <?= (int) $a['laast'] ? 'info' : 'acc' ?>"><?= e(Regnskabsaar::STATUS[$a['status']] ?? $a['status']) ?><?= (int) $a['laast'] ? ' · låst' : '' ?></span></td>
    <td><a href="/kasserer?aar=<?= e($a['id']) ?>">Vælg</a></td></tr>
  <?php endforeach; ?>
  <?php if (!$alle): ?><tr><td colspan="4" class="muted">Der er endnu ikke oprettet et regnskabsår.</td></tr><?php endif; ?>
</table>
<div class="tblfoot"><span>Årsafslutning, låsning og overførsel af primobalancer kommer i etape 3.</span></div></div>
<?php if ($kan_skrive): ?>
<div class="panel"><div class="ph"><h2>Opret regnskabsår</h2></div><div class="pb">
  <form method="post" action="/regnskabsaar" class="form en">
    <?= csrf($bruger) ?>
    <div class="field"><label for="navn">Navn</label><input id="navn" name="navn" placeholder="fx 2027"></div>
    <div class="field"><label for="start">Startdato</label><input id="start" name="start" required placeholder="01.01.2027"></div>
    <div class="field"><label for="slut">Slutdato</label><input id="slut" name="slut" required placeholder="31.12.2027"></div>
    <button class="btn pri" type="submit">Opret regnskabsår</button>
  </form>
</div></div>
<?php endif; ?>
</div>
