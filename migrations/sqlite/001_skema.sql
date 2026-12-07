-- =====================================================================
-- Foreningsregnskab – databaseskema (etape 1-forslag)
-- Dialekt: SQLite (Cloudflare D1). Kan oversættes til MySQL/MariaDB.
-- Beløb gemmes ALTID som heltal i øre (INTEGER). Ingen kommatal.
-- Datoer: 'ÅÅÅÅ-MM-DD' (TEXT). Tidspunkter: ISO 8601 i UTC (TEXT).
-- Identifikatorer: TEXT (UUID v7) for forretningsobjekter.
-- =====================================================================
PRAGMA foreign_keys = ON;

-- ---------------------------------------------------------------------
-- 1. Forening, brugere, roller og rettigheder
-- ---------------------------------------------------------------------
CREATE TABLE forening (
  id              TEXT PRIMARY KEY,
  navn            TEXT NOT NULL,
  cvr             TEXT,
  adresse         TEXT,
  logo_fil_noegle     TEXT,
  opbevaring_aar  INTEGER NOT NULL DEFAULT 5 CHECK (opbevaring_aar >= 5),
  oprettet_tid    TEXT NOT NULL
);

CREATE TABLE brugere (
  id               TEXT PRIMARY KEY,
  email            TEXT NOT NULL UNIQUE COLLATE NOCASE,
  navn             TEXT NOT NULL,
  status           TEXT NOT NULL DEFAULT 'inviteret'
                   CHECK (status IN ('inviteret','aktiv','deaktiveret')),
  -- Kun medlemmer med lokalt login har hash. Tillidsfolk logger ind via Cloudflare Access.
  pw_hash          TEXT,
  mfa_secret_enc   TEXT,                      -- krypteret TOTP-hemmelighed
  mfa_aktiv        INTEGER NOT NULL DEFAULT 0 CHECK (mfa_aktiv IN (0,1)),
  mfa_sidste_trin  INTEGER,                   -- forhindrer genbrug af samme kode
  sidste_login_tid TEXT,
  oprettet_tid     TEXT NOT NULL,
  deaktiveret_tid  TEXT
);

CREATE TABLE roller (
  kode     TEXT PRIMARY KEY
           CHECK (kode IN ('administrator','kasserer','formand','revisor','medlem')),
  navn     TEXT NOT NULL,
  foelsom  INTEGER NOT NULL CHECK (foelsom IN (0,1))   -- kræver uafhængig godkendelse
);

CREATE TABLE rettigheder (
  kode         TEXT PRIMARY KEY,               -- fx 'postering.bogfoer'
  beskrivelse  TEXT NOT NULL
);

CREATE TABLE rolle_rettigheder (
  rolle_kode      TEXT NOT NULL REFERENCES roller(kode),
  rettighed_kode  TEXT NOT NULL REFERENCES rettigheder(kode),
  PRIMARY KEY (rolle_kode, rettighed_kode)
);

-- Anmodninger om følsomme ændringer (four-eyes). Ingen kan godkende egen anmodning.
CREATE TABLE rolleanmodninger (
  id             TEXT PRIMARY KEY,
  type           TEXT NOT NULL CHECK (type IN ('tildel_rolle','fjern_rolle','aendr_email','genaabn_aar','nulstil_mfa')),
  bruger_id      TEXT REFERENCES brugere(id),
  rolle_kode     TEXT REFERENCES roller(kode),
  ny_email       TEXT,
  regnskabsaar_id TEXT,
  begrundelse    TEXT NOT NULL,
  anmodet_af     TEXT NOT NULL REFERENCES brugere(id),
  anmodet_tid    TEXT NOT NULL,
  status         TEXT NOT NULL DEFAULT 'afventer' CHECK (status IN ('afventer','godkendt','afvist','annulleret')),
  behandlet_af   TEXT REFERENCES brugere(id),
  behandlet_tid  TEXT,
  CHECK (behandlet_af IS NULL OR behandlet_af <> anmodet_af),
  CHECK (bruger_id IS NULL OR bruger_id <> anmodet_af OR type = 'genaabn_aar')
);

-- Rollehistorik bevares (gyldig_til sættes i stedet for at slette).
CREATE TABLE brugerroller (
  id             TEXT PRIMARY KEY,
  bruger_id      TEXT NOT NULL REFERENCES brugere(id),
  rolle_kode     TEXT NOT NULL REFERENCES roller(kode),
  gyldig_fra     TEXT NOT NULL,
  gyldig_til     TEXT,
  tildelt_af     TEXT REFERENCES brugere(id),  -- NULL kun ved førstegangsopsætning (CLI)
  anmodning_id   TEXT REFERENCES rolleanmodninger(id),
  CHECK (tildelt_af IS NULL OR tildelt_af <> bruger_id)   -- ingen tildeler sig selv en rolle
);
CREATE INDEX ix_brugerroller_aktiv ON brugerroller(bruger_id) WHERE gyldig_til IS NULL;

CREATE TABLE invitationer (
  id           TEXT PRIMARY KEY,
  email        TEXT NOT NULL COLLATE NOCASE,
  navn         TEXT NOT NULL,
  rolle_kode   TEXT NOT NULL REFERENCES roller(kode),
  status       TEXT NOT NULL DEFAULT 'sendt'
               CHECK (status IN ('afventer_godkendelse','sendt','brugt','annulleret','afvist')),
  token_hash   TEXT UNIQUE,                   -- kun hash af engangstoken gemmes; sættes ved afsendelse
  udloeber_tid TEXT,
  oprettet_af  TEXT NOT NULL REFERENCES brugere(id),
  oprettet_tid TEXT NOT NULL,
  brugt_tid    TEXT,
  anmodning_id TEXT REFERENCES rolleanmodninger(id)   -- påkrævet for følsomme roller
);

