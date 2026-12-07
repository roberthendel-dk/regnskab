<?php
declare(strict_types=1);

use Regnskab\Domaene\Beloeb;
use Regnskab\Domaene\Dato;
use Regnskab\Domaene\Kontoudtog;
use Regnskab\Fejl;
use Regnskab\Test\Klient;
use Regnskab\Test\Miljoe;
use Regnskab\Ur;

// ============================================================ hjælpere

/** Kasserer logget ind + regnskabsår 2026 + bankkonto på 5000. Uret står i 2026. */
function opsaet(Miljoe $m): array
{
    Ur::saet(strtotime('2026-06-15 12:00:00 UTC'));
    $kas = $m->bruger('kasserer', 'k@forening.dk');
    $k = $m->klient();
    $k->logInd($kas);
    $m->app->aar->opret(['id' => $kas['id']], '2026', '01.01.2026', '31.12.2026');
    $bankId = $m->app->bank->opretKonto(['id' => $kas['id']], 'Nordbank', 'k5000', '1234 5678901234');
    return ['kas' => $kas, 'k' => $k, 'bank' => $m->app->bank->konto($bankId)];
}

function postering(Klient $k, array $felter, string $handling = 'bogfoer'): \Regnskab\Http\Response
{
    return $k->post('/posteringer', $felter + ['handling' => $handling]);
}

/** Opretter en fil i tmp med indhold. */
function tmpfil(string $navn, string $indhold): string
{
    $d = sys_get_temp_dir() . '/regnskab-upload-' . bin2hex(random_bytes(3));
    @mkdir($d);
    file_put_contents("$d/$navn", $indhold);
    return "$d/$navn";
}

function pdfIndhold(): string
{
    return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[]/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
}

function idFraLocation(\Regnskab\Http\Response $r): string
{
    preg_match('#/posteringer/([0-9a-f\-]{36})#', $r->headers['Location'] ?? '', $m);
    sand(isset($m[1]), 'Forventede viderestilling til en postering, fik ' . ($r->headers['Location'] ?? 'ingen') . ' (status ' . $r->status . ')');
    return $m[1];
}

function saldo(Miljoe $m, string $konto): int
{
    $aar = (string) $m->db->vaerdi("SELECT id FROM regnskabsaar WHERE navn = '2026'");
    return $m->app->bogf->saldo($konto, $aar);
}

// ============================================================ beløb og datoer

test('Beløb: danske formater omregnes præcist til øre', function () {
    lig(123456, Beloeb::tilOere('1.234,56'));
    lig(123450, Beloeb::tilOere('1234,5'));
    lig(123400, Beloeb::tilOere('1.234'));
    lig(1250, Beloeb::tilOere('12.50'));
    lig(100000000, Beloeb::tilOere('1.000.000,00 kr.'));
    lig(-4125, Beloeb::tilOere('−41,25', true));
    lig('1.234,56', Beloeb::vis(123456));
    lig('−0,05', Beloeb::vis(-5));
    foreach (['abc', '1,234', '-5', '1,2,3', ''] as $ugyldig) {
        $fejlede = false;
        try {
            Beloeb::tilOere($ugyldig);
        } catch (Fejl) {
            $fejlede = true;
        }
        sand($fejlede, "Skulle afvise: $ugyldig");
    }
});

test('Datoer: danske formater og Excel-serienumre', function () {
    lig('2027-01-24', Dato::tilIso('24.01.2027'));
    lig('2027-01-24', Dato::tilIso('24-01-2027'));
    lig('2027-01-24', Dato::tilIso('24/1/27'));
    lig('2027-01-24', Dato::tilIso('2027-01-24'));
    lig('2027-01-24', Dato::tilIso('46411'));
    lig('24.01.2027', Dato::vis('2027-01-24'));
    $fejlede = false;
    try {
        Dato::tilIso('31.02.2027');
    } catch (Fejl) {
        $fejlede = true;
    }
    sand($fejlede);
});

// ============================================================ regnskabsår og kontoplan

test('Regnskabsår: overlap afvises, og kun kassereren kan oprette', function (Miljoe $m) {
    $o = opsaet($m);
    $o['k']->post('/regnskabsaar', ['navn' => '2026b', 'start' => '01.07.2026', 'slut' => '30.06.2027']);
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM regnskabsaar'));
    videreTil('/regnskabsaar', $o['k']->post('/regnskabsaar', ['navn' => '2027', 'start' => '01.01.2027', 'slut' => '31.12.2027']));
    lig(2, (int) $m->db->vaerdi('SELECT COUNT(*) FROM regnskabsaar'));
    $f = $m->klient();
    $f->logInd($m->bruger('formand', 'f@forening.dk'));
    status(200, $f->get('/regnskabsaar'));
    status(404, $f->post('/regnskabsaar', ['navn' => '2028', 'start' => '01.01.2028', 'slut' => '31.12.2028']));
});

