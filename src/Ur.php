<?php
declare(strict_types=1);

namespace Regnskab;

/** Systemets ur. Kan fastfryses i tests. Alle gemte tidspunkter er UTC i ISO 8601. */
final class Ur
{
    private static ?int $fast = null;

    public static function nu(): int
    {
        return self::$fast ?? time();
    }

    public static function saet(?int $ts): void
    {
        self::$fast = $ts;
    }

    public static function iso(?int $ts = null): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', $ts ?? self::nu());
    }

    /** Dansk visning: dd.mm.åååå tt:mm (lokal tid) */
    public static function dansk(?string $iso, bool $tid = true): string
    {
        if ($iso === null || $iso === '') {
            return '–';
        }
        $d = new \DateTimeImmutable($iso);
        $d = $d->setTimezone(new \DateTimeZone('Europe/Copenhagen'));
        return $d->format($tid ? 'd.m.Y H:i' : 'd.m.Y');
    }
}
