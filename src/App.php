<?php
declare(strict_types=1);

namespace Regnskab;

use Regnskab\Http\Request;
use Regnskab\Http\Response;
use Regnskab\Sikkerhed\Adgang;
use Regnskab\Sikkerhed\Adgangskode;
use Regnskab\Sikkerhed\Krypto;
use Regnskab\Sikkerhed\Loginvagt;
use Regnskab\Sikkerhed\Sessioner;
use Regnskab\Sikkerhed\Totp;

/**
 * Applikationens kerne: routing, login, totrinslogin, CSRF og rettighedstjek ved HVER anmodning.
 * Hver rute er registreret med præcis én rettighed (eller som offentlig). En test sikrer, at ingen rute mangler.
 */
final class App
{
    public readonly Db $db;
    public readonly Aendringslog $log;
    public readonly Post $post;
    public readonly Sessioner $sessioner;
    public readonly Brugere $brugere;
    public readonly Domaene\Regnskabsaar $aar;
    public readonly Domaene\Kontoplan $kontoplan;
    public readonly Domaene\Bogfoering $bogf;
    public readonly Domaene\Bilagsarkiv $bilag;
    public readonly Domaene\Bank $bank;
    private Loginvagt $vagt;
    private Visning $vis;
    /** @var array<string,object> */
    private array $kontrollere = [];

