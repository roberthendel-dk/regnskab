<?php
declare(strict_types=1);

namespace Regnskab\Sikkerhed;

/**
 * Totrinslogin med tidsbaserede engangskoder (RFC 6238: SHA-1, 30 sekunder, 6 cifre).
 * Virker med Microsoft Authenticator, Google Authenticator, 1Password m.fl.
 */
final class Totp
{
    private const ALFABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function nyHemmelighed(): string
    {
        return self::base32(random_bytes(20));
    }

    public static function trin(int $ts): int
    {
        return intdiv($ts, 30);
    }

    public static function kode(string $hemmelighedB32, int $trin): string
    {
        $noegle = self::fraBase32($hemmelighedB32);
        $hmac = hash_hmac('sha1', pack('J', $trin), $noegle, true);
        $o = ord($hmac[19]) & 0x0f;
        $tal = ((ord($hmac[$o]) & 0x7f) << 24) | (ord($hmac[$o + 1]) << 16) | (ord($hmac[$o + 2]) << 8) | ord($hmac[$o + 3]);
        return str_pad((string) ($tal % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    /**
     * Tjekker koden med ±1 trins tolerance. Returnerer det brugte trin, så det kan gemmes
     * og samme kode ikke kan genbruges, ellers null.
     */
    public static function tjek(string $hemmelighedB32, string $kode, int $ts, ?int $sidsteTrin): ?int
    {
        $kode = preg_replace('/\D/', '', $kode) ?? '';
        if (strlen($kode) !== 6) {
            return null;
        }
        $nu = self::trin($ts);
        foreach ([$nu - 1, $nu, $nu + 1] as $t) {
            if ($sidsteTrin !== null && $t <= $sidsteTrin) {
                continue;
            }
            if (hash_equals(self::kode($hemmelighedB32, $t), $kode)) {
                return $t;
            }
        }
        return null;
    }

    public static function uri(string $hemmelighedB32, string $konto, string $udsteder): string
    {
        return sprintf('otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            rawurlencode($udsteder), rawurlencode($konto), $hemmelighedB32, rawurlencode($udsteder));
    }

    public static function base32(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $b) {
            $bits .= str_pad(decbin(ord($b)), 8, '0', STR_PAD_LEFT);
        }
        $ud = '';
        foreach (str_split($bits, 5) as $del) {
            $ud .= self::ALFABET[bindec(str_pad($del, 5, '0'))];
        }
        return $ud;
    }

    public static function fraBase32(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[\s=]/', '', $b32) ?? '');
        $bits = '';
        foreach (str_split($b32) as $c) {
            $p = strpos(self::ALFABET, $c);
            if ($p === false) {
                throw new \InvalidArgumentException('Ugyldig base32');
            }
            $bits .= str_pad(decbin($p), 5, '0', STR_PAD_LEFT);
        }
        $ud = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $ud .= chr(bindec($byte));
            }
        }
        return $ud;
    }

    /** Vises i grupper af fire, så den er nem at taste ind manuelt. */
    public static function formater(string $b32): string
    {
        return trim(chunk_split($b32, 4, ' '));
    }
}
