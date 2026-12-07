<?php
declare(strict_types=1);

namespace Regnskab\Kontrol;

use Regnskab\Domaene\Beloeb;
use Regnskab\Domaene\Bogfoering;
use Regnskab\Domaene\Dato;
use Regnskab\Fejl;
use Regnskab\Http\Request;
use Regnskab\Http\Response;

/** Bogføring og posteringsoversigt (§ 6). */
final class Posteringer extends Grund
{
    private const FILTRE = ['soeg', 'fra', 'til', 'konto_id', 'min', 'max', 'bilag', 'afstemning', 'status', 'sorter'];

    // ================================================================ oversigt

    public function liste(Request $req, array $b): Response
    {
        $aar = $this->app->valgtAar($req);
        $f = $this->filtre($req);
        $raekker = [];
        $fejl = null;
        if ($aar) {
            try {
                $raekker = $this->app->bogf->liste(['aar_id' => $aar['id']] + $f);
            } catch (Fejl $e) {
                $fejl = $e->getMessage();
            }
        }
        return $this->side($req, $b, 'posteringer', ['aktiv' => 'Posteringer', 'raekker' => $raekker, 'f' => $f, 'fejl' => $fejl,
            'konti' => $this->app->kontoplan->alle(), 'bakke' => $this->app->bilag->bakke()], 'Posteringer');
    }

    /** CSV til Excel: semikolon, UTF-8 med BOM, danske decimaler (§ 6.1 "Eksport af filtrerede posteringer"). */
    public function eksport(Request $req, array $b): Response
    {
        $aar = $this->kraevAar($req);
        $raekker = $this->app->bogf->liste(['aar_id' => $aar['id']] + $this->filtre($req));
        $ids = array_filter(explode(',', (string) ($req->query['ids'] ?? '')));
        if ($ids) {
            $raekker = array_values(array_filter($raekker, static fn ($r) => in_array($r['id'], $ids, true)));
        }
        $ud = fopen('php://temp', 'w+');
        fwrite($ud, "\xEF\xBB\xBF");
        fputcsv($ud, ['Bilagsnummer', 'Dato', 'Beskrivelse', 'Modpart', 'Kontonummer', 'Kontonavn', 'Indtægt', 'Udgift', 'Beløb', 'Bilag', 'Afstemning', 'Status'], ';', '"', '');
        foreach ($raekker as $r) {
            fputcsv($ud, [$r['bilagsnummer'] ?? 'kladde', Dato::vis($r['dato']), $r['beskrivelse'], $r['modpart'] ?? '', $r['hovedkonto']['nummer'] ?? '', $r['hovedkonto']['navn'] ?? '',
                (int) $r['indtaegt'] ? Beloeb::csv((int) $r['indtaegt']) : '', (int) $r['udgift'] ? Beloeb::csv((int) $r['udgift']) : '', Beloeb::csv((int) $r['beloeb']),
                (int) $r['antal_bilag'] > 0 ? 'Ja' : 'Mangler', ['afstemt' => 'Afstemt', 'uafstemt' => 'Uafstemt', 'ikke_bank' => ''][$r['afstemning']], $r['status'] === 'kladde' ? 'Kladde' : 'Bogført'], ';', '"', '');
        }
        rewind($ud);
        $res = new Response(200, (string) stream_get_contents($ud));
        $res->headers['Content-Type'] = 'text/csv; charset=utf-8';
        $res->headers['Content-Disposition'] = 'attachment; filename="posteringer-' . $aar['navn'] . '.csv"';
        $this->app->log->skriv('regnskab', 'posteringer.eksporteret', 'regnskabsaar', (string) $aar['id'], (string) $b['id'], null, ['antal' => count($raekker)]);
        return $res;
    }

    // ================================================================ ny / ret

    public function ny(Request $req, array $b): Response
    {
        $type = (string) ($req->query['type'] ?? 'udgift');
        $forvalgt = array_filter(explode(',', (string) ($req->query['bilag'] ?? '')));
        return $this->formular($req, $b, $type, ['dato' => Dato::vis(Dato::idag()), 'bilag_ids' => $forvalgt], null);
    }

