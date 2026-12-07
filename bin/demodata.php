<?php
declare(strict_types=1);
// Fylder en TOM udviklingsdatabase med fiktive data for "Kulturforeningen Bakkehuset".
// Brug kun til afprøvning – aldrig på foreningens rigtige database.
// Kør: php bin/demodata.php
$rod = dirname(__DIR__);
require $rod . '/src/bootstrap.php';

use Regnskab\App;
use Regnskab\Config;
use Regnskab\Db;
use Regnskab\Sikkerhed\Adgangskode;
use Regnskab\Sikkerhed\Krypto;
use Regnskab\Sikkerhed\Totp;
use Regnskab\Ur;

$cfg = Config::indlaes($rod);
if ($cfg->erDrift()) {
    fwrite(STDERR, "Demodata må ikke indlæses i drift.\n");
    exit(1);
}
$app = new App(Config::fraArray(['miljoe' => 'test'] + (require $rod . '/config.php'), $rod), $rod);
$db = $app->db;
if ((int) $db->vaerdi('SELECT COUNT(*) FROM regnskabsaar') > 0) {
    fwrite(STDERR, "Databasen indeholder allerede regnskabsdata. Demodata indlæses kun i en tom database.\n");
    exit(1);
}

$krypto = new Krypto($cfg->dataNoegle());
$opret = static function (string $navn, string $email, string $rolle, string $kode) use ($db, $krypto): array {
    $id = Db::uuid();
    $totp = in_array($rolle, ['administrator', 'kasserer', 'formand', 'revisor'], true) ? Totp::nyHemmelighed() : null;
    $db->indsaet('brugere', ['id' => $id, 'email' => $email, 'navn' => $navn, 'status' => 'aktiv', 'pw_hash' => Adgangskode::hash($kode),
        'mfa_secret_enc' => $totp ? $krypto->krypter($totp) : null, 'mfa_aktiv' => $totp ? 1 : 0, 'oprettet_tid' => Ur::iso()]);
    $db->indsaet('brugerroller', ['id' => Db::uuid(), 'bruger_id' => $id, 'rolle_kode' => $rolle, 'gyldig_fra' => Ur::iso(), 'tildelt_af' => null]);
    return ['id' => $id, 'email' => $email, 'kode' => $kode, 'totp' => $totp, 'rolle' => $rolle];
};

$brugere = [
    $opret('Mette Kjær', 'kasserer@bakkehuset.test', 'kasserer', 'Kassen stemmer altid'),
    $opret('Peter Lund', 'formand@bakkehuset.test', 'formand', 'Formanden læser med'),
    $opret('Hanne Bech', 'revisor@bakkehuset.test', 'revisor', 'Revisor tjekker bilag'),
    $opret('Karen Vestergaard', 'medlem@bakkehuset.test', 'medlem', 'Medlem af foreningen'),
];
if ((int) $db->vaerdi("SELECT COUNT(*) FROM brugere b JOIN brugerroller r ON r.bruger_id = b.id WHERE r.rolle_kode = 'administrator'") === 0) {
    $brugere[] = $opret('Jonas Holm', 'admin@bakkehuset.test', 'administrator', 'Systemet kører fint');
}
$kas = $brugere[0];

$app->aar->opret($kas, '2026', '01.01.2026', '31.12.2026');
$app->bank->opretKonto($kas, 'Nordbank driftskonto', 'k5000', '1234 0004417');
$bf = $app->bogf;

$bf->opret($kas, 'aabningsbalance', ['dato' => '01.01.2026', 'beskrivelse' => 'Åbningsbalance fra regnskab 2025'], [
    ['konto_id' => 'k5000', 'debet' => 6124018, 'kredit' => 0], ['konto_id' => 'k5100', 'debet' => 185000, 'kredit' => 0],
    ['konto_id' => 'k6100', 'debet' => 0, 'kredit' => 350000], ['konto_id' => 'k6000', 'debet' => 0, 'kredit' => 5959018]], true);

$pdf = static function (string $tekst) use ($rod): string {
    $f = sys_get_temp_dir() . '/demo-' . bin2hex(random_bytes(4)) . '.pdf';
    $indhold = "BT /F1 14 Tf 72 720 Td (" . str_replace(['(', ')'], '', $tekst) . ") Tj ET";
    file_put_contents($f, "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj\n"
        . "3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 420 595]/Contents 4 0 R/Resources<</Font<</F1 5 0 R>>>>>>endobj\n"
        . "4 0 obj<</Length " . strlen($indhold) . ">>stream\n$indhold\nendstream endobj\n5 0 obj<</Type/Font/Subtype/Type1/BaseFont/Helvetica>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n");
    return $f;
};
$bilag = static fn (string $navn, string $tekst) => $app->bilag->gem($kas, ['navn' => $navn, 'sti' => $pdf($tekst), 'stoerrelse' => 1, 'fejl' => 0], 'faktura');

