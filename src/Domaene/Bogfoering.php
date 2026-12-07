<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Aendringslog;
use Regnskab\Db;
use Regnskab\Fejl;
use Regnskab\IkkeFundet;
use Regnskab\Ur;

/**
 * Dobbelt bogføring (§ 6). Brugeren angiver "hvad" og "hvordan betalt"; systemet danner debet/kredit.
 * Bogførte posteringer kan aldrig ændres eller slettes – fejl rettes med rettelsesposteringer.
 */
final class Bogfoering
{
    public const TYPER = [
        'indtaegt' => 'Indtægt', 'udgift' => 'Udgift', 'overfoersel' => 'Overførsel', 'tilbagebetaling' => 'Tilbagebetaling',
        'aabningsbalance' => 'Åbningsbalance', 'manuel' => 'Manuel postering', 'rettelse' => 'Rettelse', 'aarsafslutning' => 'Årsafslutning',
    ];

    public function __construct(private Db $db, private Aendringslog $log, private Regnskabsaar $aar)
    {
    }

    // ================================================================ oprettelse

    /**
     * Almindelig indtægt, udgift eller tilbagebetaling med automatisk modpostering.
     * retning 'ind' = penge kommer ind på betalingskontoen, 'ud' = penge går ud.
     * @param array<string,mixed> $d dato, beskrivelse, beloeb (øre), konto_id, betalingskonto_id, modpart, bemaerkning, type, bilag_ids
     */
    public function simpel(array $bruger, array $d, string $retning, bool $bogfoer): string
    {
        $beloeb = (int) $d['beloeb'];
        if ($beloeb <= 0) {
            throw new Fejl('Beløbet skal være større end 0.');
        }
        $konto = $this->aktivKonto((string) $d['konto_id']);
        $betaling = $this->aktivKonto((string) $d['betalingskonto_id']);
        if ((int) $betaling['er_betalingskonto'] !== 1) {
            throw new Fejl('Vælg en betalingskonto (bank eller kontanter).');
        }
        if ($konto['id'] === $betaling['id']) {
            throw new Fejl('Regnskabskonto og betalingskonto skal være forskellige.');
        }
        $linjer = $retning === 'ind'
            ? [['konto_id' => $betaling['id'], 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $konto['id'], 'debet' => 0, 'kredit' => $beloeb]]
            : [['konto_id' => $konto['id'], 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $betaling['id'], 'debet' => 0, 'kredit' => $beloeb]];
        $type = (string) ($d['type'] ?? ($retning === 'ind' ? 'indtaegt' : 'udgift'));
        return $this->opret($bruger, $type, $d, $linjer, $bogfoer);
    }

    /** Overførsel mellem egne konti (fx bank → kontanter). */
    public function overfoersel(array $bruger, array $d, bool $bogfoer): string
    {
        $fra = $this->aktivKonto((string) $d['fra_id']);
        $til = $this->aktivKonto((string) $d['til_id']);
        if ($fra['id'] === $til['id']) {
            throw new Fejl('Vælg to forskellige konti.');
        }
        $b = (int) $d['beloeb'];
        if ($b <= 0) {
            throw new Fejl('Beløbet skal være større end 0.');
        }
        return $this->opret($bruger, 'overfoersel', $d, [['konto_id' => $til['id'], 'debet' => $b, 'kredit' => 0], ['konto_id' => $fra['id'], 'debet' => 0, 'kredit' => $b]], $bogfoer);
    }

