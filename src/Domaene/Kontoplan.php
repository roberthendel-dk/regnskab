<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Aendringslog;
use Regnskab\Db;
use Regnskab\Fejl;
use Regnskab\IkkeFundet;
use Regnskab\Ur;

/** Kontoplanen (§ 9). Ikke hardkodet: standardkontoplanen er grunddata, der kan tilpasses. */
final class Kontoplan
{
    public const TYPER = ['indtaegt' => 'Indtægt', 'udgift' => 'Udgift', 'aktiv' => 'Aktiv', 'passiv' => 'Passiv'];

    public function __construct(private Db $db, private Aendringslog $log)
    {
    }

    /** @return list<array<string,mixed>> */
    public function alle(bool $medInaktive = true): array
    {
        $sql = 'SELECT k.*, g.navn AS gruppe_navn, g.sortering AS gruppe_sortering,
                    (SELECT COUNT(*) FROM posteringslinjer l WHERE l.konto_id = k.id) AS antal_linjer
                FROM konti k LEFT JOIN kontogrupper g ON g.id = k.gruppe_id'
            . ($medInaktive ? '' : ' WHERE k.aktiv = 1')
            . ' ORDER BY g.sortering, k.sortering, k.nummer';
        return $this->db->alle($sql);
    }

    /** @return array<string,mixed> */
    public function hent(string $id): array
    {
        return $this->db->en('SELECT * FROM konti WHERE id = ?', [$id]) ?? throw new IkkeFundet();
    }

    /** @return list<array<string,mixed>> aktive konti af bestemte typer */
    public function afType(array $typer): array
    {
        $ph = implode(',', array_fill(0, count($typer), '?'));
        return $this->db->alle("SELECT * FROM konti WHERE aktiv = 1 AND type IN ($ph) ORDER BY nummer", $typer);
    }

    /** @return list<array<string,mixed>> bank og kontanter */
    public function betalingskonti(): array
    {
        return $this->db->alle('SELECT * FROM konti WHERE aktiv = 1 AND er_betalingskonto = 1 ORDER BY nummer');
    }

    /** @return list<array<string,mixed>> */
    public function grupper(): array
    {
        return $this->db->alle('SELECT * FROM kontogrupper ORDER BY sortering');
    }

    /** @return list<array<string,mixed>> */
    public function historik(): array
    {
        return $this->db->alle('SELECT h.*, b.navn AS bruger_navn FROM kontonummer_historik h JOIN brugere b ON b.id = h.aendret_af ORDER BY h.id DESC LIMIT 50');
    }

    public function opret(array $bruger, string $nummer, string $navn, string $type, bool $betalingskonto = false): string
    {
        $nr = $this->validerNummer($nummer);
        $navn = $this->validerNavn($navn);
        if (!isset(self::TYPER[$type])) {
            throw new Fejl('Vælg en kontotype.');
        }
        if ($betalingskonto && $type !== 'aktiv') {
            throw new Fejl('Kun aktivkonti kan være betalingskonti.');
        }
        $gruppe = $this->db->vaerdi('SELECT id FROM kontogrupper WHERE type = ? ORDER BY sortering LIMIT 1', [$type]);
        $id = 'k' . $nr . '-' . substr(Db::uuid(), -6);
        $this->db->transaktion(function () use ($id, $nr, $navn, $type, $gruppe, $betalingskonto, $bruger) {
            $this->db->indsaet('konti', ['id' => $id, 'nummer' => $nr, 'navn' => $navn, 'type' => $type, 'gruppe_id' => $gruppe,
                'sortering' => $nr, 'aktiv' => 1, 'er_betalingskonto' => $betalingskonto ? 1 : 0]);
            $this->log->skriv('regnskab', 'konto.oprettet', 'konto', $id, $bruger['id'], null, ['nummer' => $nr, 'navn' => $navn, 'type' => $type]);
        });
        return $id;
    }

