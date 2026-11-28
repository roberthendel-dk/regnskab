<?php
declare(strict_types=1);
// Installationstest: viser, om webhotellet opfylder kravene i docs/05-arkitektur.md.
$rod = dirname(__DIR__);
require $rod . '/src/bootstrap.php';

$ok = true;
$tjek = static function (string $navn, bool $resultat, string $tip = '') use (&$ok): void {
    echo ($resultat ? '[OK]   ' : '[FEJL] ') . $navn . ($resultat || $tip === '' ? '' : " – $tip") . "\n";
    $ok = $ok && $resultat;
};
$tjek('PHP 8.2 eller nyere', version_compare(PHP_VERSION, '8.2.0', '>='), 'Vælg PHP 8.2+ i webhotellets kontrolpanel');
foreach (['sodium', 'pdo_mysql', 'mbstring', 'fileinfo', 'zip', 'openssl'] as $ext) {
    $tjek("PHP-udvidelse: $ext", extension_loaded($ext));
}
$tjek('Argon2id til adgangskoder', defined('PASSWORD_ARGON2ID'), 'bcrypt bruges i stedet (acceptabelt)');
$cfg = Regnskab\Config::indlaes($rod);
try {
    $cfg->dataNoegle();
    $tjek('data_noegle i config.php', true);
} catch (Throwable $t) {
    $tjek('data_noegle i config.php', false, $t->getMessage());
}
$privat = (string) $cfg->get('privat_mappe');
$tjek('Privat mappe findes og er skrivbar', is_dir($privat) && is_writable($privat), $privat);
$webrod = realpath($rod . '/public') ?: '';
$tjek('Privat mappe ligger uden for webroden', $webrod !== '' && !str_starts_with(realpath($privat) ?: $privat, $webrod));
try {
    $db = new Regnskab\Db((string) $cfg->get('db_dsn'), $cfg->get('db_bruger'), $cfg->get('db_kode'));
    $tjek('Forbindelse til databasen (' . $db->driver . ')', true);
    if ($db->driver === 'mysql') {
        $v = (string) $db->vaerdi('SELECT VERSION()');
        $maria = stripos($v, 'mariadb') !== false;
        $tjek("Databaseversion $v", $maria ? version_compare($v, '10.6', '>=') : version_compare($v, '8.0.16', '>='), 'Kræver MySQL 8.0.16+ eller MariaDB 10.6+');
    }
} catch (Throwable $t) {
    $tjek('Forbindelse til databasen', false, $t->getMessage());
}
$tjek('Drift-tilstand (sikre cookies, skjulte fejl)', $cfg->erDrift(), "Sæt 'miljoe' => 'drift' i config.php");
exit($ok ? 0 : 1);
