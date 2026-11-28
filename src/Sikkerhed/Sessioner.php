<?php
declare(strict_types=1);

namespace Regnskab\Sikkerhed;

use Regnskab\Config;
use Regnskab\Db;
use Regnskab\Http\Request;
use Regnskab\Http\Response;
use Regnskab\Ur;

/**
 * Sessioner gemt i databasen. Cookien indeholder et tilfældigt token; kun hashen gemmes.
 * Bruger og aktiv rolle slås op ved HVER anmodning, så deaktivering virker øjeblikkeligt.
 */
final class Sessioner
{
    public function __construct(private Db $db, private Config $cfg)
    {
    }

    public function cookieNavn(bool $https): string
    {
        return $this->sikker($https) ? '__Host-regnskab' : 'regnskab_session';
    }

    public function sikker(bool $https): bool
    {
        return $this->cfg->erDrift() || $https;
    }

    /** @return array<string,mixed>|null session + bruger + aktiv rolle */
    public function hent(Request $req): ?array
    {
        $token = $req->cookies[$this->cookieNavn($req->https)] ?? null;
        if (!is_string($token) || $token === '') {
            return null;
        }
        $s = $this->db->en(
            "SELECT s.id AS session_id, s.mfa_ok, s.csrf, s.sidst_aktiv_tid, s.udloeber_tid,
                    b.id, b.email, b.navn, b.status, b.mfa_aktiv, br.rolle_kode AS rolle
             FROM sessioner s
             JOIN brugere b ON b.id = s.bruger_id
             LEFT JOIN brugerroller br ON br.bruger_id = b.id AND br.gyldig_til IS NULL
             WHERE s.id = ? AND s.tilbagekaldt_tid IS NULL",
            [Krypto::tokenHash($token)]
        );
        if ($s === null || $s['status'] !== 'aktiv') {
            return null;
        }
        $nu = Ur::nu();
        $inaktivMin = Adgang::erFoelsom((string) $s['rolle'])
            ? (int) $this->cfg->get('session_inaktiv_min_tillid')
            : (int) $this->cfg->get('session_inaktiv_min_medlem');
        if (strtotime((string) $s['udloeber_tid']) < $nu || strtotime((string) $s['sidst_aktiv_tid']) + $inaktivMin * 60 < $nu) {
            $this->tilbagekald((string) $s['session_id']);
            return null;
        }
        $this->db->koer('UPDATE sessioner SET sidst_aktiv_tid = ? WHERE id = ?', [Ur::iso(), $s['session_id']]);
        return $s;
    }

    /** Ny session efter korrekt adgangskode. mfa_ok sættes, når totrinskoden er tastet. */
    public function opret(string $brugerId, bool $mfaOk, Request $req, Response $res): void
    {
        [$token, $hash] = Krypto::token();
        $nu = Ur::nu();
        $this->db->indsaet('sessioner', [
            'id' => $hash,
            'bruger_id' => $brugerId,
            'mfa_ok' => $mfaOk ? 1 : 0,
            'csrf' => bin2hex(random_bytes(32)),
            'oprettet_tid' => Ur::iso($nu),
            'sidst_aktiv_tid' => Ur::iso($nu),
            'udloeber_tid' => Ur::iso($nu + 12 * 3600),
        ]);
        $res->cookie($this->cookieNavn($req->https), $token, 0, $this->sikker($req->https));
    }

    public function markerMfaOk(string $sessionId): void
    {
        $this->db->koer('UPDATE sessioner SET mfa_ok = 1, csrf = ? WHERE id = ?', [bin2hex(random_bytes(32)), $sessionId]);
    }

    public function tilbagekald(string $sessionId): void
    {
        $this->db->koer('UPDATE sessioner SET tilbagekaldt_tid = ? WHERE id = ? AND tilbagekaldt_tid IS NULL', [Ur::iso(), $sessionId]);
    }

    public function tilbagekaldAlle(string $brugerId): void
    {
        $this->db->koer('UPDATE sessioner SET tilbagekaldt_tid = ? WHERE bruger_id = ? AND tilbagekaldt_tid IS NULL', [Ur::iso(), $brugerId]);
    }

    public function slet(Request $req, Response $res): void
    {
        $res->cookie($this->cookieNavn($req->https), '', -1, $this->sikker($req->https));
    }
}
