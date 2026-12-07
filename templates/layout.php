<?php
/** @var string $indhold @var ?array $bruger @var string $titel @var list<array{0:string,1:string}> $menu @var string $aktiv @var string $csrf */
$rollenavn = ['administrator' => 'Administrator', 'kasserer' => 'Kasserer', 'formand' => 'Formand', 'revisor' => 'Revisor', 'medlem' => 'Medlem'];
$initialer = $bruger ? implode('', array_map(fn ($o) => mb_substr($o, 0, 1), array_slice(preg_split('/\s+/', trim((string) $bruger['navn'])) ?: [], 0, 2))) : '';
$kunLogout = $bruger['kun_logout'] ?? false;
?><!DOCTYPE html>
<html lang="da">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($titel) ?> – Foreningsregnskab</title>
<link rel="stylesheet" href="/assets/app.css">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<script src="/assets/app.js" defer></script>
</head>
<?php if ($bruger === null): ?>
<body>
<div class="authwrap"><?= $indhold ?></div>
</body>
<?php else: ?>
<body class="role-<?= e($bruger['rolle']) ?>">
<div class="app">
  <aside class="side">
    <div class="brand"><span class="logo">R</span><span class="lbl"><b>Regnskab</b><small>Foreningsregnskab</small></span></div>
    <nav>
      <?php if (!$kunLogout): foreach ($menu as [$navn, $href]): ?>
        <a class="nav-item<?= $navn === $aktiv ? ' active' : '' ?>" href="<?= e($href) ?>"><span class="lbl"><?= e($navn) ?></span></a>
      <?php endforeach; endif; ?>
    </nav>
    <form class="logout" method="post" action="/logout">
      <input type="hidden" name="_csrf" value="<?= e($csrf) ?>">
      <button type="submit">Log ud</button>
    </form>
  </aside>
  <main class="main">
    <header class="top">
      <div class="ttl"><h1><?= e($titel) ?></h1><?php if ($undertitel): ?><div class="subtitle"><?= e($undertitel) ?></div><?php endif; ?></div>
      <div class="topr">
        <?php if (!empty($aarliste)): ?>
        <form method="get" class="yearsel js-autosubmit"><label for="aarvalg">Regnskabsår</label>
          <select id="aarvalg" name="aar"><?php foreach ($aarliste as $a): ?><option value="<?= e($a['id']) ?>"<?= ($valgt_aar['id'] ?? '') === $a['id'] ? ' selected' : '' ?>><?= e($a['navn']) ?><?= (int) $a['laast'] ? ' · låst' : '' ?></option><?php endforeach; ?></select>
          <noscript><button class="btn sm">Vis</button></noscript>
        </form>
        <?php endif; ?>
        <?php if ($bruger['rolle'] === 'formand'): ?><span class="ro-tag">Læseadgang til regnskabet</span><?php endif; ?>
        <?php if ($antal_notif > 0): ?><span class="bdg warn"><?= (int) $antal_notif ?> ny<?= $antal_notif > 1 ? 'e' : '' ?></span><?php endif; ?>
        <div class="me"><span class="av"><?= e($initialer) ?></span><span class="who"><b><?= e($bruger['navn']) ?></b><small><?= e($rollenavn[$bruger['rolle']] ?? '') ?></small></span></div>
      </div>
    </header>
    <div class="content">
      <?php if ($besked): ?><div class="<?= str_starts_with((string) $besked, 'Fejl') ? 'msg-fejl' : 'msg-ok' ?>"><?= e($besked) ?></div><?php endif; ?>
      <?php if ($fejl): ?><div class="msg-fejl"><?= e($fejl) ?></div><?php endif; ?>
      <?= $indhold ?>
    </div>
  </main>
</div>
</body>
<?php endif; ?>
</html>
