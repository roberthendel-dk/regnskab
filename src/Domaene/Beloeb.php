<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Fejl;

/** Beløb håndteres som heltal i øre. Ingen kommatal nogen steder (§ 6). */
final class Beloeb
{
    /** "1.234,56" / "1234,56" / "-1.234,56 kr." / "1234.56" → øre */
    public static function tilOere(string $tekst, bool $tilladNegativ = false): int
    {
        $t = str_replace(["\u{00A0}", ' ', 'kr.', 'kr', 'DKK', '−', '–'], ['', '', '', '', '', '-', '-'], trim($tekst));
        if ($t === '') {
            throw new Fejl('Angiv et beløb.');
        }
        $neg = str_starts_with($t, '-');
        $t = ltrim($t, '+-');
        if (str_contains($t, ',')) {
            $t = str_replace('.', '', $t);
            $t = str_replace(',', '.', $t);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $t)) {
            $t = str_replace('.', '', $t);
        }
        if (!preg_match('/^(\d{1,12})(?:\.(\d{1,2}))?$/', $t, $m)) {
            throw new Fejl("Ugyldigt beløb: \"$tekst\". Skriv fx 1.234,56");
        }
        $oere = (int) $m[1] * 100 + (int) str_pad($m[2] ?? '0', 2, '0');
        if ($neg) {
            if (!$tilladNegativ) {
                throw new Fejl('Beløbet skal være positivt.');
            }
            $oere = -$oere;
        }
        return $oere;
    }

    public static function vis(int|string|null $oere, bool $tomVedNul = false): string
    {
        if ($oere === null || $oere === '') {
            return '';
        }
        $oere = (int) $oere;
        if ($tomVedNul && $oere === 0) {
            return '';
        }
        $neg = $oere < 0;
        $a = abs($oere);
        $s = number_format(intdiv($a, 100), 0, ',', '.') . ',' . str_pad((string) ($a % 100), 2, '0', STR_PAD_LEFT);
        return ($neg ? '−' : '') . $s;
    }

    /** Til CSV/Excel: 1234,56 uden tusindtalsseparator */
    public static function csv(int $oere): string
    {
        $neg = $oere < 0;
        $a = abs($oere);
        return ($neg ? '-' : '') . intdiv($a, 100) . ',' . str_pad((string) ($a % 100), 2, '0', STR_PAD_LEFT);
    }
}