CREATE TABLE sessioner (
  id            TEXT PRIMARY KEY,             -- hash af session-token
  bruger_id     TEXT NOT NULL REFERENCES brugere(id),
  mfa_ok        INTEGER NOT NULL DEFAULT 0 CHECK (mfa_ok IN (0,1)),
  csrf          TEXT NOT NULL,
  oprettet_tid  TEXT NOT NULL,
  sidst_aktiv_tid TEXT NOT NULL,
  udloeber_tid  TEXT NOT NULL,
  tilbagekaldt_tid TEXT
);
CREATE INDEX ix_sessioner_bruger ON sessioner(bruger_id);

CREATE TABLE nulstillinger (                  -- engangslinks til ny adgangskode
  id            TEXT PRIMARY KEY,
  bruger_id     TEXT NOT NULL REFERENCES brugere(id),
  token_hash    TEXT NOT NULL UNIQUE,
  oprettet_tid  TEXT NOT NULL,
  udloeber_tid  TEXT NOT NULL,
  brugt_tid     TEXT
);

CREATE TABLE loginforsoeg (
  id        INTEGER PRIMARY KEY,
  noegle    TEXT NOT NULL,                    -- hash af e-mail + IP-præfiks
  tid       TEXT NOT NULL,
  succes    INTEGER NOT NULL CHECK (succes IN (0,1))
);
CREATE INDEX ix_loginforsoeg ON loginforsoeg(noegle, tid);

-- ---------------------------------------------------------------------
-- 2. Regnskabsår, kontoplan og bankkonti
-- ---------------------------------------------------------------------
CREATE TABLE regnskabsaar (
  id             TEXT PRIMARY KEY,
  navn           TEXT NOT NULL UNIQUE,         -- fx '2026'
  startdato      TEXT NOT NULL,
  slutdato       TEXT NOT NULL,
  status         TEXT NOT NULL DEFAULT 'under_udarbejdelse' CHECK (status IN (
                   'under_udarbejdelse','klar_til_revision','under_revision',
                   'returneret','revision_afsluttet','klar_til_gf',
                   'godkendt_gf','afsluttet')),
  laast          INTEGER NOT NULL DEFAULT 0 CHECK (laast IN (0,1)),
  gf_dato        TEXT,
  gf_referat_ref TEXT,
  primo_fra_aar_id TEXT REFERENCES regnskabsaar(id),
  opbevares_til  TEXT,                          -- beregnes ved afslutning
  CHECK (slutdato > startdato)
);

