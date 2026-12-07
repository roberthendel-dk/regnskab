<?php use Regnskab\Domaene\Bilagsarkiv; use Regnskab\Ur; ?>
<div class="grid-21 bred">
  <div class="panel"><?php $bilagRef = $bilag; require __DIR__ . '/_bilagsviser.php'; ?></div>
  <div class="stak s18">
    <div class="panel"><div class="ph"><h3>Oplysninger</h3></div><div class="pb"><dl class="kv">
      <dt>Filnavn</dt><dd><?= e($bilag['filnavn']) ?></dd>
      <dt>Type</dt><dd><?= e(Bilagsarkiv::DOKUMENTTYPER[$bilag['dokumenttype']] ?? '') ?></dd>
      <dt>Størrelse</dt><dd><?= e(number_format($bilag['stoerrelse_bytes'] / 1024, 0, ',', '.')) ?> kB</dd>
      <dt>Uploadet</dt><dd><?= e(Ur::dansk($bilag['uploadet_tid'])) ?> af <?= e($bilag['uploadet_af_navn']) ?></dd>
      <?php if ($bilag['beskrivelse']): ?><dt>Beskrivelse</dt><dd><?= e($bilag['beskrivelse']) ?></dd><?php endif; ?>
      <?php if ($bilag['beloeb_oere'] !== null): ?><dt>Beløb</dt><dd><?= kr($bilag['beloeb_oere']) ?> kr.</dd><?php endif; ?>
      <dt>Kontrolsum</dt><dd class="mono small"><?= e(substr((string) $bilag['sha256'], 0, 16)) ?>…</dd>
    </dl></div></div>
    <div class="panel"><div class="ph"><h3>Posteringer</h3></div><table class="tbl small">
      <?php foreach ($poster as $p): ?><tr class="<?= $p['fjernet_tid'] ? 'muted' : '' ?>"><td><a href="/posteringer/<?= e($p['id']) ?>"><?= $p['bilagsnummer'] ? 'Bilag ' . (int) $p['bilagsnummer'] : 'Kladde' ?></a></td><td><?= e($p['beskrivelse']) ?><?= $p['fjernet_tid'] ? '<div>Fjernet: ' . e($p['fjernet_begrundelse']) . '</div>' : '' ?></td></tr><?php endforeach; ?>
      <?php if (!$poster): ?><tr><td class="muted">Ikke tilknyttet en postering endnu.</td></tr><?php endif; ?>
    </table>
    <?php if ($kan_skrive && $bilag['status'] === 'afventer' && $bilag['dokumenttype'] !== 'kontoudtog'): ?>
    <div class="pb btns">
      <a class="btn pri sm" href="/posteringer/ny?type=udgift&amp;bilag=<?= e($bilag['id']) ?>">Bogfør som udgift</a>
      <a class="btn sm" href="/posteringer/ny?type=indtaegt&amp;bilag=<?= e($bilag['id']) ?>">Bogfør som indtægt</a>
      <form method="post" action="/bilag/<?= e($bilag['id']) ?>/slet" data-bekraeft="Slet bilaget? Det er ikke bogført."><?= csrf($bruger) ?><button class="btn sm danger" type="submit">Slet</button></form>
    </div>
    <?php endif; ?></div>
  </div>
</div>
