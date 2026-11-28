<?php
declare(strict_types=1);
// Førstegangsopsætning (§ 29): opretter den første administrator. Virker kun, når der ingen brugere findes.
// Brug: php bin/opret-administrator.php "Navn" email@forening.dk
$rod = dirname(__DIR__);
require $rod . '/src/bootstrap.php';

if ($argc < 3) {
    fwrite(STDERR, "Brug: php bin/opret-administrator.php \"Navn\" email@forening.dk\n");
    exit(1);
}
fwrite(STDOUT, 'Vælg adgangskode (mindst 12 tegn): ');
system('stty -echo 2>/dev/null');
$kode = trim((string) fgets(STDIN));
system('stty echo 2>/dev/null');
fwrite(STDOUT, "\n");

$app = new Regnskab\App(Regnskab\Config::indlaes($rod), $rod);
try {
    $app->brugere->opretFoersteAdministrator($argv[1], $argv[2], $kode);
} catch (Regnskab\Fejl $f) {
    fwrite(STDERR, $f->getMessage() . "\n");
    exit(1);
}
echo "Administratoren er oprettet. Log ind og slå totrinslogin til.\n";
