<div class="banner info" style="margin:0">Du har <b>læseadgang</b> til foreningens løbende regnskab. Du kan ikke bogføre eller ændre noget, og revisorernes interne arbejde er ikke synligt her.</div>
<?php if ($antal_anmodninger > 0): ?>
<div class="todo" style="grid-template-columns:1fr"><a href="/godkendelser"><span class="cnt w"><?= (int) $antal_anmodninger ?></span><span class="t">Anmodning<?= $antal_anmodninger > 1 ? 'er' : '' ?> afventer din godkendelse</span></a></div>
<?php endif; ?>
<?php require __DIR__ . '/_under_opbygning.php'; ?>