    public function opret(Request $req, array $b): Response
    {
        $type = $req->felt('formtype');
        $bogfoer = in_array($req->felt('handling'), ['bogfoer', 'bogfoer_naeste'], true);
        try {
            $bilagIds = $this->uploadOgBilag($req, $b);
            [$posttype, $d, $linjer] = $this->bygLinjer($req, $type);
            $d['bilag_ids'] = $bilagIds;
            $id = $this->app->bogf->opret($b, $posttype, $d, $linjer, $bogfoer);
        } catch (Fejl $f) {
            return $this->formular($req, $b, $type, $req->post + ['bilag_ids' => $req->liste('bilag_ids')], $f->getMessage(), 422);
        }
        $p = $this->app->bogf->hent($id);
        $tekst = $bogfoer ? "Bogført som bilag {$p['bilagsnummer']}." : 'Gemt som kladde.';
        if ($req->felt('handling') === 'bogfoer_naeste') {
            return $this->tilbage('/posteringer/ny?type=' . rawurlencode($type), $tekst);
        }
        return $this->tilbage("/posteringer/$id", $tekst);
    }

    public function retSide(Request $req, array $b): Response
    {
        $p = $this->app->bogf->hent($req->params['id']);
        if ($p['status'] !== 'kladde') {
            return $this->tilbage("/posteringer/{$p['id']}", 'Fejl: Bogførte posteringer kan ikke ændres. Brug "Ret med rettelsespostering".');
        }
        $linjer = $this->app->bogf->linjer((string) $p['id']);
        [$type, $data] = $this->tilFormular($p, $linjer);
        return $this->formular($req, $b, $type, $data, null, 200, $p);
    }

    public function ret(Request $req, array $b): Response
    {
        $p = $this->app->bogf->hent($req->params['id']);
        $type = $req->felt('formtype');
        try {
            [$posttype, $d, $linjer] = $this->bygLinjer($req, $type);
            $this->app->bogf->retKladde($b, (string) $p['id'], $posttype, $d, $linjer);
            if ($req->felt('handling') === 'bogfoer') {
                $this->app->bogf->bogfoer($b, (string) $p['id']);
            }
        } catch (Fejl $f) {
            return $this->formular($req, $b, $type, $req->post, $f->getMessage(), 422, $p);
        }
        return $this->tilbage("/posteringer/{$p['id']}", $req->felt('handling') === 'bogfoer' ? 'Kladden er bogført.' : 'Kladden er gemt.');
    }

    private function formular(Request $req, array $b, string $type, array $data, ?string $fejl, int $status = 200, ?array $kladde = null): Response
    {
        $kp = $this->app->kontoplan;
        $titler = ['indtaegt' => 'Registrer indtægt', 'udgift' => 'Registrer udgift', 'tilbagebetaling' => 'Registrer tilbagebetaling',
            'overfoersel' => 'Overførsel mellem egne konti', 'sammensat' => 'Sammensat postering'];
        if (!isset($titler[$type])) {
            $type = 'udgift';
        }
        return $this->side($req, $b, 'postering_form', ['aktiv' => 'Posteringer', 'type' => $type, 'v' => $data, 'fejl' => $fejl, 'kladde' => $kladde,
            'indtaegtskonti' => $kp->afType(['indtaegt']), 'udgiftskonti' => $kp->afType(['udgift']), 'betalingskonti' => $kp->betalingskonti(),
            'alle_konti' => $kp->alle(false), 'bakke' => $this->app->bilag->bakke()], $kladde ? 'Redigér kladde' : $titler[$type], $status);
    }