    /**
     * Generel postering med vilkårligt mange linjer (sammensat postering, åbningsbalance, manuel).
     * @param list<array{konto_id:string,debet:int,kredit:int,tekst?:string}> $linjer
     */
    public function opret(array $bruger, string $type, array $d, array $linjer, bool $bogfoer, ?string $retterId = null): string
    {
        if (!isset(self::TYPER[$type])) {
            throw new Fejl('Ukendt posteringstype.');
        }
        $dato = Dato::tilIso((string) $d['dato']);
        $beskrivelse = trim((string) ($d['beskrivelse'] ?? ''));
        if ($beskrivelse === '' || mb_strlen($beskrivelse) > 200) {
            throw new Fejl('Skriv en kort beskrivelse (højst 200 tegn).');
        }
        $aar = $this->aar->forDato($dato) ?? throw new Fejl('Datoen ligger ikke i et oprettet regnskabsår.');
        if ((int) $aar['laast'] === 1) {
            throw new Fejl("Regnskabsåret {$aar['navn']} er låst.");
        }
        $linjer = $this->validerLinjer($linjer);
        $id = Db::uuid();
        $this->db->transaktion(function () use ($id, $type, $d, $dato, $beskrivelse, $aar, $linjer, $bruger, $bogfoer, $retterId) {
            $this->db->indsaet('posteringer', [
                'id' => $id, 'regnskabsaar_id' => $aar['id'], 'dato' => $dato, 'beskrivelse' => $beskrivelse,
                'modpart' => trim((string) ($d['modpart'] ?? '')) ?: null, 'type' => $type, 'status' => 'kladde',
                'retter_postering_id' => $retterId, 'interne_bemaerkninger' => trim((string) ($d['bemaerkning'] ?? '')) ?: null,
                'oprettet_tid' => Ur::iso(), 'oprettet_af' => $bruger['id'],
            ]);
            $this->indsaetLinjer($id, $linjer);
            foreach ((array) ($d['bilag_ids'] ?? []) as $bilagId) {
                $this->tilknytBilagIntern($bruger, $id, (string) $bilagId);
            }
            $this->log->skriv('regnskab', 'postering.oprettet', 'postering', $id, $bruger['id'], null, ['type' => $type, 'dato' => $dato, 'linjer' => $linjer]);
            if ($bogfoer) {
                $this->bogfoer($bruger, $id);
            }
        });
        return $id;
    }

    // ================================================================ kladder

    /** Kladden erstattes med nye værdier (kun kladder). */
    public function retKladde(array $bruger, string $id, string $type, array $d, array $linjer): void
    {
        $p = $this->hent($id);
        if ($p['status'] !== 'kladde') {
            throw new Fejl('Bogførte posteringer kan ikke ændres. Brug en rettelsespostering.');
        }
        $dato = Dato::tilIso((string) $d['dato']);
        $aar = $this->aar->forDato($dato) ?? throw new Fejl('Datoen ligger ikke i et oprettet regnskabsår.');
        if ((int) $aar['laast'] === 1) {
            throw new Fejl("Regnskabsåret {$aar['navn']} er låst.");
        }
        $linjer = $this->validerLinjer($linjer);
        $beskrivelse = trim((string) ($d['beskrivelse'] ?? ''));
        if ($beskrivelse === '') {
            throw new Fejl('Skriv en kort beskrivelse.');
        }
        $this->db->transaktion(function () use ($p, $type, $d, $dato, $aar, $linjer, $beskrivelse, $bruger) {
            $this->db->koer('DELETE FROM posteringslinjer WHERE postering_id = ?', [$p['id']]);
            $this->db->koer('UPDATE posteringer SET regnskabsaar_id = ?, dato = ?, beskrivelse = ?, modpart = ?, type = ?, interne_bemaerkninger = ? WHERE id = ?',
                [$aar['id'], $dato, $beskrivelse, trim((string) ($d['modpart'] ?? '')) ?: null, $type, trim((string) ($d['bemaerkning'] ?? '')) ?: null, $p['id']]);
            $this->indsaetLinjer($p['id'], $linjer);
            $this->log->skriv('regnskab', 'kladde.aendret', 'postering', $p['id'], $bruger['id'], null, ['linjer' => $linjer]);
        });
    }

