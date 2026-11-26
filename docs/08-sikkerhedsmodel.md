# 08 – Sikkerhedsmodel (webhotel: PHP + MySQL)

## 1. Lagdeling

| Lag | Beskyttelse |
|---|---|
| Netværk | Kun HTTPS (gratis SSL fra webhotellet) og HSTS |
| Identitet | Personlige konti. Adgangskode med Argon2id. **Totrinslogin (TOTP) er obligatorisk** for administrator, kasserer, formand og revisorer |
| Autorisation | Én central `can()`-funktion kontrollerer hver anmodning ud fra rolle og ressource (matrix i [02](02-rettighedsmatrix.md)) |
| Data | Integritetstriggere og transaktioner i MySQL, krypterede interne revisionsnoter, bilag uden for webroden, krypteret backup |
| Sporbarhed | Ændringslog, der ikke kan ændres, med hashkæde |

## 2. Autentifikation

- **Adgangskoder** gemmes kun som `password_hash(..., PASSWORD_ARGON2ID)`. Hvis webhotellet ikke har Argon2, bruges bcrypt. Ingen kan se eller vælge en andens adgangskode.
- **Totrinslogin (TOTP)** med en godkenderapp, fx Microsoft Authenticator eller Google Authenticator. Det er obligatorisk for følsomme roller og valgfrit for medlemmer. TOTP-hemmeligheden krypteres i databasen med en nøgle fra konfigurationsfilen uden for webroden.
- **Rate limiting:** højst 5 forsøg pr. 15 minutter pr. e-mail og IP-præfiks. Derefter stigende ventetid. Hændelsen logges som sikkerhedshændelse til administratoren.
- **Sessioner:** tilfældigt token på 256 bit. I databasen gemmes kun en hash af det. Cookie: `__Host-session; Secure; HttpOnly; SameSite=Strict`. Session-ID fornyes ved login. Udløb efter 30 minutters inaktivitet for tillidsfolk og 12 timer for medlemmer.
- **Øjeblikkelig tilbagekaldelse:** Brugerens status og aktive rolle slås op i databasen ved **hver** anmodning. Deaktivering sletter samtidig alle brugerens sessioner.
- **Nulstilling af adgangskode:** Brugeren beder selv om et engangslink, der sendes til **sin egen** e-mail (gyldigt i 1 time, kun hash gemmes). Administratoren kan ikke vælge eller se en ny adgangskode.
- **Nulstilling af totrinslogin** for en følsom rolle (fx tabt telefon) kræver formandens godkendelse og logges.

## 3. Autorisation og adskillelse af roller

- **Én central regelfunktion** `can()`. Alle routes registreres med en rettighed, og en test i CI fejler, hvis en route mangler.
- **Rettigheder tjekkes ved alt:** sider, API-kald, databaseforespørgsler (rollefiltrerede repositories), filhentning, eksport, PDF-data og backupstatus.
- **Bilag** ligger uden for webroden med tilfældige filnavne. De kan kun hentes via `GET /bilag/{id}`, som kontrollerer rettigheden og derefter streamer filen med `Content-Disposition` og `X-Content-Type-Options: nosniff`. Som ekstra sikring nægter en `.htaccess` (`Require all denied`) adgang, hvis mappen ved en fejl kommer til at ligge i webroden.
- **404 i stedet for 403** for ressourcer, rollen slet ikke har adgang til.
- **Notifikationer** dannes ud fra modtagerens rettigheder og indeholder aldrig tekst fra interne noter.
- **Eksport:** Almindelige regnskabseksporter, revisorpakken og ZIP-eksport bruger en eksportfunktion, der slet ikke har adgang til revisionstabellerne. Det testes automatisk (§ 30).
- **Databasebrugere:** Applikationen bruger en MySQL-bruger med `SELECT, INSERT, UPDATE, DELETE`, men uden `DROP`, `ALTER` og `TRIGGER`. Migreringer kører med en separat bruger, som kun bruges ved udrulning.

### Sådan kan administratoren ikke omgå adgangskontrollen (§ 3.6)

| Forsøg | Hvad der forhindrer det |
|---|---|
| Ændre sin egen rolle | `brugerroller.tildelt_af <> bruger_id` (database) og API-regel |
| Oprette en ekstra konto til sig selv med kasserer- eller revisorrolle | Følsomme roller kræver formandens godkendelse (`rolleanmodninger`). Invitationen er ugyldig uden godkendt anmodning |
| Ændre en kasserers e-mail til sin egen og så nulstille adgangskoden | Ændring af e-mail på tillidsfolk kræver formandens godkendelse. Nulstillingslink sendes kun til den registrerede adresse |
| Nulstille en kasserers adgangskode eller totrinslogin | Adgangskoden kan kun nulstilles af brugeren selv. Totrinslogin kræver formandens godkendelse |
| Overtage sessioner eller "logge ind som" | Funktionen findes ikke. Sessionstokens gemmes kun som hash |
| Godkende sin egen anmodning | `CHECK (behandlet_af <> anmodet_af)` |
| Læse backup | Backup er krypteret med en nøgle, administratoren ikke har |
| Gå direkte i databasen eller filerne via webhotellets kontrolpanel | Kræver adgang til webhotelkontoen. Det er **hostingejerens** privilegium, se afsnit 4 |

## 4. Hostingejerens reelle privilegier (§ 24)

Webappens **administratorrolle** og **hostingadministratoren**, altså den eller de personer, der har login til webhotellets kontrolpanel, FTP/SSH, phpMyAdmin og GitHub-repositoryet, er to forskellige funktioner. Det skal siges direkte:

