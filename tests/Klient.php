<?php
declare(strict_types=1);

namespace Regnskab\Test;

use Regnskab\App;
use Regnskab\Config;
use Regnskab\Db;
use Regnskab\Http\Request;
use Regnskab\Http\Response;
use Regnskab\Migrator;
use Regnskab\Sikkerhed\Adgangskode;
use Regnskab\Sikkerhed\Krypto;
use Regnskab\Sikkerhed\Totp;
use Regnskab\Ur;

/** Testmiljø: frisk database pr. test og en HTTP-klient, der kalder applikationen direkte. */
final class Miljoe
{
    public App $app;
    public Db $db;
    public string $noegle;
    public string $privat;

    public function __construct()
    {
        $rod = dirname(__DIR__);
        $dsn = getenv('TEST_DB_DSN') ?: 'sqlite::memory:';
        $this->db = new Db($dsn, getenv('TEST_DB_USER') ?: null, getenv('TEST_DB_PASS') ?: null);
        if ($this->db->driver === 'mysql') {
            // Tom database før hver test
            $this->db->pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($this->db->alle('SHOW TABLES') as $r) {
                $this->db->pdo->exec('DROP TABLE `' . array_values($r)[0] . '`');
            }
            $this->db->pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        (new Migrator($this->db, $rod))->koer();
        $this->noegle = base64_encode(random_bytes(32));
        $this->privat = sys_get_temp_dir() . '/regnskab-test-' . bin2hex(random_bytes(4));
        $cfg = Config::fraArray(['data_noegle' => $this->noegle, 'app_url' => 'http://test.local', 'miljoe' => 'test',
            'privat_mappe' => $this->privat, 'mail_transport' => 'fil'], $rod);
        $this->app = new App($cfg, $rod, $this->db);
        Ur::saet(1_800_000_000);
    }

    /** Opret bruger direkte i databasen (fixtures). @return array{id:string,email:string,kode:string,totp:?string} */
    public function bruger(string $rolle, string $email, bool $mfa = true, string $status = 'aktiv'): array
    {
        $id = Db::uuid();
        $kode = 'En lang og god adgangskode ' . $rolle;
        $totp = $mfa ? Totp::nyHemmelighed() : null;
        $this->db->indsaet('brugere', ['id' => $id, 'email' => $email, 'navn' => ucfirst($rolle) . ' Testesen', 'status' => $status,
            'pw_hash' => Adgangskode::hash($kode), 'mfa_secret_enc' => $totp ? (new Krypto(base64_decode($this->noegle)))->krypter($totp) : null,
            'mfa_aktiv' => $mfa ? 1 : 0, 'oprettet_tid' => Ur::iso()]);
        $this->db->indsaet('brugerroller', ['id' => Db::uuid(), 'bruger_id' => $id, 'rolle_kode' => $rolle, 'gyldig_fra' => Ur::iso(), 'tildelt_af' => null]);
        return ['id' => $id, 'email' => $email, 'kode' => $kode, 'totp' => $totp];
    }

    public function klient(): Klient
    {
        return new Klient($this);
    }
}

final class Klient
{
    /** @var array<string,string> */
    public array $cookies = ['regnskab_pre' => 'pre-token-til-test-0000000000000000000000000000000000000000000000'];
    public ?Response $svar = null;

    public function __construct(private Miljoe $m)
    {
    }

    public function get(string $sti): Response
    {
        return $this->send(new Request('GET', parse_url($sti, PHP_URL_PATH) ?: '/', $this->query($sti), [], $this->cookies));
    }

    /**
     * @param array<string,mixed> $data
     * @param array<string,list<string>> $filer feltnavn => lokale filstier (simulerer upload)
     */
    public function post(string $sti, array $data = [], bool $csrf = true, array $headers = [], array $filer = []): Response
    {
        if ($csrf && !isset($data['_csrf'])) {
            $data['_csrf'] = $this->csrf() ?? '';
        }
        $data['_pre'] ??= $this->cookies['regnskab_pre'];
        $f = [];
        foreach ($filer as $felt => $stier) {
            $f[$felt] = ['name' => array_map('basename', $stier), 'tmp_name' => $stier, 'size' => array_map('filesize', $stier),
                'error' => array_fill(0, count($stier), UPLOAD_ERR_OK)];
        }
        parse_str((string) parse_url($sti, PHP_URL_QUERY), $q);
        return $this->send(new Request('POST', parse_url($sti, PHP_URL_PATH) ?: '/', array_map('strval', $q), $data, $this->cookies, $headers, '127.0.0.1', false, $f));
    }

    private function send(Request $r): Response
    {
        $this->svar = $this->m->app->haandter($r);
        foreach ($this->svar->cookies as $c) {
            [$par] = explode(';', $c);
            [$k, $v] = explode('=', $par, 2);
            $k = rawurldecode($k);
            if (str_contains($c, 'Max-Age=0')) {
                unset($this->cookies[$k]);
            } else {
                $this->cookies[$k] = rawurldecode($v);
            }
        }
        return $this->svar;
    }

    public function csrf(): ?string
    {
        $t = $this->cookies['regnskab_session'] ?? null;
        return $t ? (string) $this->m->db->vaerdi('SELECT csrf FROM sessioner WHERE id = ?', [Krypto::tokenHash($t)]) : null;
    }

    /** Fuldt login inkl. totrinskode. Uret flyttes frem, så koden ikke genbruges. */
    public function logInd(array $b): Response
    {
        Ur::saet(Ur::nu() + 31);
        $r = $this->post('/login', ['email' => $b['email'], 'adgangskode' => $b['kode']], false);
        if ($b['totp'] !== null && ($r->headers['Location'] ?? '') === '/login/totp') {
            $r = $this->post('/login/totp', ['kode' => Totp::kode($b['totp'], Totp::trin(Ur::nu()))]);
        }
        return $r;
    }

    /** @return array<string,string> */
    private function query(string $sti): array
    {
        parse_str((string) parse_url($sti, PHP_URL_QUERY), $q);
        return array_map('strval', $q);
    }
}
