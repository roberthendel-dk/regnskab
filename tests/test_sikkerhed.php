<?php
declare(strict_types=1);

use Regnskab\App;
use Regnskab\Sikkerhed\Adgang;
use Regnskab\Sikkerhed\Totp;
use Regnskab\Test\Miljoe;
use Regnskab\Ur;

// ============================================================ Grundlæggende

test('TOTP følger RFC 6238 (testvektor)', function () {
    $hemmelighed = Totp::base32('12345678901234567890');
    lig('287082', Totp::kode($hemmelighed, Totp::trin(59)));
    lig('081804', Totp::kode($hemmelighed, Totp::trin(1111111109)));
});

test('Alle ruter har en rettighed eller er bevidst offentlige', function () {
    $offentlige = [];
    foreach (App::RUTER as [$m, $sti, $h, $ret]) {
        if ($ret === null) {
            $offentlige[] = "$m $sti";
        } else {
            sand(isset(Adgang::MATRIX[$ret]), "Ukendt rettighed $ret på $sti");
        }
    }
    lig(['GET /login', 'POST /login', 'GET /glemt', 'POST /glemt', 'GET /nulstil/{token}', 'POST /nulstil/{token}',
        'GET /invitation/{token}', 'POST /invitation/{token}'], $offentlige, 'Offentlige ruter');
});

test('Sikkerhedsheadere sendes på alle svar', function (Miljoe $m) {
    $r = $m->klient()->get('/login');
    sand(str_contains($r->headers['Content-Security-Policy'] ?? '', "frame-ancestors 'none'"));
    lig('nosniff', $r->headers['X-Content-Type-Options'] ?? null);
    lig('DENY', $r->headers['X-Frame-Options'] ?? null);
});

// ============================================================ Login og totrinslogin

test('Ikke-logget ind sendes til login; POST uden session afvises', function (Miljoe $m) {
    $k = $m->klient();
    videreTil('/login', $k->get('/kasserer'));
    videreTil('/login', $k->get('/admin/brugere'));
    status(401, $k->post('/admin/inviter', ['email' => 'x@y.dk'], false));
});

test('Samme fejlbesked ved ukendt e-mail og forkert adgangskode', function (Miljoe $m) {
    $b = $m->bruger('kasserer', 'k@forening.dk');
    $a = $m->klient()->post('/login', ['email' => 'findes.ikke@forening.dk', 'adgangskode' => 'forkert forkert'], false);
    $c = $m->klient()->post('/login', ['email' => $b['email'], 'adgangskode' => 'forkert forkert'], false);
    status(401, $a);
    status(401, $c);
    sand(str_contains($a->krop, 'Forkert e-mail eller adgangskode') && str_contains($c->krop, 'Forkert e-mail eller adgangskode'));
});

test('Følsom rolle uden totrinslogin tvinges til opsætning', function (Miljoe $m) {
    $b = $m->bruger('kasserer', 'k@forening.dk', mfa: false);
    $k = $m->klient();
    videreTil('/totp/opsaet', $k->logInd($b));
    videreTil('/totp/opsaet', $k->get('/kasserer'));
    // Opsætning med korrekt kode giver adgang
    $k->get('/totp/opsaet');
    $hemmelighed = (new \Regnskab\Sikkerhed\Krypto(base64_decode($m->noegle)))->dekrypter((string) $m->db->vaerdi('SELECT mfa_secret_enc FROM brugere WHERE id = ?', [$b['id']]));
    status(422, $k->post('/totp/opsaet', ['kode' => '000000']));
    videreTil('/', $k->post('/totp/opsaet', ['kode' => Totp::kode($hemmelighed, Totp::trin(Ur::nu()))]));
    status(200, $k->get('/kasserer'));
});

