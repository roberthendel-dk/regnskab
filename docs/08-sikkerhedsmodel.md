# 08 – Sikkerhedsmodel

## 1. Lagdeling

| Lag | Beskyttelse |
|---|---|
| Netværk | Kun HTTPS (HSTS). Cloudflare leverer TLS og DDoS-beskyttelse |
| Identitet | Tillidsfolk logger ind via **Cloudflare Access**. Medlemmer bruger appens egen login |
| Autorisation | Workerens `can()` kontrollerer hver anmodning ud fra rolle og ressource (matrix i [02](02-rettighedsmatrix.md)) |
| Data | Integritetstriggere i D1, kryptering af interne revisionsnoter, privat R2 og krypteret backup |
| Sporbarhed | Ændringslog, der ikke kan ændres, med hashkæde |

## 2. Autentifikation

### Tillidsfolk (administrator, kasserer, formand, revisorer)
- Cloudflare Access ligger foran hele appen. Kun e-mailadresser, der står i Access-politikken, kan få en engangskode (PIN, gyldig i 10 minutter, kan kun bruges én gang). Alternativt kan de logge ind med GitHub eller Google.
- **MFA:** Hvis der bruges GitHub- eller Google-login, kan Access-politikken kræve, at kontoen har MFA slået til. Engangskode på e-mail svarer til "noget du har", nemlig adgang til din mailboks. Til kasserer, formand og revisorer anbefales GitHub/Google med MFA. Om Access kan *håndhæve* MFA i gratisplanen med den valgte IdP, verificeres i etape 2.
- Workeren stoler **aldrig** blindt på Access. Den verificerer selv JWT'en (signatur mod Access' offentlige nøgler, `aud` og udløb) og slår brugeren op i D1 ved hver anmodning.
- **Ingen adgangskoder for tillidsfolk.** Derfor findes der ingen adgangskode, som administratoren kan se, vælge eller nulstille (§ 3.6, § 19).

### Medlemmer
- E-mail og adgangskode. Hash med PBKDF2-SHA256 og et tilfældigt salt for hver bruger. Antallet af iterationer sættes så højt, som CPU-grænsen tillader, og hashen gemmes med versionsnummer, så den kan styrkes senere.
- Rate limiting: højst 5 forsøg pr. 15 minutter pr. e-mail og IP-præfiks. Derefter stigende ventetid. Tabellen `loginforsoeg` bruges til det.
- Session: tilfældigt token på 256 bit. I D1 gemmes kun en hash af tokenet. Cookie: `__Host-session; Secure; HttpOnly; SameSite=Strict`. Udløber efter 12 timer, og sessionen tilbagekaldes straks ved deaktivering.
- Nulstilling af adgangskode: kassereren eller administratoren laver et engangslink (gyldigt i 24 timer) og sender det selv. Administratoren kan **ikke** vælge medlemmets nye adgangskode. Det gør medlemmet selv via linket. Linket kan kun udstedes til medlemskonti, aldrig til en følsom rolle.

## 3. Autorisation og adskillelse af roller

