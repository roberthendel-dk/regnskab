<?php
declare(strict_types=1);

namespace Regnskab\Sikkerhed;

/** Adgangskoder gemmes kun som Argon2id-hash (bcrypt hvis Argon2 mangler på webhotellet). */
final class Adgangskode
{
    public const MIN_LAENGDE = 12;

    public static function hash(string $kode): string
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_hash($kode, $algo);
    }

    public static function tjek(string $kode, ?string $hash): bool
    {
        if ($hash === null || $hash === '') {
            // Brug omtrent samme tid som et rigtigt tjek, så man ikke kan se, om brugeren findes
            static $attrap = null;
            $attrap ??= self::hash(bin2hex(random_bytes(8)));
            password_verify($kode, $attrap);
            return false;
        }
        return password_verify($kode, $hash);
    }

    public static function skalOpdateres(string $hash): bool
    {
        $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_BCRYPT;
        return password_needs_rehash($hash, $algo);
    }

    /** @return string|null fejlbesked eller null, hvis koden er god nok */
    public static function valider(string $kode, string $email = ''): ?string
    {
        if (mb_strlen($kode) < self::MIN_LAENGDE) {
            return 'Adgangskoden skal være mindst ' . self::MIN_LAENGDE . ' tegn. Brug gerne en sætning.';
        }
        if (mb_strlen($kode) > 200) {
            return 'Adgangskoden er for lang.';
        }
        if ($email !== '' && stripos($kode, strtok($email, '@') ?: $email) !== false) {
            return 'Adgangskoden må ikke indeholde din e-mailadresse.';
        }
        if (count(array_unique(mb_str_split($kode))) < 5) {
            return 'Adgangskoden er for ensformig.';
        }
        return null;
    }
}
