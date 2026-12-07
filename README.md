# Foreningsregnskab

Regnskabssystem til en mindre dansk forening. Systemet dækker bogføring, bilag, bankafstemning, budget, kontingenter, årsregnskab, intern revision, formandens læseadgang, medlemsportal og brugeradministration.

> **Status: Etape 2 færdig.** Design og arkitektur er godkendt (etape 1). Færdigt og testet: login med totrinskode, adgangskontrol, brugeradministration med uafhængig godkendelse, regnskabsår, kontoplan, bogføring med rettelser, bilag og bankimport/bankafstemning (2.1–2.7). Næste: budget, kontingenter, rapporter, PDF og årsafslutning (etape 3).

## Indhold

| Fil | Indhold |
|---|---|
| [`docs/kravspecifikation-foreningsregnskab.md`](docs/kravspecifikation-foreningsregnskab.md) | Den bindende kravspecifikation (v1.0) |
| [`docs/00-afklaringer.md`](docs/00-afklaringer.md) | Uklarheder, antagelser og åbne spørgsmål |
| [`docs/01-overblik.md`](docs/01-overblik.md) | Systemets funktion og arkitektur |
| [`docs/02-rettighedsmatrix.md`](docs/02-rettighedsmatrix.md) | Komplet rettighedsmatrix |
| [`docs/03-regler-for-foreninger.md`](docs/03-regler-for-foreninger.md) | Gældende bogførings- og opbevaringsregler for en forening |
| [`docs/04-databasemodel.md`](docs/04-databasemodel.md) + [`migrations/`](migrations) | Databasemodel og migreringer (SQLite og MySQL) |
| [`docs/05-arkitektur.md`](docs/05-arkitektur.md) | Valgt løsning: dansk webhotel (PHP + MySQL), og hvorfor Cloudflare er fravalgt |
| [`docs/06-hosting-og-driftsudgifter.md`](docs/06-hosting-og-driftsudgifter.md) | Forventede driftsudgifter |
| [`docs/07-begraensninger.md`](docs/07-begraensninger.md) | Tekniske begrænsninger og fravalg |
| [`docs/08-sikkerhedsmodel.md`](docs/08-sikkerhedsmodel.md) | Sikkerhedsmodel, herunder hostingejerens privilegier |
| [`docs/09-udviklingsplan.md`](docs/09-udviklingsplan.md) | Etaper, delleverancer og acceptkriterier |
| [`docs/10-pdf-eksport.md`](docs/10-pdf-eksport.md) | PDF-eksport for kasserer og formand |
| [`mockups/index.html`](mockups/index.html) | Alle mockups, grupperet efter rolle |

Mockups åbnes ved at åbne `mockups/index.html` i en browser. Alle data i dem er fiktive.

## Kom i gang (udvikling)

Kræver PHP 8.2+ med `sodium` og `pdo_sqlite`. Ingen andre afhængigheder.

```sh
cp config.example.php config.php        # ret: miljoe => 'udvikling', db_dsn => 'sqlite:' . __DIR__ . '/storage/udvikling.sqlite'
php bin/noegle.php                       # indsæt i 'data_noegle'
php bin/migrer.php
php bin/opret-administrator.php "Navn" din@mail.dk
# eller i stedet: fyld en tom database med fiktive demodata (forening "Bakkehuset")
# php bin/demodata.php
php -S localhost:8080 -t public public/index.php
```

Mails gemmes som filer i `storage/mail/` under udvikling.

**Tests:** `php tests/koer.php` (SQLite). GitHub Actions kører de samme tests mod MySQL 8 og MariaDB 10.6.
**Webhotel:** `php bin/tjek.php` viser, om webhotellet opfylder kravene.

## Regler for repositoryet

- Hemmeligheder, adgangsnøgler, regnskabsdata, bilag og backupfiler må **aldrig** committes (se `.gitignore`).
- Repositoryet skal være **privat**, før der lægges kildekode eller konfiguration ind (kravspecifikationen § 27).
