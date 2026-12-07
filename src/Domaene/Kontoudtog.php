<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Fejl;

/**
 * Læser kontoudtog fra danske banker (CSV eller Excel .xlsx) til rækker (§ 8).
 * Ingen bankintegration: brugeren eksporterer filen fra netbanken.
 */
final class Kontoudtog
{
    /** @return list<list<string>> rå rækker */
    public static function laes(string $sti, string $filnavn): array
    {
        $indhold = (string) file_get_contents($sti);
        if (str_starts_with($indhold, "PK\x03\x04")) {
            return self::xlsx($sti);
        }
        return self::csv($indhold);
    }

    /** @return list<list<string>> */
    public static function csv(string $indhold): array
    {
        $indhold = preg_replace('/^\xEF\xBB\xBF/', '', $indhold) ?? $indhold;
        if (!mb_check_encoding($indhold, 'UTF-8')) {
            $indhold = mb_convert_encoding($indhold, 'UTF-8', 'Windows-1252'); // ældre netbanker
        }
        $linjer = preg_split('/\r\n|\r|\n/', trim($indhold)) ?: [];
        $proeve = implode("\n", array_slice($linjer, 0, 10));
        $skilletegn = ';';
        $bedst = -1;
        foreach ([';', "\t", ',', '|'] as $s) {
            $n = substr_count($proeve, $s);
            if ($n > $bedst) {
                $bedst = $n;
                $skilletegn = $s;
            }
        }
        $raekker = [];
        foreach ($linjer as $l) {
            if (trim($l) === '') {
                continue;
            }
            $raekker[] = array_map(static fn ($c) => trim((string) $c), str_getcsv($l, $skilletegn, '"', ''));
        }
        return $raekker;
    }

