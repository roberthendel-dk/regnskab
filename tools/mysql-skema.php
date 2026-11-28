<?php
/**
 * Danner migrations/mysql/001_skema.sql ud fra migrations/sqlite/001_skema.sql.
 * Tabeller, indekser og grunddata oversættes automatisk. Triggere skrives i hånden
 * i migrations/mysql/002_triggere.sql, fordi syntaksen er for forskellig.
 *
 * Kør: php tools/mysql-skema.php
 */
declare(strict_types=1);

$rod = dirname(__DIR__);
$sqlite = file_get_contents("$rod/migrations/sqlite/001_skema.sql");

// Fjern kommentarlinjer og triggere
$sqlite = preg_replace('/--[^\n]*/', '', $sqlite);
$sqlite = preg_replace('/CREATE TRIGGER.*?END;/s', '', $sqlite);
$sqlite = preg_replace('/^PRAGMA.*$/m', '', $sqlite);

// Kolonner, der kan indeholde lang tekst (resten bliver VARCHAR(255), så de kan indekseres)
$lang = ['adresse', 'beskrivelse', 'interne_bemaerkninger', 'spoergsmaal', 'tekst', 'data_json', 'gammel_vaerdi',
    'ny_vaerdi', 'parametre', 'importprofil', 'omfang', 'bemaerkning', 'bemaerkninger', 'konklusion', 'begrundelse',
    'forklaring', 'tekst_krypteret', 'mfa_secret_enc', 'fejl', 'besked', 'kontrolmetode', 'pw_hash'];

$ud = ["-- AUTOMATISK DANNET af tools/mysql-skema.php ud fra migrations/sqlite/001_skema.sql. Ret ikke i hånden.",
    "SET NAMES utf8mb4;", ""];

foreach (array_filter(array_map('trim', explode(';', $sqlite))) as $stmt) {
    if (preg_match('/^CREATE TABLE (\w+) \((.*)\)$/s', $stmt, $m)) {
        [$_, $tabel, $krop] = $m;
        $linjer = splitKolonner($krop);
        $kolonner = [];
        $fk = [];
        foreach ($linjer as $l) {
            $l = trim($l);
            if (preg_match('/^(\w+)\s+(TEXT|INTEGER|BLOB)\b(.*)$/s', $l, $k) && !in_array(strtoupper($k[1]), ['CHECK', 'PRIMARY', 'UNIQUE', 'FOREIGN'], true)) {
                [$_, $navn, $type, $rest] = $k;
                if (preg_match('/REFERENCES\s+(\w+)\((\w+)\)/', $rest, $r)) {
                    $fk[] = "  FOREIGN KEY ($navn) REFERENCES {$r[1]}({$r[2]})";
                    $rest = preg_replace('/\s*REFERENCES\s+\w+\(\w+\)/', '', $rest);
                }
                $rest = str_replace('COLLATE NOCASE', '', $rest);
                if ($type === 'INTEGER' && preg_match('/PRIMARY KEY/', $rest) && !str_contains($rest, 'CHECK')) {
                    $mtype = 'BIGINT AUTO_INCREMENT';
                } elseif ($type === 'INTEGER') {
                    $mtype = 'BIGINT';
                } elseif ($type === 'BLOB') {
                    $mtype = 'MEDIUMBLOB';
                } elseif ($navn === 'id' || str_ends_with($navn, '_id') || str_ends_with($navn, '_af')) {
                    $mtype = 'VARCHAR(64)';
                } elseif (in_array($navn, $lang, true)) {
                    $mtype = 'TEXT';
                } else {
                    $mtype = 'VARCHAR(255)';
                }
                $kolonner[] = '  ' . rtrim("$navn $mtype" . preg_replace('/\s+/', ' ', $rest));
            } else {
                $kolonner[] = '  ' . preg_replace('/\s+/', ' ', $l);
            }
        }
        if ($tabel === 'bankmatch') {
            // MySQL har ikke delvise indekser: genereret kolonne sikrer "kun én oprettelse pr. bankbevægelse"
            $kolonner[] = "  aktiv_oprettelse VARCHAR(64) GENERATED ALWAYS AS (CASE WHEN match_metode = 'oprettet_fra_bank' AND ophaevet_tid IS NULL THEN bankbevaegelse_id END) STORED";
            $kolonner[] = "  UNIQUE KEY ux_bank_oprettet (aktiv_oprettelse)";
        }
        $ud[] = "CREATE TABLE $tabel (\n" . implode(",\n", array_merge($kolonner, $fk)) . "\n) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;\n";
    } elseif (preg_match('/^CREATE (UNIQUE )?INDEX (\w+) ON (\w+)\((.*?)\)(\s+WHERE.*)?$/s', $stmt, $m)) {
        if ($m[2] === 'ux_bank_oprettet') {
            continue; // håndteret ovenfor
        }
        $ud[] = "CREATE {$m[1]}INDEX {$m[2]} ON {$m[3]}({$m[4]});";
    } elseif (str_starts_with($stmt, 'INSERT')) {
        $ud[] = $stmt . ";\n";
    } elseif ($stmt !== '') {
        fwrite(STDERR, "Ukendt sætning sprunget over:\n$stmt\n");
        exit(1);
    }
}
file_put_contents("$rod/migrations/mysql/001_skema.sql", implode("\n", $ud) . "\n");
echo "Skrev migrations/mysql/001_skema.sql\n";

/** Del en tabelkrop ved kommaer på øverste niveau (ikke inde i parenteser eller strenge). */
function splitKolonner(string $krop): array
{
    $dele = [];
    $niv = 0;
    $str = false;
    $cur = '';
    for ($i = 0, $n = strlen($krop); $i < $n; $i++) {
        $c = $krop[$i];
        if ($c === "'") {
            $str = !$str;
        } elseif (!$str && $c === '(') {
            $niv++;
        } elseif (!$str && $c === ')') {
            $niv--;
        }
        if ($c === ',' && $niv === 0 && !$str) {
            $dele[] = $cur;
            $cur = '';
        } else {
            $cur .= $c;
        }
    }
    if (trim($cur) !== '') {
        $dele[] = $cur;
    }
    return $dele;
}
