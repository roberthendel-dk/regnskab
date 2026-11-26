# 05 – Teknisk arkitektur og hostingvalg

*Priser og grænser er kontrolleret 26.11.2026 hos udbyderne (se kilder). De kan ændre sig, og det skal tjekkes igen ved opsætningen.*

## Sammenligning

| | **A: Cloudflare** (Workers + D1 + R2 + Access) | **B: Dansk webhotel** (PHP + MySQL, fx Simply.com) |
|---|---|---|
| Fast pris | **0 kr.** på gratisplanen | 0 kr., hvis foreningen allerede har et webhotel. Ellers fx Simply.com Basic ca. 56 kr./md. efter introduktionsåret (ca. 670 kr./år ekskl. moms) |
| Gratisgrænser | Workers: 100.000 anmodninger/dag og **10 ms CPU pr. anmodning**. D1: 500 MB pr. database, 5 GB pr. konto, 5 mio. læste og 100.000 skrevne rækker/dag. R2: 10 GB-måned, 1 mio. klasse A- og 10 mio. klasse B-operationer/md. Access: op til 50 brugere | Afhænger af pakken: typisk flere GB plads og 1–15 MySQL-databaser. Ingen grænse for CPU pr. anmodning, ud over almindelig fair use |
| Lager | Langt mere end nok til data. R2 rækker til ca. 4–5 års bilag inkl. backup ved 1 GB bilag/år (se 06) | Pakkens diskplads. Bilag skal ligge **uden for** webroden |
| Backup | D1 Time Travel: tilbagerulning 7 dage (gratis). Plus egen krypteret natlig eksport (GitHub Actions → R2) | Udbyderens backup (Simply: gendannelse i kontrolpanelet). Plus egen krypteret eksport |
| Sikkerhed | Cloudflare Access foran tillidsfolkenes login (gratis MFA-lignende engangskode via e-mail eller via GitHub/Google). HTTPS og DDoS-beskyttelse er indbygget | PHP har gode, modne byggesten: `password_hash` (Argon2id/bcrypt), sessioner og TOTP-biblioteker. Sikkerheden afhænger af PHP-version og opsætning |
| Databehandleraftale (GDPR) | Cloudflares standard-DPA indgår i selvbetjeningsaftalen. Data behandles i bl.a. USA og EU. R2 kan placeres i EU (bekræftes ved opsætning) | Simply.com: databehandleraftale indgås i kontrolpanelet, og **alle data opbevares i Danmark** |
| Eget domæne | Gratis `*.workers.dev`. Eget domæne eller subdomæne kræver, at domænets DNS ligger hos Cloudflare (gratis) | Subdomæne på foreningens eksisterende domæne |
| Overdragelse | Cloudflare-konto på en fælles foreningsmail, med to medlemmer på kontoen. GitHub-repo i en organisation | Webhotel og domæne er i forvejen foreningens. Login til kontrolpanelet overdrages |
| Udviklers erfaring | Du har allerede kørende Workers + GitHub-projekter | Kræver PHP-opsætning |
| Største ulempe | **10 ms CPU-grænsen**: password-hashing, PDF, CSV-tolkning og billedkonvertering kan ikke køre på serveren og skal ligge i browseren eller hos Access | Afhængig af én webhotelkonto. Ingen indbygget tilbagerulning af databasen pr. minut. Mere vedligehold af PHP-afhængigheder |

## Anbefaling: Mulighed A (Cloudflare)

**Begrundelse:**
1. **Kan drives for 0 kr.** i det beskrevne omfang. Det vil sige en forening med op til ca. 50 brugere i alt, eller flere hvis medlemmer bruger appens egen login (se [07-begraensninger.md](07-begraensninger.md)).
2. **Cloudflare Access løser den sværeste del af sikkerheden gratis:** Ingen adgangskoder for tillidsfolk, engangskode eller GitHub/Google-login med deres MFA, øjeblikkelig tilbagekaldelse og loginlog. Administratoren kan ikke "nulstille" en kasserers adgangskode, fordi der ikke findes nogen adgangskode.
3. **D1 Time Travel** giver tilbagerulning af hele databasen i 7 dage uden opsætning.
4. Det passer med den måde, du allerede arbejder på (GitHub + Cloudflare Workers).

**Vælg i stedet mulighed B, hvis** foreningen allerede betaler for et dansk webhotel med PHP 8.2+ og MySQL 8, og det vægter højt, at alle data ligger i Danmark. Datamodel, rettighedsmatrix og UI er de samme, kun serverlaget skiftes.

## Komponenter (A)

| Komponent | Rolle |
|---|---|
| **GitHub** (privat repo, helst i en organisation ejet af foreningen) | Kildekode, migreringer, tests. Branch protection på `main`. Actions: test, deploy (`wrangler deploy`), natlig krypteret backup |
| **Cloudflare Worker** (TypeScript, Hono-router) | API og statisk brugerflade. Middleware: identitet → bruger/rolle fra D1 → `can()` → handling → log |
| **Cloudflare Access** | Login for administrator, kasserer, formand og revisorer (op til 50 pladser gratis). Workeren verificerer `Cf-Access-Jwt-Assertion` mod Access' offentlige nøgler ved **hver** anmodning |
| **D1** | Alle strukturerede data (skema i `schema.sql`). Migreringer med `wrangler d1 migrations` |
| **R2** (privat bucket `regnskab-bilag`) | Originale bilag, kontoudtog, frosne regnskabsversioner og PDF'er. Filer hentes **kun** gennem Workeren efter rettighedstjek. Ingen offentlige R2-links |
| **R2** (separat bucket `regnskab-backup`) | Krypterede backupfiler (age). Workerens token kan kun skrive, ikke læse |
| **Browser** | Brugerflade (vanilla TypeScript eller Preact uden byggetungt framework). PDF (pdfmake), CSV/Excel-tolkning (SheetJS CE), HEIC → JPEG (libheif-wasm) |

## Arbejdsgang ved en anmodning

1. Access har allerede verificeret brugeren og sender en signeret JWT med e-mailen.
2. Workeren verificerer JWT'en (signatur, `aud` og udløb). Hvis noget fejler, svarer den 401.
3. Workeren slår e-mailen op i `brugere` og tjekker `status = 'aktiv'` og den aktive rolle. Det sker ved **hver** anmodning, så deaktivering virker straks (§ 3.6).
4. `can(bruger, handling, ressource)` evalueres efter rettighedsmatrixen. Hvis rollen ikke må se ressourcen, svares 404. Hvis den må se, men ikke udføre handlingen, svares 403.
5. Handlingen udføres som én D1-batch inklusive en logrække.

## Kilder

- Cloudflare Workers limits – https://developers.cloudflare.com/workers/platform/limits
- Cloudflare D1 limits og pricing – https://developers.cloudflare.com/d1/platform/limits, https://www.cloudflare.com/plans
- Cloudflare R2 pricing – https://developers.cloudflare.com/r2/pricing
- Cloudflare Zero Trust/Access-planer (gratis op til 50 brugere) – https://www.cloudflare.com/plans/sase-zero-trust
- Cloudflare DPA – https://www.cloudflare.com/cloudflare-customer-dpa/
- Simply.com specifikationer og databehandleraftale – https://www.simply.com/en/hosting, https://www.simply.com/en/support/faq/general/
- Pris for Simply.com Basic Suite (kontrolleret 22.10.2026) – https://quasa.io/da/media/simplycom-eller-onecom-fornyelsen-vender-den-billige-start