test('Kontoplan: omnummerering bevarer historik; konti med posteringer kan ikke slettes', function (Miljoe $m) {
    $o = opsaet($m);
    postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '100', 'dato' => '01.02.2026', 'beskrivelse' => 'Kaffe', 'konto_id' => 'k4900', 'betalingskonto_id' => 'k5000']);
    videreTil('/kontoplan', $o['k']->post('/kontoplan/k4900', ['nummer' => '4950', 'navn' => 'Diverse udgifter']));
    lig(4950, (int) $m->db->vaerdi("SELECT nummer FROM konti WHERE id = 'k4900'"));
    lig(4900, (int) $m->db->vaerdi("SELECT gammelt_nummer FROM kontonummer_historik WHERE konto_id = 'k4900'"));
    lig(10000, saldo($m, 'k4900'), 'Posteringen følger kontoen');
    $o['k']->post('/kontoplan/k4800', ['nummer' => '4950', 'navn' => 'Dublet']);
    lig(4800, (int) $m->db->vaerdi("SELECT nummer FROM konti WHERE id = 'k4800'"), 'Dublet-nummer afvises');
    $afvist = false;
    try {
        $m->db->koer("DELETE FROM konti WHERE id = 'k4900'");
    } catch (PDOException) {
        $afvist = true;
    }
    sand($afvist, 'Databasen afviser sletning af konto med posteringer');
    $o['k']->post('/kontoplan/k6000/aktiv', ['aktiv' => '0']);
    lig(1, (int) $m->db->vaerdi("SELECT aktiv FROM konti WHERE id = 'k6000'"), 'Systemkonto kan ikke deaktiveres');
    videreTil('/kontoplan', $o['k']->post('/kontoplan', ['nummer' => '4250', 'navn' => 'Kurser', 'type' => 'udgift']));
    lig('Kurser', $m->db->vaerdi('SELECT navn FROM konti WHERE nummer = 4250'));
});

// ============================================================ bogføring

test('Indtægt og udgift: automatisk modpostering, balance og fortløbende bilagsnummer', function (Miljoe $m) {
    $o = opsaet($m);
    $id1 = idFraLocation(postering($o['k'], ['formtype' => 'indtaegt', 'beloeb' => '3.450,00', 'dato' => '24.01.2026', 'beskrivelse' => 'Billetsalg nytårskoncert',
        'konto_id' => 'k1400', 'betalingskonto_id' => 'k5000']));
    $id2 = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '1249', 'dato' => '27.01.2026', 'beskrivelse' => 'Mikrofoner',
        'konto_id' => 'k4800', 'betalingskonto_id' => 'k5000']));
    lig(1, (int) $m->db->vaerdi('SELECT bilagsnummer FROM posteringer WHERE id = ?', [$id1]));
    lig(2, (int) $m->db->vaerdi('SELECT bilagsnummer FROM posteringer WHERE id = ?', [$id2]));
    lig(345000 - 124900, saldo($m, 'k5000'));
    lig(-345000, saldo($m, 'k1400'), 'Indtægt krediteres');
    lig(124900, saldo($m, 'k4800'), 'Udgift debiteres');
    lig(0, (int) $m->db->vaerdi('SELECT SUM(debet_oere) - SUM(kredit_oere) FROM posteringslinjer'), 'Hele regnskabet balancerer');
    $tal = $m->app->bogf->nogletal((string) $m->db->vaerdi("SELECT id FROM regnskabsaar"));
    lig(345000, $tal['indtaegter']);
    lig(124900, $tal['udgifter']);
    lig(220100, $tal['resultat']);
});