test('Uden totrinskode er der ingen adgang, og forkert kode afvises', function (Miljoe $m) {
    $b = $m->bruger('kasserer', 'k@forening.dk');
    $k = $m->klient();
    videreTil('/login/totp', $k->post('/login', ['email' => $b['email'], 'adgangskode' => $b['kode']], false));
    videreTil('/login/totp', $k->get('/kasserer'));
    status(401, $k->post('/login/totp', ['kode' => '123456']));
    videreTil('/', $k->post('/login/totp', ['kode' => Totp::kode($b['totp'], Totp::trin(Ur::nu()))]));
    status(200, $k->get('/kasserer'));
});

test('Samme totrinskode kan ikke genbruges', function (Miljoe $m) {
    $b = $m->bruger('formand', 'f@forening.dk');
    $kode = Totp::kode($b['totp'], Totp::trin(Ur::nu()));
    $k1 = $m->klient();
    $k1->post('/login', ['email' => $b['email'], 'adgangskode' => $b['kode']], false);
    videreTil('/', $k1->post('/login/totp', ['kode' => $kode]));
    $k2 = $m->klient();
    $k2->post('/login', ['email' => $b['email'], 'adgangskode' => $b['kode']], false);
    status(401, $k2->post('/login/totp', ['kode' => $kode]));
});

test('Gentagne loginforsøg spærres midlertidigt', function (Miljoe $m) {
    $b = $m->bruger('medlem', 'm@forening.dk', mfa: false);
    $k = $m->klient();
    for ($i = 0; $i < 5; $i++) {
        status(401, $k->post('/login', ['email' => $b['email'], 'adgangskode' => 'forkert ' . $i], false));
    }
    status(429, $k->post('/login', ['email' => $b['email'], 'adgangskode' => $b['kode']], false), 'Spærret selv med korrekt kode');
    Ur::saet(Ur::nu() + 16 * 60);
    videreTil('/', $k->post('/login', ['email' => $b['email'], 'adgangskode' => $b['kode']], false));
});

test('CSRF: ændrende handlinger uden gyldigt token afvises', function (Miljoe $m) {
    $a = $m->bruger('administrator', 'a@forening.dk');
    $k = $m->klient();
    $k->logInd($a);
    status(403, $k->post('/admin/inviter', ['_csrf' => 'forkert', 'navn' => 'X', 'email' => 'x@forening.dk', 'rolle' => 'medlem']));
    status(403, $k->post('/admin/inviter', ['navn' => 'X', 'email' => 'x@forening.dk', 'rolle' => 'medlem'], true, ['origin' => 'https://ondsindet.example']));
    lig(0, (int) $m->db->vaerdi('SELECT COUNT(*) FROM invitationer'));
    status(403, $m->klient()->post('/login', ['email' => 'a@forening.dk', 'adgangskode' => 'x', '_pre' => 'forkert'], false));
});

test('Inaktiv session udløber', function (Miljoe $m) {
    $b = $m->bruger('kasserer', 'k@forening.dk');
    $k = $m->klient();
    $k->logInd($b);
    status(200, $k->get('/kasserer'));
    Ur::saet(Ur::nu() + 31 * 60);
    videreTil('/login', $k->get('/kasserer'));
});

// ============================================================ § 30: rolleadskillelse

/** Logger hver rolle ind og forsøger alle sider, rollen ikke må se. */
test('§ 30: Hver rolle kan kun åbne sine egne sider (direkte URL omgår ikke kontrollen)', function (Miljoe $m) {
    $sider = ['/kasserer' => 'regnskab.skriv', '/formand' => 'regnskab.formandsflade', '/revision' => 'revision.modul', '/medlem' => 'medlem.portal',
        '/admin/brugere' => 'admin.brugere', '/brugere' => 'brugere.oversigt', '/godkendelser' => 'anmodninger.behandl', '/admin/log' => 'admin.log'];
    foreach (Adgang::ROLLER as $i => $rolle) {
        $b = $m->bruger($rolle, "$rolle$i@forening.dk", mfa: Adgang::erFoelsom($rolle));
        $k = $m->klient();
        $k->logInd($b);
        foreach ($sider as $sti => $ret) {
            $r = $k->get($sti);
            lig(Adgang::kan($rolle, $ret) ? 200 : 404, $r->status, "$rolle åbner $sti");
        }
    }
});