- **Én central regelfunktion** `can()`. Alle endpoints kalder den. En test i CI fejler, hvis et endpoint ikke er registreret med en rettighed.
- **Rettigheder tjekkes ved alt:** sider, API-kald, databaseforespørgsler (rollefiltrerede repositories), filhentning (bilag streames gennem Workeren, aldrig via offentlige R2-URL'er), eksport, PDF-data og backupstatus.
- **404 i stedet for 403** for ressourcer, rollen slet ikke har adgang til. Kassereren kan ikke se forskel på "intern note findes ikke" og "ingen adgang".
- **Notifikationer** dannes ud fra modtagerens rettigheder og indeholder aldrig tekst fra interne noter.
- **Eksport:** Almindelige regnskabseksporter, revisorpakken og ZIP-eksport bruger en eksportfunktion, der slet ikke har adgang til revisionstabellerne. Det testes automatisk (§ 30).

### Sådan kan administratoren ikke omgå adgangskontrollen (§ 3.6)

| Forsøg | Hvad der forhindrer det |
|---|---|
| Ændre sin egen rolle | `brugerroller.tildelt_af <> bruger_id` (databasen) og API-regel |
| Oprette en ekstra konto til sig selv med kasserer- eller revisorrolle | Følsomme roller kræver formandens godkendelse (`rolleanmodninger`). Invitationen er ugyldig uden godkendt anmodning |
| Ændre en kasserers e-mail til sin egen | Ændring af e-mail kræver også formandens godkendelse |
| Nulstille en kasserers adgangskode | Tillidsfolk har ingen adgangskode. Login sker via Access |
| Overtage sessioner eller "logge ind som" | Funktionen findes ikke. Sessionstokens gemmes kun som hash |
| Godkende sin egen anmodning | `CHECK (behandlet_af <> anmodet_af)` |
| Læse backup | Backup er krypteret med en nøgle, administratoren ikke har |
| Ændre Access-politikken direkte i Cloudflare | Kræver adgang til Cloudflare-kontoen. Det er **hostingejerens** privilegium, se afsnit 4 |

## 4. Hostingejerens reelle privilegier (§ 24)

Webappens administratorrolle og **hostingadministratoren**, altså den eller de personer, der har login til Cloudflare-kontoen og GitHub-repositoryet, er to forskellige funktioner. Det skal siges direkte:

> **Den, der ejer Cloudflare-kontoen, kan teknisk set læse alt.** Det gælder også, hvis vedkommende ikke har nogen rolle i appen.

| Hostingejeren kan teknisk | Begrænsning, der indføres |
|---|---|
| Læse og ændre D1 direkte (dashboard eller `wrangler`) | Interne revisionsnoter er krypteret med `REVISION_DATA_KEY` og kan ikke læses direkte. Ændringer uden om appen bryder hashkæden i loggen, og revisorerne verificerer kæden som et punkt på checklisten |
| Downloade bilag fra R2 | Accepteret risiko. Det dokumenteres, at det er muligt |
| Ændre Access-politikken og give sig selv adgang | Cloudflares kontolog over ændringer gennemgås af revisorerne en gang om året (checklistepunkt). Der skal være mindst to personer med adgang til kontoen |
| Deploye ændret kode, der fx sender data eller nøgler ud | Branch protection på `main` med krav om godkendelse fra en anden person. Deploy sker kun via GitHub Actions. Deploy-historikken kan ses i GitHub |
| Fjerne triggere i databasen | Hashkæde i loggen og natlig krypteret backup gør manipulation synlig ved sammenligning |
| Læse krypteret backup | **Nej.** Backuppen krypteres med en offentlig nøgle. Den private nøgle opbevares offline af kasserer og formand |

**Organisatoriske tiltag:**
1. Cloudflare- og GitHub-kontiene oprettes på en **fælles foreningsmail**, ikke på en privat konto (§ 27). GitHub-repositoryet flyttes til en organisation, som foreningen ejer.
2. Der skal altid være **to personer** med adgang til hostingkontoen, fx formanden og den tekniske ansvarlige. Kassereren bør **ikke** være hostingejer.
3. Bestyrelsen beslutter, hvem der er hostingejer, og det skrives i referatet. Hostingejeren underskriver en tavshedserklæring.
4. Revisionschecklisten får punktet *"Kontrol af teknisk adgang: Cloudflare-kontolog, GitHub-deploys og loggens hashkæde"*.

## 5. Beskyttelse mod almindelige webangreb

| Angreb | Tiltag |
|---|---|
| SQL-injektion | Kun forberedte forespørgsler (`prepare().bind()`). Ingen streng-sammensætning |
| XSS | Streng Content Security Policy uden inline-scripts. Al tekst escapes ved visning |
| CSRF | `SameSite`-cookies, kontrol af `Origin` og et påkrævet header `X-Requested-With` ved ændrende kald |
| Clickjacking | `frame-ancestors 'none'` |
| Ondsindede uploads | Filtype kontrolleres ud fra indholdet (magic bytes), ikke kun filendelsen. Kun PDF, JPEG, PNG og HEIC tillades. Maks. 20 MB pr. fil. Download sendes med `Content-Disposition: attachment` og `X-Content-Type-Options: nosniff`. Visning sker i en sandkasset iframe |
| Opregning af ID'er | UUID'er og rettighedstjek ved hvert opslag |
| Brute force | Rate limiting (medlemslogin). Access har sine egne grænser |
| Inputvalidering | Skemavalidering (zod) af alle API-input: datoformat, beløb som heltal i øre og tekstlængder |

## 6. Backup og gendannelse (§ 22.2)

| Lag | Hvordan | Hvem kan læse den |
|---|---|---|
| D1 Time Travel | Tilbagerulning til et vilkårligt minut inden for de sidste 7 dage | Hostingejeren |
| Natlig krypteret eksport | GitHub Actions: `wrangler d1 export` → kryptering med `age` (offentlig nøgle) → R2-bucket `regnskab-backup`. 30 daglige og 12 månedlige versioner gemmes | Kun indehavere af den private nøgle (kasserer og formand) |
| Bilag | Kopieres krypteret én gang til backup-bucketten, når de uploades (bilag ændres aldrig) | Som ovenfor |
| Kopi uden for Cloudflare | Kassereren downloader hvert kvartal en fuld ZIP-eksport (§ 22) og opbevarer den i foreningens arkiv | Foreningen |

- **Administratoren** ser kun backupstatus: tidspunkt, størrelse og OK/fejl. Det kommer fra tabellen `backupkoersler`, som ikke indeholder regnskabsdata.
- **Gendannelse:** Hostingejeren starter den tekniske del (ny D1-database), men kan ikke dekryptere. Kasserer eller formand dekrypterer lokalt med den private nøgle og uploader via en gendannelsesguide. Hændelsen logges, og revisorerne får besked.
- **Test:** Hvert kvartal kører en GitHub Action en gendannelse til en separat test-D1. Den kontrollerer antal rækker, hashkæde og balance og skriver resultatet i `backupkoersler` (type `gendannelsestest`).

## 7. Overdragelse til nye tillidsfolk (§ 19, § 22.2)

1. **Ny kasserer:** Formanden godkender rolletildelingen. Den gamle kasserers rolle afsluttes (`gyldig_til`), men vedkommende bevares som bruger i historikken. Den private backupnøgle overdrages personligt.
2. **Ny administrator eller hostingejer:** Adgang til fællesmailen og Cloudflare/GitHub overdrages. Den gamle persons adgang fjernes og noteres i bestyrelsesreferatet.
3. Ingen data er knyttet til personlige konti. Alt ligger på foreningens konti.

## 8. Sikkerhedstests (§ 30)

Hvert punkt i § 30 bliver en automatiseret test, der kører i CI (Vitest + Miniflare mod en lokal D1). Testene logger ind som hver rolle og forsøger direkte URL- og API-kald. Testresultatet skal vedlægges ved hver etapeaflevering.