test('Kladder kan redigeres og slettes; bogførte kan hverken ændres eller slettes', function (Miljoe $m) {
    $o = opsaet($m);
    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '50', 'dato' => '01.03.2026', 'beskrivelse' => 'Frimærker',
        'konto_id' => 'k4000', 'betalingskonto_id' => 'k5100'], 'kladde'));
    lig('kladde', $m->db->vaerdi('SELECT status FROM posteringer WHERE id = ?', [$id]));
    lig(null, $m->db->vaerdi('SELECT bilagsnummer FROM posteringer WHERE id = ?', [$id]));
    $o['k']->post("/posteringer/$id/ret", ['formtype' => 'udgift', 'beloeb' => '60', 'dato' => '02.03.2026', 'beskrivelse' => 'Frimærker (rettet)',
        'konto_id' => 'k4000', 'betalingskonto_id' => 'k5100', 'handling' => 'kladde']);
    lig(6000, (int) $m->db->vaerdi("SELECT debet_oere FROM posteringslinjer WHERE postering_id = ? AND konto_id = 'k4000'", [$id]));
    videreTil('/posteringer', $o['k']->post("/posteringer/$id/slet"));
    lig(0, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'));

    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '50', 'dato' => '01.03.2026', 'beskrivelse' => 'Frimærker',
        'konto_id' => 'k4000', 'betalingskonto_id' => 'k5100']));
    $o['k']->post("/posteringer/$id/slet");
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'), 'Bogført kan ikke slettes');
    $o['k']->post("/posteringer/$id/ret", ['formtype' => 'udgift', 'beloeb' => '999', 'dato' => '01.03.2026', 'beskrivelse' => 'x', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5100', 'handling' => 'kladde']);
    lig(5000, (int) $m->db->vaerdi("SELECT debet_oere FROM posteringslinjer WHERE postering_id = ? AND konto_id = 'k4000'", [$id]), 'Bogført kan ikke ændres');
    foreach (["UPDATE posteringer SET beskrivelse = 'x' WHERE id = ?", 'DELETE FROM posteringslinjer WHERE postering_id = ?'] as $sql) {
        $afvist = false;
        try {
            $m->db->koer($sql, [$id]);
        } catch (PDOException) {
            $afvist = true;
        }
        sand($afvist, "Databasen skal afvise: $sql");
    }
});

test('Ubalanceret sammensat postering afvises; åbningsbalance og overførsel bogføres', function (Miljoe $m) {
    $o = opsaet($m);
    $r = postering($o['k'], ['formtype' => 'sammensat', 'undertype' => 'manuel', 'dato' => '01.01.2026', 'beskrivelse' => 'Forkert',
        'linje_konto' => ['k5000', 'k6000'], 'linje_debet' => ['100,00', ''], 'linje_kredit' => ['', '99,99']]);
    status(422, $r);
    sand(str_contains($r->krop, 'balancerer ikke'));
    lig(0, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'));
    idFraLocation(postering($o['k'], ['formtype' => 'sammensat', 'undertype' => 'aabningsbalance', 'dato' => '01.01.2026', 'beskrivelse' => 'Åbningsbalance',
        'linje_konto' => ['k5000', 'k5100', 'k6100', 'k6000'], 'linje_debet' => ['61.240,18', '1.850,00', '', ''], 'linje_kredit' => ['', '', '3.500,00', '59.590,18']]));
    lig(6124018, saldo($m, 'k5000'));
    idFraLocation(postering($o['k'], ['formtype' => 'overfoersel', 'beloeb' => '500', 'dato' => '02.01.2026', 'beskrivelse' => 'Hævet til kassen',
        'fra_id' => 'k5000', 'til_id' => 'k5100']));
    lig(6124018 - 50000, saldo($m, 'k5000'));
    lig(185000 + 50000, saldo($m, 'k5100'));
    lig('aabningsbalance', $m->db->vaerdi("SELECT type FROM posteringer WHERE bilagsnummer = 1"));
});

test('Rettelse: forkert konto rettes med dokumenteret rettelsespostering; originalen bevares', function (Miljoe $m) {
    $o = opsaet($m);
    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '1.062,50', 'dato' => '12.11.2026', 'beskrivelse' => 'Forsikring Tryg',
        'konto_id' => 'k4900', 'betalingskonto_id' => 'k5000']));
    $r = $o['k']->post("/posteringer/$id/korriger", ['konto_id' => 'k4400', 'beloeb' => '1.062,50', 'betalingskonto_id' => 'k5000', 'dato' => '20.11.2026', 'begrundelse' => '']);
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'), 'Begrundelse kræves');
    $ret = idFraLocation($o['k']->post("/posteringer/$id/korriger", ['konto_id' => 'k4400', 'beloeb' => '1.062,50', 'betalingskonto_id' => 'k5000', 'dato' => '20.11.2026', 'begrundelse' => 'Forkert konto']));
    lig('rettelse', $m->db->vaerdi('SELECT type FROM posteringer WHERE id = ?', [$ret]));
    lig($id, $m->db->vaerdi('SELECT retter_postering_id FROM posteringer WHERE id = ?', [$ret]));
    lig(2, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringslinjer WHERE postering_id = ?', [$ret]), 'Kun forskellen bogføres (banklinjer går ud)');
    lig(0, saldo($m, 'k4900'));
    lig(106250, saldo($m, 'k4400'));
    lig(-106250, saldo($m, 'k5000'), 'Banken er uændret af rettelsen');
    // Fuld tilbageførsel
    $tb = idFraLocation($o['k']->post("/posteringer/$id/tilbagefoer", ['dato' => '21.11.2026', 'begrundelse' => 'Dobbeltregistreret']));
    lig(-106250, saldo($m, 'k4900'));
    lig(0, saldo($m, 'k5000'));
    lig(3, (int) $m->db->vaerdi("SELECT COUNT(*) FROM posteringer WHERE status = 'bogfoert'"));
});

