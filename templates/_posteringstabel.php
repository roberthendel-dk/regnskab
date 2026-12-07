<?php
/** @var list<array> $raekker eller $seneste ; $valgbar */
$liste = $raekker ?? $seneste ?? [];
$valgbar = $valgbar ?? false;
$afst = ['afstemt' => '<span class="bdg ok">Afstemt</span>', 'uafstemt' => '<span class="bdg warn">Uafstemt</span>', 'ikke_bank' => '<span class="muted small">Ikke bank</span>'];
$typenavn = Regnskab\Domaene\Bogfoering::TYPER;
?>
<table class="tbl">
  <tr><?php if ($valgbar): ?><th class="chk"><input type="checkbox" data-vaelg-alle="ids[]" aria-label="Vælg alle"></th><?php endif; ?>
    <th>Bilag</th><th>Dato</th><th>Beskrivelse</th><th>Konto</th><th>Kontonavn</th><th class="n">Indtægt</th><th class="n">Udgift</th><th>Bilagsstatus</th><th>Afstemning</th></tr>
  <?php foreach ($liste as $r): ?>
  <tr>
    <?php if ($valgbar): ?><td class="chk"><input type="checkbox" name="ids[]" value="<?= e($r['id']) ?>" form="masseform" aria-label="Vælg"></td><?php endif; ?>
    <td class="mono"><a href="/posteringer/<?= e($r['id']) ?>"><?= $r['status'] === 'kladde' ? 'kladde' : (int) $r['bilagsnummer'] ?></a></td>
    <td class="nw"><?= dato($r['dato']) ?></td>
    <td><a href="/posteringer/<?= e($r['id']) ?>"><?= e($r['beskrivelse']) ?></a>
      <?php if (!in_array($r['type'], ['indtaegt', 'udgift'], true)): ?> <span class="bdg <?= $r['type'] === 'rettelse' ? 'info' : '' ?>"><?= e($typenavn[$r['type']] ?? $r['type']) ?></span><?php endif; ?>
      <?php if ($r['status'] === 'kladde'): ?> <span class="bdg warn">Kladde</span><?php endif; ?></td>
    <td class="mono"><?= e($r['hovedkonto']['nummer'] ?? '') ?></td>
    <td><?= e($r['hovedkonto']['navn'] ?? '') ?></td>
    <td class="n"><?= (int) $r['indtaegt'] !== 0 ? kr($r['indtaegt']) : '' ?></td>
    <td class="n"><?= (int) $r['udgift'] !== 0 ? kr($r['udgift']) : '' ?><?= (int) $r['indtaegt'] === 0 && (int) $r['udgift'] === 0 ? '<span class="muted">' . kr($r['beloeb']) . '</span>' : '' ?></td>
    <td><?= (int) $r['antal_bilag'] > 0 ? '<span class="bdg ok">Bilag' . ((int) $r['antal_bilag'] > 1 ? ' (' . (int) $r['antal_bilag'] . ')' : '') . '</span>' : (in_array($r['type'], ['aabningsbalance', 'aarsafslutning'], true) ? '' : '<span class="bdg warn">Mangler bilag</span>') ?></td>
    <td><?= $afst[$r['afstemning']] ?></td>
  </tr>
  <?php endforeach; ?>
  <?php if (!$liste): ?><tr><td colspan="10" class="muted">Ingen posteringer.</td></tr><?php endif; ?>
</table>