> **Den, der har adgang til webhotelkontoen, kan teknisk set læse alt**, også selvom vedkommende ikke har nogen rolle i appen.

| Hostingejeren kan teknisk | Begrænsning |
|---|---|
| Læse og ændre databasen (phpMyAdmin) | Interne revisionsnoter er krypteret (libsodium) med en nøgle i konfigurationsfilen. Ændringer uden om appen bryder hashkæden i loggen, og revisorerne verificerer kæden som et punkt på checklisten |
| Hente bilag via FTP | Accepteret risiko. Det dokumenteres, at det er muligt |
| Læse konfigurationsfilen med nøgler | Accepteret risiko. Nøglen beskytter mod lækkede databasedumps, ikke mod hostingejeren |
| Uploade ændret kode | Udrulning sker kun via GitHub Actions fra `main` med branch protection og krav om godkendelse fra en anden person. Applikationen viser den udrullede commit-version, så revisorerne kan sammenholde den med GitHub |
| Fjerne triggere | Hashkæden og den krypterede backup gør manipulation synlig ved sammenligning |
| Læse krypteret backup | **Nej.** Backuppen krypteres med en offentlig nøgle, og den private nøgle opbevares offline af kasserer og formand |

**Organisatoriske tiltag:**
1. Webhotel, domæne og GitHub ejes af foreningen og registreres på en **fælles foreningsmail**, ikke en privat konto (§ 27).
2. Mindst **to personer** har adgang til webhotelkontoen, fx formanden og den tekniske ansvarlige. Kassereren bør ikke være hostingejer.
3. Bestyrelsen beslutter, hvem der er hostingejer, og det skrives i referatet. Hostingejeren underskriver en tavshedserklæring.
4. Revisionschecklisten får punktet *"Kontrol af teknisk adgang: webhotellets loginlog, GitHub-udrulninger og loggens hashkæde"*.

## 5. Beskyttelse mod almindelige webangreb

| Angreb | Tiltag |
|---|---|
| SQL-injektion | Kun PDO med forberedte forespørgsler. `PDO::ATTR_EMULATE_PREPARES = false` |
| XSS | Al tekst escapes ved visning (`htmlspecialchars`). Streng Content Security Policy uden inline-scripts |
| CSRF | CSRF-token pr. session på alle ændrende formularer og API-kald. `SameSite=Strict` og kontrol af `Origin` |
| Clickjacking | `frame-ancestors 'none'` og `X-Frame-Options: DENY` |
| Ondsindede uploads | Filtype kontrolleres ud fra indholdet (`finfo`), ikke kun filendelsen. Kun PDF, JPEG, PNG og HEIC tillades. Maks. 20 MB pr. fil. Filer gemmes uden for webroden og udføres aldrig |
| Opregning af ID'er | UUID'er og rettighedstjek ved hvert opslag |
| Brute force | Rate limiting og obligatorisk totrinslogin for følsomme roller |
| Inputvalidering | Validering af alle input: datoformat, beløb som heltal i øre og tekstlængder |
| Fejlbeskeder | `display_errors = Off` i drift. Fejl logges i en privat logfil uden regnskabsdata |
| Konfiguration | `config.php` med databaseadgang og nøgler ligger uden for webroden og aldrig i Git |

## 6. Backup og gendannelse (§ 22.2)

| Lag | Hvordan | Hvem kan læse den |
|---|---|---|
| Udbyderens backup | Webhotellets daglige backup (Simply: gendannelse i kontrolpanelet) | Hostingejeren |
| Natlig krypteret backup | Cron: `mysqldump` → komprimeret → krypteret med libsodium sealed box (offentlig nøgle) → privat backupmappe. 30 daglige og 12 månedlige gemmes | Kun indehavere af den private nøgle (kasserer og formand) |
| Bilag | Kopieres krypteret til backupmappen én gang, når de uploades (bilag ændres aldrig) | Som ovenfor |
| Kopi uden for webhotellet | Kassereren eller formanden downloader hver måned den krypterede backup og et "nye bilag"-arkiv og gemmer dem i foreningens arkiv (fx en ekstern disk) | Foreningen |

- **Administratoren** ser kun backupstatus: tidspunkt, størrelse og OK/fejl. Det kommer fra tabellen `backupkoersler`.
- **Gendannelse:** Hostingejeren opretter en tom database. Kasserer eller formand dekrypterer lokalt med den private nøgle og indlæser via en gendannelsesguide. Hændelsen logges, og revisorerne får besked.
- **Test:** Hvert kvartal gendannes den seneste backup til en testdatabase. Antal rækker, hashkæde og balance kontrolleres, og resultatet skrives i `backupkoersler` (type `gendannelsestest`).

## 7. Overdragelse til nye tillidsfolk (§ 19, § 22.2)

1. **Ny kasserer:** Formanden godkender rolletildelingen. Den gamle kasserers rolle afsluttes (`gyldig_til`), men vedkommende bevares som bruger i historikken. Den private backupnøgle overdrages personligt.
2. **Ny administrator eller hostingejer:** Adgang til fællesmailen, webhotellet og GitHub overdrages. Den gamle persons adgang fjernes og noteres i bestyrelsesreferatet.
3. Ingen data er knyttet til personlige konti. Alt ligger på foreningens konti.

## 8. Sikkerhedstests (§ 30)

Hvert punkt i § 30 bliver en automatiseret test (PHPUnit mod en MySQL-testdatabase i GitHub Actions). Testene logger ind som hver rolle og forsøger direkte URL- og API-kald. Testresultatet vedlægges ved hver etapeaflevering.
