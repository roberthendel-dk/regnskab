<?php
declare(strict_types=1);
// Kør databasemigreringer: php bin/migrer.php
$rod = dirname(__DIR__);
require $rod . '/src/bootstrap.php';

$cfg = Regnskab\Config::indlaes($rod);
$db = new Regnskab\Db((string) $cfg->get('db_dsn'), $cfg->get('db_bruger'), $cfg->get('db_kode'));
$nye = (new Regnskab\Migrator($db, $rod))->koer();
echo $nye ? "Kørte: " . implode(', ', $nye) . "\n" : "Databasen er opdateret.\n";
