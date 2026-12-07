<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Aendringslog;
use Regnskab\Db;
use Regnskab\Fejl;
use Regnskab\IkkeFundet;
use Regnskab\Ur;

/** Bankkonti, import af kontoudtog, matchforslag og bankafstemning (§ 8). */
final class Bank
{
    public const DATO_TOLERANCE = 7;

    public function __construct(private Db $db, private Aendringslog $log, private Bogfoering $bogf, private Bilagsarkiv $bilag)
    {
    }

    // ================================================================ bankkonti

    /** @return list<array<string,mixed>> */
    public function konti(): array
    {
        return $this->db->alle('SELECT bk.*, k.nummer, k.navn AS konto_navn FROM bankkonti bk JOIN konti k ON k.id = bk.konto_id WHERE bk.aktiv = 1 ORDER BY k.nummer');
    }

    /** @return array<string,mixed> */
    public function konto(string $id): array
    {
        return $this->db->en('SELECT bk.*, k.nummer, k.navn AS konto_navn FROM bankkonti bk JOIN konti k ON k.id = bk.konto_id WHERE bk.id = ?', [$id]) ?? throw new IkkeFundet();
    }

    /** Knyt en bankkonto til en aktivkonto i kontoplanen (fx 5000 Bank). */
    public function opretKonto(array $bruger, string $navn, string $kontoId, string $kontonr): string
    {
        $k = $this->db->en("SELECT * FROM konti WHERE id = ? AND type = 'aktiv' AND aktiv = 1", [$kontoId]) ?? throw new Fejl('Vælg en aktivkonto fra kontoplanen.');
        if ((int) $this->db->vaerdi('SELECT COUNT(*) FROM bankkonti WHERE konto_id = ?', [$kontoId]) > 0) {
            throw new Fejl("Konto {$k['nummer']} er allerede knyttet til en bankkonto.");
        }
        $navn = trim($navn) ?: (string) $k['navn'];
        // Vis kun de sidste fire cifre af kontonummeret (dataminimering)
        $cifre = preg_replace('/\D/', '', $kontonr) ?? '';
        $maskeret = $cifre === '' ? null : '•••• ' . substr($cifre, -4);
        $id = Db::uuid();
        $this->db->transaktion(function () use ($id, $navn, $k, $maskeret, $bruger) {
            $this->db->indsaet('bankkonti', ['id' => $id, 'konto_id' => $k['id'], 'navn' => $navn, 'kontonr_maskeret' => $maskeret, 'aktiv' => 1]);
            $this->db->koer('UPDATE konti SET er_betalingskonto = 1 WHERE id = ?', [$k['id']]);
            $this->log->skriv('regnskab', 'bankkonto.oprettet', 'bankkonto', $id, $bruger['id'], null, ['navn' => $navn, 'konto' => $k['nummer']]);
        });
        return $id;
    }

    // ================================================================ import

    /** @return array<string,mixed> gemt profil eller gæt ud fra filen */
    public function profil(array $bankkonto, array $raekker): array
    {
        $gemt = $bankkonto['importprofil'] ? json_decode((string) $bankkonto['importprofil'], true) : null;
        return is_array($gemt) ? $gemt + Kontoudtog::gaetProfil($raekker) : Kontoudtog::gaetProfil($raekker);
    }

    /**
     * Forhåndsvisning: fortolkede rækker med status ny / mulig_dublet / allerede_importeret / fejl.
     * @return list<array<string,mixed>>
     */
    public function forhaandsvis(array $bankkonto, array $raekker, array $profil): array
    {
        $fortolket = Kontoudtog::fortolk($raekker, $profil);
        $taeller = [];
        foreach ($fortolket as &$r) {
            if ($r['fejl'] !== null) {
                $r['status'] = 'fejl';
                continue;
            }
            $basis = $r['dato'] . '|' . $r['beloeb'] . '|' . mb_strtolower(trim($r['tekst']));
            $loebenr = $taeller[$basis] = ($taeller[$basis] ?? -1) + 1;
            $r['fingeraftryk'] = Kontoudtog::fingeraftryk((string) $r['dato'], (int) $r['beloeb'], $r['tekst'], $loebenr);
            $findes = (int) $this->db->vaerdi('SELECT COUNT(*) FROM bankbevaegelser WHERE bankkonto_id = ? AND fingeraftryk = ?', [$bankkonto['id'], $r['fingeraftryk']]) > 0;
            $r['status'] = $findes ? 'allerede_importeret' : ($loebenr > 0 ? 'mulig_dublet' : 'ny');
        }
        unset($r);
        return $fortolket;
    }