test('§ 30: Administratoren kan ikke tilgå regnskabs- eller revisionsmodulet', function (Miljoe $m) {
    $k = $m->klient();
    $k->logInd($m->bruger('administrator', 'a@forening.dk'));
    foreach (['/kasserer', '/formand', '/revision', '/medlem', '/godkendelser'] as $sti) {
        status(404, $k->get($sti), $sti);
    }
    foreach (['regnskab.laes', 'regnskab.skriv', 'revision.modul', 'medlem.portal', 'medlemsvisning.preview', 'anmodninger.behandl'] as $ret) {
        sand(!Adgang::kan('administrator', $ret), "Administrator må ikke have $ret");
    }
});

test('§ 30: Kassereren og formanden kan ikke tilgå revisionsmodulet', function (Miljoe $m) {
    foreach (['kasserer', 'formand'] as $rolle) {
        $k = $m->klient();
        $k->logInd($m->bruger($rolle, "$rolle@forening.dk"));
        status(404, $k->get('/revision'), $rolle);
        sand(!Adgang::kan($rolle, 'revision.modul'));
    }
});

test('§ 30: Formanden og revisorerne kan ikke ændre regnskabet', function () {
    sand(!Adgang::kan('formand', 'regnskab.skriv'));
    sand(!Adgang::kan('revisor', 'regnskab.skriv'));
    sand(Adgang::kan('formand', 'regnskab.laes') && Adgang::kan('revisor', 'regnskab.laes'));
});

test('§ 30: Deaktiverede brugere mister adgangen øjeblikkeligt', function (Miljoe $m) {
    $kas = $m->bruger('kasserer', 'k@forening.dk');
    $adm = $m->bruger('administrator', 'a@forening.dk');
    $kk = $m->klient();
    $kk->logInd($kas);
    status(200, $kk->get('/kasserer'));
    $ka = $m->klient();
    $ka->logInd($adm);
    videreTil('/admin/brugere', $ka->post("/brugere/{$kas['id']}/deaktiver", ['begrundelse' => 'Kompromitteret konto']));
    videreTil('/login', $kk->get('/kasserer'));
    status(401, $kk->post('/login', ['email' => $kas['email'], 'adgangskode' => $kas['kode']], false), 'Kan ikke logge ind igen');
});

// ============================================================ § 3.6: administratoren kan ikke omgå adgangskontrollen

test('§ 3.6: Administratoren kan ikke invitere sig selv eller ændre sin egen konto', function (Miljoe $m) {
    $adm = $m->bruger('administrator', 'a@forening.dk');
    $k = $m->klient();
    $k->logInd($adm);
    $k->post('/admin/inviter', ['navn' => 'Mig', 'email' => 'a@forening.dk', 'rolle' => 'kasserer', 'begrundelse' => 'x']);
    lig(0, (int) $m->db->vaerdi('SELECT COUNT(*) FROM invitationer'));
    $k->post("/admin/brugere/{$adm['id']}/anmod", ['type' => 'tildel_rolle', 'rolle' => 'kasserer', 'begrundelse' => 'x']);
    lig(0, (int) $m->db->vaerdi('SELECT COUNT(*) FROM rolleanmodninger'));
    status(404, $k->get('/godkendelser'), 'Administrator kan ikke godkende');
    // Databasen afviser også direkte forsøg
    $fejlede = false;
    try {
        $m->db->indsaet('brugerroller', ['id' => 'x', 'bruger_id' => $adm['id'], 'rolle_kode' => 'kasserer', 'gyldig_fra' => Ur::iso(), 'tildelt_af' => $adm['id']]);
    } catch (PDOException) {
        $fejlede = true;
    }
    sand($fejlede, 'Databasen skal afvise selvtildeling');
});