test('Låst regnskabsår afviser bogføring; dato uden for år afvises', function (Miljoe $m) {
    $o = opsaet($m);
    status(422, postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.01.2025', 'beskrivelse' => 'For tidligt', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000']));
    $m->db->koer("UPDATE regnskabsaar SET laast = 1");
    $r = postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.02.2026', 'beskrivelse' => 'Låst', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000']);
    status(422, $r);
    sand(str_contains($r->krop, 'låst'));
    lig(0, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'));
});

test('Massebogføring: hver kladde kontrolleres for sig', function (Miljoe $m) {
    $o = opsaet($m);
    $a = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.02.2026', 'beskrivelse' => 'A', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000'], 'kladde'));
    $b = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '20', 'dato' => '02.02.2026', 'beskrivelse' => 'B', 'konto_id' => 'k4100', 'betalingskonto_id' => 'k5000'], 'kladde'));
    $m->db->koer("UPDATE regnskabsaar SET laast = 1");
    $o['k']->post('/posteringer/masse', ['handling' => 'bogfoer', 'ids' => [$a, $b]]);
    lig(0, (int) $m->db->vaerdi("SELECT COUNT(*) FROM posteringer WHERE status = 'bogfoert'"), 'Låst år: ingen bogføres');
    $m->db->koer("UPDATE regnskabsaar SET laast = 0");
    $r = $o['k']->post('/posteringer/masse', ['handling' => 'bogfoer', 'ids' => [$a, $b]]);
    sand(str_contains(urldecode($r->headers['Location']), '2 kladde(r) bogført'));
    lig([1, 2], array_map('intval', array_column($m->db->alle('SELECT bilagsnummer FROM posteringer ORDER BY dato'), 'bilagsnummer')));
});

test('Posteringsoversigt: filtre og CSV-eksport med danske beløb', function (Miljoe $m) {
    $o = opsaet($m);
    postering($o['k'], ['formtype' => 'indtaegt', 'beloeb' => '3.450,00', 'dato' => '24.01.2026', 'beskrivelse' => 'Billetsalg koncert', 'konto_id' => 'k1400', 'betalingskonto_id' => 'k5000']);
    postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '1.249,00', 'dato' => '27.03.2026', 'beskrivelse' => 'Mikrofoner', 'konto_id' => 'k4800', 'betalingskonto_id' => 'k5000']);
    $r = $o['k']->get('/posteringer?soeg=mikro');
    sand(str_contains($r->krop, 'Mikrofoner') && !str_contains($r->krop, 'Billetsalg koncert'));
    $r = $o['k']->get('/posteringer?fra=01.03.2026');
    sand(!str_contains($r->krop, 'Billetsalg koncert'));
    $r = $o['k']->get('/posteringer?min=2.000');
    sand(str_contains($r->krop, 'Billetsalg koncert') && !str_contains($r->krop, 'Mikrofoner'));
    $r = $o['k']->get('/posteringer?bilag=uden');
    sand(str_contains($r->krop, 'Mangler bilag'));
    $csv = $o['k']->get('/posteringer/eksport');
    lig('text/csv; charset=utf-8', $csv->headers['Content-Type']);
    sand(str_starts_with($csv->krop, "\xEF\xBB\xBF"), 'UTF-8 BOM til Excel');
    sand(str_contains($csv->krop, '3450,00') && str_contains($csv->krop, '24.01.2026'), 'Danske formater i CSV');
});

