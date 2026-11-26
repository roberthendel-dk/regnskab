# Foreningsregnskab

Regnskabssystem til en mindre dansk forening. Systemet dækker bogføring, bilag, bankafstemning, budget, kontingenter, årsregnskab, intern revision, formandens læseadgang, medlemsportal og brugeradministration.

> **Status: Etape 1 – design og arkitektur.** Der er endnu ingen kørende kode. Repositoryet indeholder kravspecifikation, arkitektur, rettighedsmatrix, databaseskema og klikbare HTML-mockups. Den egentlige implementering begynder først, når design og arkitektur er godkendt (kravspecifikationen § 33).

## Indhold

| Fil | Indhold |
|---|---|
| [`docs/kravspecifikation-foreningsregnskab.md`](docs/kravspecifikation-foreningsregnskab.md) | Den bindende kravspecifikation (v1.0) |
| [`docs/00-afklaringer.md`](docs/00-afklaringer.md) | Uklarheder, antagelser og åbne spørgsmål |
| [`docs/01-overblik.md`](docs/01-overblik.md) | Systemets funktion og arkitektur |
| [`docs/02-rettighedsmatrix.md`](docs/02-rettighedsmatrix.md) | Komplet rettighedsmatrix |
| [`docs/03-regler-for-foreninger.md`](docs/03-regler-for-foreninger.md) | Gældende bogførings- og opbevaringsregler for en forening |
| [`docs/04-databasemodel.md`](docs/04-databasemodel.md) + [`schema.sql`](schema.sql) | Databasemodel |
| [`docs/05-arkitektur.md`](docs/05-arkitektur.md) | Valgt løsning: dansk webhotel (PHP + MySQL), og hvorfor Cloudflare er fravalgt |
| [`docs/06-hosting-og-driftsudgifter.md`](docs/06-hosting-og-driftsudgifter.md) | Forventede driftsudgifter |
| [`docs/07-begraensninger.md`](docs/07-begraensninger.md) | Tekniske begrænsninger og fravalg |
| [`docs/08-sikkerhedsmodel.md`](docs/08-sikkerhedsmodel.md) | Sikkerhedsmodel, herunder hostingejerens privilegier |
| [`docs/09-udviklingsplan.md`](docs/09-udviklingsplan.md) | Etaper, delleverancer og acceptkriterier |
| [`docs/10-pdf-eksport.md`](docs/10-pdf-eksport.md) | PDF-eksport for kasserer og formand |
| [`mockups/index.html`](mockups/index.html) | Alle mockups, grupperet efter rolle |

Mockups åbnes ved at åbne `mockups/index.html` i en browser. Alle data i dem er fiktive.

## Regler for repositoryet

- Hemmeligheder, adgangsnøgler, regnskabsdata, bilag og backupfiler må **aldrig** committes (se `.gitignore`).
- Repositoryet skal være **privat**, før der lægges kildekode eller konfiguration ind (kravspecifikationen § 27).
