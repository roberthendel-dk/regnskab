<?php
declare(strict_types=1);

namespace Regnskab\Kontrol;

use Regnskab\Fejl;
use Regnskab\Http\Request;
use Regnskab\Http\Response;

/** Overblik, regnskabsår og kontoplan. */
final class Regnskab extends Grund
{
    public function overblik(Request $req, array $b): Response
    {
        $aar = $this->app->valgtAar($req);
        $data = ['aktiv' => 'Overblik', 'aar' => $aar, 'antal_anmodninger' => $b['rolle'] === 'formand' ? count($this->app->brugere->anmodningerTil($b)) : 0];
        if ($aar) {
            $db = $this->app->db;
            $data['tal'] = $this->app->bogf->nogletal((string) $aar['id']);
            $data['bankkonti'] = array_map(fn ($k) => $k + ['saldo' => $this->app->bogf->saldo((string) $k['konto_id'], (string) $aar['id'])], $this->app->bank->konti());
            $kasse = $db->vaerdi("SELECT id FROM konti WHERE systemrolle = 'kasse'");
            $data['kasse'] = $kasse ? $this->app->bogf->saldo((string) $kasse, (string) $aar['id']) : 0;
            $data['uden_bilag'] = (int) $db->vaerdi("SELECT COUNT(*) FROM posteringer p WHERE p.regnskabsaar_id = ? AND p.status = 'bogfoert'
                AND p.type NOT IN ('aabningsbalance','aarsafslutning') AND NOT EXISTS (SELECT 1 FROM bilagsrelationer r WHERE r.postering_id = p.id AND r.fjernet_tid IS NULL)", [$aar['id']]);
            $data['uafstemte'] = (int) $db->vaerdi("SELECT COUNT(*) FROM bankbevaegelser WHERE status = 'uafstemt' AND dato >= ? AND dato <= ?", [$aar['startdato'], $aar['slutdato']]);
            $data['kladder'] = (int) $db->vaerdi("SELECT COUNT(*) FROM posteringer WHERE regnskabsaar_id = ? AND status = 'kladde'", [$aar['id']]);
            $data['i_bakken'] = count($this->app->bilag->bakke());
            $data['seneste'] = array_slice($this->app->bogf->liste(['aar_id' => $aar['id'], 'status' => 'bogfoert']), 0, 8);
            $gaeld = (int) $db->vaerdi("SELECT COALESCE(SUM(l.kredit_oere - l.debet_oere), 0) FROM posteringslinjer l JOIN posteringer p ON p.id = l.postering_id
                JOIN konti k ON k.id = l.konto_id WHERE p.regnskabsaar_id = ? AND p.status = 'bogfoert' AND k.type = 'passiv'
                AND (k.systemrolle IS NULL OR k.systemrolle NOT IN ('egenkapital','aarets_resultat'))", [$aar['id']]);
            $data['egenkapital'] = $data['tal']['aktiver'] - $gaeld;
            $data['seneste_afstemning'] = $db->vaerdi('SELECT MAX(pr_dato) FROM bankafstemninger WHERE regnskabsaar_id = ?', [$aar['id']]);
        }
        return $this->side($req, $b, 'overblik', $data, $b['rolle'] === 'formand' ? 'Økonomisk overblik' : 'Overblik');
    }

    public function aar(Request $req, array $b): Response
    {
        return $this->side($req, $b, 'regnskabsaar', ['aktiv' => 'Regnskabsår', 'alle' => $this->app->aar->alle()], 'Regnskabsår');
    }

    public function opretAar(Request $req, array $b): Response
    {
        try {
            $this->app->aar->opret($b, $req->felt('navn'), $req->felt('start'), $req->felt('slut'));
        } catch (Fejl $f) {
            return $this->fejl('/regnskabsaar', $f);
        }
        return $this->tilbage('/regnskabsaar', 'Regnskabsåret er oprettet.');
    }

    public function kontoplan(Request $req, array $b): Response
    {
        $aar = $this->app->valgtAar($req);
        $konti = $this->app->kontoplan->alle();
        foreach ($konti as &$k) {
            $k['saldo'] = $aar ? $this->app->bogf->saldo((string) $k['id'], (string) $aar['id']) : 0;
        }
        unset($k);
        return $this->side($req, $b, 'kontoplan', ['aktiv' => 'Kontoplan', 'konti' => $konti, 'historik' => $this->app->kontoplan->historik(),
            'vis_inaktive' => ($req->query['inaktive'] ?? '') === '1'], 'Kontoplan');
    }

    public function opretKonto(Request $req, array $b): Response
    {
        try {
            $this->app->kontoplan->opret($b, $req->felt('nummer'), $req->felt('navn'), $req->felt('type'), $req->felt('betalingskonto') === '1');
        } catch (Fejl $f) {
            return $this->fejl('/kontoplan', $f);
        }
        return $this->tilbage('/kontoplan', 'Kontoen er oprettet.');
    }

    public function retKonto(Request $req, array $b): Response
    {
        try {
            $this->app->kontoplan->ret($b, $req->params['id'], $req->felt('nummer'), $req->felt('navn'));
        } catch (Fejl $f) {
            return $this->fejl('/kontoplan', $f);
        }
        return $this->tilbage('/kontoplan', 'Kontoen er gemt. Ændringen er registreret i historikken.');
    }

    public function aktivKonto(Request $req, array $b): Response
    {
        try {
            $this->app->kontoplan->saetAktiv($b, $req->params['id'], $req->felt('aktiv') === '1');
        } catch (Fejl $f) {
            return $this->fejl('/kontoplan', $f);
        }
        return $this->tilbage('/kontoplan', $req->felt('aktiv') === '1' ? 'Kontoen er genaktiveret.' : 'Kontoen er deaktiveret. Den bevares i historiske rapporter.');
    }

    public function flytKonto(Request $req, array $b): Response
    {
        $this->app->kontoplan->flyt($b, $req->params['id'], $req->felt('retning') === 'op' ? -1 : 1);
        return Response::videre('/kontoplan');
    }
}
