<?php
declare(strict_types=1);

/**
 * Testsuite uden eksterne afhængigheder. Kør: php tests/koer.php
 * Mod MySQL: TEST_DB_DSN="mysql:host=127.0.0.1;dbname=test" TEST_DB_USER=root TEST_DB_PASS=... php tests/koer.php
 */

$rod = dirname(__DIR__);
require $rod . '/src/bootstrap.php';
require __DIR__ . '/Klient.php';

use Regnskab\App;
use Regnskab\Sikkerhed\Adgang;
use Regnskab\Sikkerhed\Totp;
use Regnskab\Test\Miljoe;
use Regnskab\Ur;

$tests = [];
function test(string $navn, callable $fn): void
{
    global $tests;
    $tests[$navn] = $fn;
}
function sand(bool $b, string $besked = ''): void
{
    if (!$b) {
        throw new AssertionError($besked ?: 'Forventede sand');
    }
}
function lig(mixed $forventet, mixed $faktisk, string $besked = ''): void
{
    if ($forventet !== $faktisk) {
        throw new AssertionError(($besked ? "$besked: " : '') . 'forventede ' . var_export($forventet, true) . ', fik ' . var_export($faktisk, true));
    }
}
function status(int $forventet, \Regnskab\Http\Response $r, string $besked = ''): void
{
    lig($forventet, $r->status, $besked ?: 'HTTP-status');
}
function videreTil(string $til, \Regnskab\Http\Response $r): void
{
    lig(303, $r->status, 'Viderestilling');
    sand(str_starts_with($r->headers['Location'] ?? '', $til), "Forventede viderestilling til $til, fik " . ($r->headers['Location'] ?? 'ingen'));
}

foreach (glob(__DIR__ . '/test_*.php') ?: [] as $fil) {
    require $fil;
}

$filter = $argv[1] ?? '';
$ok = 0;
$fejl = [];
foreach ($tests as $navn => $fn) {
    if ($filter !== '' && stripos($navn, $filter) === false) {
        continue;
    }
    try {
        $fn(new Miljoe());
        $ok++;
        echo "  ✓ $navn\n";
    } catch (Throwable $t) {
        $fejl[] = $navn;
        echo "  ✗ $navn\n      " . get_class($t) . ': ' . $t->getMessage() . "\n      " . basename($t->getFile()) . ':' . $t->getLine() . "\n";
    } finally {
        Ur::saet(null);
    }
}
echo "\n$ok bestået, " . count($fejl) . " fejlet\n";
exit($fejl ? 1 : 0);