    /** @return array{0:string,1:array<string,mixed>,2:list<array<string,mixed>>} [posteringstype, data, linjer] */
    private function bygLinjer(Request $req, string $formtype): array
    {
        $d = ['dato' => $req->felt('dato'), 'beskrivelse' => $req->felt('beskrivelse'), 'modpart' => $req->felt('modpart'), 'bemaerkning' => $req->felt('bemaerkning')];
        switch ($formtype) {
            case 'indtaegt':
            case 'udgift':
            case 'tilbagebetaling':
                $retning = $formtype === 'indtaegt' ? 'ind' : ($formtype === 'udgift' ? 'ud' : ($req->felt('retning') === 'ud' ? 'ud' : 'ind'));
                $beloeb = $this->oere($req, 'beloeb');
                $konto = $req->felt('konto_id');
                $bet = $req->felt('betalingskonto_id');
                if ($konto === '' || $bet === '') {
                    throw new Fejl('Vælg både regnskabskonto og betalingskonto.');
                }
                if ((int) $this->app->db->vaerdi('SELECT er_betalingskonto FROM konti WHERE id = ?', [$bet]) !== 1) {
                    throw new Fejl('Vælg en betalingskonto (bank eller kontanter).');
                }
                $linjer = $retning === 'ind'
                    ? [['konto_id' => $bet, 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $konto, 'debet' => 0, 'kredit' => $beloeb]]
                    : [['konto_id' => $konto, 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $bet, 'debet' => 0, 'kredit' => $beloeb]];
                return [$formtype, $d, $linjer];
            case 'overfoersel':
                $beloeb = $this->oere($req, 'beloeb');
                $fra = $req->felt('fra_id');
                $til = $req->felt('til_id');
                if ($fra === '' || $til === '' || $fra === $til) {
                    throw new Fejl('Vælg to forskellige konti.');
                }
                return ['overfoersel', $d, [['konto_id' => $til, 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $fra, 'debet' => 0, 'kredit' => $beloeb]]];
            case 'sammensat':
                $konti = (array) ($req->post['linje_konto'] ?? []);
                $debet = (array) ($req->post['linje_debet'] ?? []);
                $kredit = (array) ($req->post['linje_kredit'] ?? []);
                $linjer = [];
                foreach ($konti as $i => $k) {
                    $dv = trim((string) ($debet[$i] ?? ''));
                    $kv = trim((string) ($kredit[$i] ?? ''));
                    if ((string) $k === '' && $dv === '' && $kv === '') {
                        continue;
                    }
                    if ((string) $k === '') {
                        throw new Fejl('Vælg en konto på hver linje.');
                    }
                    $linjer[] = ['konto_id' => (string) $k, 'debet' => $dv === '' ? 0 : Beloeb::tilOere($dv), 'kredit' => $kv === '' ? 0 : Beloeb::tilOere($kv)];
                }
                $sub = $req->felt('undertype');
                return [in_array($sub, ['manuel', 'aabningsbalance'], true) ? $sub : 'manuel', $d, $linjer];
        }
        throw new Fejl('Ukendt formular.');
    }

    /** Kladde → formularværdier. Simple posteringer vises som indtægt/udgift, resten som sammensat. */
    private function tilFormular(array $p, array $linjer): array
    {
        $v = ['dato' => Dato::vis((string) $p['dato']), 'beskrivelse' => $p['beskrivelse'], 'modpart' => $p['modpart'], 'bemaerkning' => $p['interne_bemaerkninger']];
        $betaling = array_values(array_filter($linjer, fn ($l) => (int) $this->app->db->vaerdi('SELECT er_betalingskonto FROM konti WHERE id = ?', [$l['konto_id']]) === 1));
        $andre = array_values(array_filter($linjer, fn ($l) => !in_array($l, $betaling, true)));
        if (count($linjer) === 2 && count($betaling) === 1 && in_array($p['type'], ['indtaegt', 'udgift', 'tilbagebetaling'], true)) {
            $ind = (int) $betaling[0]['debet_oere'] > 0;
            return [$p['type'], $v + ['beloeb' => Beloeb::vis((int) ($betaling[0]['debet_oere'] ?: $betaling[0]['kredit_oere'])),
                'konto_id' => $andre[0]['konto_id'], 'betalingskonto_id' => $betaling[0]['konto_id'], 'retning' => $ind ? 'ind' : 'ud']];
        }
        if (count($linjer) === 2 && count($betaling) === 2 && $p['type'] === 'overfoersel') {
            $til = (int) $linjer[0]['debet_oere'] > 0 ? $linjer[0] : $linjer[1];
            $fra = $til === $linjer[0] ? $linjer[1] : $linjer[0];
            return ['overfoersel', $v + ['beloeb' => Beloeb::vis((int) $til['debet_oere']), 'fra_id' => $fra['konto_id'], 'til_id' => $til['konto_id']]];
        }
        return ['sammensat', $v + ['undertype' => $p['type'], 'linje_konto' => array_column($linjer, 'konto_id'),
            'linje_debet' => array_map(static fn ($l) => (int) $l['debet_oere'] ? Beloeb::vis((int) $l['debet_oere']) : '', $linjer),
            'linje_kredit' => array_map(static fn ($l) => (int) $l['kredit_oere'] ? Beloeb::vis((int) $l['kredit_oere']) : '', $linjer)]];
    }

