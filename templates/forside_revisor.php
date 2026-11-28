<div class="banner info" style="margin:0">Revisionsmodulet er lukket for alle andre end foreningens revisorer.</div>
<?php if ($antal_anmodninger > 0): ?>
<div class="todo" style="grid-template-columns:1fr"><a href="/godkendelser"><span class="cnt w"><?= (int) $antal_anmodninger ?></span><span class="t">Anmodning om ændring af formandsrollen afventer godkendelse</span></a></div>
<?php endif; ?>
<div class="panel"><div class="pb small muted">Revisionsmodulet bygges i etape 4.</div></div>