    /** Omdøb og/eller omnummerér. Historiske posteringer peger på konto-id, så historikken bevares. */
    public function ret(array $bruger, string $id, string $nummer, string $navn): void
    {
        $k = $this->hent($id);
        $nr = $this->validerNummer($nummer, $id);
        $navn = $this->validerNavn($navn);
        if ($nr === (int) $k['nummer'] && $navn === $k['navn']) {
            return;
        }
        $this->db->transaktion(function () use ($k, $nr, $navn, $bruger) {
            $this->db->koer('UPDATE konti SET nummer = ?, navn = ? WHERE id = ?', [$nr, $navn, $k['id']]);
            $this->db->indsaet('kontonummer_historik', ['konto_id' => $k['id'], 'gammelt_nummer' => $k['nummer'], 'nyt_nummer' => $nr,
                'gammelt_navn' => $k['navn'], 'nyt_navn' => $navn, 'aendret_tid' => Ur::iso(), 'aendret_af' => $bruger['id']]);
            $this->log->skriv('regnskab', 'konto.aendret', 'konto', $k['id'], $bruger['id'], ['nummer' => (int) $k['nummer'], 'navn' => $k['navn']], ['nummer' => $nr, 'navn' => $navn]);
        });
    }

    public function saetAktiv(array $bruger, string $id, bool $aktiv): void
    {
        $k = $this->hent($id);
        if (!$aktiv && $k['systemrolle'] !== null) {
            throw new Fejl('Kontoen bruges af systemet ved årsafslutning og kan ikke deaktiveres.');
        }
        if (!$aktiv && (int) $this->db->vaerdi('SELECT COUNT(*) FROM bankkonti WHERE konto_id = ? AND aktiv = 1', [$id]) > 0) {
            throw new Fejl('Kontoen er knyttet til en aktiv bankkonto.');
        }
        $this->db->transaktion(function () use ($k, $aktiv, $bruger) {
            $this->db->koer('UPDATE konti SET aktiv = ? WHERE id = ?', [$aktiv ? 1 : 0, $k['id']]);
            $this->log->skriv('regnskab', $aktiv ? 'konto.genaktiveret' : 'konto.deaktiveret', 'konto', $k['id'], $bruger['id']);
        });
    }

    /** Ændr visningsrækkefølge: flyt én plads op eller ned inden for gruppen. */
    public function flyt(array $bruger, string $id, int $retning): void
    {
        $k = $this->hent($id);
        $soeskende = $this->db->alle('SELECT id, sortering FROM konti WHERE gruppe_id = ? ORDER BY sortering, nummer', [$k['gruppe_id']]);
        $ids = array_column($soeskende, 'id');
        $i = array_search($id, $ids, true);
        $j = $i + ($retning < 0 ? -1 : 1);
        if ($i === false || $j < 0 || $j >= count($ids)) {
            return;
        }
        [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
        $this->db->transaktion(function () use ($ids) {
            foreach ($ids as $n => $kid) {
                $this->db->koer('UPDATE konti SET sortering = ? WHERE id = ?', [($n + 1) * 10, $kid]);
            }
        });
    }

    private function validerNummer(string $nummer, ?string $undtagId = null): int
    {
        if (!preg_match('/^\d{1,6}$/', trim($nummer))) {
            throw new Fejl('Kontonummeret skal være et tal (fx 4250).');
        }
        $nr = (int) trim($nummer);
        $findes = $this->db->vaerdi('SELECT id FROM konti WHERE nummer = ?', [$nr]);
        if ($findes !== null && $findes !== $undtagId) {
            throw new Fejl("Kontonummer $nr er allerede i brug.");
        }
        return $nr;
    }

    private function validerNavn(string $navn): string
    {
        $navn = trim($navn);
        if ($navn === '' || mb_strlen($navn) > 80) {
            throw new Fejl('Angiv et kontonavn (højst 80 tegn).');
        }
        return $navn;
    }
}
