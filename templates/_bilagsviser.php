<?php /** @var array $bilagRef */ $src = '/bilag/' . e($bilagRef['id']) . '/fil?vis=1'; ?>
<div class="viewer" data-viewer>
  <div class="vbar"><span><?= e($bilagRef['filnavn']) ?></span><span class="sp"></span>
    <?php if (str_starts_with((string) $bilagRef['mimetype'], 'image/') && $bilagRef['mimetype'] !== 'image/heic'): ?>
    <button class="btn sm ghost" type="button" data-zoom-ud title="Zoom ud">−</button><button class="btn sm ghost" type="button" data-zoom-ind title="Zoom ind">+</button>
    <button class="btn sm ghost" type="button" data-rotér title="Rotér">⟳</button>
    <?php endif; ?>
    <button class="btn sm ghost" type="button" data-fuldskærm title="Fuldskærm">⛶</button>
    <a class="btn sm ghost" href="/bilag/<?= e($bilagRef['id']) ?>/fil" title="Download original">↓</a>
  </div>
  <div class="vbody">
    <?php if ($bilagRef['mimetype'] === 'application/pdf'): ?>
      <iframe class="pdfvisning" src="<?= $src ?>" title="<?= e($bilagRef['filnavn']) ?>"></iframe>
    <?php elseif ($bilagRef['mimetype'] === 'image/heic'): ?>
      <p class="small muted">HEIC-billeder kan ikke vises i alle browsere. <a href="/bilag/<?= e($bilagRef['id']) ?>/fil">Download originalen</a>.</p>
    <?php elseif (str_starts_with((string) $bilagRef['mimetype'], 'image/')): ?>
      <img class="bilagsbillede" src="<?= $src ?>" alt="<?= e($bilagRef['filnavn']) ?>">
    <?php else: ?>
      <p class="small muted"><a href="/bilag/<?= e($bilagRef['id']) ?>/fil">Download filen</a>.</p>
    <?php endif; ?>
  </div>
</div>
