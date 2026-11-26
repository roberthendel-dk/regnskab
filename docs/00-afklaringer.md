# 00 – Afklaringer, antagelser og åbne spørgsmål

Punkterne er sorteret efter, hvor meget de påvirker etape 2. Mit anbefalede valg står ved hvert punkt. Hvis du ikke svarer, bruges anbefalingen.

## Besluttet

| Dato | Beslutning |
|---|---|
| 26.11.2026 | **Intet betalingskort i systemet.** Systemet bruges udelukkende til regnskab og tilsyn med økonomien. Webhotellet købes af foreningen, før systemet tages i brug |
| 26.11.2026 | **Systemet skal på sigt ligge på et webhotel.** Det bygges derfor fra starten i PHP + MySQL. Cloudflare er fravalgt (se [05](05-arkitektur.md)) |
| 26.11.2026 | **Foreningen har endnu intet webhotel.** Udviklingen sker lokalt og i GitHub Actions. Webhotellet vælges, før systemet tages i brug, og skal opfylde kravene i [05](05-arkitektur.md) |

## Skal besvares før etape 2

| # | Spørgsmål | Anbefaling |
|---|---|---|
| 1 | **Valg af webhotel** (senest før ibrugtagning): Det skal opfylde kravene i [05](05-arkitektur.md). Foreningen køber det selv | Et dansk webhotel med databehandleraftale og data i Danmark. Udbydere sammenlignes, når etape 2 kan demonstreres |
| 2 | **Hvem ejer webhotellet og GitHub-repositoryet?** Specifikationen kræver, at hostingadministrator og app-administrator er forskellige funktioner | Foreningen ejer kontiene via en fælles foreningsmail. To personer har adgang, fx dig og formanden. Det skrives i bestyrelsesreferatet |
| 3 | **GitHub-repositoryet er offentligt.** Specifikationen kræver privat | Gør det privat nu, og flyt det gerne til en GitHub-organisation, som foreningen ejer |
| 4 | **Test under udvikling:** Systemet kører lokalt med fiktive data, indtil der er et webhotel | Når webhotellet er valgt, lægges det først på et testsubdomæne med fiktive data |

## Modstrid og huller i specifikationen

| # | Problem | Valgt løsning |
|---|---|---|
| 6 | Formandens adgang til **kontingenter** er ikke nævnt (§ 3.3, § 4), men formandens navigation mangler "Kontingenter" | Formanden ser kun aggregerede tal (forventet, modtaget, udestående) på overblikket. Ingen restancer pr. medlem |
| 7 | **Hvem godkender følsomme roller**, når administratoren ikke må se regnskabet, og kassereren ikke må administrere roller (§ 3.6, § 19)? | Formanden godkender. Ved ændring af selve formandsrollen godkender en revisor |
| 8 | **Genåbning af afsluttet år** kræver "særskilt autorisation" (§ 14), men det er ikke angivet hvem | Kassereren anmoder, formanden godkender, og revisorerne får besked |
| 9 | **Gendannelse af backup** må ikke give administratoren adgang (§ 22.2), men nogen skal kunne dekryptere | Privat backupnøgle hos kasserer og formand. Hostingejeren opretter den tomme database |
| 10 | Revisionsmodulet bruger "Henvendelser", og kassereren har "Revisionshenvendelser" (§ 4, § 16) | Samme objekter, to visninger: Revisoren ser alle sine henvendelser, kassereren kun dem, der er sendt |
| 11 | § 15.1 vil vise "uafstemte bankbevægelser" i revisionsoverblikket, men bankafstemning er kassererens område | Revisoren ser tallet (læseadgang til afstemningen, § 3.4) |
| 12 | Kontoplanen har **6900 Årets resultat** som almindelig konto (§ 9) | Bogføres ikke løbende. Beregnes i balancen og nulstilles ved årsafslutning mod 6000 (se [04](04-databasemodel.md)) |
| 13 | **Massehandlinger** "godkendelse af foreslåede bankmatch" (§ 6.2) kan skjule fejl | Kun forslag med samme beløb og en datoafvigelse på højst 3 dage kan masse-godkendes |
| 14 | Kontantbetalinger (§ 15.3 "Kontante betalinger") kræver, at kontant er en betalingskonto | 5100 Kontantbeholdning er markeret som betalingskonto. Stikprøven "kontante betalinger" = posteringer med en linje på 5100 |
| 15 | Kombination af roller: må én person være både formand og revisor? | Nej. Serveren afviser kombinationerne kasserer/revisor, admin/kasserer og admin/revisor. Formand og revisor afvises også, fordi revisorerne reviderer bestyrelsens regnskab. Formand og administrator tillades, og den kombination giver ikke ekstra regnskabsadgang |
| 16 | Medlemmernes adgang til **egen** kontingentstatus er ikke nævnt | Ikke i første version |

## Antagelser

- Foreningen er en **ideel forening uden erhvervsaktivitet og uden moms**. Kommunalt tilskud kan forekomme. Systemet følger alligevel bogføringslovens grundkrav (5 års opbevaring, sporbarhed og uændrede bogførte posteringer), se [03](03-regler-for-foreninger.md).
- Regnskabsår = kalenderår, men det kan indstilles.
- 1–3 bankkonti og én kontantkasse.
- Antal revisorer: 2. Godkendelseskrav: alle revisorer. Begge dele kan indstilles (§ 15.7).
- Opbevaringsperiode: 5 år efter regnskabsårets udløb. Den kan sættes højere, men ikke lavere.
- Fiktiv forening i mockups: **Kulturforeningen Bakkehuset**, 150 medlemmer, regnskabsår 2026.

## Ikke verificeret (testes i etape 2)

Se [07-begraensninger.md](07-begraensninger.md), afsnit 9.