    /** @var list<array{0:string,1:string,2:string,3:?string}> [metode, mønster, handler, rettighed|null=offentlig] */
    public const RUTER = [
        ['GET', '/', 'forside', 'konto.egen'],
        ['GET', '/login', 'loginSide', null],
        ['POST', '/login', 'login', null],
        ['GET', '/login/totp', 'totpSide', 'konto.egen'],
        ['POST', '/login/totp', 'totp', 'konto.egen'],
        ['GET', '/totp/opsaet', 'totpOpsaetSide', 'konto.egen'],
        ['POST', '/totp/opsaet', 'totpOpsaet', 'konto.egen'],
        ['POST', '/logout', 'logout', 'konto.egen'],
        ['GET', '/glemt', 'glemtSide', null],
        ['POST', '/glemt', 'glemt', null],
        ['GET', '/nulstil/{token}', 'nulstilSide', null],
        ['POST', '/nulstil/{token}', 'nulstil', null],
        ['GET', '/invitation/{token}', 'invitationSide', null],
        ['POST', '/invitation/{token}', 'invitation', null],
        ['GET', '/kasserer', 'kassererForside', 'regnskab.skriv'],
        ['GET', '/formand', 'formandForside', 'regnskab.formandsflade'],
        ['GET', '/revision', 'revisorForside', 'revision.modul'],
        ['GET', '/medlem', 'medlemForside', 'medlem.portal'],
        ['GET', '/admin/brugere', 'adminBrugere', 'admin.brugere'],
        ['POST', '/admin/inviter', 'adminInviter', 'admin.inviter'],
        ['POST', '/admin/invitationer/{id}/annuller', 'adminAnnuller', 'admin.inviter'],
        ['POST', '/admin/brugere/{id}/anmod', 'adminAnmod', 'admin.brugere'],
        ['POST', '/admin/brugere/{id}/genaktiver', 'adminGenaktiver', 'admin.brugere'],
        ['GET', '/brugere', 'brugerOversigt', 'brugere.oversigt'],
        ['POST', '/brugere/{id}/deaktiver', 'deaktiver', 'brugere.deaktiver'],
        ['GET', '/godkendelser', 'godkendelser', 'anmodninger.behandl'],
        ['POST', '/godkendelser/{id}', 'behandl', 'anmodninger.behandl'],
        ['GET', '/admin/log', 'adgangslog', 'admin.log'],
        // Regnskab: læsning for kasserer, formand og revisor; ændringer kun for kassereren
        ['GET', '/regnskabsaar', 'Regnskab::aar', 'regnskab.laes'],
        ['POST', '/regnskabsaar', 'Regnskab::opretAar', 'regnskab.skriv'],
        ['GET', '/kontoplan', 'Regnskab::kontoplan', 'regnskab.laes'],
        ['POST', '/kontoplan', 'Regnskab::opretKonto', 'regnskab.skriv'],
        ['POST', '/kontoplan/{id}', 'Regnskab::retKonto', 'regnskab.skriv'],
        ['POST', '/kontoplan/{id}/aktiv', 'Regnskab::aktivKonto', 'regnskab.skriv'],
        ['POST', '/kontoplan/{id}/flyt', 'Regnskab::flytKonto', 'regnskab.skriv'],
        ['GET', '/posteringer', 'Posteringer::liste', 'regnskab.laes'],
        ['GET', '/posteringer/eksport', 'Posteringer::eksport', 'regnskab.laes'],
        ['GET', '/posteringer/ny', 'Posteringer::ny', 'regnskab.skriv'],
        ['POST', '/posteringer', 'Posteringer::opret', 'regnskab.skriv'],
        ['POST', '/posteringer/masse', 'Posteringer::masse', 'regnskab.skriv'],
        ['GET', '/posteringer/{id}', 'Posteringer::vis', 'regnskab.laes'],
        ['GET', '/posteringer/{id}/ret', 'Posteringer::retSide', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/ret', 'Posteringer::ret', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/bogfoer', 'Posteringer::bogfoer', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/slet', 'Posteringer::slet', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/korriger', 'Posteringer::korriger', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/tilbagefoer', 'Posteringer::tilbagefoer', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/bilag', 'Posteringer::tilknyt', 'regnskab.skriv'],
        ['POST', '/posteringer/{id}/bilag/{bilag}/fjern', 'Posteringer::fjernBilag', 'regnskab.skriv'],
        ['GET', '/bilag', 'Bilag::liste', 'regnskab.laes'],
        ['POST', '/bilag', 'Bilag::upload', 'regnskab.skriv'],
        ['GET', '/bilag/{id}', 'Bilag::vis', 'regnskab.laes'],
        ['GET', '/bilag/{id}/fil', 'Bilag::fil', 'regnskab.laes'],
        ['POST', '/bilag/{id}/slet', 'Bilag::slet', 'regnskab.skriv'],
        ['GET', '/bank', 'Bank::oversigt', 'regnskab.laes'],
        ['POST', '/bank/konti', 'Bank::opretKonto', 'regnskab.skriv'],
        ['POST', '/bank/import', 'Bank::upload', 'regnskab.skriv'],
        ['GET', '/bank/import/{id}', 'Bank::importSide', 'regnskab.skriv'],
        ['POST', '/bank/import/{id}', 'Bank::importer', 'regnskab.skriv'],
        ['POST', '/bank/match', 'Bank::match', 'regnskab.skriv'],
        ['POST', '/bank/match/masse', 'Bank::masse', 'regnskab.skriv'],
        ['POST', '/bank/bevaegelser/{id}/bogfoer', 'Bank::bogfoer', 'regnskab.skriv'],
        ['POST', '/bank/bevaegelser/{id}/ophaev', 'Bank::ophaev', 'regnskab.skriv'],
        ['POST', '/bank/afstem', 'Bank::afstem', 'regnskab.skriv'],
    ];

    /** Ruter, der må bruges, før totrinslogin er gennemført. */
    private const FOER_TOTP = ['/login/totp', '/totp/opsaet', '/logout'];

    public function __construct(public readonly Config $cfg, public readonly string $rod, ?Db $db = null, ?Post $post = null)
    {
        $this->db = $db ?? new Db((string) $cfg->get('db_dsn'), $cfg->get('db_bruger'), $cfg->get('db_kode'));
        $this->log = new Aendringslog($this->db);
        $this->post = $post ?? new Post($cfg);
        $this->sessioner = new Sessioner($this->db, $cfg);
        $this->brugere = new Brugere($this->db, $this->log, $this->post, $this->sessioner, $cfg);
        $this->vagt = new Loginvagt($this->db, $cfg);
        $this->aar = new Domaene\Regnskabsaar($this->db, $this->log);
        $this->kontoplan = new Domaene\Kontoplan($this->db, $this->log);
        $this->bogf = new Domaene\Bogfoering($this->db, $this->log, $this->aar);
        $this->bilag = new Domaene\Bilagsarkiv($this->db, $this->log, $cfg);
        $this->bank = new Domaene\Bank($this->db, $this->log, $this->bogf, $this->bilag);
        $this->vis = new Visning($rod . '/templates');
    }

