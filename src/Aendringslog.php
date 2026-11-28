<?php
declare(strict_types=1);

namespace Regnskab;

/**
 * Beskyttet ændringslog (§ 21). Hver række indeholder hash af forrige række (hashkæde),
 * så ændringer uden om applikationen kan opdages. Databasen afviser UPDATE og DELETE.
 */
final class Aendringslog
{
    public const OMRAADER = ['regnskab', 'revision', 'admin', 'teknik'];

    public function __construct(private Db $db)
    {
    }

    /** @param array<string,mixed>|null $gammel @param array<string,mixed>|null $ny */
    public function skriv(string $omraade, string $handling, string $objekttype, ?string $objektId, ?string $brugerId,
                          ?array $gammel = null, ?array $ny = null, ?string $begrundelse = null): void
    {
        if (!in_array($omraade, self::OMRAADER, true)) {
            throw new \InvalidArgumentException('Ukendt logområde');
        }
        $this->db->transaktion(function () use ($omraade, $handling, $objekttype, $objektId, $brugerId, $gammel, $ny, $begrundelse) {
            $forrige = $this->db->vaerdi('SELECT hash FROM aendringslog ORDER BY id DESC LIMIT 1');
            $raekke = [
                'tid' => Ur::iso(),
                'bruger_id' => $brugerId,
                'omraade' => $omraade,
                'handling' => $handling,
                'objekttype' => $objekttype,
                'objekt_id' => $objektId,
                'gammel_vaerdi' => $gammel === null ? null : json_encode($gammel, JSON_UNESCAPED_UNICODE),
                'ny_vaerdi' => $ny === null ? null : json_encode($ny, JSON_UNESCAPED_UNICODE),
                'begrundelse' => $begrundelse,
                'forrige_hash' => $forrige,
            ];
            $raekke['hash'] = self::beregnHash($raekke);
            $this->db->indsaet('aendringslog', $raekke);
        });
    }

    /** @param array<string,mixed> $r */
    public static function beregnHash(array $r): string
    {
        $felter = ['tid', 'bruger_id', 'omraade', 'handling', 'objekttype', 'objekt_id', 'gammel_vaerdi', 'ny_vaerdi', 'begrundelse', 'forrige_hash'];
        $data = [];
        foreach ($felter as $f) {
            $data[] = $r[$f] ?? null;
        }
        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE));
    }

    /** Verificér hele kæden. @return array{ok:bool,antal:int,fejl_ved:?int} */
    public function verificer(): array
    {
        $forrige = null;
        $antal = 0;
        foreach ($this->db->alle('SELECT * FROM aendringslog ORDER BY id') as $r) {
            $antal++;
            if ($r['forrige_hash'] !== $forrige || !hash_equals(self::beregnHash($r), (string) $r['hash'])) {
                return ['ok' => false, 'antal' => $antal, 'fejl_ved' => (int) $r['id']];
            }
            $forrige = $r['hash'];
        }
        return ['ok' => true, 'antal' => $antal, 'fejl_ved' => null];
    }

    /** @param list<string> $omraader @return list<array<string,mixed>> */
    public function seneste(array $omraader, int $antal = 50): array
    {
        $ph = implode(',', array_fill(0, count($omraader), '?'));
        return $this->db->alle(
            "SELECT l.*, b.navn AS bruger_navn FROM aendringslog l LEFT JOIN brugere b ON b.id = l.bruger_id
             WHERE l.omraade IN ($ph) ORDER BY l.id DESC LIMIT " . (int) $antal,
            $omraader
        );
    }
}
