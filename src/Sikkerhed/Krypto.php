<?php
declare(strict_types=1);

namespace Regnskab\Sikkerhed;

/** Symmetrisk kryptering (libsodium secretbox) af TOTP-hemmeligheder og interne revisionsnoter. */
final class Krypto
{
    public function __construct(private string $noegle)
    {
    }

    public function krypter(string $klar): string
    {
        $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
        return 'v1:' . base64_encode($nonce . sodium_crypto_secretbox($klar, $nonce, $this->noegle));
    }

    public function dekrypter(string $data): string
    {
        if (!str_starts_with($data, 'v1:')) {
            throw new \RuntimeException('Ukendt krypteringsformat');
        }
        $raa = base64_decode(substr($data, 3), true);
        if ($raa === false || strlen($raa) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES) {
            throw new \RuntimeException('Beskadiget krypteret værdi');
        }
        $klar = sodium_crypto_secretbox_open(substr($raa, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), substr($raa, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES), $this->noegle);
        if ($klar === false) {
            throw new \RuntimeException('Kunne ikke dekryptere (forkert nøgle?)');
        }
        return $klar;
    }

    /** Engangstoken: tilfældig værdi til linket, kun hashen gemmes. @return array{0:string,1:string} [token, hash] */
    public static function token(): array
    {
        $t = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        return [$t, self::tokenHash($t)];
    }

    public static function tokenHash(string $token): string
    {
        return hash('sha256', $token);
    }
}
