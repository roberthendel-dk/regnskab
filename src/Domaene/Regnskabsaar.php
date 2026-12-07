<?php
declare(strict_types=1);

namespace Regnskab\Domaene;

use Regnskab\Aendringslog;
use Regnskab\Db;
use Regnskab\Fejl;
use Regnskab\IkkeFundet;
use Regnskab\Ur;

/** Regnskabsår (§ 14). Årsafslutning og låsning kommer i etape 3. */
final class Regnskabsaar
{
    public const STATUS = [
        'under_udarbejdelse' => 'Under udarbejdelse', 'klar_til_revision' => 'Klar til revision', 'under_revision' => 'Under revision',
        'returneret' => 'Returneret til kassereren', 'revision_afsluttet' => 'Revision afsluttet', 'klar_til_gf' => 'Klar til generalforsamling',
        'godkendt_gf' => 'Godkendt på generalforsamlingen', 'afsluttet' => 'Afsluttet',
    ];

    public function __construct(private Db $db, private Aendringslog $log)
    {
    }

    /** @return list<array<string,mixed>> nyeste først */
    public function alle(): array
    {
        return $this->db->alle('SELECT * FROM regnskabsaar ORDER BY startdato DESC');
    }

    /** @return array<string,mixed> */
    public function hent(string $id): array
    {
        return $this->db->en('SELECT * FROM regnskabsaar WHERE id = ?', [$id]) ?? throw new IkkeFundet();
    }

    /** @return array<string,mixed>|null året, der indeholder datoen */
    public function forDato(string $iso): ?array
    {
        return $this->db->en('SELECT * FROM regnskabsaar WHERE startdato <= ? AND slutdato >= ?', [$iso, $iso]);
    }

    /** Standardvalg: året, der indeholder dags dato, ellers det nyeste. */
    public function standard(): ?array
    {
        return $this->forDato(Dato::idag()) ?? ($this->alle()[0] ?? null);
    }

    public function opret(array $bruger, string $navn, string $start, string $slut): string
    {
        $start = Dato::tilIso($start);
        $slut = Dato::tilIso($slut);
        $navn = trim($navn) ?: substr($start, 0, 4);
        if ($slut <= $start) {
            throw new Fejl('Slutdatoen skal ligge efter startdatoen.');
        }
        if ((int) $this->db->vaerdi('SELECT COUNT(*) FROM regnskabsaar WHERE startdato <= ? AND slutdato >= ?', [$slut, $start]) > 0) {
            throw new Fejl('Perioden overlapper et eksisterende regnskabsår.');
        }
        if ((int) $this->db->vaerdi('SELECT COUNT(*) FROM regnskabsaar WHERE navn = ?', [$navn]) > 0) {
            throw new Fejl("Der findes allerede et regnskabsår med navnet $navn.");
        }
        $id = Db::uuid();
        $this->db->transaktion(function () use ($id, $navn, $start, $slut, $bruger) {
            $this->db->indsaet('regnskabsaar', ['id' => $id, 'navn' => $navn, 'startdato' => $start, 'slutdato' => $slut, 'status' => 'under_udarbejdelse', 'laast' => 0]);
            $this->log->skriv('regnskab', 'regnskabsaar.oprettet', 'regnskabsaar', $id, $bruger['id'], null, ['navn' => $navn, 'start' => $start, 'slut' => $slut]);
        });
        return $id;
    }
}