    /** Minimal .xlsx-læser (første ark) uden eksterne biblioteker. @return list<list<string>> */
    public static function xlsx(string $sti): array
    {
        $zip = new \ZipArchive();
        if ($zip->open($sti) !== true) {
            throw new Fejl('Excel-filen kunne ikke åbnes.');
        }
        $delte = [];
        if (($ss = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $x = self::xml($ss);
            foreach ($x->si as $si) {
                $t = '';
                if (isset($si->t)) {
                    $t = (string) $si->t;
                } else {
                    foreach ($si->r as $r) {
                        $t .= (string) $r->t;
                    }
                }
                $delte[] = $t;
            }
        }
        $ark = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($ark === false) {
            throw new Fejl('Excel-filen indeholder ikke et regneark.');
        }
        $x = self::xml($ark);
        $raekker = [];
        foreach ($x->sheetData->row as $row) {
            $r = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $kol = self::kolonneIndeks(preg_replace('/\d+/', '', $ref) ?: 'A');
                $v = (string) $c->v;
                $type = (string) $c['t'];
                if ($type === 's') {
                    $v = $delte[(int) $v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $v = (string) $c->is->t;
                }
                $r[$kol] = trim($v);
            }
            if ($r) {
                $max = max(array_keys($r));
                $raekker[] = array_map(static fn ($i) => $r[$i] ?? '', range(0, $max));
            }
        }
        return $raekker;
    }

    private static function xml(string $s): \SimpleXMLElement
    {
        $x = simplexml_load_string($s, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if ($x === false) {
            throw new Fejl('Excel-filen er beskadiget.');
        }
        return $x;
    }

    private static function kolonneIndeks(string $bogstaver): int
    {
        $n = 0;
        foreach (str_split(strtoupper($bogstaver)) as $b) {
            $n = $n * 26 + (ord($b) - 64);
        }
        return $n - 1;
    }

    /**
     * Gæt kolonner ud fra overskrifterne (Dato/Bogført, Tekst, Beløb, Saldo, Ind/Ud).
     * @param list<list<string>> $raekker
     * @return array<string,mixed> profil
     */
    public static function gaetProfil(array $raekker): array
    {
        $p = ['overskrift' => 1, 'dato' => 0, 'tekst' => 1, 'beloeb' => 2, 'ind' => '', 'ud' => '', 'saldo' => '', 'reference' => ''];
        $hoved = array_map(static fn ($h) => mb_strtolower($h), $raekker[0] ?? []);
        $fundet = false;
        foreach ($hoved as $i => $h) {
            $match = static fn (array $ord) => (bool) array_filter($ord, static fn ($o) => str_contains($h, $o));
            if ($match(['bogført', 'bogfoert', 'dato', 'date', 'rentedato'])) {
                if (!$fundet || str_contains($h, 'bogf')) {
                    $p['dato'] = $i;
                }
                $fundet = true;
            } elseif ($match(['tekst', 'text', 'beskrivelse', 'posteringstekst', 'modtager'])) {
                $p['tekst'] = $i;
            } elseif ($match(['indbetal', 'indsat', 'kredit'])) {
                $p['ind'] = $i;
            } elseif ($match(['udbetal', 'hævet', 'debet'])) {
                $p['ud'] = $i;
            } elseif ($match(['saldo', 'balance'])) {
                $p['saldo'] = $i;
            } elseif ($match(['beløb', 'beloeb', 'amount'])) {
                $p['beloeb'] = $i;
            } elseif ($match(['reference', 'ref.', 'afstemning'])) {
                $p['reference'] = $i;
            }
        }
        if ($p['ind'] !== '' && $p['ud'] !== '') {
            $p['beloeb'] = '';
        }
        if (!$fundet) {
            // Ingen genkendelig overskrift: er første række data?
            try {
                Dato::tilIso($raekker[0][0] ?? '');
                $p['overskrift'] = 0;
            } catch (Fejl) {
            }
        }
        return $p;
    }

    /**
     * Fortolk rækker efter profilen.
     * @param list<list<string>> $raekker
     * @param array<string,mixed> $p
     * @return list<array{nr:int,dato:?string,tekst:string,beloeb:?int,saldo:?int,reference:?string,fejl:?string}>
     */
    public static function fortolk(array $raekker, array $p): array
    {
        $ud = [];
        foreach (array_slice($raekker, (int) $p['overskrift']) as $i => $r) {
            $nr = $i + 1 + (int) $p['overskrift'];
            $felt = static fn ($k) => ($p[$k] === '' || $p[$k] === null) ? '' : (string) ($r[(int) $p[$k]] ?? '');
            $rad = ['nr' => $nr, 'dato' => null, 'tekst' => mb_substr($felt('tekst'), 0, 250), 'beloeb' => null, 'saldo' => null,
                'reference' => $felt('reference') ?: null, 'fejl' => null];
            try {
                $rad['dato'] = Dato::tilIso($felt('dato'));
                if ($p['beloeb'] !== '' && $p['beloeb'] !== null) {
                    $rad['beloeb'] = Beloeb::tilOere($felt('beloeb'), true);
                } else {
                    $ind = $felt('ind') !== '' ? abs(Beloeb::tilOere($felt('ind'), true)) : 0;
                    $udb = $felt('ud') !== '' ? abs(Beloeb::tilOere($felt('ud'), true)) : 0;
                    $rad['beloeb'] = $ind - $udb;
                }
                if ($rad['beloeb'] === 0) {
                    throw new Fejl('Beløbet er 0.');
                }
                $rad['saldo'] = $felt('saldo') !== '' ? Beloeb::tilOere($felt('saldo'), true) : null;
            } catch (Fejl $f) {
                $rad['fejl'] = $f->getMessage();
            }
            $ud[] = $rad;
        }
        return $ud;
    }

    /** Fingeraftryk til dubletkontrol: dato + beløb + normaliseret tekst + løbenummer blandt ens rækker. */
    public static function fingeraftryk(string $dato, int $beloeb, string $tekst, int $loebenr): string
    {
        $t = preg_replace('/\s+/', ' ', mb_strtolower(trim($tekst))) ?? '';
        return hash('sha256', "$dato|$beloeb|$t|$loebenr");
    }
}