    /**
     * Importér de valgte rækker. Rækker, der allerede findes, springes altid over (ingen dobbelt import).
     * @param list<int> $valgteNr rækkenumre fra forhåndsvisningen
     * @return array{importeret:int,sprunget_over:int,import_id:string}
     */
    public function importer(array $bruger, array $bankkonto, string $filBilagId, array $raekker, array $profil, array $valgteNr): array
    {
        $vis = $this->forhaandsvis($bankkonto, $raekker, $profil);
        $valgte = array_flip(array_map('intval', $valgteNr));
        $id = Db::uuid();
        return $this->db->transaktion(function () use ($id, $vis, $valgte, $bankkonto, $filBilagId, $profil, $bruger) {
            $ind = array_values(array_filter($vis, static fn ($r) => isset($valgte[$r['nr']]) && in_array($r['status'], ['ny', 'mulig_dublet'], true)));
            $datoer = array_column($ind, 'dato');
            $fil = $this->bilag->hent($filBilagId);
            // Primo/ultimo ud fra saldokolonnen, hvis den findes
            $medSaldo = array_values(array_filter($vis, static fn ($r) => $r['fejl'] === null && $r['saldo'] !== null));
            usort($medSaldo, static fn ($a, $b) => [$a['dato'], $a['nr']] <=> [$b['dato'], $b['nr']]);
            $primo = $ultimo = null;
            if ($medSaldo) {
                $foerste = $medSaldo[0];
                $sidste = $medSaldo[count($medSaldo) - 1];
                // Banker sorterer forskelligt; vælg retning ud fra om saldo stemmer med beløb
                $primo = (int) $foerste['saldo'] - (int) $foerste['beloeb'];
                $ultimo = (int) $sidste['saldo'];
            }
            $this->db->indsaet('bankimporter', ['id' => $id, 'bankkonto_id' => $bankkonto['id'], 'kildefil_bilag_id' => $fil['id'], 'filnavn' => $fil['filnavn'],
                'periode_fra' => $datoer ? min($datoer) : null, 'periode_til' => $datoer ? max($datoer) : null,
                'primosaldo_oere' => $primo, 'ultimosaldo_oere' => $ultimo, 'antal_raekker' => count($ind),
                'antal_dubletter' => count(array_filter($vis, static fn ($r) => $r['status'] === 'allerede_importeret')),
                'importeret_tid' => Ur::iso(), 'importeret_af' => $bruger['id']]);
            foreach ($ind as $r) {
                $this->db->indsaet('bankbevaegelser', ['id' => Db::uuid(), 'bankimport_id' => $id, 'bankkonto_id' => $bankkonto['id'], 'dato' => $r['dato'],
                    'tekst' => $r['tekst'], 'reference' => $r['reference'], 'beloeb_oere' => $r['beloeb'], 'saldo_oere' => $r['saldo'],
                    'fingeraftryk' => $r['fingeraftryk'], 'status' => 'uafstemt']);
            }
            $this->db->koer('UPDATE bankkonti SET importprofil = ? WHERE id = ?', [json_encode($profil), $bankkonto['id']]);
            $this->log->skriv('regnskab', 'bank.importeret', 'bankimport', $id, $bruger['id'], null, ['antal' => count($ind), 'fil' => $fil['filnavn']]);
            return ['importeret' => count($ind), 'sprunget_over' => count($vis) - count($ind), 'import_id' => $id];
        });
    }

    // ================================================================ bevægelser og match