test('§ 30: Formanden, revisoren, administratoren og medlemmet kan ikke bogføre', function (Miljoe $m) {
    $o = opsaet($m);
    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.02.2026', 'beskrivelse' => 'A', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000'], 'kladde'));
    foreach (['formand' => 200, 'revisor' => 200, 'administrator' => 404, 'medlem' => 404] as $rolle => $laes) {
        $k = $m->klient();
        $k->logInd($m->bruger($rolle, "$rolle@forening.dk", mfa: $rolle !== 'medlem'));
        status($laes, $k->get('/posteringer'), "$rolle læser posteringer");
        status($laes, $k->get("/posteringer/$id"), "$rolle åbner postering");
        status(404, $k->get('/posteringer/ny'), "$rolle formular");
        status(404, $k->post('/posteringer', ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.02.2026', 'beskrivelse' => 'X', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000', 'handling' => 'bogfoer']), "$rolle bogfører");
        status(404, $k->post("/posteringer/$id/bogfoer"), "$rolle bogfører kladde");
        status(404, $k->post("/posteringer/$id/slet"), "$rolle sletter");
        status(404, $k->post('/kontoplan', ['nummer' => '4999', 'navn' => 'X', 'type' => 'udgift']), "$rolle ændrer kontoplan");
    }
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'));
    lig('kladde', $m->db->vaerdi('SELECT status FROM posteringer'));
});

test('Formandens visning har ingen redigeringsfunktioner', function (Miljoe $m) {
    $o = opsaet($m);
    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.02.2026', 'beskrivelse' => 'A', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000']));
    $f = $m->klient();
    $f->logInd($m->bruger('formand', 'f@forening.dk'));
    foreach (['/formand', '/posteringer', "/posteringer/$id", '/kontoplan', '/bilag', '/bank'] as $sti) {
        $r = $f->get($sti);
        status(200, $r, $sti);
        sand(!preg_match('#<form[^>]+method="post"[^>]+action="/(posteringer|kontoplan|bilag|bank|regnskabsaar)#', $r->krop), "Ingen ændrende formularer på $sti");
    }
});

// ============================================================ bilag

test('Bilag: gyldig PDF gemmes privat; forklædt fil og for stor fil afvises', function (Miljoe $m) {
    $o = opsaet($m);
    $pdf = tmpfil('kvittering.pdf', pdfIndhold());
    $exe = tmpfil('faktura.pdf', "MZ\x90\x00\x03\x00\x00\x00\x04\x00\x00\x00\xFF\xFF" . str_repeat("\x00", 100));
    $r = $o['k']->post('/bilag', ['dokumenttype' => 'kvittering', 'beskrivelse' => 'Kaffe'], true, [], ['filer' => [$pdf, $exe]]);
    $besked = urldecode($r->headers['Location'] ?? '');
    sand(str_contains($besked, '1 bilag lagt i bilagsbakken') && str_contains($besked, 'ikke tilladt'), $besked);
    $b = $m->db->en('SELECT * FROM bilag');
    lig('application/pdf', $b['mimetype']);
    lig('afventer', $b['status']);
    lig(hash('sha256', pdfIndhold()), $b['sha256']);
    sand(is_file($m->privat . '/' . $b['fil_noegle']), 'Filen ligger i den private mappe');
    sand(!str_contains($m->privat, '/public'), 'Ikke i webroden');
    $stor = tmpfil('stor.pdf', '%PDF-1.4' . str_repeat('x', 20 * 1024 * 1024 + 10));
    $r = $o['k']->post('/bilag', [], true, [], ['filer' => [$stor]]);
    sand(str_contains(urldecode($r->headers['Location']), 'for stor'));
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bilag'));
});

test('§ 30: Bilag kan ikke hentes uden relevante rettigheder', function (Miljoe $m) {
    $o = opsaet($m);
    $o['k']->post('/bilag', [], true, [], ['filer' => [tmpfil('k.pdf', pdfIndhold())]]);
    $id = (string) $m->db->vaerdi('SELECT id FROM bilag');
    $r = $o['k']->get("/bilag/$id/fil?vis=1");
    status(200, $r);
    lig('application/pdf', $r->headers['Content-Type']);
    sand(str_starts_with($r->headers['Content-Disposition'], 'inline'));
    sand(str_contains($r->headers['Content-Security-Policy'], 'sandbox'));
    videreTil('/login', $m->klient()->get("/bilag/$id/fil"));
    foreach (['administrator' => 404, 'medlem' => 404, 'formand' => 200, 'revisor' => 200] as $rolle => $forventet) {
        $k = $m->klient();
        $k->logInd($m->bruger($rolle, "$rolle@forening.dk", mfa: $rolle !== 'medlem'));
        status($forventet, $k->get("/bilag/$id/fil"), "$rolle henter bilag");
    }
    // En ændret fil udleveres ikke
    file_put_contents($m->privat . '/' . $m->db->vaerdi('SELECT fil_noegle FROM bilag'), '%PDF-1.4 ændret');
    status(500, $o['k']->get("/bilag/$id/fil"));
    lig(1, (int) $m->db->vaerdi("SELECT COUNT(*) FROM aendringslog WHERE handling = 'sikkerhed.bilag_aendret'"));
});