CREATE TABLE kontogrupper (
  id         TEXT PRIMARY KEY,
  navn       TEXT NOT NULL,
  type       TEXT NOT NULL CHECK (type IN ('indtaegt','udgift','aktiv','passiv')),
  sortering  INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE konti (
  id           TEXT PRIMARY KEY,
  nummer       INTEGER NOT NULL UNIQUE,
  navn         TEXT NOT NULL,
  type         TEXT NOT NULL CHECK (type IN ('indtaegt','udgift','aktiv','passiv')),
  gruppe_id    TEXT REFERENCES kontogrupper(id),
  sortering    INTEGER NOT NULL DEFAULT 0,
  aktiv        INTEGER NOT NULL DEFAULT 1 CHECK (aktiv IN (0,1)),
  er_betalingskonto INTEGER NOT NULL DEFAULT 0 CHECK (er_betalingskonto IN (0,1)),
  -- Systemroller gør årsafslutning uafhængig af kontonumre:
  systemrolle  TEXT UNIQUE CHECK (systemrolle IN ('egenkapital','aarets_resultat','kasse','tilgodehavender','skyldige'))
);

-- Linjer refererer konto_id, så omnummerering ændrer ikke historikken. Ændringer logges her.
CREATE TABLE kontonummer_historik (
  id             INTEGER PRIMARY KEY,
  konto_id       TEXT NOT NULL REFERENCES konti(id),
  gammelt_nummer INTEGER NOT NULL,
  nyt_nummer     INTEGER NOT NULL,
  gammelt_navn   TEXT,
  nyt_navn       TEXT,
  aendret_tid    TEXT NOT NULL,
  aendret_af     TEXT NOT NULL REFERENCES brugere(id)
);

CREATE TABLE bankkonti (
  id               TEXT PRIMARY KEY,
  konto_id         TEXT NOT NULL UNIQUE REFERENCES konti(id),   -- finanskonto, fx 5000
  navn             TEXT NOT NULL,
  kontonr_maskeret TEXT,                        -- fx '•••• 4417' (vises aldrig til medlemmer)
  importprofil     TEXT,                        -- JSON: kolonner, datoformat, decimaltegn
  aktiv            INTEGER NOT NULL DEFAULT 1
);

-- ---------------------------------------------------------------------
-- 3. Bilag
-- ---------------------------------------------------------------------
CREATE TABLE bilag (
  id                TEXT PRIMARY KEY,
  fil_noegle            TEXT NOT NULL UNIQUE,        -- nøgle i bilagsdatabasen (fillager); aldrig offentligt link
  filnavn           TEXT NOT NULL,
  mimetype          TEXT NOT NULL CHECK (mimetype IN
                     ('application/pdf','image/jpeg','image/png','image/heic',
                      'text/csv','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')),  -- de to sidste kun for kontoudtog
  stoerrelse_bytes  INTEGER NOT NULL CHECK (stoerrelse_bytes > 0 AND stoerrelse_bytes <= 20971520),
  sha256            TEXT NOT NULL,
  dokumenttype      TEXT NOT NULL DEFAULT 'kvittering'
                    CHECK (dokumenttype IN ('kvittering','faktura','kontoudtog','kontrakt','referat','andet')),
  beskrivelse       TEXT,
  beloeb_oere       INTEGER,
  status            TEXT NOT NULL DEFAULT 'afventer'
                    CHECK (status IN ('afventer','tilknyttet_kladde','bogfoert')),
  -- Redigeret/anonymiseret kopi til medlemsvisning peger på originalen:
  original_bilag_id TEXT REFERENCES bilag(id),
  erstattet_af_id   TEXT REFERENCES bilag(id),
  uploadet_tid      TEXT NOT NULL,
  uploadet_af       TEXT NOT NULL REFERENCES brugere(id)
);
CREATE INDEX ix_bilag_status ON bilag(status);
CREATE INDEX ix_bilag_sha ON bilag(sha256);

-- ---------------------------------------------------------------------
-- 4. Posteringer (dobbelt bogføring)
-- ---------------------------------------------------------------------
CREATE TABLE posteringer (
  id                    TEXT PRIMARY KEY,
  regnskabsaar_id       TEXT NOT NULL REFERENCES regnskabsaar(id),
  bilagsnummer          INTEGER,                 -- tildeles ved bogføring, fortløbende pr. år
  dato                  TEXT NOT NULL,
  beskrivelse           TEXT NOT NULL,
  modpart               TEXT,
  type                  TEXT NOT NULL CHECK (type IN ('indtaegt','udgift','overfoersel',
                          'tilbagebetaling','aabningsbalance','manuel','rettelse','aarsafslutning')),
  status                TEXT NOT NULL DEFAULT 'kladde' CHECK (status IN ('kladde','bogfoert')),
  retter_postering_id   TEXT REFERENCES posteringer(id),
  interne_bemaerkninger TEXT,
  oprettet_tid          TEXT NOT NULL,
  oprettet_af           TEXT NOT NULL REFERENCES brugere(id),
  bogfoert_tid          TEXT,
  bogfoert_af           TEXT REFERENCES brugere(id),
  indholds_hash         TEXT,                    -- hash af linjer + bilag ved bogføring
  UNIQUE (regnskabsaar_id, bilagsnummer),
  CHECK (type <> 'rettelse' OR retter_postering_id IS NOT NULL)
);
CREATE INDEX ix_post_aar_dato ON posteringer(regnskabsaar_id, dato);
CREATE INDEX ix_post_status ON posteringer(status);

CREATE TABLE posteringslinjer (
  id            TEXT PRIMARY KEY,
  postering_id  TEXT NOT NULL REFERENCES posteringer(id),
  konto_id      TEXT NOT NULL REFERENCES konti(id),
  debet_oere    INTEGER NOT NULL DEFAULT 0 CHECK (debet_oere  >= 0),
  kredit_oere   INTEGER NOT NULL DEFAULT 0 CHECK (kredit_oere >= 0),
  tekst         TEXT,
  CHECK ((debet_oere = 0) <> (kredit_oere = 0))   -- præcis én side > 0
);
CREATE INDEX ix_linjer_post ON posteringslinjer(postering_id);
CREATE INDEX ix_linjer_konto ON posteringslinjer(konto_id);

-- Bilagsrelationer med historik: fjernelse registreres, rækken slettes ikke.
CREATE TABLE bilagsrelationer (
  id            TEXT PRIMARY KEY,
  postering_id  TEXT NOT NULL REFERENCES posteringer(id),
  bilag_id      TEXT NOT NULL REFERENCES bilag(id),
  tilknyttet_tid TEXT NOT NULL,
  tilknyttet_af  TEXT NOT NULL REFERENCES brugere(id),
  fjernet_tid   TEXT,
  fjernet_af    TEXT REFERENCES brugere(id),
  fjernet_begrundelse TEXT,
  CHECK (fjernet_tid IS NULL OR fjernet_begrundelse IS NOT NULL)
);
CREATE INDEX ix_bilagsrel_post ON bilagsrelationer(postering_id);
CREATE INDEX ix_bilagsrel_bilag ON bilagsrelationer(bilag_id);

-- ---------------------------------------------------------------------
-- 5. Bank: import, bevægelser, match og afstemning
-- ---------------------------------------------------------------------
CREATE TABLE bankimporter (
  id               TEXT PRIMARY KEY,
  bankkonto_id     TEXT NOT NULL REFERENCES bankkonti(id),
  kildefil_bilag_id TEXT REFERENCES bilag(id),   -- originalt kontoudtog gemmes som dokumentation
  filnavn          TEXT NOT NULL,
  periode_fra      TEXT,
  periode_til      TEXT,
  primosaldo_oere  INTEGER,
  ultimosaldo_oere INTEGER,
  antal_raekker    INTEGER NOT NULL,
  antal_dubletter  INTEGER NOT NULL DEFAULT 0,
  importeret_tid   TEXT NOT NULL,
  importeret_af    TEXT NOT NULL REFERENCES brugere(id)
);

CREATE TABLE bankbevaegelser (
  id            TEXT PRIMARY KEY,
  bankimport_id TEXT NOT NULL REFERENCES bankimporter(id),
  bankkonto_id  TEXT NOT NULL REFERENCES bankkonti(id),
  dato          TEXT NOT NULL,
  tekst         TEXT NOT NULL,
  reference     TEXT,
  beloeb_oere   INTEGER NOT NULL CHECK (beloeb_oere <> 0),
  saldo_oere    INTEGER,
  -- dato|beløb|normaliseret tekst|løbenr. samme dag → stopper dobbelt import
  fingeraftryk  TEXT NOT NULL,
  status        TEXT NOT NULL DEFAULT 'uafstemt' CHECK (status IN ('uafstemt','afstemt','ignoreret')),
  UNIQUE (bankkonto_id, fingeraftryk)
);
CREATE INDEX ix_bankbev_status ON bankbevaegelser(bankkonto_id, status, dato);

-- Mange-til-mange: én bankbevægelse kan matche flere posteringer (og omvendt).
CREATE TABLE bankmatch (
  id                TEXT PRIMARY KEY,
  bankbevaegelse_id TEXT NOT NULL REFERENCES bankbevaegelser(id),
  postering_id      TEXT NOT NULL REFERENCES posteringer(id),
  beloeb_oere       INTEGER NOT NULL,
  match_metode      TEXT NOT NULL CHECK (match_metode IN ('forslag','manuel','oprettet_fra_bank')),
  godkendt_tid      TEXT NOT NULL,
  godkendt_af       TEXT NOT NULL REFERENCES brugere(id),
  ophaevet_tid      TEXT,
  ophaevet_af       TEXT REFERENCES brugere(id),
  UNIQUE (bankbevaegelse_id, postering_id)
);
-- En bankbevægelse kan kun én gang danne en ny postering (ingen dobbelt bogføring):
CREATE UNIQUE INDEX ux_bank_oprettet ON bankmatch(bankbevaegelse_id)
  WHERE match_metode = 'oprettet_fra_bank' AND ophaevet_tid IS NULL;

CREATE TABLE bankafstemninger (
  id                  TEXT PRIMARY KEY,
  bankkonto_id        TEXT NOT NULL REFERENCES bankkonti(id),
  regnskabsaar_id     TEXT NOT NULL REFERENCES regnskabsaar(id),
  pr_dato             TEXT NOT NULL,
  bank_saldo_oere     INTEGER NOT NULL,
  regnskab_saldo_oere INTEGER NOT NULL,
  difference_oere     INTEGER NOT NULL,
  forklaring          TEXT,
  dokumentation_bilag_id TEXT REFERENCES bilag(id),
  udfoert_tid         TEXT NOT NULL,
  udfoert_af          TEXT NOT NULL REFERENCES brugere(id)
);

-- ---------------------------------------------------------------------
-- 6. Budget
-- ---------------------------------------------------------------------
CREATE TABLE budgetter (
  id               TEXT PRIMARY KEY,
  regnskabsaar_id  TEXT NOT NULL UNIQUE REFERENCES regnskabsaar(id)
);

CREATE TABLE budgetversioner (
  id             TEXT PRIMARY KEY,
  budget_id      TEXT NOT NULL REFERENCES budgetter(id),
  versionsnr     INTEGER NOT NULL,
  type           TEXT NOT NULL CHECK (type IN ('kladde','vedtaget','revision')),
  vedtaget_dato  TEXT,                          -- fx GF-dato
  begrundelse    TEXT,
  laast          INTEGER NOT NULL DEFAULT 0,
  oprettet_tid   TEXT NOT NULL,
  oprettet_af    TEXT NOT NULL REFERENCES brugere(id),
  UNIQUE (budget_id, versionsnr),
  CHECK (type <> 'revision' OR begrundelse IS NOT NULL)
);

CREATE TABLE budgetlinjer (
  budgetversion_id TEXT NOT NULL REFERENCES budgetversioner(id),
  konto_id         TEXT NOT NULL REFERENCES konti(id),
  beloeb_oere      INTEGER NOT NULL,
  PRIMARY KEY (budgetversion_id, konto_id)
);

-- ---------------------------------------------------------------------
-- 7. Medlemmer og kontingenter (valgfrit modul)
-- ---------------------------------------------------------------------
CREATE TABLE medlemmer (
  id               TEXT PRIMARY KEY,
  medlemsnummer    TEXT NOT NULL UNIQUE,
  navn             TEXT,                        -- NULL efter anonymisering
  email            TEXT,
  kategori         TEXT NOT NULL,
  bruger_id        TEXT UNIQUE REFERENCES brugere(id),   -- hvis medlemmet har portallogin
  aktiv            INTEGER NOT NULL DEFAULT 1,
  anonymiseret_tid TEXT
);

CREATE TABLE kontingentopkraevninger (
  id               TEXT PRIMARY KEY,
  medlem_id        TEXT NOT NULL REFERENCES medlemmer(id),
  regnskabsaar_id  TEXT NOT NULL REFERENCES regnskabsaar(id),
  beloeb_oere      INTEGER NOT NULL CHECK (beloeb_oere > 0),
  frist            TEXT NOT NULL,
  status           TEXT NOT NULL DEFAULT 'aaben' CHECK (status IN ('aaben','betalt','delvis','annulleret')),
  UNIQUE (medlem_id, regnskabsaar_id)
);

CREATE TABLE kontingentbetalinger (
  id                TEXT PRIMARY KEY,
  opkraevning_id    TEXT NOT NULL REFERENCES kontingentopkraevninger(id),
  beloeb_oere       INTEGER NOT NULL CHECK (beloeb_oere > 0),
  betalingsdato     TEXT NOT NULL,
  bankbevaegelse_id TEXT REFERENCES bankbevaegelser(id),
  postering_id      TEXT REFERENCES posteringer(id),
  registreret_tid   TEXT NOT NULL,
  registreret_af    TEXT NOT NULL REFERENCES brugere(id),
  UNIQUE (bankbevaegelse_id, opkraevning_id)       -- samme bankbetaling kan ikke tælle to gange
);

-- ---------------------------------------------------------------------
-- 8. Regnskabsversioner (øjebliksbilleder)
-- ---------------------------------------------------------------------
CREATE TABLE regnskabsversioner (
  id               TEXT PRIMARY KEY,
  regnskabsaar_id  TEXT NOT NULL REFERENCES regnskabsaar(id),
  versionsnr       INTEGER NOT NULL,
  aarsag           TEXT NOT NULL CHECK (aarsag IN ('aflevering','rettelse_under_revision','efter_godkendelse')),
  snapshot_fil_noegle  TEXT NOT NULL,              -- frosset JSON + rapporter
  indholds_hash    TEXT NOT NULL,
  oprettet_tid     TEXT NOT NULL,
  oprettet_af      TEXT NOT NULL REFERENCES brugere(id),
  UNIQUE (regnskabsaar_id, versionsnr)
);

-- Hvilke posteringer (og deres hash) indgår i versionen → difference mellem versioner
CREATE TABLE regnskabsversion_posteringer (
  regnskabsversion_id TEXT NOT NULL REFERENCES regnskabsversioner(id),
  postering_id        TEXT NOT NULL REFERENCES posteringer(id),
  postering_hash      TEXT NOT NULL,
  PRIMARY KEY (regnskabsversion_id, postering_id)
);

-- ---------------------------------------------------------------------
-- 9. Intern revision (adgang KUN for revisorrollen – håndhæves i API)
-- ---------------------------------------------------------------------
CREATE TABLE revisionsforloeb (
  id                  TEXT PRIMARY KEY,
  regnskabsaar_id     TEXT NOT NULL REFERENCES regnskabsaar(id),
  aktuel_version_id   TEXT NOT NULL REFERENCES regnskabsversioner(id),
  metode              TEXT NOT NULL DEFAULT 'stikproeve' CHECK (metode IN ('fuld','stikproeve')),
  status              TEXT NOT NULL DEFAULT 'aaben' CHECK (status IN ('aaben','returneret','afsluttet')),
  startet_tid         TEXT NOT NULL,
  afsluttet_tid       TEXT
);

CREATE TABLE revisionsopgaver (
  id           TEXT PRIMARY KEY,
  forloeb_id   TEXT NOT NULL REFERENCES revisionsforloeb(id),
  revisor_id   TEXT NOT NULL REFERENCES brugere(id),
  beskrivelse  TEXT NOT NULL,
  omfang       TEXT,                           -- JSON: konti/perioder
  status       TEXT NOT NULL DEFAULT 'aaben' CHECK (status IN ('aaben','i_gang','faerdig'))
);

CREATE TABLE revisionskontroller (
  id                  TEXT PRIMARY KEY,
  forloeb_id          TEXT NOT NULL REFERENCES revisionsforloeb(id),
  regnskabsversion_id TEXT NOT NULL REFERENCES regnskabsversioner(id),
  postering_id        TEXT NOT NULL REFERENCES posteringer(id),
  postering_hash      TEXT NOT NULL,           -- hash på kontroltidspunktet
  revisor_id          TEXT NOT NULL REFERENCES brugere(id),
  status              TEXT NOT NULL CHECK (status IN ('ikke_kontrolleret','under_kontrol',
                        'kontrolleret_uden_bemaerkninger','afventer_afklaring',
                        'mangler_dokumentation','kontrolleret_med_bemaerkninger',
                        'udtaget_til_stikproeve')),
  bemaerkning         TEXT,
  kontrol_tid         TEXT NOT NULL,
  -- Sættes automatisk, når posteringens/bilagets hash ændrer sig i en ny version:
  kraever_fornyet     INTEGER NOT NULL DEFAULT 0 CHECK (kraever_fornyet IN (0,1))
);
CREATE INDEX ix_revkontrol ON revisionskontroller(forloeb_id, postering_id, kontrol_tid);

CREATE TABLE revisionsstikproever (
  id           TEXT PRIMARY KEY,
  forloeb_id   TEXT NOT NULL REFERENCES revisionsforloeb(id),
  metode       TEXT NOT NULL CHECK (metode IN ('tilfaeldig','beloeb_over','konti','periode',
                 'kontant','manglende_bilag','rettelser','mulige_dubletter','manuel')),
  parametre    TEXT NOT NULL,                  -- JSON (grænse, konti, antal/procent ...)
  seed         TEXT,                           -- gør tilfældig udvælgelse reproducerbar
  oprettet_af  TEXT NOT NULL REFERENCES brugere(id),
  oprettet_tid TEXT NOT NULL
);

CREATE TABLE revisionsstikproeve_posteringer (
  stikproeve_id TEXT NOT NULL REFERENCES revisionsstikproever(id),
  postering_id  TEXT NOT NULL REFERENCES posteringer(id),
  PRIMARY KEY (stikproeve_id, postering_id)
);

-- Interne noter: særskilt tabel, krypteret tekst, aldrig i almindelige eksporter.
CREATE TABLE interne_revisionsnoter (
  id             TEXT PRIMARY KEY,
  forloeb_id     TEXT REFERENCES revisionsforloeb(id),
  objekttype     TEXT NOT NULL CHECK (objekttype IN ('postering','bilag','konto','bankafstemning','regnskab')),
  objekt_id      TEXT,
  revisor_id     TEXT NOT NULL REFERENCES brugere(id),
  tekst_krypteret TEXT NOT NULL,
  oprettet_tid   TEXT NOT NULL,
  redigeret_tid  TEXT
);
CREATE INDEX ix_noter_obj ON interne_revisionsnoter(objekttype, objekt_id);

-- Henvendelser til kassereren: SÆRSKILT objekt, oprettes bevidst af revisor.
CREATE TABLE revisionshenvendelser (
  id             TEXT PRIMARY KEY,
  forloeb_id     TEXT NOT NULL REFERENCES revisionsforloeb(id),
  emne           TEXT NOT NULL,
  spoergsmaal    TEXT NOT NULL,
  postering_id   TEXT REFERENCES posteringer(id),
  konto_id       TEXT REFERENCES konti(id),
  oprettet_af    TEXT NOT NULL REFERENCES brugere(id),
  oprettet_tid   TEXT NOT NULL,
  svarfrist      TEXT,
  status         TEXT NOT NULL DEFAULT 'afventer_svar'
                 CHECK (status IN ('afventer_svar','besvaret','afventer_fornyet_kontrol','afsluttet')),
  afsluttet_af   TEXT REFERENCES brugere(id),
  afsluttet_tid  TEXT
);

CREATE TABLE revisionsbesvarelser (
  id              TEXT PRIMARY KEY,
  henvendelse_id  TEXT NOT NULL REFERENCES revisionshenvendelser(id),
  afsender_id     TEXT NOT NULL REFERENCES brugere(id),
  tekst           TEXT NOT NULL,
  bilag_id        TEXT REFERENCES bilag(id),   -- supplerende dokumentation
  sendt_tid       TEXT NOT NULL
);
CREATE INDEX ix_besvar ON revisionsbesvarelser(henvendelse_id, sendt_tid);

CREATE TABLE revisionschecklister (
  id          TEXT PRIMARY KEY,
  forloeb_id  TEXT REFERENCES revisionsforloeb(id),   -- NULL = skabelon
  navn        TEXT NOT NULL
);

CREATE TABLE checklistepunkter (
  id            TEXT PRIMARY KEY,
  checkliste_id TEXT NOT NULL REFERENCES revisionschecklister(id),
  tekst         TEXT NOT NULL,
  standardpunkt INTEGER NOT NULL DEFAULT 1,
  status        TEXT NOT NULL DEFAULT 'ikke_paabegyndt'
                CHECK (status IN ('ikke_paabegyndt','kontrolleret','afventer_afklaring','ikke_relevant')),
  ansvarlig_id  TEXT REFERENCES brugere(id),
  bemaerkning   TEXT,
  sortering     INTEGER NOT NULL DEFAULT 0,
  aendret_tid   TEXT,
  aendret_af    TEXT REFERENCES brugere(id)
);

CREATE TABLE bankkontroller (
  id                 TEXT PRIMARY KEY,
  forloeb_id         TEXT NOT NULL REFERENCES revisionsforloeb(id),
  bankafstemning_id  TEXT NOT NULL REFERENCES bankafstemninger(id),
  revisor_id         TEXT NOT NULL REFERENCES brugere(id),
  status             TEXT NOT NULL CHECK (status IN ('kontrolleret','afventer_afklaring')),
  bemaerkning        TEXT,
  kontrol_tid        TEXT NOT NULL
);

CREATE TABLE revisionsgodkendelser (
  id                  TEXT PRIMARY KEY,
  forloeb_id          TEXT NOT NULL REFERENCES revisionsforloeb(id),
  regnskabsversion_id TEXT NOT NULL REFERENCES regnskabsversioner(id),
  revisor_id          TEXT NOT NULL REFERENCES brugere(id),
  vurdering           TEXT NOT NULL CHECK (vurdering IN ('godkendt_uden_bemaerkninger',
                        'godkendt_med_bemaerkninger','returneret','ikke_godkendt')),
  bemaerkning         TEXT,
  registreret_tid     TEXT NOT NULL,
  -- Godkendelse gælder én bestemt version og overføres aldrig til en ny.
  UNIQUE (forloeb_id, regnskabsversion_id, revisor_id)
);

CREATE TABLE revisionspaategninger (
  id                  TEXT PRIMARY KEY,
  forloeb_id          TEXT NOT NULL REFERENCES revisionsforloeb(id),
  regnskabsversion_id TEXT NOT NULL REFERENCES regnskabsversioner(id),
  omfang              TEXT NOT NULL,
  kontrolmetode       TEXT NOT NULL,
  bemaerkninger       TEXT,
  konklusion          TEXT NOT NULL,
  dato                TEXT NOT NULL,
  status              TEXT NOT NULL DEFAULT 'kladde' CHECK (status IN ('kladde','frigivet')),
  frigivet_tid        TEXT,
  frigivet_af         TEXT REFERENCES brugere(id),
  pdf_fil_noegle          TEXT
);

-- ---------------------------------------------------------------------
-- 10. Medlemsvisning og offentliggørelse
-- ---------------------------------------------------------------------
CREATE TABLE offentliggoerelsesindstillinger (
  felt        TEXT PRIMARY KEY CHECK (felt IN ('bankbeholdning','indtaegter','udgifter','resultat',
                'resultatopgoerelse','balance','budget','budgetopfoelgning','fordeling_indtaegter',
                'fordeling_udgifter','udvikling','aarsregnskaber','noter','paategninger',
                'udvalgte_posteringer','udvalgte_bilag')),
  synlig      INTEGER NOT NULL DEFAULT 0 CHECK (synlig IN (0,1)),
  automatisk  INTEGER NOT NULL DEFAULT 0 CHECK (automatisk IN (0,1))   -- standard: manuel
);

-- Medlemsportal OG preview læser KUN herfra (frosne JSON-data, ingen live forespørgsel).
CREATE TABLE offentliggjorte_regnskaber (
  id                 TEXT PRIMARY KEY,
  regnskabsaar_id    TEXT NOT NULL REFERENCES regnskabsaar(id),
  type               TEXT NOT NULL CHECK (type IN ('oejebliksbillede','aarsregnskab','kladde_til_preview')),
  regnskabsstatus    TEXT NOT NULL CHECK (regnskabsstatus IN ('foreloebigt','afsluttet','godkendt_gf')),
  data_json          TEXT NOT NULL,
  pdf_fil_noegle         TEXT,
  data_pr_dato       TEXT NOT NULL,
  offentliggjort_tid TEXT,
  offentliggjort_af  TEXT REFERENCES brugere(id),
  tilbagetrukket_tid TEXT,
  tilbagetrukket_af  TEXT REFERENCES brugere(id)
);

CREATE TABLE medlemsvisning_status (
  id        INTEGER PRIMARY KEY CHECK (id = 1),
  lukket    INTEGER NOT NULL DEFAULT 0,
  besked    TEXT
);

-- ---------------------------------------------------------------------
-- 11. Notifikationer, indstillinger, backup og ændringslog
-- ---------------------------------------------------------------------
CREATE TABLE notifikationer (
  id           TEXT PRIMARY KEY,
  bruger_id    TEXT NOT NULL REFERENCES brugere(id),
  type         TEXT NOT NULL,
  titel        TEXT NOT NULL,                  -- dannes ud fra modtagerens rettigheder
  link         TEXT,
  oprettet_tid TEXT NOT NULL,
  laest_tid    TEXT,
  email_sendt  INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX ix_notif ON notifikationer(bruger_id, laest_tid);

CREATE TABLE indstillinger (
  noegle   TEXT PRIMARY KEY,
  omraade  TEXT NOT NULL CHECK (omraade IN ('admin','kasserer','revisor')),
  vaerdi   TEXT NOT NULL
);

CREATE TABLE backupkoersler (
  id            TEXT PRIMARY KEY,
  start_tid     TEXT NOT NULL,
  slut_tid      TEXT,
  type          TEXT NOT NULL CHECK (type IN ('database','bilag','gendannelsestest')),
  status        TEXT NOT NULL CHECK (status IN ('koerer','ok','fejl')),
  stoerrelse_bytes INTEGER,
  fejl          TEXT                            -- må ikke indeholde regnskabsdata
);

CREATE TABLE aendringslog (
  id            INTEGER PRIMARY KEY,
  tid           TEXT NOT NULL,
  bruger_id     TEXT REFERENCES brugere(id),
  omraade       TEXT NOT NULL CHECK (omraade IN ('regnskab','revision','admin','teknik')),
  handling      TEXT NOT NULL,                  -- fx 'postering.bogfoert'
  objekttype    TEXT NOT NULL,
  objekt_id     TEXT,
  gammel_vaerdi TEXT,                           -- JSON
  ny_vaerdi     TEXT,                           -- JSON
  begrundelse   TEXT,
  forrige_hash  TEXT,                           -- hashkæde gør manipulation synlig
  hash          TEXT NOT NULL
);
CREATE INDEX ix_log_omraade ON aendringslog(omraade, tid);
CREATE INDEX ix_log_objekt ON aendringslog(objekttype, objekt_id);

-- =====================================================================
-- Integritetsregler i databasen (ekstra værn ud over API-kontrol)
-- =====================================================================

-- Ændringsloggen kan ikke ændres eller slettes.
CREATE TRIGGER trg_log_no_update BEFORE UPDATE ON aendringslog
BEGIN SELECT RAISE(ABORT, 'Ændringsloggen kan ikke ændres'); END;
CREATE TRIGGER trg_log_no_delete BEFORE DELETE ON aendringslog
BEGIN SELECT RAISE(ABORT, 'Ændringsloggen kan ikke slettes'); END;

-- Bogførte posteringer kan ikke ændres eller slettes.
CREATE TRIGGER trg_post_no_update_booked BEFORE UPDATE ON posteringer
WHEN OLD.status = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Bogført postering kan ikke ændres – brug rettelsespostering'); END;

CREATE TRIGGER trg_post_no_delete_booked BEFORE DELETE ON posteringer
WHEN OLD.status = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Bogført postering kan ikke slettes'); END;

-- Ingen nye posteringer i et låst regnskabsår.
CREATE TRIGGER trg_post_locked_year BEFORE INSERT ON posteringer
WHEN (SELECT laast FROM regnskabsaar WHERE id = NEW.regnskabsaar_id) = 1
BEGIN SELECT RAISE(ABORT, 'Regnskabsåret er låst'); END;

-- Bogføring kræver balance (debet = kredit), mindst to linjer, bilagsnummer og ulåst år.
CREATE TRIGGER trg_post_book_check BEFORE UPDATE OF status ON posteringer
WHEN OLD.status = 'kladde' AND NEW.status = 'bogfoert'
BEGIN
  SELECT RAISE(ABORT, 'Debet og kredit balancerer ikke')
  WHERE (SELECT COALESCE(SUM(debet_oere),0) - COALESCE(SUM(kredit_oere),0)
         FROM posteringslinjer WHERE postering_id = NEW.id) <> 0;
  SELECT RAISE(ABORT, 'En postering skal have mindst to linjer')
  WHERE (SELECT COUNT(*) FROM posteringslinjer WHERE postering_id = NEW.id) < 2;
  SELECT RAISE(ABORT, 'Bilagsnummer mangler')
  WHERE NEW.bilagsnummer IS NULL;
  SELECT RAISE(ABORT, 'Regnskabsåret er låst')
  WHERE (SELECT laast FROM regnskabsaar WHERE id = NEW.regnskabsaar_id) = 1;
END;

-- Linjer på bogførte posteringer er frosne.
CREATE TRIGGER trg_linje_ins_booked BEFORE INSERT ON posteringslinjer
WHEN (SELECT status FROM posteringer WHERE id = NEW.postering_id) = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Linjer på bogført postering kan ikke tilføjes'); END;
CREATE TRIGGER trg_linje_upd_booked BEFORE UPDATE ON posteringslinjer
WHEN (SELECT status FROM posteringer WHERE id = OLD.postering_id) = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Linjer på bogført postering kan ikke ændres'); END;
CREATE TRIGGER trg_linje_del_booked BEFORE DELETE ON posteringslinjer
WHEN (SELECT status FROM posteringer WHERE id = OLD.postering_id) = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Linjer på bogført postering kan ikke slettes'); END;

-- Konti med posteringer kan ikke slettes (kun deaktiveres).
CREATE TRIGGER trg_konto_no_delete BEFORE DELETE ON konti
WHEN EXISTS (SELECT 1 FROM posteringslinjer WHERE konto_id = OLD.id)
BEGIN SELECT RAISE(ABORT, 'Konto med posteringer kan ikke slettes – deaktivér den'); END;

-- Bogførte bilag kan ikke slettes; bilagsrelationer kan ikke slettes (kun markeres fjernet).
CREATE TRIGGER trg_bilag_no_delete BEFORE DELETE ON bilag
WHEN OLD.status = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Bogført bilag kan ikke slettes'); END;
CREATE TRIGGER trg_bilagsrel_no_delete BEFORE DELETE ON bilagsrelationer
WHEN (SELECT status FROM posteringer WHERE id = OLD.postering_id) = 'bogfoert'
BEGIN SELECT RAISE(ABORT, 'Bilagsrelation på bogført postering kan ikke slettes'); END;

-- Godkendelser og påtegninger kan ikke ændres, når de er registreret/frigivet.
CREATE TRIGGER trg_godk_no_update BEFORE UPDATE ON revisionsgodkendelser
BEGIN SELECT RAISE(ABORT, 'Registreret revisorvurdering kan ikke ændres – registrér en ny'); END;
CREATE TRIGGER trg_paat_frigivet BEFORE UPDATE ON revisionspaategninger
WHEN OLD.status = 'frigivet'
BEGIN SELECT RAISE(ABORT, 'Frigivet påtegning kan ikke ændres'); END;

-- =====================================================================
-- Grunddata: roller og standardkontoplan (§ 9)
-- =====================================================================
INSERT INTO roller (kode, navn, foelsom) VALUES
  ('administrator','Administrator',1),
  ('kasserer','Kasserer',1),
  ('formand','Formand',1),
  ('revisor','Revisor',1),
  ('medlem','Medlem',0);

INSERT INTO kontogrupper (id, navn, type, sortering) VALUES
  ('g-ind','Indtægter','indtaegt',1),
  ('g-udg','Udgifter','udgift',2),
  ('g-akt','Aktiver','aktiv',3),
  ('g-pas','Passiver','passiv',4);

INSERT INTO konti (id, nummer, navn, type, gruppe_id, sortering, er_betalingskonto, systemrolle) VALUES
  ('k1000',1000,'Kontingenter','indtaegt','g-ind',10,0,NULL),
  ('k1100',1100,'Tilskud','indtaegt','g-ind',20,0,NULL),
  ('k1200',1200,'Sponsorater','indtaegt','g-ind',30,0,NULL),
  ('k1300',1300,'Donationer','indtaegt','g-ind',40,0,NULL),
  ('k1400',1400,'Arrangementer','indtaegt','g-ind',50,0,NULL),
  ('k1500',1500,'Salg','indtaegt','g-ind',60,0,NULL),
  ('k1600',1600,'Renteindtægter','indtaegt','g-ind',70,0,NULL),
  ('k1900',1900,'Øvrige indtægter','indtaegt','g-ind',90,0,NULL),
  ('k4000',4000,'Administration','udgift','g-udg',10,0,NULL),
  ('k4100',4100,'Lokaleleje','udgift','g-udg',20,0,NULL),
  ('k4200',4200,'Møder og generalforsamling','udgift','g-udg',30,0,NULL),
  ('k4300',4300,'Arrangementer','udgift','g-udg',40,0,NULL),
  ('k4400',4400,'Forsikringer','udgift','g-udg',50,0,NULL),
  ('k4500',4500,'Hjemmeside og IT','udgift','g-udg',60,0,NULL),
  ('k4600',4600,'Transport','udgift','g-udg',70,0,NULL),
  ('k4700',4700,'Bankgebyrer','udgift','g-udg',80,0,NULL),
  ('k4800',4800,'Materialer og udstyr','udgift','g-udg',90,0,NULL),
  ('k4900',4900,'Øvrige udgifter','udgift','g-udg',99,0,NULL),
  ('k5000',5000,'Bank','aktiv','g-akt',10,1,NULL),
  ('k5100',5100,'Kontantbeholdning','aktiv','g-akt',20,1,'kasse'),
  ('k5200',5200,'Tilgodehavender','aktiv','g-akt',30,0,'tilgodehavender'),
  ('k5900',5900,'Øvrige aktiver','aktiv','g-akt',90,0,NULL),
  ('k6000',6000,'Egenkapital','passiv','g-pas',10,0,'egenkapital'),
  ('k6100',6100,'Skyldige omkostninger','passiv','g-pas',20,0,'skyldige'),
  ('k6200',6200,'Gæld','passiv','g-pas',30,0,NULL),
  ('k6900',6900,'Årets resultat','passiv','g-pas',90,0,'aarets_resultat');

INSERT INTO medlemsvisning_status (id, lukket) VALUES (1, 0);