    public function sletKladde(array $bruger, string $id): void
    {
        $p = $this->hent($id);
        if ($p['status'] !== 'kladde') {
            throw new Fejl('Bogførte posteringer kan ikke slettes.');
        }
        $this->db->transaktion(function () use ($p, $bruger) {
            $bilag = array_column($this->db->alle('SELECT bilag_id FROM bilagsrelationer WHERE postering_id = ?', [$p['id']]), 'bilag_id');
            $this->db->koer('DELETE FROM bilagsrelationer WHERE postering_id = ?', [$p['id']]);
            $this->db->koer('DELETE FROM bankmatch WHERE postering_id = ?', [$p['id']]);
            $this->db->koer('DELETE FROM posteringslinjer WHERE postering_id = ?', [$p['id']]);
            $this->db->koer('DELETE FROM posteringer WHERE id = ?', [$p['id']]);
            foreach ($bilag as $b) {
                $this->opdaterBilagsstatus((string) $b);
            }
            $this->log->skriv('regnskab', 'kladde.slettet', 'postering', $p['id'], $bruger['id'], ['beskrivelse' => $p['beskrivelse']]);
        });
    }

    /** Bogfør endeligt: fortløbende bilagsnummer pr. regnskabsår; databasen kontrollerer balancen. */
    public function bogfoer(array $bruger, string $id): int
    {
        return $this->db->transaktion(function () use ($bruger, $id) {
            $p = $this->hent($id);
            if ($p['status'] !== 'kladde') {
                throw new Fejl('Posteringen er allerede bogført.');
            }
            $aar = $this->aar->hent((string) $p['regnskabsaar_id']);
            if ((int) $aar['laast'] === 1) {
                throw new Fejl("Regnskabsåret {$aar['navn']} er låst.");
            }
            $nr = (int) $this->db->vaerdi('SELECT COALESCE(MAX(bilagsnummer), 0) + 1 FROM posteringer WHERE regnskabsaar_id = ?', [$p['regnskabsaar_id']]);
            $hash = $this->indholdsHash($id);
            try {
                $this->db->koer("UPDATE posteringer SET status = 'bogfoert', bilagsnummer = ?, bogfoert_tid = ?, bogfoert_af = ?, indholds_hash = ? WHERE id = ? AND status = 'kladde'",
                    [$nr, Ur::iso(), $bruger['id'], $hash, $id]);
            } catch (\PDOException $e) {
                throw new Fejl(self::databasefejl($e));
            }
            foreach ($this->db->alle('SELECT bilag_id FROM bilagsrelationer WHERE postering_id = ? AND fjernet_tid IS NULL', [$id]) as $r) {
                $this->opdaterBilagsstatus((string) $r['bilag_id']);
            }
            $this->log->skriv('regnskab', 'postering.bogfoert', 'postering', $id, $bruger['id'], null, ['bilagsnummer' => $nr, 'hash' => $hash]);
            return $nr;
        });
    }

    /** Massebogføring: hver kladde valideres for sig; fejl stopper ikke de øvrige. @return array{ok:int,fejl:list<string>} */
    public function bogfoerFlere(array $bruger, array $ids): array
    {
        $ok = 0;
        $fejl = [];
        foreach ($ids as $id) {
            try {
                $this->bogfoer($bruger, (string) $id);
                $ok++;
            } catch (Fejl $f) {
                $p = $this->db->en('SELECT beskrivelse FROM posteringer WHERE id = ?', [$id]);
                $fejl[] = ($p['beskrivelse'] ?? 'Ukendt') . ': ' . $f->getMessage();
            }
        }
        return ['ok' => $ok, 'fejl' => $fejl];
    }

    // ================================================================ rettelser

