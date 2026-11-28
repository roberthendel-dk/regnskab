<?php
declare(strict_types=1);

// Webroden indeholder kun denne fil og stilark. Kode, konfiguration og data ligger ét niveau over.
$rod = dirname(__DIR__);
require $rod . '/src/bootstrap.php';

use Regnskab\App;
use Regnskab\Config;
use Regnskab\Http\Request;

// Den indbyggede PHP-server (udvikling): lad statiske filer blive serveret direkte
if (PHP_SAPI === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

$cfg = Config::indlaes($rod);
ini_set('display_errors', $cfg->erDrift() ? '0' : '1');
(new App($cfg, $rod))->haandter(Request::fraGlobals())->send();
