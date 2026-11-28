<?php
declare(strict_types=1);

namespace Regnskab;

/**
 * Kører SQL-migreringer for den aktuelle database (migrations/sqlite eller migrations/mysql).
 * Hver fil køres én gang og registreres i tabellen migreringer.
 */
final class Migrator
{
    public function __construct(private Db $db, private string $rod)
    {
    }

    /** @return list<string> navne på kørte filer */
    public function koer(): array
    {
        $mappe = $this->rod . '/migrations/' . ($this->db->driver === 'sqlite' ? 'sqlite' : 'mysql');
        $this->db->pdo->exec('CREATE TABLE IF NOT EXISTS migreringer (navn VARCHAR(190) PRIMARY KEY, koert_tid VARCHAR(32) NOT NULL)');
        $koert = array_column($this->db->alle('SELECT navn FROM migreringer'), 'navn');
        $filer = glob($mappe . '/*.sql') ?: [];
        sort($filer);
        $nye = [];
        foreach ($filer as $fil) {
            $navn = basename($fil);
            if (in_array($navn, $koert, true)) {
                continue;
            }
            $sql = (string) file_get_contents($fil);
            // MySQL: DDL er ikke transaktionel, så der køres sætning for sætning
            foreach ($this->saetninger($sql) as $s) {
                $this->db->pdo->exec($s);
            }
            $this->db->indsaet('migreringer', ['navn' => $navn, 'koert_tid' => Ur::iso()]);
            $nye[] = $navn;
        }
        return $nye;
    }

    /** @return list<string> */
    private function saetninger(string $sql): array
    {
        if ($this->db->driver === 'sqlite') {
            return [$sql]; // SQLite-driveren kan køre hele scriptet inkl. triggere
        }
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $dele = str_contains($sql, "\n$$") ? preg_split('/^\$\$\s*$/m', $sql) : preg_split('/;\s*$/m', $sql);
        return array_values(array_filter(array_map('trim', $dele ?: []), static fn ($s) => $s !== ''));
    }
}
