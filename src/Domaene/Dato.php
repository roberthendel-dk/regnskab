<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Fejl;

/** Datoer gemmes som ÅÅÅÅ-MM-DD og vises som dd.mm.åååå (§ 2). */
final class Dato
{
    /** Accepterer dd.mm.åååå, dd-mm-åååå, dd/mm/åååå, dd.mm.åå, ÅÅÅÅ-MM-DD og Excel-serienumre. */
    public static function tilIso(string $tekst): string
    {
        $t = trim($tekst);
        if (preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})/', $t, $m)) {
            [$aa, $md, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[.\-\/](\d{1,2})[.\-\/](\d{2}|\d{4})$/', $t, $m)) {
            [$d, $md, $aa] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            if ($aa < 100) {
                $aa += 2000;
            }
        } elseif (preg_match('/^\d{5}(\.\d+)?$/', $t)) {
            // Excel-serienummer (dage siden 30.12.1899)
            $ts = ((int) $t - 25569) * 86400;
            return gmdate('Y-m-d', $ts);
        } else {
            throw new Fejl("Ugyldig dato: \"$tekst\". Skriv fx 24.01.2027");
        }
        if (!checkdate($md, $d, $aa)) {
            throw new Fejl("Ugyldig dato: \"$tekst\".");
        }
        return sprintf('%04d-%02d-%02d', $aa, $md, $d);
    }

    public static function vis(?string $iso): string
    {
        if ($iso === null || $iso === '') {
            return '';
        }
        $d = substr($iso, 0, 10);
        [$aa, $md, $dd] = explode('-', $d);
        return "$dd.$md.$aa";
    }

    public static function idag(): string
    {
        return (new \DateTimeImmutable('@' . \Regnskab\Ur::nu()))->setTimezone(new \DateTimeZone('Europe/Copenhagen'))->format('Y-m-d');
    }
}
