<?php
declare(strict_types=1);

namespace Regnskab\Kontrol;

use Regnskab\Domaene\Dato;
use Regnskab\Domaene\Kontoudtog;
use Regnskab\Fejl;
use Regnskab\Http\Request;
use Regnskab\Http\Response;
use Regnskab\IkkeFundet;

/** Bankimport og bankafstemning (§ 8). */
final class Bank extends Grund
{
    public function oversigt(Request $req, array $b): Response
    {
        $aar = $this->app->valgtAar($req);
        $konti = $this->app->bank->konti();
        $valgt = null;
        foreach ($konti as $k) {
            if ($k['id'] === ($req->query['konto'] ?? '') || $valgt === null) {
                $valgt = $k;
            }
        }
        $data = ['aktiv' => 'Bankafstemning', 'konti' => $konti, 'konto' => $valgt, 'aar' => $aar,
            'aktivkonti' => $this->app->kontoplan->afType(['aktiv']), 'regnskabskonti' => $this->app->kontoplan->afType(['indtaegt', 'udgift']),
            'filter' => (string) ($req->query['vis'] ?? 'uafstemte'), 'bakke' => $this->app->bilag->bakke()];
        if ($valgt && $aar) {
            $prDato = min(Dato::idag(), (string) $aar['slutdato']);
            if (is_string($req->query['pr'] ?? null) && $req->query['pr'] !== '') {
                try {
                    $prDato = Dato::tilIso($req->query['pr']);
                } catch (Fejl) {
                }
            }
            $data['pr_dato'] = $prDato;
            $data['o'] = $this->app->bank->oversigt($valgt, $aar, $prDato);
            $data['bev'] = $this->app->bank->bevaegelser((string) $valgt['id'], (string) $aar['startdato'], (string) $aar['slutdato'], $data['filter'] === 'alle' ? '' : ($data['filter'] === 'afstemte' ? 'afstemt' : 'uafstemt'));
            $data['forslag'] = $this->app->bank->forslag($valgt, (string) $aar['startdato'], (string) $aar['slutdato']);
            $data['umatchede'] = $data['o']['umatchede_posteringer'];
            $data['importer'] = $this->app->db->alle('SELECT i.*, u.navn AS af FROM bankimporter i JOIN brugere u ON u.id = i.importeret_af WHERE i.bankkonto_id = ? ORDER BY i.importeret_tid DESC LIMIT 5', [$valgt['id']]);
        }
        return $this->side($req, $b, 'bank', $data, 'Bankafstemning');
    }

    public function opretKonto(Request $req, array $b): Response
    {
        try {
            $this->app->bank->opretKonto($b, $req->felt('navn'), $req->felt('konto_id'), $req->felt('kontonr'));
        } catch (Fejl $f) {
            return $this->fejl('/bank', $f);
        }
        return $this->tilbage('/bank', 'Bankkontoen er oprettet.');
    }

    /** Trin 1: kontoudtoget gemmes som dokumentation, og brugeren sendes videre til kolonnevalg. */
    public function upload(Request $req, array $b): Response
    {
        $konto = $this->app->bank->konto($req->felt('bankkonto_id'));
        $fil = $req->uploads('fil')[0] ?? null;
        if ($fil === null || $fil['fejl'] === UPLOAD_ERR_NO_FILE) {
            return $this->tilbage('/bank?konto=' . $konto['id'], 'Fejl: Vælg en fil.');
        }
        try {
            $raekker = Kontoudtog::laes($fil['sti'], $fil['navn']);
            if (count($raekker) < 1) {
                throw new Fejl('Filen indeholder ingen rækker.');
            }
            // Kontoudtog er tekst/regneark – gemmes som originalt dokument uden om bilagsbakken
            $id = $this->gemKontoudtog($b, $fil);
        } catch (Fejl $f) {
            return $this->fejl('/bank?konto=' . $konto['id'], $f);
        }
        return Response::videre("/bank/import/$id?konto=" . rawurlencode((string) $konto['id']));
    }