    /** Fuld tilbageførsel af en bogført postering (alle linjer modposteres). */
    public function tilbagefoer(array $bruger, string $id, string $dato, string $begrundelse): string
    {
        $p = $this->hent($id);
        $this->kraevBogfoert($p);
        if (trim($begrundelse) === '') {
            throw new Fejl('Angiv en begrundelse for rettelsen.');
        }
        $linjer = array_map(fn ($l) => ['konto_id' => $l['konto_id'], 'debet' => (int) $l['kredit_oere'], 'kredit' => (int) $l['debet_oere'], 'tekst' => 'Tilbageførsel'], $this->linjer($id));
        return $this->opret($bruger, 'rettelse', ['dato' => $dato, 'beskrivelse' => "Tilbageførsel af bilag {$p['bilagsnummer']}: " . mb_substr(trim($begrundelse), 0, 150),
            'bemaerkning' => $begrundelse], $linjer, true, $id);
    }

    /**
     * Korrektion i én rettelsespostering: den oprindelige modposteres, og de korrekte linjer bogføres.
     * Fx forkert konto (4900 → 4400) eller forkert beløb.
     * @param list<array{konto_id:string,debet:int,kredit:int}> $nyeLinjer
     */
    public function korriger(array $bruger, string $id, string $dato, array $nyeLinjer, string $begrundelse): string
    {
        $p = $this->hent($id);
        $this->kraevBogfoert($p);
        if (trim($begrundelse) === '') {
            throw new Fejl('Angiv en begrundelse for rettelsen.');
        }
        $modpost = array_map(fn ($l) => ['konto_id' => $l['konto_id'], 'debet' => (int) $l['kredit_oere'], 'kredit' => (int) $l['debet_oere'], 'tekst' => 'Modpostering af bilag ' . $p['bilagsnummer']], $this->linjer($id));
        $nye = array_map(fn ($l) => $l + ['tekst' => 'Korrekt postering'], $nyeLinjer);
        // Linjer på samme konto, der går lige op, samles, så rettelsen kun viser forskellen
        $samlet = [];
        foreach (array_merge($modpost, $nye) as $l) {
            $samlet[$l['konto_id']] = ($samlet[$l['konto_id']] ?? 0) + (int) $l['debet'] - (int) $l['kredit'];
        }
        $linjer = [];
        foreach ($samlet as $konto => $netto) {
            if ($netto !== 0) {
                $linjer[] = ['konto_id' => $konto, 'debet' => max($netto, 0), 'kredit' => max(-$netto, 0), 'tekst' => 'Rettelse af bilag ' . $p['bilagsnummer']];
            }
        }
        if (!$linjer) {
            throw new Fejl('Rettelsen ændrer ikke noget.');
        }
        return $this->opret($bruger, 'rettelse', ['dato' => $dato, 'beskrivelse' => "Rettelse af bilag {$p['bilagsnummer']}: " . mb_substr(trim($begrundelse), 0, 150),
            'bemaerkning' => $begrundelse], $linjer, true, $id);
    }

    // ================================================================ bilag på posteringer

    public function tilknytBilag(array $bruger, string $posteringId, string $bilagId): void
    {
        $this->db->transaktion(function () use ($bruger, $posteringId, $bilagId) {
            $this->tilknytBilagIntern($bruger, $posteringId, $bilagId);
            $this->log->skriv('regnskab', 'bilag.tilknyttet', 'postering', $posteringId, $bruger['id'], null, ['bilag_id' => $bilagId]);
        });
    }

    private function tilknytBilagIntern(array $bruger, string $posteringId, string $bilagId): void
    {
        $this->hent($posteringId);
        $b = $this->db->en("SELECT * FROM bilag WHERE id = ? AND dokumenttype <> 'kontoudtog' AND original_bilag_id IS NULL", [$bilagId]) ?? throw new Fejl('Bilaget findes ikke.');
        if ((int) $this->db->vaerdi('SELECT COUNT(*) FROM bilagsrelationer WHERE postering_id = ? AND bilag_id = ? AND fjernet_tid IS NULL', [$posteringId, $bilagId]) > 0) {
            return;
        }
        $this->db->indsaet('bilagsrelationer', ['id' => Db::uuid(), 'postering_id' => $posteringId, 'bilag_id' => $b['id'],
            'tilknyttet_tid' => Ur::iso(), 'tilknyttet_af' => $bruger['id']]);
        $this->opdaterBilagsstatus((string) $b['id']);
    }

