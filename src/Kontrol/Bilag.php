<?php
declare(strict_types=1);

namespace Regnskab\Kontrol;

use Regnskab\Domaene\Beloeb;
use Regnskab\Fejl;
use Regnskab\Http\Request;
use Regnskab\Http\Response;

/** Bilagsbakke, bilagsarkiv og visning af originale bilag (§ 7). */
final class Bilag extends Grund
{
    public function liste(Request $req, array $b): Response
    {
        $aar = $this->app->valgtAar($req);
        $fane = (string) ($req->query['fane'] ?? ($b['rolle'] === 'kasserer' ? 'bakke' : 'arkiv'));
        $data = ['aktiv' => 'Bilag', 'fane' => $fane, 'bakke' => $this->app->bilag->bakke(),
            'soeg' => (string) ($req->query['soeg'] ?? ''), 'doktype' => (string) ($req->query['type'] ?? '')];
        $data['arkiv'] = $aar && $fane === 'arkiv' ? $this->app->bilag->arkiv((string) $aar['id'], $data['soeg'], $data['doktype']) : [];
        $data['uden'] = $aar ? $this->app->bogf->liste(['aar_id' => $aar['id'], 'status' => 'bogfoert', 'bilag' => 'uden']) : [];
        $data['uden'] = array_values(array_filter($data['uden'], static fn ($r) => !in_array($r['type'], ['aabningsbalance', 'aarsafslutning'], true)));
        return $this->side($req, $b, 'bilag', $data, 'Bilag');
    }

    public function upload(Request $req, array $b): Response
    {
        $antal = 0;
        $fejl = [];
        $beloeb = null;
        try {
            if ($req->felt('beloeb') !== '') {
                $beloeb = Beloeb::tilOere($req->felt('beloeb'));
            }
        } catch (Fejl $f) {
            $fejl[] = $f->getMessage();
        }
        foreach ($req->uploads('filer') as $fil) {
            if ($fil['fejl'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                $this->app->bilag->gem($b, $fil, $req->felt('dokumenttype') ?: 'kvittering', $req->felt('beskrivelse'), $beloeb);
                $antal++;
            } catch (Fejl $f) {
                $fejl[] = $f->getMessage();
            }
        }
        if ($antal === 0 && !$fejl) {
            $fejl[] = 'Vælg mindst én fil.';
        }
        $tekst = ($antal ? "$antal bilag lagt i bilagsbakken." : '') . ($fejl ? ' ' . implode(' ', $fejl) : '');
        return $this->tilbage('/bilag?fane=bakke', ($fejl && !$antal ? 'Fejl: ' : '') . trim($tekst));
    }

    public function vis(Request $req, array $b): Response
    {
        $bilag = $this->app->bilag->hent($req->params['id']);
        if ($bilag['original_bilag_id'] !== null) {
            throw new \Regnskab\IkkeFundet();
        }
        $poster = $this->app->db->alle('SELECT p.id, p.bilagsnummer, p.dato, p.beskrivelse, p.status, r.fjernet_tid, r.fjernet_begrundelse
            FROM bilagsrelationer r JOIN posteringer p ON p.id = r.postering_id WHERE r.bilag_id = ? ORDER BY r.tilknyttet_tid', [$bilag['id']]);
        return $this->side($req, $b, 'bilag_vis', ['aktiv' => 'Bilag', 'bilag' => $bilag, 'poster' => $poster], $bilag['filnavn']);
    }

    /** Originalfilen udleveres kun efter rettighedstjek – aldrig via et offentligt link (§ 7). */
    public function fil(Request $req, array $b): Response
    {
        $bilag = $this->app->bilag->hent($req->params['id']);
        $sti = $this->app->bilag->filsti($bilag);
        $inline = ($req->query['vis'] ?? '') === '1' && $bilag['mimetype'] !== 'image/heic';
        $res = new Response(200, (string) file_get_contents($sti));
        $res->headers['Content-Type'] = (string) $bilag['mimetype'];
        $res->headers['Content-Disposition'] = ($inline ? 'inline' : 'attachment') . '; filename="' . addcslashes((string) $bilag['filnavn'], '"\\') . '"';
        // Må kun vises indlejret på systemets egne sider
        $res->headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; frame-ancestors 'self'; sandbox";
        $res->headers['X-Frame-Options'] = 'SAMEORIGIN';
        $res->headers['Cache-Control'] = 'private, no-store';
        return $res;
    }

    public function slet(Request $req, array $b): Response
    {
        try {
            $this->app->bilag->slet($b, $req->params['id']);
        } catch (Fejl $f) {
            return $this->fejl('/bilag?fane=bakke', $f);
        }
        return $this->tilbage('/bilag?fane=bakke', 'Bilaget er slettet.');
    }
}