    /** Trin 2: kolonnevalg og forhåndsvisning. */
    public function importSide(Request $req, array $b): Response
    {
        [$konto, $fil, $raekker] = $this->importData($req);
        $profil = $this->profilFraForm($req->query, $this->app->bank->profil($konto, $raekker));
        $vis = $this->app->bank->forhaandsvis($konto, $raekker, $profil);
        return $this->side($req, $b, 'bank_import', ['aktiv' => 'Bankafstemning', 'konto' => $konto, 'fil' => $fil, 'raa' => array_slice($raekker, 0, 6),
            'antal_kolonner' => max(array_map('count', $raekker)), 'profil' => $profil, 'vis' => $vis], 'Importer kontoudtog');
    }

    /** Trin 3: import af de valgte rækker. */
    public function importer(Request $req, array $b): Response
    {
        [$konto, $fil, $raekker] = $this->importData($req);
        $profil = $this->profilFraForm($req->post, $this->app->bank->profil($konto, $raekker));
        try {
            $r = $this->app->bank->importer($b, $konto, (string) $fil['id'], $raekker, $profil, array_map('intval', $req->liste('raekker')));
        } catch (Fejl $f) {
            return $this->fejl("/bank/import/{$fil['id']}?konto={$konto['id']}", $f);
        }
        return $this->tilbage('/bank?konto=' . $konto['id'], "{$r['importeret']} bevægelser importeret. {$r['sprunget_over']} sprunget over (dubletter, fejl eller fravalgt).");
    }

    public function match(Request $req, array $b): Response
    {
        $bev = $this->app->bank->bevaegelse($req->felt('bevaegelse_id'));
        try {
            $this->app->bank->godkendMatch($b, (string) $bev['id'], $req->liste('posteringer'), $req->felt('metode') === 'manuel' ? 'manuel' : 'forslag');
        } catch (Fejl $f) {
            return $this->fejl('/bank?konto=' . $bev['bankkonto_id'], $f);
        }
        return $this->tilbage('/bank?konto=' . $bev['bankkonto_id'], 'Bevægelsen er afstemt.');
    }

    public function masse(Request $req, array $b): Response
    {
        $konto = $this->app->bank->konto($req->felt('bankkonto_id'));
        $aar = $this->kraevAar($req);
        $n = $this->app->bank->godkendSikre($b, $konto, (string) $aar['startdato'], (string) $aar['slutdato'], $req->liste('bev'));
        $valgt = count($req->liste('bev'));
        return $this->tilbage('/bank?konto=' . $konto['id'], "$n af $valgt match godkendt." . ($n < $valgt ? ' De øvrige var ikke sikre nok til massegodkendelse og skal godkendes enkeltvis.' : ''));
    }

    public function bogfoer(Request $req, array $b): Response
    {
        $bev = $this->app->bank->bevaegelse($req->params['id']);
        try {
            $bilag = $req->liste('bilag_ids');
            foreach ($req->uploads('filer') as $fil) {
                if ($fil['fejl'] !== UPLOAD_ERR_NO_FILE) {
                    $bilag[] = $this->app->bilag->gem($b, $fil);
                }
            }
            $pid = $this->app->bank->bogfoerFraBevaegelse($b, (string) $bev['id'], $req->felt('konto_id'), $req->felt('beskrivelse'), $bilag);
        } catch (Fejl $f) {
            return $this->fejl('/bank?konto=' . $bev['bankkonto_id'], $f);
        }
        $p = $this->app->bogf->hent($pid);
        return $this->tilbage('/bank?konto=' . $bev['bankkonto_id'], "Bogført som bilag {$p['bilagsnummer']} og afstemt.");
    }

    public function ophaev(Request $req, array $b): Response
    {
        $bev = $this->app->bank->bevaegelse($req->params['id']);
        $this->app->bank->ophaevMatch($b, (string) $bev['id'], $req->felt('begrundelse'));
        return $this->tilbage('/bank?konto=' . $bev['bankkonto_id'] . '&vis=uafstemte', 'Afstemningen er ophævet.');
    }