test('§ 3.6: Følsom rolle sendes først efter formandens godkendelse', function (Miljoe $m) {
    $adm = $m->bruger('administrator', 'a@forening.dk');
    $for = $m->bruger('formand', 'f@forening.dk');
    $ka = $m->klient();
    $ka->logInd($adm);
    $ka->post('/admin/inviter', ['navn' => 'Ny Kasserer', 'email' => 'ny@forening.dk', 'rolle' => 'kasserer', 'begrundelse' => 'Valgt på GF']);
    lig('afventer_godkendelse', $m->db->vaerdi('SELECT status FROM invitationer'));
    lig(0, count($m->app->post->sendt), 'Ingen mail før godkendelse');
    $kf = $m->klient();
    $kf->logInd($for);
    $id = (string) $m->db->vaerdi('SELECT id FROM rolleanmodninger');
    videreTil('/godkendelser', $kf->post("/godkendelser/$id", ['valg' => 'godkend']));
    lig('sendt', $m->db->vaerdi('SELECT status FROM invitationer'));
    lig(1, count($m->app->post->sendt));
    // Den inviterede opretter sin adgang via linket
    preg_match('#/invitation/([A-Za-z0-9_\-]+)#', $m->app->post->sendt[0]['tekst'], $mt);
    $kn = $m->klient();
    status(200, $kn->get('/invitation/' . $mt[1]));
    status(422, $kn->post('/invitation/' . $mt[1], ['adgangskode' => 'kort', 'adgangskode2' => 'kort'], false));
    videreTil('/login', $kn->post('/invitation/' . $mt[1], ['adgangskode' => 'Kassen stemmer altid', 'adgangskode2' => 'Kassen stemmer altid'], false));
    lig('kasserer', $m->db->vaerdi("SELECT br.rolle_kode FROM brugere b JOIN brugerroller br ON br.bruger_id = b.id WHERE b.email = 'ny@forening.dk'"));
    status(404, $kn->get('/invitation/' . $mt[1]), 'Linket kan kun bruges én gang');
});

test('§ 3.6: Ingen kan godkende egne anmodninger; formandsrollen godkendes af en revisor', function (Miljoe $m) {
    $adm = $m->bruger('administrator', 'a@forening.dk');
    $for = $m->bruger('formand', 'f@forening.dk');
    $rev = $m->bruger('revisor', 'r@forening.dk');
    $med = $m->bruger('medlem', 'm@forening.dk', mfa: false);
    $ka = $m->klient();
    $ka->logInd($adm);
    // Ny formand: skal godkendes af revisor, ikke af den siddende formand
    $ka->post("/admin/brugere/{$med['id']}/anmod", ['type' => 'tildel_rolle', 'rolle' => 'formand', 'begrundelse' => 'Ny formand valgt']);
    $id = (string) $m->db->vaerdi('SELECT id FROM rolleanmodninger');
    $kf = $m->klient();
    $kf->logInd($for);
    status(403, $kf->post("/godkendelser/$id", ['valg' => 'godkend']), 'Formanden må ikke godkende formandsrollen');
    $kr = $m->klient();
    $kr->logInd($rev);
    videreTil('/godkendelser', $kr->post("/godkendelser/$id", ['valg' => 'godkend']));
    lig('formand', $m->db->vaerdi('SELECT rolle_kode FROM brugerroller WHERE bruger_id = ? AND gyldig_til IS NULL', [$med['id']]));
    // Formanden kan ikke godkende en ændring af sin egen e-mail
    $ka->post("/admin/brugere/{$for['id']}/anmod", ['type' => 'aendr_email', 'ny_email' => 'privat@example.dk', 'begrundelse' => 'x']);
    $id2 = (string) $m->db->vaerdi("SELECT id FROM rolleanmodninger WHERE type = 'aendr_email'");
    status(403, $kf->post("/godkendelser/$id2", ['valg' => 'godkend']));
});