$poster = [
    ['ind', '05.01.2026', 'Kontingent 2026 – medlem 1014', 30000, 'k1000', 'k5000', true],
    ['ind', '05.01.2026', 'Kontingent 2026 – medlem 1027', 30000, 'k1000', 'k5000', false],
    ['ud', '07.01.2026', 'Husleje januar – Bakkehuset ApS', 300000, 'k4100', 'k5000', true],
    ['ud', '15.01.2026', 'Kaffe og kage, bestyrelsesmøde (kontant)', 18600, 'k4200', 'k5100', true],
    ['ind', '24.01.2026', 'Billetsalg nytårskoncert (MobilePay)', 345000, 'k1400', 'k5000', true],
    ['ud', '27.01.2026', 'Mikrofoner til foredragssal – Thomann', 124900, 'k4800', 'k5000', true],
    ['ud', '02.02.2026', 'Ansvarsforsikring 2026 – Tryg', 106250, 'k4900', 'k5000', true],
    ['ind', '10.02.2026', 'Lokaletilskud – Næstved Kommune', 1500000, 'k1100', 'k5000', true],
    ['ud', '14.03.2026', 'Generalforsamling – leje af stole', 45000, 'k4200', 'k5000', false],
];
$ider = [];
foreach ($poster as [$ret, $d, $tekst, $b, $konto, $bet, $medBilag]) {
    $ider[] = $bf->simpel($kas, ['dato' => $d, 'beskrivelse' => $tekst, 'beloeb' => $b, 'konto_id' => $konto, 'betalingskonto_id' => $bet,
        'bilag_ids' => $medBilag ? [$bilag(preg_replace('/\W+/u', '-', mb_strtolower($tekst)) . '.pdf', $tekst)] : []], $ret, true);
}
// En rettelse: forsikringen blev bogført på "Øvrige udgifter" i stedet for "Forsikringer"
$bf->korriger($kas, $ider[6], '20.02.2026', [['konto_id' => 'k4400', 'debet' => 106250, 'kredit' => 0], ['konto_id' => 'k5000', 'debet' => 0, 'kredit' => 106250]], 'Forkert konto – skulle være forsikring');
// En kladde og et bilag i bakken
$bf->simpel($kas, ['dato' => '20.03.2026', 'beskrivelse' => 'Maling til kulisser – Silvan', 'beloeb' => 64230, 'konto_id' => 'k4800', 'betalingskonto_id' => 'k5000'], 'ud', false);
$bilag('kvittering-blomster.pdf', 'Blomster til foredragsholder 149,95');

// Kontoudtog for januar og februar
$csv = "Bogført;Tekst;Beløb;Saldo\n"
    . "05.01.2026;MobilePay kontingent;600,00;61.840,18\n"
    . "07.01.2026;BS Bakkehuset ApS husleje jan;-3.000,00;58.840,18\n"
    . "24.01.2026;MobilePay Bakkehuset billetter;3.450,00;62.290,18\n"
    . "28.01.2026;THOMANN GMBH;-1.249,00;61.041,18\n"
    . "30.01.2026;NETS GEBYR;-89,00;60.952,18\n"
    . "03.02.2026;Tryg Forsikring A/S;-1.062,50;59.889,68\n"
    . "10.02.2026;Næstved Kommune tilskud;15.000,00;74.889,68\n";
$udtog = sys_get_temp_dir() . '/demo-udtog.csv';
file_put_contents($udtog, $csv);
$rk = \Regnskab\Domaene\Kontoudtog::laes($udtog, 'udtog.csv');
$bank = $app->bank->konti()[0];
$filId = Db::uuid();
$noegle = 'kontoudtog/demo/' . $filId;
@mkdir(dirname($cfg->get('privat_mappe') . '/' . $noegle), 0700, true);
copy($udtog, $cfg->get('privat_mappe') . '/' . $noegle);
$db->indsaet('bilag', ['id' => $filId, 'fil_noegle' => $noegle, 'filnavn' => 'nordbank-jan-feb-2026.csv', 'mimetype' => 'text/csv', 'stoerrelse_bytes' => strlen($csv),
    'sha256' => hash('sha256', $csv), 'dokumenttype' => 'kontoudtog', 'status' => 'afventer', 'uploadet_tid' => Ur::iso(), 'uploadet_af' => $kas['id']]);
$profil = \Regnskab\Domaene\Kontoudtog::gaetProfil($rk);
$app->bank->importer($kas, $bank, $filId, $rk, $profil, range(2, count($rk)));
// Godkend det sikre forslag for huslejen
foreach ($app->bank->forslag($bank, '2026-01-01', '2026-12-31') as $bevId => $f) {
    if ($f[0]['type'] === '1:1' && $f[0]['dage'] <= 1) {
        $app->bank->godkendMatch($kas, (string) $bevId, [$f[0]['posteringer'][0]['id']]);
    }
}

echo "Demodata for Kulturforeningen Bakkehuset er indlæst.\n\nLogin (adgangskode · nøgle til godkenderapp):\n";
foreach ($brugere as $b) {
    printf("  %-28s %-24s %s\n", $b['email'], $b['kode'], $b['totp'] ? Totp::formater($b['totp']) : '(intet totrinslogin)');
}