    public function afstem(Request $req, array $b): Response
    {
        $konto = $this->app->bank->konto($req->felt('bankkonto_id'));
        try {
            $aar = $this->kraevAar($req);
            $this->app->bank->registrerAfstemning($b, $konto, $aar, Dato::tilIso($req->felt('pr_dato')), $req->felt('forklaring'));
        } catch (Fejl $f) {
            return $this->fejl('/bank?konto=' . $konto['id'], $f);
        }
        return $this->tilbage('/bank?konto=' . $konto['id'], 'Bankafstemningen er registreret.');
    }

    // ================================================================ hjælpere

    /** @return array{0:array<string,mixed>,1:array<string,mixed>,2:list<list<string>>} */
    private function importData(Request $req): array
    {
        $konto = $this->app->bank->konto((string) ($req->query['konto'] ?? $req->felt('bankkonto_id')));
        $fil = $this->app->bilag->hent($req->params['id']);
        if ($fil['dokumenttype'] !== 'kontoudtog') {
            throw new IkkeFundet();
        }
        if ((int) $this->app->db->vaerdi('SELECT COUNT(*) FROM bankimporter WHERE kildefil_bilag_id = ?', [$fil['id']]) > 0) {
            throw new Fejl('Denne fil er allerede importeret. Upload kontoudtoget igen, hvis du vil importere nye bevægelser.');
        }
        return [$konto, $fil, Kontoudtog::laes($this->app->bilag->filsti($fil), (string) $fil['filnavn'])];
    }

    /** @param array<string,mixed> $kilde @param array<string,mixed> $standard @return array<string,mixed> */
    private function profilFraForm(array $kilde, array $standard): array
    {
        $p = $standard;
        foreach (['overskrift', 'dato', 'tekst', 'beloeb', 'ind', 'ud', 'saldo', 'reference'] as $k) {
            if (array_key_exists($k, $kilde) && is_string($kilde[$k])) {
                $p[$k] = $kilde[$k] === '' ? '' : (int) $kilde[$k];
            }
        }
        if (array_key_exists('beloebstype', $kilde)) {
            if ($kilde['beloebstype'] === 'en') {
                $p['ind'] = $p['ud'] = '';
                if ($p['beloeb'] === '') {
                    $p['beloeb'] = 2;
                }
            } else {
                $p['beloeb'] = '';
            }
        }
        return $p;
    }

    private function gemKontoudtog(array $b, array $fil): string
    {
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($fil['sti']) ?: '';
        if (!in_array($mime, ['text/plain', 'text/csv', 'application/csv', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'], true)) {
            throw new Fejl('Kontoudtog skal være en CSV- eller Excel-fil (.xlsx).');
        }
        if (!is_uploaded_file($fil['sti']) && $this->app->cfg->get('miljoe') !== 'test') {
            throw new Fejl('Ugyldig fil.');
        }
        $id = \Regnskab\Db::uuid();
        $noegle = 'kontoudtog/' . gmdate('Y/m', \Regnskab\Ur::nu()) . '/' . $id;
        $maal = rtrim((string) $this->app->cfg->get('privat_mappe'), '/') . '/' . $noegle;
        @mkdir(dirname($maal), 0700, true);
        if (!(is_uploaded_file($fil['sti']) ? move_uploaded_file($fil['sti'], $maal) : copy($fil['sti'], $maal))) {
            throw new \RuntimeException('Kunne ikke gemme kontoudtog');
        }
        $erXlsx = str_starts_with((string) file_get_contents($maal, false, null, 0, 4), "PK\x03\x04");
        $this->app->db->indsaet('bilag', ['id' => $id, 'fil_noegle' => $noegle, 'filnavn' => mb_substr(basename($fil['navn']), 0, 150),
            'mimetype' => $erXlsx ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' : 'text/csv',
            'stoerrelse_bytes' => filesize($maal), 'sha256' => hash_file('sha256', $maal), 'dokumenttype' => 'kontoudtog',
            'beskrivelse' => $erXlsx ? 'Kontoudtog (Excel)' : 'Kontoudtog (CSV)', 'status' => 'afventer', 'uploadet_tid' => \Regnskab\Ur::iso(), 'uploadet_af' => $b['id']]);
        $this->app->log->skriv('regnskab', 'kontoudtog.uploadet', 'bilag', $id, (string) $b['id'], null, ['filnavn' => $fil['navn']]);
        return $id;
    }
}
