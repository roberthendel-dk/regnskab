<?php
use Regnskab\Domaene\Regnskabsaar;
/** @var ?array $aar */
?>
<?php if ($bruger['rolle'] === 'formand'): ?>
<div class="banner info m0">Du har <b>læseadgang</b> til foreningens løbende regnskab. Du kan søge, åbne bilag og eksportere, men ikke bogføre eller ændre noget. Revisorernes interne arbejde er ikke synligt her.</div>
<?php if ($antal_anmodninger > 0): ?>
<div class="todo en"><a href="/godkendelser"><span class="cnt w"><?= (int) $antal_anmodninger ?></span><span class="t">Anmodning<?= $antal_anmodninger > 1 ? 'er' : '' ?> afventer din godkendelse</span></a></div>
<?php endif; ?>
<?php endif; ?>

<?php if (!$aar): ?>
<div class="panel"><div class="pb">
  <h2>Kom i gang</h2>
  <p class="prose">Der er endnu ikke oprettet et regnskabsår.<?php if ($kan_skrive): ?> Start med at <a href="/regnskabsaar">oprette regnskabsåret</a>, gennemgå <a href="/kontoplan">kontoplanen</a> og <a href="/bank">oprette foreningens bankkonto</a>.<?php endif; ?></p>
</div></div>
<?php else: ?>

<?php if ($kan_skrive): ?>
<div class="btns">
  <a class="btn pri" href="/posteringer/ny?type=indtaegt">+ Registrer indtægt</a>
  <a class="btn pri" href="/posteringer/ny?type=udgift">− Registrer udgift</a>
  <a class="btn" href="/bilag?fane=bakke">Upload bilag</a>
  <a class="btn" href="/bank">Importer kontoudtog</a>
</div>
<?php endif; ?>

<div class="kpis">
  <?php foreach ($bankkonti as $k): ?>
  <div class="kpi"><div class="k"><?= e($k['navn']) ?></div><div class="v"><?= kr($k['saldo']) ?></div><div class="d">Konto <?= (int) $k['nummer'] ?></div></div>
  <?php endforeach; ?>
  <?php if (!$bankkonti): ?><div class="kpi"><div class="k">Bankbeholdning</div><div class="v">–</div><div class="d"><a href="/bank">Opret bankkonto</a></div></div><?php endif; ?>
  <div class="kpi"><div class="k">Kontantbeholdning</div><div class="v"><?= kr($kasse) ?></div></div>
  <div class="kpi"><div class="k">Samlede indtægter</div><div class="v"><?= kr($tal['indtaegter']) ?></div></div>
  <div class="kpi"><div class="k">Samlede udgifter</div><div class="v"><?= kr($tal['udgifter']) ?></div></div>
  <div class="kpi"><div class="k">Årets resultat</div><div class="v <?= $tal['resultat'] < 0 ? 'neg' : '' ?>"><?= kr($tal['resultat']) ?></div></div>
  <div class="kpi"><div class="k">Egenkapital</div><div class="v"><?= kr($egenkapital) ?></div><div class="d">Aktiver minus gæld, inkl. årets resultat</div></div>
</div>

<div class="todo">
  <a href="/posteringer?bilag=uden&amp;status=bogfoert"><span class="cnt <?= $uden_bilag ? 'w' : 'ok' ?>"><?= (int) $uden_bilag ?></span><span class="t">Posteringer uden bilag</span></a>
  <a href="/bank"><span class="cnt <?= $uafstemte ? 'w' : 'ok' ?>"><?= (int) $uafstemte ?></span><span class="t">Uafstemte bankbevægelser</span></a>
  <a href="/bilag?fane=bakke"><span class="cnt"><?= (int) $i_bakken ?></span><span class="t">Bilag afventer bogføring</span></a>
  <a href="/posteringer?status=kladde"><span class="cnt"><?= (int) $kladder ?></span><span class="t">Kladder</span></a>
</div>

<div class="panel"><div class="ph"><h2>Seneste posteringer</h2><span class="muted">Regnskabsår <?= e($aar['navn']) ?> · <?= e(Regnskabsaar::STATUS[$aar['status']] ?? '') ?><?= $seneste_afstemning ? ' · seneste bankafstemning ' . dato($seneste_afstemning) : '' ?></span></div>
<?php require __DIR__ . '/_posteringstabel.php'; ?>
<div class="tblfoot"><a href="/posteringer">Se alle posteringer</a><span>Grafer og budgetopfølgning kommer i etape 3.</span></div></div>
<?php endif; ?>