    /** Fjern bilag: på kladder slettes relationen; på bogførte bevares den med begrundelse i historikken (§ 7.1). */
    public function fjernBilag(array $bruger, string $posteringId, string $bilagId, string $begrundelse): void
    {
        $p = $this->hent($posteringId);
        $this->db->transaktion(function () use ($p, $bilagId, $begrundelse, $bruger) {
            if ($p['status'] === 'kladde') {
                $this->db->koer('DELETE FROM bilagsrelationer WHERE postering_id = ? AND bilag_id = ?', [$p['id'], $bilagId]);
            } else {
                if (trim($begrundelse) === '') {
                    throw new Fejl('Bilag på bogførte posteringer kan kun fjernes med en begrundelse.');
                }
                $this->db->koer('UPDATE bilagsrelationer SET fjernet_tid = ?, fjernet_af = ?, fjernet_begrundelse = ? WHERE postering_id = ? AND bilag_id = ? AND fjernet_tid IS NULL',
                    [Ur::iso(), $bruger['id'], trim($begrundelse), $p['id'], $bilagId]);
            }
            $this->opdaterBilagsstatus($bilagId);
            $this->log->skriv('regnskab', 'bilag.fjernet', 'postering', $p['id'], $bruger['id'], ['bilag_id' => $bilagId], null, $begrundelse ?: null);
        });
    }

