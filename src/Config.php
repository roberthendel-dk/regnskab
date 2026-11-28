<?php
declare(strict_types=1);

namespace Regnskab;

/**
 * Konfiguration læses fra config.php i applikationens rodmappe (uden for webroden)
 * eller fra miljøvariabler. Hemmeligheder ligger aldrig i repositoryet.
 */
final class Config
{
    /** @param array<string,mixed> $v */
    private function __construct(private array $v)
    {
    }

    public static function indlaes(string $rod): self
    {
        $fil = getenv('REGNSKAB_CONFIG') ?: $rod . '/config.php';
        $v = is_file($fil) ? require $fil : [];
        if (!is_array($v)) {
            throw new \RuntimeException('config.php skal returnere et array');
        }
        return new self($v + self::standard($rod));
    }

    /** @param array<string,mixed> $v */
    public static function fraArray(array $v, string $rod): self
    {
        return new self($v + self::standard($rod));
    }

    /** @return array<string,mixed> */
    private static function standard(string $rod): array
    {
        return [
            'app_url' => 'http://localhost:8080',
            'miljoe' => 'udvikling',            // 'drift' slår sikre cookies og skjulte fejl til
            'db_dsn' => 'sqlite:' . $rod . '/storage/udvikling.sqlite',
            'db_bruger' => null,
            'db_kode' => null,
            'data_noegle' => null,               // base64, 32 bytes – krypterer TOTP-hemmeligheder og interne noter
            'privat_mappe' => $rod . '/storage',
            'mail_transport' => 'fil',            // 'fil' (udvikling/test) eller 'mail' (PHP mail() på webhotellet)
            'mail_fra' => 'regnskab@localhost',
            'session_inaktiv_min_tillid' => 30,
            'session_inaktiv_min_medlem' => 720,
            'login_max_forsoeg' => 5,
            'login_vindue_min' => 15,
        ];
    }

    public function get(string $noegle): mixed
    {
        if (!array_key_exists($noegle, $this->v)) {
            throw new \InvalidArgumentException("Ukendt konfiguration: $noegle");
        }
        return $this->v[$noegle];
    }

    public function erDrift(): bool
    {
        return $this->v['miljoe'] === 'drift';
    }

    public function dataNoegle(): string
    {
        $b64 = $this->v['data_noegle'];
        if (!is_string($b64) || ($k = base64_decode($b64, true)) === false || strlen($k) !== SODIUM_CRYPTO_SECRETBOX_KEYBYTES) {
            throw new \RuntimeException('data_noegle mangler eller er ugyldig (base64 af 32 bytes). Dan en med: php bin/noegle.php');
        }
        return $k;
    }
}