test('Bilag: bogføring fra bakken, og bogførte bilag fjernes kun med begrundelse og historik', function (Miljoe $m) {
    $o = opsaet($m);
    $o['k']->post('/bilag', [], true, [], ['filer' => [tmpfil('k.pdf', pdfIndhold())]]);
    $bilag = (string) $m->db->vaerdi('SELECT id FROM bilag');
    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '214,50', 'dato' => '22.01.2026', 'beskrivelse' => 'Kaffe og kage',
        'konto_id' => 'k4200', 'betalingskonto_id' => 'k5000', 'bilag_ids' => [$bilag]]));
    lig('bogfoert', $m->db->vaerdi('SELECT status FROM bilag'));
    sand(str_contains(urldecode($o['k']->post("/bilag/$bilag/slet")->headers['Location'] ?? ''), 'Fejl'), 'Bogført bilag kan ikke slettes');
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bilag'));
    $o['k']->post("/posteringer/$id/bilag/$bilag/fjern", ['begrundelse' => '']);
    lig(null, $m->db->vaerdi('SELECT fjernet_tid FROM bilagsrelationer'), 'Kræver begrundelse');
    $o['k']->post("/posteringer/$id/bilag/$bilag/fjern", ['begrundelse' => 'Forkert bilag']);
    lig('Forkert bilag', $m->db->vaerdi('SELECT fjernet_begrundelse FROM bilagsrelationer'));
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bilagsrelationer'), 'Relationen bevares i historikken');
    lig('afventer', $m->db->vaerdi('SELECT status FROM bilag'));
    // Tilføj nyt bilag direkte på posteringen (upload)
    $o['k']->post("/posteringer/$id/bilag", [], true, [], ['filer' => [tmpfil('ny.pdf', pdfIndhold() . ' ')]]);
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bilagsrelationer WHERE fjernet_tid IS NULL'));
});

// ============================================================ bank

function csvUdtog(): string
{
    return "Bogført;Tekst;Beløb;Saldo\n"
        . "02.01.2026;Overførsel fra 1203 Jensen kontingent;300,00;74.483,00\n"
        . "05.01.2026;MobilePay kontingent;600,00;75.083,00\n"
        . "08.01.2026;BS Bakkehuset ApS husleje jan;-3.000,00;72.083,00\n"
        . "12.01.2026;Dankort Kvickly Næstved;-412,75;71.670,25\n"
        . "12.01.2026;Dankort Kvickly Næstved;-412,75;71.257,50\n";
}

function importer(Miljoe $m, array $o, string $indhold, string $navn = 'udtog.csv', ?array $valg = null): \Regnskab\Http\Response
{
    $r = $o['k']->post('/bank/import', ['bankkonto_id' => $o['bank']['id']], true, [], ['fil' => [tmpfil($navn, $indhold)]]);
    sand(str_starts_with($r->headers['Location'] ?? '', '/bank/import/'), 'Til forhåndsvisning: ' . ($r->headers['Location'] ?? $r->status));
    $fil = explode('?', substr($r->headers['Location'], strlen('/bank/import/')))[0];
    $vis = $o['k']->get('/bank/import/' . $fil . '?konto=' . $o['bank']['id']);
    status(200, $vis);
    preg_match_all('#name="raekker\[\]" value="(\d+)"( checked)?#', $vis->krop, $mt, PREG_SET_ORDER);
    $valgte = $valg ?? array_map(static fn ($x) => $x[1], array_filter($mt, static fn ($x) => !empty($x[2])));
    return $o['k']->post('/bank/import/' . $fil, ['bankkonto_id' => $o['bank']['id'], 'raekker' => array_values($valgte)]);
}