    // ================================================================ detaljer og handlinger

    public function vis(Request $req, array $b): Response
    {
        $p = $this->app->bogf->hent($req->params['id']);
        $linjer = $this->app->bogf->linjer((string) $p['id']);
        $db = $this->app->db;
        $data = [
            'aktiv' => 'Posteringer', 'p' => $p, 'linjer' => $linjer,
            'bilag' => $this->app->bilag->forPostering((string) $p['id']),
            'match' => $db->alle('SELECT m.*, b.dato, b.tekst, b.beloeb_oere AS bev_beloeb FROM bankmatch m JOIN bankbevaegelser b ON b.id = m.bankbevaegelse_id
                WHERE m.postering_id = ? AND m.ophaevet_tid IS NULL', [$p['id']]),
            'rettelser' => $db->alle('SELECT id, bilagsnummer, dato, beskrivelse FROM posteringer WHERE retter_postering_id = ? ORDER BY dato', [$p['id']]),
            'original' => $p['retter_postering_id'] ? $db->en('SELECT id, bilagsnummer, beskrivelse FROM posteringer WHERE id = ?', [$p['retter_postering_id']]) : null,
            'historik' => $db->alle("SELECT l.*, b.navn AS bruger_navn FROM aendringslog l LEFT JOIN brugere b ON b.id = l.bruger_id
                WHERE l.omraade = 'regnskab' AND l.objekttype = 'postering' AND l.objekt_id = ? ORDER BY l.id", [$p['id']]),
            'bakke' => $this->app->bilag->bakke(),
            'simpel' => $this->erSimpel($linjer),
            'regnskabskonti' => $this->app->kontoplan->afType(['indtaegt', 'udgift']),
            'betalingskonti' => $this->app->kontoplan->betalingskonti(),
        ];
        $titel = $p['status'] === 'kladde' ? 'Kladde' : 'Bilag ' . $p['bilagsnummer'];
        return $this->side($req, $b, 'postering', $data, $titel);
    }

    public function bogfoer(Request $req, array $b): Response
    {
        try {
            $nr = $this->app->bogf->bogfoer($b, $req->params['id']);
        } catch (Fejl $f) {
            return $this->fejl('/posteringer/' . $req->params['id'], $f);
        }
        return $this->tilbage('/posteringer/' . $req->params['id'], "Bogført som bilag $nr.");
    }

    public function slet(Request $req, array $b): Response
    {
        try {
            $this->app->bogf->sletKladde($b, $req->params['id']);
        } catch (Fejl $f) {
            return $this->fejl('/posteringer/' . $req->params['id'], $f);
        }
        return $this->tilbage('/posteringer', 'Kladden er slettet.');
    }

    /** Ret en bogført postering via en rettelsespostering: modpostering + korrekt postering i ét. */
    public function korriger(Request $req, array $b): Response
    {
        $id = $req->params['id'];
        try {
            $linjer = $this->app->bogf->linjer($id);
            if (!$this->erSimpel($linjer)) {
                throw new Fejl('Sammensatte posteringer rettes ved at tilbageføre dem og bogføre på ny.');
            }
            $bet = $req->felt('betalingskonto_id');
            $konto = $req->felt('konto_id');
            $beloeb = $this->oere($req, 'beloeb');
            $ind = $this->retning($linjer) === 'ind';
            $nye = $ind
                ? [['konto_id' => $bet, 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $konto, 'debet' => 0, 'kredit' => $beloeb]]
                : [['konto_id' => $konto, 'debet' => $beloeb, 'kredit' => 0], ['konto_id' => $bet, 'debet' => 0, 'kredit' => $beloeb]];
            $ny = $this->app->bogf->korriger($b, $id, $req->felt('dato'), $nye, $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->fejl("/posteringer/$id", $f);
        }
        $p = $this->app->bogf->hent($ny);
        return $this->tilbage("/posteringer/$ny", "Rettelsen er bogført som bilag {$p['bilagsnummer']}.");
    }

    public function tilbagefoer(Request $req, array $b): Response
    {
        $id = $req->params['id'];
        try {
            $ny = $this->app->bogf->tilbagefoer($b, $id, $req->felt('dato'), $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->fejl("/posteringer/$id", $f);
        }
        $p = $this->app->bogf->hent($ny);
        return $this->tilbage("/posteringer/$ny", "Tilbageførslen er bogført som bilag {$p['bilagsnummer']}.");
    }

    public function tilknyt(Request $req, array $b): Response
    {
        $id = $req->params['id'];
        try {
            foreach ($this->uploadOgBilag($req, $b) as $bilagId) {
                $this->app->bogf->tilknytBilag($b, $id, $bilagId);
            }
        } catch (Fejl $f) {
            return $this->fejl("/posteringer/$id", $f);
        }
        return $this->tilbage("/posteringer/$id", 'Bilaget er tilknyttet.');
    }

    public function fjernBilag(Request $req, array $b): Response
    {
        $id = $req->params['id'];
        try {
            $this->app->bogf->fjernBilag($b, $id, $req->params['bilag'], $req->felt('begrundelse'));
        } catch (Fejl $f) {
            return $this->fejl("/posteringer/$id", $f);
        }
        return $this->tilbage("/posteringer/$id", 'Bilaget er fjernet. Historikken er bevaret.');
    }

    /** Massehandlinger (§ 6.2). De samme kontroller gælder som for enkeltposteringer. */
    public function masse(Request $req, array $b): Response
    {
        $ids = $req->liste('ids');
        if (!$ids) {
            return $this->tilbage('/posteringer', 'Fejl: Vælg mindst én postering.');
        }
        switch ($req->felt('handling')) {
            case 'bogfoer':
                $r = $this->app->bogf->bogfoerFlere($b, $ids);
                $tekst = "{$r['ok']} kladde(r) bogført." . ($r['fejl'] ? ' Ikke bogført: ' . implode(' · ', $r['fejl']) : '');
                return $this->tilbage('/posteringer', ($r['fejl'] && !$r['ok'] ? 'Fejl: ' : '') . $tekst);
            case 'eksport':
                return Response::videre('/posteringer/eksport?ids=' . rawurlencode(implode(',', $ids)));
            case 'tilknyt':
                $bilagId = $req->felt('bilag_id');
                if ($bilagId === '') {
                    return $this->tilbage('/posteringer', 'Fejl: Vælg et bilag.');
                }
                foreach ($ids as $id) {
                    $this->app->bogf->tilknytBilag($b, $id, $bilagId);
                }
                return $this->tilbage('/posteringer', 'Bilaget er tilknyttet ' . count($ids) . ' postering(er).');
        }
        return $this->tilbage('/posteringer', 'Fejl: Ukendt handling.');
    }

    // ================================================================ hjælpere

    /** @return array<string,string> */
    private function filtre(Request $req): array
    {
        $f = [];
        foreach (self::FILTRE as $k) {
            $f[$k] = is_string($req->query[$k] ?? null) ? trim($req->query[$k]) : '';
        }
        return $f;
    }

    /** Nye filer uploades og lægges sammen med valgte bilag fra bakken. @return list<string> */
    private function uploadOgBilag(Request $req, array $b): array
    {
        $ids = $req->liste('bilag_ids');
        foreach ($req->uploads('filer') as $fil) {
            if ($fil['fejl'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $ids[] = $this->app->bilag->gem($b, $fil, $req->felt('dokumenttype') ?: 'kvittering');
        }
        return array_values(array_unique($ids));
    }

    private function erSimpel(array $linjer): bool
    {
        if (count($linjer) !== 2) {
            return false;
        }
        $bet = array_filter($linjer, fn ($l) => (int) $this->app->db->vaerdi('SELECT er_betalingskonto FROM konti WHERE id = ?', [$l['konto_id']]) === 1);
        return count($bet) === 1;
    }

    private function retning(array $linjer): string
    {
        foreach ($linjer as $l) {
            if ((int) $this->app->db->vaerdi('SELECT er_betalingskonto FROM konti WHERE id = ?', [$l['konto_id']]) === 1) {
                return (int) $l['debet_oere'] > 0 ? 'ind' : 'ud';
            }
        }
        return 'ud';
    }
}