    public function haandter(Request $req): Response
    {
        try {
            $res = $this->route($req);
        } catch (IkkeFundet) {
            $res = $this->fejlside(404, 'Siden findes ikke', 'Siden findes ikke, eller du har ikke adgang til den.');
        } catch (Forbudt $f) {
            $res = $this->fejlside(403, 'Ikke tilladt', $f->getMessage() ?: 'Du har ikke lov til at udføre denne handling.');
        } catch (Fejl $f) {
            $res = $this->fejlside(422, 'Det kunne ikke lade sig gøre', $f->getMessage());
        } catch (\Throwable $t) {
            error_log('[regnskab] ' . $t::class . ': ' . $t->getMessage() . ' @ ' . $t->getFile() . ':' . $t->getLine());
            $res = $this->fejlside(500, 'Der opstod en fejl', $this->cfg->erDrift() ? 'Prøv igen. Fejlen er logget.' : $t->getMessage());
        }
        $res->sikkerhedsheadere($req->https || $this->cfg->erDrift());
        return $res;
    }

    private function route(Request $req): Response
    {
        $rute = null;
        $sti = rtrim($req->sti, '/') ?: '/';
        $stiFindes = false;
        foreach (self::RUTER as [$m, $moenster, $handler, $ret]) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '(?P<$1>[A-Za-z0-9_\-]+)', $moenster) . '$#';
            if (preg_match($regex, $sti, $match)) {
                $stiFindes = true;
                if ($m === $req->metode) {
                    $rute = [$handler, $ret];
                    $req->params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
                    break;
                }
            }
        }
        if ($rute === null) {
            if ($stiFindes) {
                return $this->fejlside(405, 'Metode ikke tilladt', 'Handlingen er ikke tilladt.');
            }
            throw new IkkeFundet();
        }
        [$handler, $rettighed] = $rute;

        $bruger = $this->sessioner->hent($req);

        if ($rettighed === null) {
            if ($req->metode === 'POST') {
                $this->tjekForCsrf($req);
            }
            return $this->kald($handler, $req, $bruger);
        }
        if ($bruger === null) {
            return $req->metode === 'GET' ? Response::videre('/login') : $this->fejlside(401, 'Log ind', 'Din session er udløbet. Log ind igen.');
        }
        if ($req->metode === 'POST') {
            $this->tjekCsrf($req, $bruger);
        }
        // Totrinslogin: obligatorisk for følsomme roller (§ 24).
        if (!in_array($sti, self::FOER_TOTP, true)) {
            if ((int) $bruger['mfa_aktiv'] === 1 && (int) $bruger['mfa_ok'] === 0) {
                return Response::videre('/login/totp');
            }
            if ((int) $bruger['mfa_aktiv'] === 0 && Adgang::erFoelsom((string) $bruger['rolle'])) {
                return Response::videre('/totp/opsaet');
            }
        }
        if ($bruger['rolle'] === null || !Adgang::kan((string) $bruger['rolle'], $rettighed)) {
            throw new IkkeFundet();
        }
        return $this->kald($handler, $req, $bruger);
    }

    /** Handler er enten en metode på App eller 'Kontroller::metode' i Regnskab\\Kontrol. */
    private function kald(string $handler, Request $req, ?array $bruger): Response
    {
        if (str_contains($handler, '::')) {
            [$klasse, $metode] = explode('::', $handler);
            $fuld = 'Regnskab\\Kontrol\\' . $klasse;
            $this->kontrollere[$klasse] ??= new $fuld($this);
            return $this->kontrollere[$klasse]->$metode($req, $bruger);
        }
        return $this->$handler($req, $bruger);
    }

    // ================================================================ CSRF

    private function tjekCsrf(Request $req, array $bruger): void
    {
        $t = $req->post['_csrf'] ?? '';
        if (!is_string($t) || !hash_equals((string) $bruger['csrf'], $t)) {
            throw new Forbudt('Formularen er udløbet. Genindlæs siden og prøv igen.');
        }
        $this->tjekOrigin($req);
    }

    /** Før login: dobbelt-indsendt token (cookie + skjult felt). */
    private function tjekForCsrf(Request $req): void
    {
        $c = $req->cookies['regnskab_pre'] ?? '';
        $f = $req->post['_pre'] ?? '';
        if (!is_string($f) || $c === '' || !hash_equals($c, $f)) {
            throw new Forbudt('Formularen er udløbet. Genindlæs siden og prøv igen.');
        }
        $this->tjekOrigin($req);
    }

    private function tjekOrigin(Request $req): void
    {
        $origin = $req->header('origin');
        if ($origin !== null && $origin !== 'null') {
            $tilladt = parse_url((string) $this->cfg->get('app_url'), PHP_URL_HOST);
            if (parse_url($origin, PHP_URL_HOST) !== $tilladt) {
                throw new Forbudt('Anmodningen kom fra en anden side.');
            }
        }
    }

    private function preToken(Request $req, Response $res): string
    {
        $t = $req->cookies['regnskab_pre'] ?? '';
        if (!is_string($t) || strlen($t) !== 64) {
            $t = bin2hex(random_bytes(32));
        }
        $res->cookie('regnskab_pre', $t, 0, $this->sessioner->sikker($req->https));
        return $t;
    }

    // ================================================================ hjælpere til sider

    /** Valgt regnskabsår: ?aar=… gemmes i en cookie; ellers året for dags dato. @return array<string,mixed>|null */
    public function valgtAar(Request $req): ?array
    {
        $id = is_string($req->query['aar'] ?? null) ? $req->query['aar'] : ($req->cookies['regnskab_aar'] ?? null);
        if (is_string($id) && $id !== '') {
            $a = $this->db->en('SELECT * FROM regnskabsaar WHERE id = ?', [$id]);
            if ($a) {
                return $a;
            }
        }
        return $this->aar->standard();
    }

    public function side(string $skabelon, array $data, ?array $bruger, string $titel, int $status = 200): Response
    {
        if ($bruger) {
            $data['antal_notif'] = (int) $this->db->vaerdi('SELECT COUNT(*) FROM notifikationer WHERE bruger_id = ? AND laest_tid IS NULL', [$bruger['id']]);
        }
        return Response::html($this->vis->side($skabelon, $data, $bruger, $titel), $status);
    }

    private function offentligSide(Request $req, string $skabelon, array $data, string $titel, int $status = 200): Response
    {
        $res = new Response($status);
        $data['pre'] = $this->preToken($req, $res);
        $res->krop = $this->vis->side($skabelon, $data, null, $titel);
        return $res;
    }

    public function fejlside(int $status, string $titel, string $tekst): Response
    {
        return Response::html($this->vis->side('fejl', ['overskrift' => $titel, 'tekst' => $tekst], null, $titel), $status);
    }

    public function medBesked(string $til, string $besked): Response
    {
        return Response::videre($til . (str_contains($til, '?') ? '&' : '?') . 'besked=' . rawurlencode($besked));
    }

    public static function besked(Request $req): ?string
    {
        $b = $req->query['besked'] ?? null;
        return is_string($b) ? mb_substr($b, 0, 200) : null;
    }

    // ================================================================ login

    private function forside(Request $req, array $b): Response
    {
        return Response::videre(Adgang::forside((string) $b['rolle']));
    }

    private function loginSide(Request $req, ?array $b): Response
    {
        if ($b !== null && (int) $b['mfa_ok'] === 1) {
            return Response::videre('/');
        }
        return $this->offentligSide($req, 'login', ['besked' => self::besked($req)], 'Log ind');
    }

    private function login(Request $req, ?array $b): Response
    {
        $email = $req->felt('email');
        $kode = (string) ($req->post['adgangskode'] ?? '');
        $fejlTekst = 'Forkert e-mail eller adgangskode.';
        if ($this->vagt->erSpaerret($email, $req->ip)) {
            $this->log->skriv('teknik', 'sikkerhed.login_spaerret', 'login', null, null, null, ['email_hash' => hash('sha256', mb_strtolower($email))]);
            return $this->offentligSide($req, 'login', ['fejl' => 'For mange forkerte forsøg. Vent 15 minutter, og prøv igen.', 'email' => $email], 'Log ind', 429);
        }
        $bruger = $this->db->en("SELECT b.*, br.rolle_kode AS rolle FROM brugere b
            LEFT JOIN brugerroller br ON br.bruger_id = b.id AND br.gyldig_til IS NULL WHERE LOWER(b.email) = LOWER(?)", [$email]);
        $ok = Adgangskode::tjek($kode, $bruger['pw_hash'] ?? null) && $bruger !== null && $bruger['status'] === 'aktiv' && $bruger['rolle'] !== null;
        $this->vagt->registrer($email, $req->ip, $ok);
        if (!$ok) {
            return $this->offentligSide($req, 'login', ['fejl' => $fejlTekst, 'email' => $email], 'Log ind', 401);
        }
        if (Adgangskode::skalOpdateres((string) $bruger['pw_hash'])) {
            $this->db->koer('UPDATE brugere SET pw_hash = ? WHERE id = ?', [Adgangskode::hash($kode), $bruger['id']]);
        }
        $res = Response::videre((int) $bruger['mfa_aktiv'] === 1 ? '/login/totp' : (Adgang::erFoelsom((string) $bruger['rolle']) ? '/totp/opsaet' : '/'));
        $this->sessioner->opret((string) $bruger['id'], (int) $bruger['mfa_aktiv'] === 0 && !Adgang::erFoelsom((string) $bruger['rolle']), $req, $res);
        if ((int) $bruger['mfa_aktiv'] === 0 && !Adgang::erFoelsom((string) $bruger['rolle'])) {
            $this->loginGennemfoert((string) $bruger['id']);
        }
        return $res;
    }

    private function loginGennemfoert(string $brugerId): void
    {
        $this->db->koer('UPDATE brugere SET sidste_login_tid = ? WHERE id = ?', [Ur::iso(), $brugerId]);
    }

    private function totpSide(Request $req, array $b): Response
    {
        if ((int) $b['mfa_aktiv'] === 0) {
            return Response::videre('/totp/opsaet');
        }
        if ((int) $b['mfa_ok'] === 1) {
            return Response::videre('/');
        }
        return $this->side('totp', [], $b + ['kun_logout' => true], 'Totrinslogin');
    }

    private function totp(Request $req, array $b): Response
    {
        if ((int) $b['mfa_aktiv'] === 0 || (int) $b['mfa_ok'] === 1) {
            return Response::videre('/');
        }
        if ($this->vagt->erSpaerret((string) $b['email'], $req->ip)) {
            return $this->side('totp', ['fejl' => 'For mange forkerte forsøg. Vent 15 minutter.'], $b + ['kun_logout' => true], 'Totrinslogin', 429);
        }
        $r = $this->db->en('SELECT mfa_secret_enc, mfa_sidste_trin FROM brugere WHERE id = ?', [$b['id']]);
        $hemmelighed = (new Krypto($this->cfg->dataNoegle()))->dekrypter((string) $r['mfa_secret_enc']);
        $trin = Totp::tjek($hemmelighed, $req->felt('kode'), Ur::nu(), $r['mfa_sidste_trin'] === null ? null : (int) $r['mfa_sidste_trin']);
        $this->vagt->registrer((string) $b['email'], $req->ip, $trin !== null);
        if ($trin === null) {
            return $this->side('totp', ['fejl' => 'Koden er forkert eller udløbet. Brug den nyeste kode fra din app.'], $b + ['kun_logout' => true], 'Totrinslogin', 401);
        }
        $this->db->koer('UPDATE brugere SET mfa_sidste_trin = ? WHERE id = ?', [$trin, $b['id']]);
        $this->sessioner->markerMfaOk((string) $b['session_id']);
        $this->loginGennemfoert((string) $b['id']);
        return Response::videre('/');
    }

    private function totpOpsaetSide(Request $req, array $b): Response
    {
        if ((int) $b['mfa_aktiv'] === 1) {
            return Response::videre('/');
        }
        // Hemmeligheden dannes én gang og gemmes krypteret, indtil den er bekræftet med en kode.
        $r = $this->db->en('SELECT mfa_secret_enc FROM brugere WHERE id = ?', [$b['id']]);
        $krypto = new Krypto($this->cfg->dataNoegle());
        if (empty($r['mfa_secret_enc'])) {
            $hemmelighed = Totp::nyHemmelighed();
            $this->db->koer('UPDATE brugere SET mfa_secret_enc = ? WHERE id = ?', [$krypto->krypter($hemmelighed), $b['id']]);
        } else {
            $hemmelighed = $krypto->dekrypter((string) $r['mfa_secret_enc']);
        }
        return $this->side('totp_opsaet', ['hemmelighed' => Totp::formater($hemmelighed),
            'uri' => Totp::uri($hemmelighed, (string) $b['email'], 'Foreningsregnskab'), 'fejl' => null], $b + ['kun_logout' => true], 'Opsæt totrinslogin');
    }

    private function totpOpsaet(Request $req, array $b): Response
    {
        if ((int) $b['mfa_aktiv'] === 1) {
            return Response::videre('/');
        }
        $r = $this->db->en('SELECT mfa_secret_enc FROM brugere WHERE id = ?', [$b['id']]);
        if (empty($r['mfa_secret_enc'])) {
            return Response::videre('/totp/opsaet');
        }
        $krypto = new Krypto($this->cfg->dataNoegle());
        $hemmelighed = $krypto->dekrypter((string) $r['mfa_secret_enc']);
        $trin = Totp::tjek($hemmelighed, $req->felt('kode'), Ur::nu(), null);
        if ($trin === null) {
            return $this->side('totp_opsaet', ['hemmelighed' => Totp::formater($hemmelighed), 'uri' => Totp::uri($hemmelighed, (string) $b['email'], 'Foreningsregnskab'),
                'fejl' => 'Koden passede ikke. Kontrollér, at telefonens ur er korrekt, og prøv med den nyeste kode.'], $b + ['kun_logout' => true], 'Opsæt totrinslogin', 422);
        }
        $this->db->transaktion(function () use ($b, $trin) {
            $this->db->koer('UPDATE brugere SET mfa_aktiv = 1, mfa_sidste_trin = ? WHERE id = ?', [$trin, $b['id']]);
            $this->sessioner->markerMfaOk((string) $b['session_id']);
            $this->log->skriv('admin', 'totp.aktiveret', 'bruger', (string) $b['id'], (string) $b['id']);
        });
        $this->loginGennemfoert((string) $b['id']);
        return $this->medBesked('/', 'Totrinslogin er slået til.');
    }

    private function logout(Request $req, array $b): Response
    {
        $this->sessioner->tilbagekald((string) $b['session_id']);
        $res = $this->medBesked('/login', 'Du er logget ud.');
        $this->sessioner->slet($req, $res);
        return $res;
    }

    private function glemtSide(Request $req, ?array $b): Response
    {
        return $this->offentligSide($req, 'glemt', [], 'Glemt adgangskode');
    }

    private function glemt(Request $req, ?array $b): Response
    {
        $email = $req->felt('email');
        if (!$this->vagt->erSpaerret($email, $req->ip)) {
            $this->vagt->registrer($email, $req->ip, false); // tæller med, så funktionen ikke kan misbruges til spam
            $this->brugere->glemtAdgangskode($email);
        }
        return $this->medBesked('/login', 'Hvis e-mailen findes, har vi sendt et link til at vælge en ny adgangskode.');
    }

    private function nulstilSide(Request $req, ?array $b): Response
    {
        return $this->offentligSide($req, 'nulstil', ['token' => $req->params['token']], 'Vælg ny adgangskode');
    }

    private function nulstil(Request $req, ?array $b): Response
    {
        try {
            $this->tjekGentagelse($req);
            $this->brugere->nulstilAdgangskode($req->params['token'], (string) ($req->post['adgangskode'] ?? ''));
        } catch (Fejl $f) {
            return $this->offentligSide($req, 'nulstil', ['token' => $req->params['token'], 'fejl' => $f->getMessage()], 'Vælg ny adgangskode', 422);
        }
        return $this->medBesked('/login', 'Din adgangskode er ændret. Log ind med den nye.');
    }

    private function invitationSide(Request $req, ?array $b): Response
    {
        $inv = $this->brugere->invitationFraToken($req->params['token']);
        if ($inv === null) {
            return $this->fejlside(404, 'Invitationen er ugyldig', 'Invitationen er ugyldig eller udløbet. Bed administratoren om en ny.');
        }
        $inviterer = $this->db->en('SELECT navn FROM brugere WHERE id = ?', [$inv['oprettet_af']]);
        return $this->offentligSide($req, 'invitation', ['inv' => $inv, 'inviterer' => $inviterer['navn'] ?? '', 'token' => $req->params['token']], 'Opret adgang');
    }

    private function invitation(Request $req, ?array $b): Response
    {
        $inv = $this->brugere->invitationFraToken($req->params['token']);
        if ($inv === null) {
            return $this->fejlside(404, 'Invitationen er ugyldig', 'Invitationen er ugyldig eller udløbet. Bed administratoren om en ny.');
        }
        try {
            $this->tjekGentagelse($req);
            $this->brugere->accepterInvitation($req->params['token'], (string) ($req->post['adgangskode'] ?? ''));
        } catch (Fejl $f) {
            $inviterer = $this->db->en('SELECT navn FROM brugere WHERE id = ?', [$inv['oprettet_af']]);
            return $this->offentligSide($req, 'invitation', ['inv' => $inv, 'inviterer' => $inviterer['navn'] ?? '', 'token' => $req->params['token'], 'fejl' => $f->getMessage()], 'Opret adgang', 422);
        }
        return $this->medBesked('/login', 'Din adgang er oprettet. Log ind for at fortsætte.');
    }

    private function tjekGentagelse(Request $req): void
    {
        if ((string) ($req->post['adgangskode'] ?? '') !== (string) ($req->post['adgangskode2'] ?? '')) {
            throw new Fejl('De to adgangskoder er ikke ens.');
        }
    }

    // ================================================================ forsider (regnskabsmodulerne bygges i de næste delleverancer)

    private function kassererForside(Request $req, array $b): Response
    {
        return $this->kald('Regnskab::overblik', $req, $b);
    }

    private function formandForside(Request $req, array $b): Response
    {
        return $this->kald('Regnskab::overblik', $req, $b);
    }

    private function revisorForside(Request $req, array $b): Response
    {
        $antal = count($this->brugere->anmodningerTil($b));
        return $this->side('forside_revisor', ['aktiv' => 'Revisionsoverblik', 'antal_anmodninger' => $antal, 'besked' => self::besked($req)], $b, 'Revisionsoverblik');
    }

    private function medlemForside(Request $req, array $b): Response
    {
        return $this->side('forside_medlem', ['aktiv' => 'Økonomisk overblik', 'besked' => self::besked($req)], $b, 'Foreningens økonomi');
    }

    // ================================================================ brugeradministration

    private function adminBrugere(Request $req, array $b): Response
    {
        $brugere = $this->brugere->oversigt();
        $stat = ['i_alt' => count($brugere), 'aktive' => 0, 'deaktiverede' => 0, 'roller' => []];
        foreach ($brugere as $u) {
            $stat[$u['status'] === 'aktiv' ? 'aktive' : 'deaktiverede']++;
            if ($u['rolle']) {
                $stat['roller'][$u['rolle']] = ($stat['roller'][$u['rolle']] ?? 0) + 1;
            }
        }
        $anmodninger = $this->db->alle("SELECT a.*, b.navn AS bruger_navn FROM rolleanmodninger a LEFT JOIN brugere b ON b.id = a.bruger_id
            WHERE a.status = 'afventer' ORDER BY a.anmodet_tid DESC");
        return $this->side('admin_brugere', ['aktiv' => 'Brugere', 'brugere' => $brugere, 'stat' => $stat,
            'invitationer' => $this->brugere->aabneInvitationer(), 'anmodninger' => $anmodninger,
            'besked' => self::besked($req), 'link' => $req->query['link'] ?? null,
            'historik' => $this->log->seneste(['admin'], 15)], $b, 'Brugere');
    }

    private function adminInviter(Request $req, array $b): Response
    {
        try {
            $r = $this->brugere->inviter($b, $req->felt('navn'), $req->felt('email'), $req->felt('rolle'), $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->medBesked('/admin/brugere', 'Fejl: ' . $f->getMessage());
        }
        if ($r['status'] === 'afventer_godkendelse') {
            return $this->medBesked('/admin/brugere', 'Invitationen afventer godkendelse og sendes, når den er godkendt.');
        }
        return $this->medBesked('/admin/brugere', 'Invitationen er sendt.');
    }

    private function adminAnnuller(Request $req, array $b): Response
    {
        $this->brugere->annullerInvitation($b, $req->params['id']);
        return $this->medBesked('/admin/brugere', 'Invitationen er annulleret.');
    }

    private function adminAnmod(Request $req, array $b): Response
    {
        try {
            $this->brugere->anmod($b, $req->felt('type'), $req->params['id'], $req->felt('rolle') ?: null, $req->felt('ny_email') ?: null, $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->medBesked('/admin/brugere', 'Fejl: ' . $f->getMessage());
        }
        return $this->medBesked('/admin/brugere', 'Anmodningen er sendt til godkendelse.');
    }

    private function adminGenaktiver(Request $req, array $b): Response
    {
        try {
            $s = $this->brugere->genaktiver($b, $req->params['id'], $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->medBesked('/admin/brugere', 'Fejl: ' . $f->getMessage());
        }
        return $this->medBesked('/admin/brugere', $s === 'aktiv' ? 'Brugeren er genaktiveret.' : 'Genaktiveringen afventer godkendelse.');
    }

    private function brugerOversigt(Request $req, array $b): Response
    {
        return $this->side('brugere_formand', ['aktiv' => 'Brugere', 'brugere' => $this->brugere->oversigt(), 'besked' => self::besked($req)], $b, 'Brugere');
    }

    private function deaktiver(Request $req, array $b): Response
    {
        $tilbage = $b['rolle'] === 'administrator' ? '/admin/brugere' : '/brugere';
        try {
            $this->brugere->deaktiver($b, $req->params['id'], $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->medBesked($tilbage, 'Fejl: ' . $f->getMessage());
        }
        return $this->medBesked($tilbage, 'Brugeren er deaktiveret og logget ud med det samme.');
    }

    private function godkendelser(Request $req, array $b): Response
    {
        $this->db->koer("UPDATE notifikationer SET laest_tid = ? WHERE bruger_id = ? AND type = 'anmodning' AND laest_tid IS NULL", [Ur::iso(), $b['id']]);
        return $this->side('godkendelser', ['aktiv' => 'Godkendelser', 'anmodninger' => $this->brugere->anmodningerTil($b),
            'besked' => self::besked($req)], $b, 'Godkendelser');
    }

    private function behandl(Request $req, array $b): Response
    {
        $valg = $req->felt('valg');
        if (!in_array($valg, ['godkend', 'afvis'], true)) {
            throw new Forbudt('Ukendt valg.');
        }
        $this->brugere->behandl($b, $req->params['id'], $valg === 'godkend');
        return $this->medBesked('/godkendelser', $valg === 'godkend' ? 'Anmodningen er godkendt.' : 'Anmodningen er afvist.');
    }

    private function adgangslog(Request $req, array $b): Response
    {
        // Administratoren og formanden ser kun administrative og tekniske hændelser (§ 21).
        return $this->side('adgangslog', ['aktiv' => 'Adgangslog', 'raekker' => $this->log->seneste(['admin', 'teknik'], 100),
            'kaede' => $this->log->verificer()], $b, 'Adgangslog');
    }
}
