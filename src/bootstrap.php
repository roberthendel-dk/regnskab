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

/** Beløb i øre → "1.234,56" (skabeloner) */
function kr(int|string|null $oere, bool $tomVedNul = false): string
{
    return e(Regnskab\Domaene\Beloeb::vis($oere, $tomVedNul));
}

/** ÅÅÅÅ-MM-DD → dd.mm.åååå (skabeloner) */
function dato(?string $iso): string
{
    return e(Regnskab\Domaene\Dato::vis($iso));
}

/** Skjult CSRF-felt (skabeloner) */
function csrf(array $bruger): string
{
    return '<input type="hidden" name="_csrf" value="' . e($bruger['csrf']) . '">';
}
