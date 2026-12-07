-- AUTOMATISK DANNET af tools/mysql-skema.php ud fra migrations/sqlite/001_skema.sql. Ret ikke i hånden.
SET NAMES utf8mb4;

CREATE TABLE forening (
  id VARCHAR(64) PRIMARY KEY,
  navn VARCHAR(255) NOT NULL,
  cvr VARCHAR(255),
  adresse TEXT,
  logo_fil_noegle VARCHAR(255),
  opbevaring_aar BIGINT NOT NULL DEFAULT 5 CHECK (opbevaring_aar >= 5),
  oprettet_tid VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE brugere (
  id VARCHAR(64) PRIMARY KEY,
  email VARCHAR(255) NOT NULL UNIQUE,
  navn VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'inviteret' CHECK (status IN ('inviteret','aktiv','deaktiveret')),
  pw_hash TEXT,
  mfa_secret_enc TEXT,
  mfa_aktiv BIGINT NOT NULL DEFAULT 0 CHECK (mfa_aktiv IN (0,1)),
  mfa_sidste_trin BIGINT,
  sidste_login_tid VARCHAR(255),
  oprettet_tid VARCHAR(255) NOT NULL,
  deaktiveret_tid VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE roller (
  kode VARCHAR(255) PRIMARY KEY CHECK (kode IN ('administrator','kasserer','formand','revisor','medlem')),
  navn VARCHAR(255) NOT NULL,
  foelsom BIGINT NOT NULL CHECK (foelsom IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE rettigheder (
  kode VARCHAR(255) PRIMARY KEY,
  beskrivelse TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE rolle_rettigheder (
  rolle_kode VARCHAR(255) NOT NULL,
  rettighed_kode VARCHAR(255) NOT NULL,
  PRIMARY KEY (rolle_kode, rettighed_kode),
  FOREIGN KEY (rolle_kode) REFERENCES roller(kode),
  FOREIGN KEY (rettighed_kode) REFERENCES rettigheder(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE rolleanmodninger (
  id VARCHAR(64) PRIMARY KEY,
  type VARCHAR(255) NOT NULL CHECK (type IN ('tildel_rolle','fjern_rolle','aendr_email','genaabn_aar','nulstil_mfa')),
  bruger_id VARCHAR(64),
  rolle_kode VARCHAR(255),
  ny_email VARCHAR(255),
  regnskabsaar_id VARCHAR(64),
  begrundelse TEXT NOT NULL,
  anmodet_af VARCHAR(64) NOT NULL,
  anmodet_tid VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'afventer' CHECK (status IN ('afventer','godkendt','afvist','annulleret')),
  behandlet_af VARCHAR(64),
  behandlet_tid VARCHAR(255),
  CHECK (behandlet_af IS NULL OR behandlet_af <> anmodet_af),
  CHECK (bruger_id IS NULL OR bruger_id <> anmodet_af OR type = 'genaabn_aar'),
  FOREIGN KEY (bruger_id) REFERENCES brugere(id),
  FOREIGN KEY (rolle_kode) REFERENCES roller(kode),
  FOREIGN KEY (anmodet_af) REFERENCES brugere(id),
  FOREIGN KEY (behandlet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE brugerroller (
  id VARCHAR(64) PRIMARY KEY,
  bruger_id VARCHAR(64) NOT NULL,
  rolle_kode VARCHAR(255) NOT NULL,
  gyldig_fra VARCHAR(255) NOT NULL,
  gyldig_til VARCHAR(255),
  tildelt_af VARCHAR(64),
  anmodning_id VARCHAR(64),
  CHECK (tildelt_af IS NULL OR tildelt_af <> bruger_id),
  FOREIGN KEY (bruger_id) REFERENCES brugere(id),
  FOREIGN KEY (rolle_kode) REFERENCES roller(kode),
  FOREIGN KEY (tildelt_af) REFERENCES brugere(id),
  FOREIGN KEY (anmodning_id) REFERENCES rolleanmodninger(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_brugerroller_aktiv ON brugerroller(bruger_id);
CREATE TABLE invitationer (
  id VARCHAR(64) PRIMARY KEY,
  email VARCHAR(255) NOT NULL,
  navn VARCHAR(255) NOT NULL,
  rolle_kode VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'sendt' CHECK (status IN ('afventer_godkendelse','sendt','brugt','annulleret','afvist')),
  token_hash VARCHAR(255) UNIQUE,
  udloeber_tid VARCHAR(255),
  oprettet_af VARCHAR(64) NOT NULL,
  oprettet_tid VARCHAR(255) NOT NULL,
  brugt_tid VARCHAR(255),
  anmodning_id VARCHAR(64),
  FOREIGN KEY (rolle_kode) REFERENCES roller(kode),
  FOREIGN KEY (oprettet_af) REFERENCES brugere(id),
  FOREIGN KEY (anmodning_id) REFERENCES rolleanmodninger(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE sessioner (
  id VARCHAR(64) PRIMARY KEY,
  bruger_id VARCHAR(64) NOT NULL,
  mfa_ok BIGINT NOT NULL DEFAULT 0 CHECK (mfa_ok IN (0,1)),
  csrf VARCHAR(255) NOT NULL,
  oprettet_tid VARCHAR(255) NOT NULL,
  sidst_aktiv_tid VARCHAR(255) NOT NULL,
  udloeber_tid VARCHAR(255) NOT NULL,
  tilbagekaldt_tid VARCHAR(255),
  FOREIGN KEY (bruger_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_sessioner_bruger ON sessioner(bruger_id);
CREATE TABLE nulstillinger (
  id VARCHAR(64) PRIMARY KEY,
  bruger_id VARCHAR(64) NOT NULL,
  token_hash VARCHAR(255) NOT NULL UNIQUE,
  oprettet_tid VARCHAR(255) NOT NULL,
  udloeber_tid VARCHAR(255) NOT NULL,
  brugt_tid VARCHAR(255),
  FOREIGN KEY (bruger_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE loginforsoeg (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  noegle VARCHAR(255) NOT NULL,
  tid VARCHAR(255) NOT NULL,
  succes BIGINT NOT NULL CHECK (succes IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_loginforsoeg ON loginforsoeg(noegle, tid);
CREATE TABLE regnskabsaar (
  id VARCHAR(64) PRIMARY KEY,
  navn VARCHAR(255) NOT NULL UNIQUE,
  startdato VARCHAR(255) NOT NULL,
  slutdato VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'under_udarbejdelse' CHECK (status IN ( 'under_udarbejdelse','klar_til_revision','under_revision', 'returneret','revision_afsluttet','klar_til_gf', 'godkendt_gf','afsluttet')),
  laast BIGINT NOT NULL DEFAULT 0 CHECK (laast IN (0,1)),
  gf_dato VARCHAR(255),
  gf_referat_ref VARCHAR(255),
  primo_fra_aar_id VARCHAR(64),
  opbevares_til VARCHAR(255),
  CHECK (slutdato > startdato),
  FOREIGN KEY (primo_fra_aar_id) REFERENCES regnskabsaar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE kontogrupper (
  id VARCHAR(64) PRIMARY KEY,
  navn VARCHAR(255) NOT NULL,
  type VARCHAR(255) NOT NULL CHECK (type IN ('indtaegt','udgift','aktiv','passiv')),
  sortering BIGINT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE konti (
  id VARCHAR(64) PRIMARY KEY,
  nummer BIGINT NOT NULL UNIQUE,
  navn VARCHAR(255) NOT NULL,
  type VARCHAR(255) NOT NULL CHECK (type IN ('indtaegt','udgift','aktiv','passiv')),
  gruppe_id VARCHAR(64),
  sortering BIGINT NOT NULL DEFAULT 0,
  aktiv BIGINT NOT NULL DEFAULT 1 CHECK (aktiv IN (0,1)),
  er_betalingskonto BIGINT NOT NULL DEFAULT 0 CHECK (er_betalingskonto IN (0,1)),
  systemrolle VARCHAR(255) UNIQUE CHECK (systemrolle IN ('egenkapital','aarets_resultat','kasse','tilgodehavender','skyldige')),
  FOREIGN KEY (gruppe_id) REFERENCES kontogrupper(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE kontonummer_historik (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  konto_id VARCHAR(64) NOT NULL,
  gammelt_nummer BIGINT NOT NULL,
  nyt_nummer BIGINT NOT NULL,
  gammelt_navn VARCHAR(255),
  nyt_navn VARCHAR(255),
  aendret_tid VARCHAR(255) NOT NULL,
  aendret_af VARCHAR(64) NOT NULL,
  FOREIGN KEY (konto_id) REFERENCES konti(id),
  FOREIGN KEY (aendret_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE bankkonti (
  id VARCHAR(64) PRIMARY KEY,
  konto_id VARCHAR(64) NOT NULL UNIQUE,
  navn VARCHAR(255) NOT NULL,
  kontonr_maskeret VARCHAR(255),
  importprofil TEXT,
  aktiv BIGINT NOT NULL DEFAULT 1,
  FOREIGN KEY (konto_id) REFERENCES konti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE bilag (
  id VARCHAR(64) PRIMARY KEY,
  fil_noegle VARCHAR(255) NOT NULL UNIQUE,
  filnavn VARCHAR(255) NOT NULL,
  mimetype VARCHAR(255) NOT NULL CHECK (mimetype IN ('application/pdf','image/jpeg','image/png','image/heic', 'text/csv','application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')),
  stoerrelse_bytes BIGINT NOT NULL CHECK (stoerrelse_bytes > 0 AND stoerrelse_bytes <= 20971520),
  sha256 VARCHAR(255) NOT NULL,
  dokumenttype VARCHAR(255) NOT NULL DEFAULT 'kvittering' CHECK (dokumenttype IN ('kvittering','faktura','kontoudtog','kontrakt','referat','andet')),
  beskrivelse TEXT,
  beloeb_oere BIGINT,
  status VARCHAR(255) NOT NULL DEFAULT 'afventer' CHECK (status IN ('afventer','tilknyttet_kladde','bogfoert')),
  original_bilag_id VARCHAR(64),
  erstattet_af_id VARCHAR(64),
  uploadet_tid VARCHAR(255) NOT NULL,
  uploadet_af VARCHAR(64) NOT NULL,
  FOREIGN KEY (original_bilag_id) REFERENCES bilag(id),
  FOREIGN KEY (erstattet_af_id) REFERENCES bilag(id),
  FOREIGN KEY (uploadet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_bilag_status ON bilag(status);
CREATE INDEX ix_bilag_sha ON bilag(sha256);
CREATE TABLE posteringer (
  id VARCHAR(64) PRIMARY KEY,
  regnskabsaar_id VARCHAR(64) NOT NULL,
  bilagsnummer BIGINT,
  dato VARCHAR(255) NOT NULL,
  beskrivelse TEXT NOT NULL,
  modpart VARCHAR(255),
  type VARCHAR(255) NOT NULL CHECK (type IN ('indtaegt','udgift','overfoersel', 'tilbagebetaling','aabningsbalance','manuel','rettelse','aarsafslutning')),
  status VARCHAR(255) NOT NULL DEFAULT 'kladde' CHECK (status IN ('kladde','bogfoert')),
  retter_postering_id VARCHAR(64),
  interne_bemaerkninger TEXT,
  oprettet_tid VARCHAR(255) NOT NULL,
  oprettet_af VARCHAR(64) NOT NULL,
  bogfoert_tid VARCHAR(255),
  bogfoert_af VARCHAR(64),
  indholds_hash VARCHAR(255),
  UNIQUE (regnskabsaar_id, bilagsnummer),
  CHECK (type <> 'rettelse' OR retter_postering_id IS NOT NULL),
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id),
  FOREIGN KEY (retter_postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (oprettet_af) REFERENCES brugere(id),
  FOREIGN KEY (bogfoert_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_post_aar_dato ON posteringer(regnskabsaar_id, dato);
CREATE INDEX ix_post_status ON posteringer(status);
CREATE TABLE posteringslinjer (
  id VARCHAR(64) PRIMARY KEY,
  postering_id VARCHAR(64) NOT NULL,
  konto_id VARCHAR(64) NOT NULL,
  debet_oere BIGINT NOT NULL DEFAULT 0 CHECK (debet_oere >= 0),
  kredit_oere BIGINT NOT NULL DEFAULT 0 CHECK (kredit_oere >= 0),
  tekst TEXT,
  CHECK ((debet_oere = 0) <> (kredit_oere = 0)),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (konto_id) REFERENCES konti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_linjer_post ON posteringslinjer(postering_id);
CREATE INDEX ix_linjer_konto ON posteringslinjer(konto_id);
CREATE TABLE bilagsrelationer (
  id VARCHAR(64) PRIMARY KEY,
  postering_id VARCHAR(64) NOT NULL,
  bilag_id VARCHAR(64) NOT NULL,
  tilknyttet_tid VARCHAR(255) NOT NULL,
  tilknyttet_af VARCHAR(64) NOT NULL,
  fjernet_tid VARCHAR(255),
  fjernet_af VARCHAR(64),
  fjernet_begrundelse VARCHAR(255),
  CHECK (fjernet_tid IS NULL OR fjernet_begrundelse IS NOT NULL),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (bilag_id) REFERENCES bilag(id),
  FOREIGN KEY (tilknyttet_af) REFERENCES brugere(id),
  FOREIGN KEY (fjernet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_bilagsrel_post ON bilagsrelationer(postering_id);
CREATE INDEX ix_bilagsrel_bilag ON bilagsrelationer(bilag_id);
CREATE TABLE bankimporter (
  id VARCHAR(64) PRIMARY KEY,
  bankkonto_id VARCHAR(64) NOT NULL,
  kildefil_bilag_id VARCHAR(64),
  filnavn VARCHAR(255) NOT NULL,
  periode_fra VARCHAR(255),
  periode_til VARCHAR(255),
  primosaldo_oere BIGINT,
  ultimosaldo_oere BIGINT,
  antal_raekker BIGINT NOT NULL,
  antal_dubletter BIGINT NOT NULL DEFAULT 0,
  importeret_tid VARCHAR(255) NOT NULL,
  importeret_af VARCHAR(64) NOT NULL,
  FOREIGN KEY (bankkonto_id) REFERENCES bankkonti(id),
  FOREIGN KEY (kildefil_bilag_id) REFERENCES bilag(id),
  FOREIGN KEY (importeret_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE bankbevaegelser (
  id VARCHAR(64) PRIMARY KEY,
  bankimport_id VARCHAR(64) NOT NULL,
  bankkonto_id VARCHAR(64) NOT NULL,
  dato VARCHAR(255) NOT NULL,
  tekst TEXT NOT NULL,
  reference VARCHAR(255),
  beloeb_oere BIGINT NOT NULL CHECK (beloeb_oere <> 0),
  saldo_oere BIGINT,
  fingeraftryk VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'uafstemt' CHECK (status IN ('uafstemt','afstemt','ignoreret')),
  UNIQUE (bankkonto_id, fingeraftryk),
  FOREIGN KEY (bankimport_id) REFERENCES bankimporter(id),
  FOREIGN KEY (bankkonto_id) REFERENCES bankkonti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_bankbev_status ON bankbevaegelser(bankkonto_id, status, dato);
CREATE TABLE bankmatch (
  id VARCHAR(64) PRIMARY KEY,
  bankbevaegelse_id VARCHAR(64) NOT NULL,
  postering_id VARCHAR(64) NOT NULL,
  beloeb_oere BIGINT NOT NULL,
  match_metode VARCHAR(255) NOT NULL CHECK (match_metode IN ('forslag','manuel','oprettet_fra_bank')),
  godkendt_tid VARCHAR(255) NOT NULL,
  godkendt_af VARCHAR(64) NOT NULL,
  ophaevet_tid VARCHAR(255),
  ophaevet_af VARCHAR(64),
  UNIQUE (bankbevaegelse_id, postering_id),
  aktiv_oprettelse VARCHAR(64) GENERATED ALWAYS AS (CASE WHEN match_metode = 'oprettet_fra_bank' AND ophaevet_tid IS NULL THEN bankbevaegelse_id END) STORED,
  UNIQUE KEY ux_bank_oprettet (aktiv_oprettelse),
  FOREIGN KEY (bankbevaegelse_id) REFERENCES bankbevaegelser(id),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (godkendt_af) REFERENCES brugere(id),
  FOREIGN KEY (ophaevet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE bankafstemninger (
  id VARCHAR(64) PRIMARY KEY,
  bankkonto_id VARCHAR(64) NOT NULL,
  regnskabsaar_id VARCHAR(64) NOT NULL,
  pr_dato VARCHAR(255) NOT NULL,
  bank_saldo_oere BIGINT NOT NULL,
  regnskab_saldo_oere BIGINT NOT NULL,
  difference_oere BIGINT NOT NULL,
  forklaring TEXT,
  dokumentation_bilag_id VARCHAR(64),
  udfoert_tid VARCHAR(255) NOT NULL,
  udfoert_af VARCHAR(64) NOT NULL,
  FOREIGN KEY (bankkonto_id) REFERENCES bankkonti(id),
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id),
  FOREIGN KEY (dokumentation_bilag_id) REFERENCES bilag(id),
  FOREIGN KEY (udfoert_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE budgetter (
  id VARCHAR(64) PRIMARY KEY,
  regnskabsaar_id VARCHAR(64) NOT NULL UNIQUE,
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE budgetversioner (
  id VARCHAR(64) PRIMARY KEY,
  budget_id VARCHAR(64) NOT NULL,
  versionsnr BIGINT NOT NULL,
  type VARCHAR(255) NOT NULL CHECK (type IN ('kladde','vedtaget','revision')),
  vedtaget_dato VARCHAR(255),
  begrundelse TEXT,
  laast BIGINT NOT NULL DEFAULT 0,
  oprettet_tid VARCHAR(255) NOT NULL,
  oprettet_af VARCHAR(64) NOT NULL,
  UNIQUE (budget_id, versionsnr),
  CHECK (type <> 'revision' OR begrundelse IS NOT NULL),
  FOREIGN KEY (budget_id) REFERENCES budgetter(id),
  FOREIGN KEY (oprettet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE budgetlinjer (
  budgetversion_id VARCHAR(64) NOT NULL,
  konto_id VARCHAR(64) NOT NULL,
  beloeb_oere BIGINT NOT NULL,
  PRIMARY KEY (budgetversion_id, konto_id),
  FOREIGN KEY (budgetversion_id) REFERENCES budgetversioner(id),
  FOREIGN KEY (konto_id) REFERENCES konti(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE medlemmer (
  id VARCHAR(64) PRIMARY KEY,
  medlemsnummer VARCHAR(255) NOT NULL UNIQUE,
  navn VARCHAR(255),
  email VARCHAR(255),
  kategori VARCHAR(255) NOT NULL,
  bruger_id VARCHAR(64) UNIQUE,
  aktiv BIGINT NOT NULL DEFAULT 1,
  anonymiseret_tid VARCHAR(255),
  FOREIGN KEY (bruger_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE kontingentopkraevninger (
  id VARCHAR(64) PRIMARY KEY,
  medlem_id VARCHAR(64) NOT NULL,
  regnskabsaar_id VARCHAR(64) NOT NULL,
  beloeb_oere BIGINT NOT NULL CHECK (beloeb_oere > 0),
  frist VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'aaben' CHECK (status IN ('aaben','betalt','delvis','annulleret')),
  UNIQUE (medlem_id, regnskabsaar_id),
  FOREIGN KEY (medlem_id) REFERENCES medlemmer(id),
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE kontingentbetalinger (
  id VARCHAR(64) PRIMARY KEY,
  opkraevning_id VARCHAR(64) NOT NULL,
  beloeb_oere BIGINT NOT NULL CHECK (beloeb_oere > 0),
  betalingsdato VARCHAR(255) NOT NULL,
  bankbevaegelse_id VARCHAR(64),
  postering_id VARCHAR(64),
  registreret_tid VARCHAR(255) NOT NULL,
  registreret_af VARCHAR(64) NOT NULL,
  UNIQUE (bankbevaegelse_id, opkraevning_id),
  FOREIGN KEY (opkraevning_id) REFERENCES kontingentopkraevninger(id),
  FOREIGN KEY (bankbevaegelse_id) REFERENCES bankbevaegelser(id),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (registreret_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE regnskabsversioner (
  id VARCHAR(64) PRIMARY KEY,
  regnskabsaar_id VARCHAR(64) NOT NULL,
  versionsnr BIGINT NOT NULL,
  aarsag VARCHAR(255) NOT NULL CHECK (aarsag IN ('aflevering','rettelse_under_revision','efter_godkendelse')),
  snapshot_fil_noegle VARCHAR(255) NOT NULL,
  indholds_hash VARCHAR(255) NOT NULL,
  oprettet_tid VARCHAR(255) NOT NULL,
  oprettet_af VARCHAR(64) NOT NULL,
  UNIQUE (regnskabsaar_id, versionsnr),
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id),
  FOREIGN KEY (oprettet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE regnskabsversion_posteringer (
  regnskabsversion_id VARCHAR(64) NOT NULL,
  postering_id VARCHAR(64) NOT NULL,
  postering_hash VARCHAR(255) NOT NULL,
  PRIMARY KEY (regnskabsversion_id, postering_id),
  FOREIGN KEY (regnskabsversion_id) REFERENCES regnskabsversioner(id),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionsforloeb (
  id VARCHAR(64) PRIMARY KEY,
  regnskabsaar_id VARCHAR(64) NOT NULL,
  aktuel_version_id VARCHAR(64) NOT NULL,
  metode VARCHAR(255) NOT NULL DEFAULT 'stikproeve' CHECK (metode IN ('fuld','stikproeve')),
  status VARCHAR(255) NOT NULL DEFAULT 'aaben' CHECK (status IN ('aaben','returneret','afsluttet')),
  startet_tid VARCHAR(255) NOT NULL,
  afsluttet_tid VARCHAR(255),
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id),
  FOREIGN KEY (aktuel_version_id) REFERENCES regnskabsversioner(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionsopgaver (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  revisor_id VARCHAR(64) NOT NULL,
  beskrivelse TEXT NOT NULL,
  omfang TEXT,
  status VARCHAR(255) NOT NULL DEFAULT 'aaben' CHECK (status IN ('aaben','i_gang','faerdig')),
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (revisor_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionskontroller (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  regnskabsversion_id VARCHAR(64) NOT NULL,
  postering_id VARCHAR(64) NOT NULL,
  postering_hash VARCHAR(255) NOT NULL,
  revisor_id VARCHAR(64) NOT NULL,
  status VARCHAR(255) NOT NULL CHECK (status IN ('ikke_kontrolleret','under_kontrol', 'kontrolleret_uden_bemaerkninger','afventer_afklaring', 'mangler_dokumentation','kontrolleret_med_bemaerkninger', 'udtaget_til_stikproeve')),
  bemaerkning TEXT,
  kontrol_tid VARCHAR(255) NOT NULL,
  kraever_fornyet BIGINT NOT NULL DEFAULT 0 CHECK (kraever_fornyet IN (0,1)),
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (regnskabsversion_id) REFERENCES regnskabsversioner(id),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (revisor_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_revkontrol ON revisionskontroller(forloeb_id, postering_id, kontrol_tid);
CREATE TABLE revisionsstikproever (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  metode VARCHAR(255) NOT NULL CHECK (metode IN ('tilfaeldig','beloeb_over','konti','periode', 'kontant','manglende_bilag','rettelser','mulige_dubletter','manuel')),
  parametre TEXT NOT NULL,
  seed VARCHAR(255),
  oprettet_af VARCHAR(64) NOT NULL,
  oprettet_tid VARCHAR(255) NOT NULL,
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (oprettet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionsstikproeve_posteringer (
  stikproeve_id VARCHAR(64) NOT NULL,
  postering_id VARCHAR(64) NOT NULL,
  PRIMARY KEY (stikproeve_id, postering_id),
  FOREIGN KEY (stikproeve_id) REFERENCES revisionsstikproever(id),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE interne_revisionsnoter (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64),
  objekttype VARCHAR(255) NOT NULL CHECK (objekttype IN ('postering','bilag','konto','bankafstemning','regnskab')),
  objekt_id VARCHAR(64),
  revisor_id VARCHAR(64) NOT NULL,
  tekst_krypteret TEXT NOT NULL,
  oprettet_tid VARCHAR(255) NOT NULL,
  redigeret_tid VARCHAR(255),
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (revisor_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_noter_obj ON interne_revisionsnoter(objekttype, objekt_id);
CREATE TABLE revisionshenvendelser (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  emne VARCHAR(255) NOT NULL,
  spoergsmaal TEXT NOT NULL,
  postering_id VARCHAR(64),
  konto_id VARCHAR(64),
  oprettet_af VARCHAR(64) NOT NULL,
  oprettet_tid VARCHAR(255) NOT NULL,
  svarfrist VARCHAR(255),
  status VARCHAR(255) NOT NULL DEFAULT 'afventer_svar' CHECK (status IN ('afventer_svar','besvaret','afventer_fornyet_kontrol','afsluttet')),
  afsluttet_af VARCHAR(64),
  afsluttet_tid VARCHAR(255),
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (postering_id) REFERENCES posteringer(id),
  FOREIGN KEY (konto_id) REFERENCES konti(id),
  FOREIGN KEY (oprettet_af) REFERENCES brugere(id),
  FOREIGN KEY (afsluttet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionsbesvarelser (
  id VARCHAR(64) PRIMARY KEY,
  henvendelse_id VARCHAR(64) NOT NULL,
  afsender_id VARCHAR(64) NOT NULL,
  tekst TEXT NOT NULL,
  bilag_id VARCHAR(64),
  sendt_tid VARCHAR(255) NOT NULL,
  FOREIGN KEY (henvendelse_id) REFERENCES revisionshenvendelser(id),
  FOREIGN KEY (afsender_id) REFERENCES brugere(id),
  FOREIGN KEY (bilag_id) REFERENCES bilag(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_besvar ON revisionsbesvarelser(henvendelse_id, sendt_tid);
CREATE TABLE revisionschecklister (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64),
  navn VARCHAR(255) NOT NULL,
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE checklistepunkter (
  id VARCHAR(64) PRIMARY KEY,
  checkliste_id VARCHAR(64) NOT NULL,
  tekst TEXT NOT NULL,
  standardpunkt BIGINT NOT NULL DEFAULT 1,
  status VARCHAR(255) NOT NULL DEFAULT 'ikke_paabegyndt' CHECK (status IN ('ikke_paabegyndt','kontrolleret','afventer_afklaring','ikke_relevant')),
  ansvarlig_id VARCHAR(64),
  bemaerkning TEXT,
  sortering BIGINT NOT NULL DEFAULT 0,
  aendret_tid VARCHAR(255),
  aendret_af VARCHAR(64),
  FOREIGN KEY (checkliste_id) REFERENCES revisionschecklister(id),
  FOREIGN KEY (ansvarlig_id) REFERENCES brugere(id),
  FOREIGN KEY (aendret_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE bankkontroller (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  bankafstemning_id VARCHAR(64) NOT NULL,
  revisor_id VARCHAR(64) NOT NULL,
  status VARCHAR(255) NOT NULL CHECK (status IN ('kontrolleret','afventer_afklaring')),
  bemaerkning TEXT,
  kontrol_tid VARCHAR(255) NOT NULL,
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (bankafstemning_id) REFERENCES bankafstemninger(id),
  FOREIGN KEY (revisor_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionsgodkendelser (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  regnskabsversion_id VARCHAR(64) NOT NULL,
  revisor_id VARCHAR(64) NOT NULL,
  vurdering VARCHAR(255) NOT NULL CHECK (vurdering IN ('godkendt_uden_bemaerkninger', 'godkendt_med_bemaerkninger','returneret','ikke_godkendt')),
  bemaerkning TEXT,
  registreret_tid VARCHAR(255) NOT NULL,
  UNIQUE (forloeb_id, regnskabsversion_id, revisor_id),
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (regnskabsversion_id) REFERENCES regnskabsversioner(id),
  FOREIGN KEY (revisor_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE revisionspaategninger (
  id VARCHAR(64) PRIMARY KEY,
  forloeb_id VARCHAR(64) NOT NULL,
  regnskabsversion_id VARCHAR(64) NOT NULL,
  omfang TEXT NOT NULL,
  kontrolmetode TEXT NOT NULL,
  bemaerkninger TEXT,
  konklusion TEXT NOT NULL,
  dato VARCHAR(255) NOT NULL,
  status VARCHAR(255) NOT NULL DEFAULT 'kladde' CHECK (status IN ('kladde','frigivet')),
  frigivet_tid VARCHAR(255),
  frigivet_af VARCHAR(64),
  pdf_fil_noegle VARCHAR(255),
  FOREIGN KEY (forloeb_id) REFERENCES revisionsforloeb(id),
  FOREIGN KEY (regnskabsversion_id) REFERENCES regnskabsversioner(id),
  FOREIGN KEY (frigivet_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE offentliggoerelsesindstillinger (
  felt VARCHAR(255) PRIMARY KEY CHECK (felt IN ('bankbeholdning','indtaegter','udgifter','resultat', 'resultatopgoerelse','balance','budget','budgetopfoelgning','fordeling_indtaegter', 'fordeling_udgifter','udvikling','aarsregnskaber','noter','paategninger', 'udvalgte_posteringer','udvalgte_bilag')),
  synlig BIGINT NOT NULL DEFAULT 0 CHECK (synlig IN (0,1)),
  automatisk BIGINT NOT NULL DEFAULT 0 CHECK (automatisk IN (0,1))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE offentliggjorte_regnskaber (
  id VARCHAR(64) PRIMARY KEY,
  regnskabsaar_id VARCHAR(64) NOT NULL,
  type VARCHAR(255) NOT NULL CHECK (type IN ('oejebliksbillede','aarsregnskab','kladde_til_preview')),
  regnskabsstatus VARCHAR(255) NOT NULL CHECK (regnskabsstatus IN ('foreloebigt','afsluttet','godkendt_gf')),
  data_json TEXT NOT NULL,
  pdf_fil_noegle VARCHAR(255),
  data_pr_dato VARCHAR(255) NOT NULL,
  offentliggjort_tid VARCHAR(255),
  offentliggjort_af VARCHAR(64),
  tilbagetrukket_tid VARCHAR(255),
  tilbagetrukket_af VARCHAR(64),
  FOREIGN KEY (regnskabsaar_id) REFERENCES regnskabsaar(id),
  FOREIGN KEY (offentliggjort_af) REFERENCES brugere(id),
  FOREIGN KEY (tilbagetrukket_af) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE medlemsvisning_status (
  id BIGINT PRIMARY KEY CHECK (id = 1),
  lukket BIGINT NOT NULL DEFAULT 0,
  besked TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE notifikationer (
  id VARCHAR(64) PRIMARY KEY,
  bruger_id VARCHAR(64) NOT NULL,
  type VARCHAR(255) NOT NULL,
  titel VARCHAR(255) NOT NULL,
  link VARCHAR(255),
  oprettet_tid VARCHAR(255) NOT NULL,
  laest_tid VARCHAR(255),
  email_sendt BIGINT NOT NULL DEFAULT 0,
  FOREIGN KEY (bruger_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_notif ON notifikationer(bruger_id, laest_tid);
CREATE TABLE indstillinger (
  noegle VARCHAR(255) PRIMARY KEY,
  omraade VARCHAR(255) NOT NULL CHECK (omraade IN ('admin','kasserer','revisor')),
  vaerdi VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE backupkoersler (
  id VARCHAR(64) PRIMARY KEY,
  start_tid VARCHAR(255) NOT NULL,
  slut_tid VARCHAR(255),
  type VARCHAR(255) NOT NULL CHECK (type IN ('database','bilag','gendannelsestest')),
  status VARCHAR(255) NOT NULL CHECK (status IN ('koerer','ok','fejl')),
  stoerrelse_bytes BIGINT,
  fejl TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE TABLE aendringslog (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  tid VARCHAR(255) NOT NULL,
  bruger_id VARCHAR(64),
  omraade VARCHAR(255) NOT NULL CHECK (omraade IN ('regnskab','revision','admin','teknik')),
  handling VARCHAR(255) NOT NULL,
  objekttype VARCHAR(255) NOT NULL,
  objekt_id VARCHAR(64),
  gammel_vaerdi TEXT,
  ny_vaerdi TEXT,
  begrundelse TEXT,
  forrige_hash VARCHAR(255),
  hash VARCHAR(255) NOT NULL,
  FOREIGN KEY (bruger_id) REFERENCES brugere(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_danish_ci;

CREATE INDEX ix_log_omraade ON aendringslog(omraade, tid);
CREATE INDEX ix_log_objekt ON aendringslog(objekttype, objekt_id);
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

