<?php
declare(strict_types=1);

namespace Regnskab;

use PDO;

/**
 * Tynd PDO-indpakning. Kun forberedte forespørgsler. SQL holdes portabel mellem SQLite og MySQL.
 */
final class Db
{
    public readonly PDO $pdo;
    public readonly string $driver;

    public function __construct(string $dsn, ?string $bruger = null, ?string $kode = null)
    {
        $this->pdo = new PDO($dsn, $bruger, $kode, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
        $this->driver = (string) $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        if ($this->driver === 'sqlite') {
            $this->pdo->exec('PRAGMA foreign_keys = ON');
            $this->pdo->exec('PRAGMA busy_timeout = 5000');
        } else {
            $this->pdo->exec("SET NAMES utf8mb4, time_zone = '+00:00'");
        }
    }

    /** @param array<int|string,mixed> $p */
    public function koer(string $sql, array $p = []): \PDOStatement
    {
        $s = $this->pdo->prepare($sql);
        $s->execute($p);
        return $s;
    }

    /** @param array<int|string,mixed> $p @return array<string,mixed>|null */
    public function en(string $sql, array $p = []): ?array
    {
        $r = $this->koer($sql, $p)->fetch();
        return $r === false ? null : $r;
    }

    /** @param array<int|string,mixed> $p @return list<array<string,mixed>> */
    public function alle(string $sql, array $p = []): array
    {
        return $this->koer($sql, $p)->fetchAll();
    }

    /** @param array<int|string,mixed> $p */
    public function vaerdi(string $sql, array $p = []): mixed
    {
        $v = $this->koer($sql, $p)->fetchColumn();
        return $v === false ? null : $v;
    }

    /** @param array<string,mixed> $raekke */
    public function indsaet(string $tabel, array $raekke): void
    {
        $kol = array_keys($raekke);
        foreach ($kol as $k) {
            if (!preg_match('/^[a-z][a-z0-9_]*$/', $k)) {
                throw new \InvalidArgumentException('Ugyldigt kolonnenavn');
            }
        }
        $sql = sprintf('INSERT INTO %s (%s) VALUES (%s)', $tabel, implode(',', $kol), implode(',', array_fill(0, count($kol), '?')));
        $this->koer($sql, array_values($raekke));
    }

    /**
     * Kør en handling atomisk: alt gemmes, eller intet gemmes.
     * @template T
     * @param callable():T $fn
     * @return T
     */
    public function transaktion(callable $fn): mixed
    {
        if ($this->pdo->inTransaction()) {
            return $fn();
        }
        $this->pdo->beginTransaction();
        try {
            $r = $fn();
            $this->pdo->commit();
            return $r;
        } catch (\Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public static function uuid(): string
    {
        // UUID v7: tidssorterbar
        $ms = (int) floor(microtime(true) * 1000);
        $b = random_bytes(10);
        $hex = str_pad(dechex($ms), 12, '0', STR_PAD_LEFT) . bin2hex($b);
        $hex[12] = '7';
        $hex[16] = dechex((hexdec($hex[16]) & 0x3) | 0x8);
        return sprintf('%s-%s-%s-%s-%s', substr($hex, 0, 8), substr($hex, 8, 4), substr($hex, 12, 4), substr($hex, 16, 4), substr($hex, 20, 12));
    }
}
