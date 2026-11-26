# 05 – Teknisk arkitektur og hostingvalg

*Priser og grænser er kontrolleret 26.11.2026 hos udbyderne (se kilder). De kan ændre sig og skal tjekkes igen ved opsætningen.*

## Beslutning (26.11.2026)

- **Systemet skal på sigt ligge på et webhotel.**
- **Der må ikke ligge et betalingskort i systemet eller på en hostingkonto.** Systemet bruges udelukkende til foreningens regnskab og tilsyn med økonomien. Det kan ikke betale noget og gemmer aldrig kortoplysninger.

Derfor bygges systemet **fra starten til mulighed B (PHP + MySQL på et dansk webhotel)**. Det undgår en senere ombygning fra Cloudflare. Cloudflare-løsningen (mulighed A) er fravalgt, se begrundelsen nederst.

## Sammenligning

| | **B: Dansk webhotel** (PHP + MySQL) – **valgt** | A: Cloudflare (Workers + D1 + R2 + Access) – fravalgt |
|---|---|---|
| Fast pris | 0 kr. ekstra, hvis foreningen allerede har et webhotel. Ellers fx Simply.com Basic: ca. 48 kr. det første år og derefter ca. 670 kr./år ekskl. moms (prisniveau oktober 2026) | 0 kr. |
| Betalingskort | Webhotellet betales af foreningen hos udbyderen. Vælg en betalingsform uden kort, hvis udbyderen tilbyder det (ikke undersøgt). Intet kort i systemet | **R2 (bilagslager) kræver et betalingskort på kontoen**, før det kan slås til. Det strider mod beslutningen |
| Begrænsninger | Pakkens diskplads og fair use. Ingen grænse for CPU-tid pr. anmodning | 10 ms CPU pr. anmodning, Access gratis kun op til 50 brugere, PBKDF2 maks. 100.000 iterationer |
| Login og adgangskoder | `password_hash` med Argon2id (eller bcrypt) og TOTP-totrinslogin. Alt kører på serveren | Kræver Cloudflare Access for tillidsfolk og en svagere løsning for medlemmer |
| Bilag | Filer i en privat mappe **uden for** webroden. De udleveres kun via PHP efter rettighedstjek | Kræver R2 (betalingskort) eller en omvej med bilag gemt i databasen |
| E-mail | Webhotellets egen SMTP er inkluderet. Det giver gratis invitationer, nulstilling af adgangskode og notifikationer | Ingen gratis afsendelse til vilkårlige modtagere |
| PDF | Kan dannes i browseren eller på serveren | Kun i browseren |
| Backup | Udbyderens backup (Simply: gendannelse i kontrolpanelet) + egen natlig krypteret backup via cron | D1 Time Travel 7 dage + egen eksport |
| Databehandleraftale (GDPR) | Simply.com: indgås i kontrolpanelet, og alle data opbevares i Danmark | Cloudflares DPA, data i bl.a. USA og EU |
| Domæne | Subdomæne på foreningens domæne, fx `regnskab.foreningen.dk` | `*.workers.dev` eller domæne hos Cloudflare |
| Overdragelse | Webhotel og domæne er i forvejen foreningens. Login til kontrolpanelet overdrages | Konto på fælles mail |
| Ulempe | Afhængig af én webhotelkonto. PHP-afhængigheder skal holdes opdateret. Webhotellet skal understøtte PHP 8.2+, MySQL 8/MariaDB 10.6+ og cron | Kort på kontoen, flere tekniske kompromiser og senere flytning |

## Krav til webhotellet

| Krav | Hvorfor |
|---|---|
| PHP 8.2 eller nyere med `sodium`, `pdo_mysql`, `mbstring`, `fileinfo`, `zip`, `gd` eller `imagick` | Argon2id, kryptering af backup og noter, filtypekontrol, ZIP-eksport og billeder |
| MySQL 8 eller MariaDB 10.6+ | Transaktioner, `CHECK`-betingelser og triggere |
| Mappe uden for webroden | Bilag og backup må ikke kunne hentes direkte via et link |
| Cron-job (fx hver nat) | Backup, notifikationer, oprydning af sessioner |
| HTTPS (gratis SSL) | Krav i § 24 |
| SMTP-afsendelse | Invitationer, nulstilling og notifikationer |
| Mindst 10 GB disk | Bilag i opbevaringsperioden + backup (se 06) |
| Databehandleraftale og data i EU/Danmark | GDPR |
| SSH eller SFTP | Automatisk udrulning fra GitHub |

## Komponenter

| Komponent | Rolle |
|---|---|
| **GitHub** (privat repo, helst i en organisation ejet af foreningen) | Kildekode, migreringer og tests. Branch protection på `main`. Actions kører tests mod MySQL, bygger `vendor/` og udruller via SFTP/SSH til webhotellet |
| **PHP-applikation** (PHP 8.2+, Slim 4 eller tilsvarende let router, ingen tunge frameworks) | API og serverrenderede sider. Middleware: session → bruger og aktiv rolle fra databasen → `can()` → handling i transaktion → logrække |
| **MySQL/MariaDB** | Alle strukturerede data (skema i `schema.sql`, omsættes til MySQL-migreringer i etape 2) |
| **Privat filmappe** (`/home/…/private/bilag/ÅÅÅÅ/`) | Originale bilag, kontoudtog, frosne regnskabsversioner og arkiverede PDF'er. Filnavne er tilfældige ID'er. Der findes ingen direkte URL |
| **Privat backupmappe** | Krypterede backupfiler (libsodium sealed box med den offentlige nøgle). Den private nøgle opbevares offline af kasserer og formand |
| **Browser** | Brugerflade (serverrenderet HTML + lidt JavaScript). PDF (pdfmake), læsning af CSV/Excel (SheetJS CE), HEIC → JPEG og komprimering af fotos |

## Udvikling og test uden webhotel

Under udviklingen kører systemet lokalt (PHP's indbyggede server eller Docker med MariaDB) og i GitHub Actions. Det koster intet og kræver intet betalingskort. Når etape 2 kan demonstreres, lægges det på foreningens webhotel, eventuelt først på et testsubdomæne.

## Hvorfor Cloudflare er fravalgt

1. R2, som skulle gemme bilagene, kræver et betalingskort på kontoen. Det samme gælder Workers Paid, som var reserveløsningen. Det strider mod beslutningen om intet kort.
2. Systemet skal alligevel ende på et webhotel. Cloudflare Workers kan ikke køre PHP, så hele serverlaget skulle skrives om.
3. CPU-grænsen på 10 ms tvang flere kompromiser (adgangskoder, PDF og billedbehandling) igennem, som ikke er nødvendige på et webhotel.

## Kilder

- Simply.com, specifikationer og databehandleraftale – https://www.simply.com/en/hosting, https://www.simply.com/en/support/faq/general/
- Pris for Simply.com Basic Suite (kontrolleret 22.10.2026) – https://quasa.io/da/media/simplycom-eller-onecom-fornyelsen-vender-den-billige-start
- R2 og betalingsmetode – https://tech-insider.org/how-to-set-up-cloudflare-r2-2026/
- Cloudflare Workers limits – https://developers.cloudflare.com/workers/platform/limits
- Cloudflare D1 limits – https://developers.cloudflare.com/d1/platform/limits