    public function opdaterBilagsstatus(string $bilagId): void
    {
        $bogfoert = (int) $this->db->vaerdi("SELECT COUNT(*) FROM bilagsrelationer r JOIN posteringer p ON p.id = r.postering_id
            WHERE r.bilag_id = ? AND r.fjernet_tid IS NULL AND p.status = 'bogfoert'", [$bilagId]);
        $kladde = (int) $this->db->vaerdi("SELECT COUNT(*) FROM bilagsrelationer r JOIN posteringer p ON p.id = r.postering_id
            WHERE r.bilag_id = ? AND r.fjernet_tid IS NULL AND p.status = 'kladde'", [$bilagId]);
        $status = $bogfoert > 0 ? 'bogfoert' : ($kladde > 0 ? 'tilknyttet_kladde' : 'afventer');
        $this->db->koer('UPDATE bilag SET status = ? WHERE id = ?', [$status, $bilagId]);
    }

    // ================================================================ opslag

    /** @return array<string,mixed> */
    public function hent(string $id): array
    {
        return $this->db->en('SELECT p.*, b.navn AS oprettet_af_navn, bb.navn AS bogfoert_af_navn, a.navn AS aar_navn
            FROM posteringer p JOIN brugere b ON b.id = p.oprettet_af LEFT JOIN brugere bb ON bb.id = p.bogfoert_af
            JOIN regnskabsaar a ON a.id = p.regnskabsaar_id WHERE p.id = ?', [$id]) ?? throw new IkkeFundet();
    }

    /** @return list<array<string,mixed>> */
    public function linjer(string $id): array
    {
        return $this->db->alle('SELECT l.*, k.nummer, k.navn AS konto_navn, k.type AS konto_type FROM posteringslinjer l
            JOIN konti k ON k.id = l.konto_id WHERE l.postering_id = ? ORDER BY l.debet_oere DESC, k.nummer', [$id]);
    }

    /**
     * Posteringsoversigt med filtre (§ 6.1).
     * @param array<string,string> $f aar_id, soeg, fra, til, konto_id, min, max, bilag (med|uden), afstemning (afstemt|uafstemt|ikke_bank), status (kladde|bogfoert), sorter
     * @return list<array<string,mixed>>
     */
    public function liste(array $f): array
    {
        $hvor = ['p.regnskabsaar_id = ?'];
        $p = [$f['aar_id']];
        if (($f['status'] ?? '') !== '') {
            $hvor[] = 'p.status = ?';
            $p[] = $f['status'];
        }
        if (($f['fra'] ?? '') !== '') {
            $hvor[] = 'p.dato >= ?';
            $p[] = Dato::tilIso($f['fra']);
        }
        if (($f['til'] ?? '') !== '') {
            $hvor[] = 'p.dato <= ?';
            $p[] = Dato::tilIso($f['til']);
        }
        if (($f['konto_id'] ?? '') !== '') {
            $hvor[] = 'EXISTS (SELECT 1 FROM posteringslinjer lx WHERE lx.postering_id = p.id AND lx.konto_id = ?)';
            $p[] = $f['konto_id'];
        }
        if (($f['soeg'] ?? '') !== '') {
            $s = '%' . mb_strtolower(trim($f['soeg'])) . '%';
            $hvor[] = '(LOWER(p.beskrivelse) LIKE ? OR LOWER(COALESCE(p.modpart, \'\')) LIKE ? OR CAST(p.bilagsnummer AS CHAR) = ?)';
            array_push($p, $s, $s, trim($f['soeg']));
        }
        $sql = "SELECT p.id, p.bilagsnummer, p.dato, p.beskrivelse, p.modpart, p.type, p.status, p.retter_postering_id,
                (SELECT SUM(l.debet_oere) FROM posteringslinjer l WHERE l.postering_id = p.id) AS beloeb,
                (SELECT COALESCE(SUM(l.kredit_oere - l.debet_oere), 0) FROM posteringslinjer l JOIN konti k ON k.id = l.konto_id WHERE l.postering_id = p.id AND k.type = 'indtaegt') AS indtaegt,
                (SELECT COALESCE(SUM(l.debet_oere - l.kredit_oere), 0) FROM posteringslinjer l JOIN konti k ON k.id = l.konto_id WHERE l.postering_id = p.id AND k.type = 'udgift') AS udgift,
                (SELECT COUNT(*) FROM bilagsrelationer r WHERE r.postering_id = p.id AND r.fjernet_tid IS NULL) AS antal_bilag,
                (SELECT COALESCE(SUM(l.debet_oere - l.kredit_oere), 0) FROM posteringslinjer l JOIN bankkonti bk ON bk.konto_id = l.konto_id WHERE l.postering_id = p.id) AS bank_netto,
                (SELECT COUNT(*) FROM posteringslinjer l JOIN bankkonti bk ON bk.konto_id = l.konto_id WHERE l.postering_id = p.id) AS bank_linjer,
                (SELECT COALESCE(SUM(m.beloeb_oere), 0) FROM bankmatch m WHERE m.postering_id = p.id AND m.ophaevet_tid IS NULL) AS matchet
            FROM posteringer p WHERE " . implode(' AND ', $hvor);
        $raekker = $this->db->alle($sql, $p);
        foreach ($raekker as &$r) {
            $r['hovedkonto'] = $this->hovedkonto((string) $r['id']);
            $r['afstemning'] = ((int) $r['bank_linjer'] === 0 || in_array($r['type'], ['aabningsbalance', 'aarsafslutning'], true)) ? 'ikke_bank' : ((int) $r['matchet'] === (int) $r['bank_netto'] && (int) $r['bank_netto'] !== 0 ? 'afstemt' : 'uafstemt');
            if ((int) $r['bank_linjer'] > 0 && (int) $r['bank_netto'] === 0) {
                $r['afstemning'] = 'afstemt'; // fx overførsel mellem to bankkonti, der går lige op
            }
        }
        unset($r);
        // Filtre, der afhænger af beregnede felter
        $raekker = array_values(array_filter($raekker, function ($r) use ($f) {
            if (($f['bilag'] ?? '') === 'uden' && (int) $r['antal_bilag'] > 0) {
                return false;
            }
            if (($f['bilag'] ?? '') === 'med' && (int) $r['antal_bilag'] === 0) {
                return false;
            }
            if (($f['afstemning'] ?? '') !== '' && $r['afstemning'] !== $f['afstemning']) {
                return false;
            }
            if (($f['min'] ?? '') !== '' && (int) $r['beloeb'] < Beloeb::tilOere($f['min'])) {
                return false;
            }
            if (($f['max'] ?? '') !== '' && (int) $r['beloeb'] > Beloeb::tilOere($f['max'])) {
                return false;
            }
            return true;
        }));
        $sorter = $f['sorter'] ?? 'nr_ned';
        usort($raekker, function ($a, $b) use ($sorter) {
            return match ($sorter) {
                'nr_op' => [$a['status'] === 'kladde', (int) $a['bilagsnummer'], $a['dato']] <=> [$b['status'] === 'kladde', (int) $b['bilagsnummer'], $b['dato']],
                'dato_op' => [$a['dato'], (int) $a['bilagsnummer']] <=> [$b['dato'], (int) $b['bilagsnummer']],
                'dato_ned' => [$b['dato'], (int) $b['bilagsnummer']] <=> [$a['dato'], (int) $a['bilagsnummer']],
                'beloeb_ned' => (int) $b['beloeb'] <=> (int) $a['beloeb'],
                default => [$b['status'] === 'kladde', (int) $b['bilagsnummer'], $b['dato']] <=> [$a['status'] === 'kladde', (int) $a['bilagsnummer'], $a['dato']],
            };
        });
        return $raekker;
    }

    /** Den konto, posteringen "handler om" (største linje, der ikke er en betalingskonto). @return array{nummer:int,navn:string}|null */
    private function hovedkonto(string $id): ?array
    {
        $r = $this->db->en('SELECT k.nummer, k.navn FROM posteringslinjer l JOIN konti k ON k.id = l.konto_id
            WHERE l.postering_id = ? ORDER BY k.er_betalingskonto, (l.debet_oere + l.kredit_oere) DESC, k.nummer LIMIT 1', [$id]);
        return $r ? ['nummer' => (int) $r['nummer'], 'navn' => (string) $r['navn']] : null;
    }

    /** Saldo (debet − kredit) for en konto i et år, evt. til og med en dato. */
    public function saldo(string $kontoId, string $aarId, ?string $tilDato = null): int
    {
        $sql = "SELECT COALESCE(SUM(l.debet_oere - l.kredit_oere), 0) FROM posteringslinjer l JOIN posteringer p ON p.id = l.postering_id
                WHERE l.konto_id = ? AND p.regnskabsaar_id = ? AND p.status = 'bogfoert'" . ($tilDato ? ' AND p.dato <= ?' : '');
        return (int) $this->db->vaerdi($sql, $tilDato ? [$kontoId, $aarId, $tilDato] : [$kontoId, $aarId]);
    }

    /** Saldo pr. kontotype for et år: indtægter, udgifter m.m. @return array<string,int> */
    public function nogletal(string $aarId): array
    {
        $r = $this->db->alle("SELECT k.type, COALESCE(SUM(l.debet_oere - l.kredit_oere), 0) AS netto FROM posteringslinjer l
            JOIN posteringer p ON p.id = l.postering_id JOIN konti k ON k.id = l.konto_id
            WHERE p.regnskabsaar_id = ? AND p.status = 'bogfoert' AND p.type <> 'aarsafslutning' GROUP BY k.type", [$aarId]);
        $t = ['indtaegt' => 0, 'udgift' => 0, 'aktiv' => 0, 'passiv' => 0];
        foreach ($r as $x) {
            $t[$x['type']] = (int) $x['netto'];
        }
        return ['indtaegter' => -$t['indtaegt'], 'udgifter' => $t['udgift'], 'resultat' => -$t['indtaegt'] - $t['udgift'], 'aktiver' => $t['aktiv'], 'passiver' => -$t['passiv']];
    }

    // ================================================================ hjælpere

    /** @param list<array<string,mixed>> $linjer @return list<array{konto_id:string,debet:int,kredit:int,tekst:?string}> */
    private function validerLinjer(array $linjer): array
    {
        $ud = [];
        foreach ($linjer as $l) {
            $debet = (int) ($l['debet'] ?? 0);
            $kredit = (int) ($l['kredit'] ?? 0);
            if ($debet === 0 && $kredit === 0) {
                continue;
            }
            if ($debet < 0 || $kredit < 0 || ($debet > 0 && $kredit > 0)) {
                throw new Fejl('Hver linje skal have enten et debet- eller et kreditbeløb.');
            }
            $this->aktivKonto((string) $l['konto_id']);
            $ud[] = ['konto_id' => (string) $l['konto_id'], 'debet' => $debet, 'kredit' => $kredit, 'tekst' => isset($l['tekst']) ? (string) $l['tekst'] : null];
        }
        if (count($ud) < 2) {
            throw new Fejl('En postering skal have mindst to linjer.');
        }
        $d = array_sum(array_column($ud, 'debet'));
        $k = array_sum(array_column($ud, 'kredit'));
        if ($d !== $k) {
            throw new Fejl('Debet og kredit balancerer ikke (forskel ' . Beloeb::vis($d - $k) . ' kr.).');
        }
        return $ud;
    }

    private function indsaetLinjer(string $posteringId, array $linjer): void
    {
        foreach ($linjer as $l) {
            $this->db->indsaet('posteringslinjer', ['id' => Db::uuid(), 'postering_id' => $posteringId, 'konto_id' => $l['konto_id'],
                'debet_oere' => $l['debet'], 'kredit_oere' => $l['kredit'], 'tekst' => $l['tekst'] ?? null]);
        }
    }

    /** @return array<string,mixed> */
    private function aktivKonto(string $id): array
    {
        $k = $this->db->en('SELECT * FROM konti WHERE id = ?', [$id]) ?? throw new Fejl('Vælg en konto.');
        if ((int) $k['aktiv'] !== 1) {
            throw new Fejl("Konto {$k['nummer']} {$k['navn']} er deaktiveret.");
        }
        return $k;
    }

    private function kraevBogfoert(array $p): void
    {
        if ($p['status'] !== 'bogfoert') {
            throw new Fejl('Kun bogførte posteringer rettes med rettelsesposteringer. Kladder kan redigeres direkte.');
        }
    }

    /** Hash af linjer og aktive bilag – bruges til at opdage ændringer før revision (§ 15.8). */
    public function indholdsHash(string $id): string
    {
        $linjer = $this->db->alle('SELECT konto_id, debet_oere, kredit_oere FROM posteringslinjer WHERE postering_id = ? ORDER BY konto_id, debet_oere, kredit_oere', [$id]);
        $bilag = $this->db->alle('SELECT b.sha256 FROM bilagsrelationer r JOIN bilag b ON b.id = r.bilag_id WHERE r.postering_id = ? AND r.fjernet_tid IS NULL ORDER BY b.sha256', [$id]);
        $linjer = array_map(fn ($l) => [(string) $l['konto_id'], (int) $l['debet_oere'], (int) $l['kredit_oere']], $linjer);
        return hash('sha256', json_encode([$linjer, array_column($bilag, 'sha256')]));
    }

    public static function databasefejl(\PDOException $e): string
    {
        foreach (['Debet og kredit balancerer ikke', 'Regnskabsåret er låst', 'Bilagsnummer mangler', 'mindst to linjer'] as $kendt) {
            if (str_contains($e->getMessage(), $kendt)) {
                return $kendt === 'mindst to linjer' ? 'En postering skal have mindst to linjer.' : $kendt . '.';
            }
        }
        throw $e;
    }
}
