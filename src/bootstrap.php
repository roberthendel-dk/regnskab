<?php
declare(strict_types=1);

/**
 * Fælles opstart for web, CLI og tests. Ingen eksterne afhængigheder.
 */

spl_autoload_register(static function (string $klasse): void {
    $prefix = 'Regnskab\\';
    if (str_starts_with($klasse, $prefix)) {
        $sti = __DIR__ . '/' . str_replace('\\', '/', substr($klasse, strlen($prefix))) . '.php';
        if (is_file($sti)) {
            require $sti;
        }
    }
});

mb_internal_encoding('UTF-8');
date_default_timezone_set('Europe/Copenhagen');

/** Escape af tekst til HTML. Bruges i alle skabeloner. */
function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