test('Bankimport: danske formater, mulige dubletter i filen og ingen dobbelt import', function (Miljoe $m) {
    $o = opsaet($m);
    $r = importer($m, $o, csvUdtog());
    sand(str_contains(urldecode($r->headers['Location']), '4 bevægelser importeret'), urldecode($r->headers['Location'] ?? ''));
    lig(4, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bankbevaegelser'), 'Mulig dublet er fravalgt som standard');
    lig(-41275, (int) $m->db->vaerdi("SELECT beloeb_oere FROM bankbevaegelser WHERE tekst LIKE 'Dankort%'"));
    lig('2026-01-02', $m->db->vaerdi("SELECT MIN(dato) FROM bankbevaegelser"));
    lig(7418300, (int) $m->db->vaerdi('SELECT primosaldo_oere FROM bankimporter'));
    sand($m->db->vaerdi('SELECT importprofil FROM bankkonti') !== null, 'Kolonnevalget huskes');
    sand($m->db->vaerdi("SELECT dokumenttype FROM bilag") === 'kontoudtog', 'Originalt kontoudtog gemt som dokumentation');
    // Samme fil igen: intet importeres
    importer($m, $o, csvUdtog(), 'udtog-igen.csv', ['2', '3', '4', '5', '6']);
    lig(5, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bankbevaegelser'), 'Kun den fravalgte dublet kan importeres bagefter');
    importer($m, $o, csvUdtog(), 'udtog-tredje.csv', ['2', '3', '4', '5', '6']);
    lig(5, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bankbevaegelser'), 'Ingen dobbelt import');
});

test('Bankimport: separate ind/ud-kolonner og Excel (.xlsx)', function (Miljoe $m) {
    $raekker = Kontoudtog::csv("Dato,Tekst,Indbetaling,Udbetaling\n2026-02-01,Kontingent,\"1.500,00\",\n2026-02-03,Gebyr,,\"25,00\"\n");
    $p = Kontoudtog::gaetProfil($raekker);
    lig('', $p['beloeb']);
    $f = Kontoudtog::fortolk($raekker, $p);
    lig([150000, -2500], array_column($f, 'beloeb'));
    // Minimal xlsx
    $sti = sys_get_temp_dir() . '/udtog-' . bin2hex(random_bytes(3)) . '.xlsx';
    $z = new ZipArchive();
    $z->open($sti, ZipArchive::CREATE);
    $z->addFromString('xl/sharedStrings.xml', '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><si><t>Dato</t></si><si><t>Tekst</t></si><si><t>Beløb</t></si><si><t>Renter</t></si></sst>');
    $z->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
        . '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="B1" t="s"><v>1</v></c><c r="C1" t="s"><v>2</v></c></row>'
        . '<row r="2"><c r="A2"><v>46387</v></c><c r="B2" t="s"><v>3</v></c><c r="C2"><v>412.37</v></c></row></sheetData></worksheet>');
    $z->close();
    $r = Kontoudtog::laes($sti, 'udtog.xlsx');
    $f = Kontoudtog::fortolk($r, Kontoudtog::gaetProfil($r));
    lig('2026-12-31', $f[0]['dato']);
    lig(41237, $f[0]['beloeb']);
});

test('Bankafstemning: matchforslag 1:1 og n:1, bogføring fra bevægelse uden dobbelt bogføring', function (Miljoe $m) {
    $o = opsaet($m);
    // Posteringer, der svarer til kontoudtoget
    postering($o['k'], ['formtype' => 'sammensat', 'undertype' => 'aabningsbalance', 'dato' => '01.01.2026', 'beskrivelse' => 'Åbningsbalance',
        'linje_konto' => ['k5000', 'k6000'], 'linje_debet' => ['74.183,00', ''], 'linje_kredit' => ['', '74.183,00']]);
    $leje = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '3.000', 'dato' => '07.01.2026', 'beskrivelse' => 'Husleje januar Bakkehuset', 'konto_id' => 'k4100', 'betalingskonto_id' => 'k5000']));
    $k1 = idFraLocation(postering($o['k'], ['formtype' => 'indtaegt', 'beloeb' => '300', 'dato' => '05.01.2026', 'beskrivelse' => 'Kontingent medlem 1014', 'konto_id' => 'k1000', 'betalingskonto_id' => 'k5000']));
    $k2 = idFraLocation(postering($o['k'], ['formtype' => 'indtaegt', 'beloeb' => '300', 'dato' => '05.01.2026', 'beskrivelse' => 'Kontingent medlem 1027', 'konto_id' => 'k1000', 'betalingskonto_id' => 'k5000']));
    importer($m, $o, csvUdtog());
    $aar = $m->app->valgtAar(new \Regnskab\Http\Request('GET', '/'));
    $forslag = $m->app->bank->forslag($o['bank'], '2026-01-01', '2026-12-31');
    $leje_bev = (string) $m->db->vaerdi("SELECT id FROM bankbevaegelser WHERE tekst LIKE 'BS Bakkehuset%'");
    $mp_bev = (string) $m->db->vaerdi("SELECT id FROM bankbevaegelser WHERE tekst = 'MobilePay kontingent'");
    lig('1:1', $forslag[$leje_bev][0]['type']);
    lig($leje, $forslag[$leje_bev][0]['posteringer'][0]['id']);
    lig('n:1', $forslag[$mp_bev][0]['type'], 'To kontingenter = én MobilePay-overførsel');
    // Massegodkendelse tager kun sikre forslag
    $o['k']->post('/bank/match/masse', ['bankkonto_id' => $o['bank']['id'], 'bev' => [$leje_bev, $mp_bev]]);
    lig('afstemt', $m->db->vaerdi('SELECT status FROM bankbevaegelser WHERE id = ?', [$leje_bev]));
    lig('uafstemt', $m->db->vaerdi('SELECT status FROM bankbevaegelser WHERE id = ?', [$mp_bev]));
    $o['k']->post('/bank/match', ['bevaegelse_id' => $mp_bev, 'posteringer' => [$k1, $k2]]);
    lig('afstemt', $m->db->vaerdi('SELECT status FROM bankbevaegelser WHERE id = ?', [$mp_bev]));
    // Forkert sum afvises
    $jensen = (string) $m->db->vaerdi("SELECT id FROM bankbevaegelser WHERE tekst LIKE 'Overførsel fra 1203%'");
    $o['k']->post('/bank/match', ['bevaegelse_id' => $jensen, 'posteringer' => [$leje]]);
    lig('uafstemt', $m->db->vaerdi('SELECT status FROM bankbevaegelser WHERE id = ?', [$jensen]));
    // Bogfør direkte fra bevægelsen
    $o['k']->post("/bank/bevaegelser/$jensen/bogfoer", ['konto_id' => 'k1000', 'beskrivelse' => 'Kontingent Jensen']);
    lig('afstemt', $m->db->vaerdi('SELECT status FROM bankbevaegelser WHERE id = ?', [$jensen]));
    $antal = (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer');
    $o['k']->post("/bank/bevaegelser/$jensen/bogfoer", ['konto_id' => 'k1000', 'beskrivelse' => 'Igen']);
    lig($antal, (int) $m->db->vaerdi('SELECT COUNT(*) FROM posteringer'), 'En bankbevægelse kan ikke bogføres dobbelt');
    $afvist = false;
    try {
        $m->db->indsaet('bankmatch', ['id' => 'x', 'bankbevaegelse_id' => $jensen, 'postering_id' => $leje, 'beloeb_oere' => 1, 'match_metode' => 'oprettet_fra_bank',
            'godkendt_tid' => Ur::iso(), 'godkendt_af' => $o['kas']['id']]);
    } catch (PDOException) {
        $afvist = true;
    }
    sand($afvist, 'Databasen afviser endnu en postering dannet fra samme bevægelse');
    // Afstemningsoversigt: Kvickly er i banken men ikke bogført → forklaret difference
    $ov = $m->app->bank->oversigt($o['bank'], $aar, '2026-01-31');
    lig(7167025, $ov['bank_saldo']);
    lig(0, $ov['uforklaret'], 'Differencen er fuldt forklaret');
    lig(1, count($ov['uafstemte']));
    videreTil('/bank', $o['k']->post('/bank/afstem', ['bankkonto_id' => $o['bank']['id'], 'pr_dato' => '31.01.2026', 'forklaring' => '']));
    lig(1, (int) $m->db->vaerdi('SELECT COUNT(*) FROM bankafstemninger'));
    // Formanden kan se, men ikke afstemme eller importere
    $f = $m->klient();
    $f->logInd($m->bruger('formand', 'f@forening.dk'));
    status(200, $f->get('/bank'));
    status(404, $f->post('/bank/match', ['bevaegelse_id' => $mp_bev, 'posteringer' => [$k1]]));
    status(404, $f->post('/bank/import', ['bankkonto_id' => $o['bank']['id']]));
});

test('Alle regnskabssider kan vises uden fejl', function (Miljoe $m) {
    $o = opsaet($m);
    $o['k']->post('/bilag', [], true, [], ['filer' => [tmpfil('k.pdf', pdfIndhold())]]);
    $id = idFraLocation(postering($o['k'], ['formtype' => 'udgift', 'beloeb' => '10', 'dato' => '01.02.2026', 'beskrivelse' => 'A', 'konto_id' => 'k4000', 'betalingskonto_id' => 'k5000']));
    $bilag = (string) $m->db->vaerdi('SELECT id FROM bilag');
    foreach (['/kasserer', '/posteringer', '/posteringer/ny?type=indtaegt', '/posteringer/ny?type=udgift', '/posteringer/ny?type=overfoersel',
                 '/posteringer/ny?type=tilbagebetaling', '/posteringer/ny?type=sammensat', "/posteringer/$id", '/bilag?fane=bakke', '/bilag?fane=arkiv',
                 '/bilag?fane=uden', "/bilag/$bilag", '/bank', '/kontoplan', '/regnskabsaar'] as $sti) {
        status(200, $o['k']->get($sti), $sti);
    }
});