test('§ 3.6: Administratoren kan ikke vælge eller nulstille andres adgangskode', function (Miljoe $m) {
    $routes = array_map(fn ($r) => $r[1], App::RUTER);
    foreach ($routes as $r) {
        sand(!preg_match('#admin.*(kode|password|nulstil)#i', $r), "Uventet administratorrute: $r");
    }
    $kas = $m->bruger('kasserer', 'k@forening.dk');
    $k = $m->klient();
    $k->post('/glemt', ['email' => $kas['email']], false);
    lig($kas['email'], $m->app->post->sendt[0]['til'] ?? null, 'Linket sendes kun til brugerens egen e-mail');
});

test('Nulstilling af adgangskode logger alle sessioner ud', function (Miljoe $m) {
    $med = $m->bruger('medlem', 'm@forening.dk', mfa: false);
    $k = $m->klient();
    $k->logInd($med);
    status(200, $k->get('/medlem'));
    $m->klient()->post('/glemt', ['email' => $med['email']], false);
    preg_match('#/nulstil/([A-Za-z0-9_\-]+)#', $m->app->post->sendt[0]['tekst'], $mt);
    videreTil('/login', $m->klient()->post('/nulstil/' . $mt[1], ['adgangskode' => 'Helt ny og lang kode', 'adgangskode2' => 'Helt ny og lang kode'], false));
    videreTil('/login', $k->get('/medlem'));
});

test('Glemt adgangskode afslører ikke, om e-mailen findes', function (Miljoe $m) {
    $a = $m->klient()->post('/glemt', ['email' => 'findes.ikke@forening.dk'], false);
    $m->bruger('medlem', 'm@forening.dk', mfa: false);
    $b = $m->klient()->post('/glemt', ['email' => 'm@forening.dk'], false);
    lig($a->headers['Location'], $b->headers['Location']);
});

// ============================================================ § 21: ændringslog

test('§ 21: Ændringsloggen kan ikke ændres, og hashkæden opdager manipulation', function (Miljoe $m) {
    $adm = $m->bruger('administrator', 'a@forening.dk');
    $k = $m->klient();
    $k->logInd($adm);
    $k->post('/admin/inviter', ['navn' => 'Medlem', 'email' => 'm@forening.dk', 'rolle' => 'medlem']);
    $k->post('/admin/inviter', ['navn' => 'Medlem 2', 'email' => 'm2@forening.dk', 'rolle' => 'medlem']);
    sand($m->app->log->verificer()['ok']);
    foreach (['UPDATE aendringslog SET handling = ?', 'DELETE FROM aendringslog WHERE handling <> ?'] as $sql) {
        $afvist = false;
        try {
            $m->db->koer($sql, ['x']);
        } catch (PDOException) {
            $afvist = true;
        }
        sand($afvist, "Databasen skal afvise: $sql");
    }
    if ($m->db->driver === 'sqlite') {
        // Simulér en hostingejer, der fjerner triggeren og ændrer en række
        $m->db->pdo->exec('DROP TRIGGER trg_log_no_update');
        $m->db->koer("UPDATE aendringslog SET handling = 'skjult' WHERE id = 1");
        sand(!$m->app->log->verificer()['ok'], 'Hashkæden skal afsløre ændringen');
    }
});

test('§ 21: Administratoren ser kun administrative og tekniske hændelser', function (Miljoe $m) {
    $adm = $m->bruger('administrator', 'a@forening.dk');
    $m->app->log->skriv('regnskab', 'postering.bogfoert', 'postering', 'p1', null, null, ['beloeb' => 123456]);
    $m->app->log->skriv('revision', 'note.oprettet', 'note', 'n1', null);
    $k = $m->klient();
    $k->logInd($adm);
    $r = $k->get('/admin/log');
    status(200, $r);
    sand(!str_contains($r->krop, 'postering.bogfoert') && !str_contains($r->krop, 'note.oprettet'), 'Regnskabs- og revisionshændelser må ikke vises');
});