    /** @return list<array<string,mixed>> */
    public function bevaegelser(string $bankkontoId, string $fra, string $til, string $status = ''): array
    {
        $sql = 'SELECT b.*, (SELECT COUNT(*) FROM bankmatch m WHERE m.bankbevaegelse_id = b.id AND m.ophaevet_tid IS NULL) AS antal_match
                FROM bankbevaegelser b WHERE b.bankkonto_id = ? AND b.dato >= ? AND b.dato <= ?' . ($status !== '' ? ' AND b.status = ?' : '') . ' ORDER BY b.dato DESC, b.id DESC';
        $p = [$bankkontoId, $fra, $til];
        if ($status !== '') {
            $p[] = $status;
        }
        return $this->db->alle($sql, $p);
    }

    /** @return array<string,mixed> */
    public function bevaegelse(string $id): array
    {
        return $this->db->en('SELECT * FROM bankbevaegelser WHERE id = ?', [$id]) ?? throw new IkkeFundet();
    }

    /** Bogførte posteringer med linjer på bankens finanskonto, der endnu ikke er fuldt matchet. @return list<array<string,mixed>> */
    public function umatchedePosteringer(array $bankkonto, string $fra, string $til): array
    {
        return $this->db->alle("SELECT p.id, p.bilagsnummer, p.dato, p.beskrivelse, p.modpart,
                (SELECT SUM(l.debet_oere - l.kredit_oere) FROM posteringslinjer l WHERE l.postering_id = p.id AND l.konto_id = ?) AS netto,
                (SELECT COALESCE(SUM(m.beloeb_oere), 0) FROM bankmatch m WHERE m.postering_id = p.id AND m.ophaevet_tid IS NULL) AS matchet
            FROM posteringer p
            WHERE p.status = 'bogfoert' AND p.dato >= ? AND p.dato <= ? AND p.type NOT IN ('aabningsbalance','aarsafslutning')
              AND EXISTS (SELECT 1 FROM posteringslinjer l WHERE l.postering_id = p.id AND l.konto_id = ?)
            ORDER BY p.dato", [$bankkonto['konto_id'], $fra, $til, $bankkonto['konto_id']]);
    }

    /**
     * Matchforslag for uafstemte bevægelser: 1:1 på beløb (± dato, tekst, reference) og n:1, hvor 2–3 posteringer tilsammen svarer til bevægelsen.
     * @return array<string,list<array{posteringer:list<array<string,mixed>>,score:int,dage:int,type:string}>> bevægelse-id → forslag (bedste først)
     */
    public function forslag(array $bankkonto, string $fra, string $til): array
    {
        $tol = self::DATO_TOLERANCE;
        $fraUdvidet = date('Y-m-d', strtotime("$fra -$tol days"));
        $tilUdvidet = date('Y-m-d', strtotime("$til +$tol days"));
        $kandidater = array_values(array_filter($this->umatchedePosteringer($bankkonto, $fraUdvidet, $tilUdvidet),
            static fn ($p) => (int) $p['netto'] - (int) $p['matchet'] !== 0));
        foreach ($kandidater as &$k) {
            $k['rest'] = (int) $k['netto'] - (int) $k['matchet'];
        }
        unset($k);
        $ud = [];
        foreach ($this->bevaegelser((string) $bankkonto['id'], $fra, $til, 'uafstemt') as $b) {
            $belob = (int) $b['beloeb_oere'];
            $naer = array_values(array_filter($kandidater, static fn ($k) => abs(self::dage($k['dato'], $b['dato'])) <= $tol && ($k['rest'] > 0) === ($belob > 0)));
            $forslag = [];
            foreach ($naer as $k) {
                if ($k['rest'] === $belob) {
                    $forslag[] = ['posteringer' => [$k], 'dage' => abs(self::dage($k['dato'], $b['dato'])), 'type' => '1:1',
                        'score' => 100 - 5 * abs(self::dage($k['dato'], $b['dato'])) + self::tekstLighed($b['tekst'] . ' ' . $b['reference'], $k['beskrivelse'] . ' ' . $k['modpart'])];
                }
            }
            if (!$forslag && count($naer) <= 40) {
                // n:1 – to eller tre posteringer, der tilsammen giver bevægelsens beløb
                $n = count($naer);
                for ($i = 0; $i < $n && count($forslag) < 3; $i++) {
                    for ($j = $i + 1; $j < $n && count($forslag) < 3; $j++) {
                        if ($naer[$i]['rest'] + $naer[$j]['rest'] === $belob) {
                            $forslag[] = ['posteringer' => [$naer[$i], $naer[$j]], 'type' => 'n:1', 'dage' => 0, 'score' => 50];
                        }
                        for ($k = $j + 1; $k < $n && count($forslag) < 3; $k++) {
                            if ($naer[$i]['rest'] + $naer[$j]['rest'] + $naer[$k]['rest'] === $belob) {
                                $forslag[] = ['posteringer' => [$naer[$i], $naer[$j], $naer[$k]], 'type' => 'n:1', 'dage' => 0, 'score' => 40];
                            }
                        }
                    }
                }
            }
            usort($forslag, static fn ($a, $b) => $b['score'] <=> $a['score']);
            if ($forslag) {
                $ud[(string) $b['id']] = $forslag;
            }
        }
        return $ud;
    }

    /** Godkend et match: bevægelsen afstemmes mod en eller flere posteringer, der tilsammen giver beløbet. */
    public function godkendMatch(array $bruger, string $bevId, array $posteringIds, string $metode = 'forslag'): void
    {
        $b = $this->bevaegelse($bevId);
        $bankkonto = $this->db->en('SELECT * FROM bankkonti WHERE id = ?', [$b['bankkonto_id']]);
        if ($b['status'] !== 'uafstemt') {
            throw new Fejl('Bevægelsen er allerede afstemt.');
        }
        $posteringIds = array_values(array_unique(array_filter($posteringIds)));
        if (!$posteringIds) {
            throw new Fejl('Vælg mindst én postering.');
        }
        $this->db->transaktion(function () use ($bruger, $b, $bankkonto, $posteringIds, $metode) {
            $sum = 0;
            $rester = [];
            foreach ($posteringIds as $pid) {
                $p = $this->db->en("SELECT id, status FROM posteringer WHERE id = ?", [$pid]) ?? throw new Fejl('Posteringen findes ikke.');
                if ($p['status'] !== 'bogfoert') {
                    throw new Fejl('Kun bogførte posteringer kan afstemmes.');
                }
                $netto = (int) $this->db->vaerdi('SELECT COALESCE(SUM(debet_oere - kredit_oere), 0) FROM posteringslinjer WHERE postering_id = ? AND konto_id = ?', [$pid, $bankkonto['konto_id']]);
                $matchet = (int) $this->db->vaerdi('SELECT COALESCE(SUM(beloeb_oere), 0) FROM bankmatch WHERE postering_id = ? AND ophaevet_tid IS NULL', [$pid]);
                $rest = $netto - $matchet;
                if ($rest === 0) {
                    throw new Fejl('En af posteringerne er allerede afstemt.');
                }
                $rester[$pid] = $rest;
                $sum += $rest;
            }
            if ($sum !== (int) $b['beloeb_oere']) {
                throw new Fejl('Posteringerne giver ' . Beloeb::vis($sum) . ' kr., men bevægelsen er på ' . Beloeb::vis((int) $b['beloeb_oere']) . ' kr.');
            }
            foreach ($rester as $pid => $rest) {
                $this->db->indsaet('bankmatch', ['id' => Db::uuid(), 'bankbevaegelse_id' => $b['id'], 'postering_id' => $pid, 'beloeb_oere' => $rest,
                    'match_metode' => $metode, 'godkendt_tid' => Ur::iso(), 'godkendt_af' => $bruger['id']]);
            }
            $this->db->koer("UPDATE bankbevaegelser SET status = 'afstemt' WHERE id = ?", [$b['id']]);
            $this->log->skriv('regnskab', 'bank.match_godkendt', 'bankbevaegelse', $b['id'], $bruger['id'], null, ['posteringer' => array_keys($rester)]);
        });
    }

    /** Massegodkendelse: kun sikre 1:1-forslag (samme beløb, højst 3 dages forskel). @return int antal */
    public function godkendSikre(array $bruger, array $bankkonto, string $fra, string $til, array $bevIds): int
    {
        $forslag = $this->forslag($bankkonto, $fra, $til);
        $n = 0;
        foreach ($bevIds as $id) {
            $f = $forslag[$id][0] ?? null;
            if ($f && $f['type'] === '1:1' && $f['dage'] <= 3 && count($forslag[$id]) === 1) {
                $this->godkendMatch($bruger, (string) $id, [$f['posteringer'][0]['id']]);
                $n++;
            }
        }
        return $n;
    }

    public function ophaevMatch(array $bruger, string $bevId, string $begrundelse): void
    {
        $b = $this->bevaegelse($bevId);
        $this->db->transaktion(function () use ($bruger, $b, $begrundelse) {
            $this->db->koer('UPDATE bankmatch SET ophaevet_tid = ?, ophaevet_af = ? WHERE bankbevaegelse_id = ? AND ophaevet_tid IS NULL', [Ur::iso(), $bruger['id'], $b['id']]);
            $this->db->koer("UPDATE bankbevaegelser SET status = 'uafstemt' WHERE id = ?", [$b['id']]);
            $this->log->skriv('regnskab', 'bank.match_ophaevet', 'bankbevaegelse', $b['id'], $bruger['id'], null, null, $begrundelse ?: null);
        });
    }

    /**
     * Bogfør direkte fra en bankbevægelse (§ 8.2). Dato, beløb og tekst overføres automatisk.
     * En bevægelse kan kun danne én postering (databasen håndhæver det).
     */
    public function bogfoerFraBevaegelse(array $bruger, string $bevId, string $kontoId, string $beskrivelse, array $bilagIds = []): string
    {
        $b = $this->bevaegelse($bevId);
        if ($b['status'] !== 'uafstemt') {
            throw new Fejl('Bevægelsen er allerede afstemt eller bogført.');
        }
        $bankkonto = $this->db->en('SELECT * FROM bankkonti WHERE id = ?', [$b['bankkonto_id']]);
        $belob = (int) $b['beloeb_oere'];
        return $this->db->transaktion(function () use ($bruger, $b, $bankkonto, $belob, $kontoId, $beskrivelse, $bilagIds) {
            $pid = $this->bogf->simpel($bruger, ['dato' => $b['dato'], 'beskrivelse' => trim($beskrivelse) ?: $b['tekst'], 'beloeb' => abs($belob),
                'konto_id' => $kontoId, 'betalingskonto_id' => $bankkonto['konto_id'], 'modpart' => null, 'bilag_ids' => $bilagIds,
                'bemaerkning' => 'Bogført fra bankbevægelse: ' . $b['tekst']], $belob > 0 ? 'ind' : 'ud', true);
            $this->db->indsaet('bankmatch', ['id' => Db::uuid(), 'bankbevaegelse_id' => $b['id'], 'postering_id' => $pid, 'beloeb_oere' => $belob,
                'match_metode' => 'oprettet_fra_bank', 'godkendt_tid' => Ur::iso(), 'godkendt_af' => $bruger['id']]);
            $this->db->koer("UPDATE bankbevaegelser SET status = 'afstemt' WHERE id = ?", [$b['id']]);
            $this->log->skriv('regnskab', 'bank.bogfoert_fra_bevaegelse', 'bankbevaegelse', $b['id'], $bruger['id'], null, ['postering_id' => $pid]);
            return $pid;
        });
    }

    // ================================================================ afstemning

    /**
     * Afstemningsoversigt pr. dato (§ 8.3).
     * @return array<string,mixed>
     */
    public function oversigt(array $bankkonto, array $aar, string $prDato): array
    {
        $regnskab = $this->bogf->saldo((string) $bankkonto['konto_id'], (string) $aar['id'], $prDato);
        $senest = $this->db->en('SELECT dato, saldo_oere FROM bankbevaegelser WHERE bankkonto_id = ? AND dato <= ? AND saldo_oere IS NOT NULL ORDER BY dato DESC, id DESC LIMIT 1', [$bankkonto['id'], $prDato]);
        $imp = $this->db->en('SELECT * FROM bankimporter WHERE bankkonto_id = ? AND periode_til <= ? ORDER BY periode_til DESC LIMIT 1', [$bankkonto['id'], $prDato]);
        $primoImp = $this->db->en('SELECT primosaldo_oere, periode_fra FROM bankimporter WHERE bankkonto_id = ? AND periode_fra >= ? ORDER BY periode_fra LIMIT 1', [$bankkonto['id'], $aar['startdato']]);
        $bevAar = $this->bevaegelser((string) $bankkonto['id'], (string) $aar['startdato'], $prDato);
        $uafstemte = array_values(array_filter($bevAar, static fn ($b) => $b['status'] === 'uafstemt'));
        $umatchede = array_values(array_filter($this->umatchedePosteringer($bankkonto, (string) $aar['startdato'], $prDato), static fn ($p) => (int) $p['netto'] !== (int) $p['matchet']));
        $bankSaldo = $senest !== null ? (int) $senest['saldo_oere'] : ($imp['ultimosaldo_oere'] ?? null);
        $forklaret = $regnskab + array_sum(array_map(static fn ($b) => (int) $b['beloeb_oere'], $uafstemte))
            - array_sum(array_map(static fn ($p) => (int) $p['netto'] - (int) $p['matchet'], $umatchede));
        $seneste = $this->db->en('SELECT a.*, b.navn AS udfoert_af_navn FROM bankafstemninger a JOIN brugere b ON b.id = a.udfoert_af WHERE a.bankkonto_id = ? ORDER BY a.pr_dato DESC, a.udfoert_tid DESC LIMIT 1', [$bankkonto['id']]);
        return [
            'pr_dato' => $prDato,
            'regnskab_saldo' => $regnskab,
            'bank_saldo' => $bankSaldo,
            'bank_primo' => $primoImp['primosaldo_oere'] ?? null,
            'difference' => $bankSaldo === null ? null : $regnskab - (int) $bankSaldo,
            'uforklaret' => $bankSaldo === null ? null : (int) $bankSaldo - $forklaret,
            'afstemte' => count($bevAar) - count($uafstemte),
            'uafstemte' => $uafstemte,
            'umatchede_posteringer' => $umatchede,
            'seneste_afstemning' => $seneste,
        ];
    }

    public function registrerAfstemning(array $bruger, array $bankkonto, array $aar, string $prDato, string $forklaring): string
    {
        $o = $this->oversigt($bankkonto, $aar, $prDato);
        if ($o['bank_saldo'] === null) {
            throw new Fejl('Importér et kontoudtog med saldo, før afstemningen registreres.');
        }
        if ($o['uforklaret'] !== 0 && trim($forklaring) === '') {
            throw new Fejl('Der er en uforklaret difference på ' . Beloeb::vis((int) $o['uforklaret']) . ' kr. Skriv en forklaring.');
        }
        $id = Db::uuid();
        $this->db->transaktion(function () use ($id, $bruger, $bankkonto, $aar, $prDato, $o, $forklaring) {
            $this->db->indsaet('bankafstemninger', ['id' => $id, 'bankkonto_id' => $bankkonto['id'], 'regnskabsaar_id' => $aar['id'], 'pr_dato' => $prDato,
                'bank_saldo_oere' => $o['bank_saldo'], 'regnskab_saldo_oere' => $o['regnskab_saldo'], 'difference_oere' => $o['difference'],
                'forklaring' => trim($forklaring) ?: null, 'udfoert_tid' => Ur::iso(), 'udfoert_af' => $bruger['id']]);
            $this->log->skriv('regnskab', 'bank.afstemt', 'bankafstemning', $id, $bruger['id'], null,
                ['pr_dato' => $prDato, 'bank' => $o['bank_saldo'], 'regnskab' => $o['regnskab_saldo'], 'uforklaret' => $o['uforklaret']]);
        });
        return $id;
    }

    // ================================================================ hjælpere

    private static function dage(string $a, string $b): int
    {
        return (int) round((strtotime($a) - strtotime($b)) / 86400);
    }

    private static function tekstLighed(string $a, string $b): int
    {
        $ord = static fn ($s) => array_filter(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($s)) ?: [], static fn ($o) => mb_strlen($o) >= 3);
        return min(20, 5 * count(array_intersect($ord($a), $ord($b))));
    }
}
