# 04 – Databasemodel

Det fulde skema ligger i [`../schema.sql`](../schema.sql). Det er skrevet i SQLite-dialekt for at kunne testes hurtigt og omsættes i etape 2 til MySQL/MariaDB-migreringer til webhotellet (se sidste afsnit). Databasens integritetsregler testes med `python3 tests/test_schema.py`. Testen kørte uden fejl 26.11.2026 med SQLite 3.53. MySQL-versionen testes i etape 2.

## Grundprincipper

| Princip | Implementering |
|---|---|
| Beløb uden afrundingsfejl (§ 6) | Alle beløb er `INTEGER` i øre. Beregninger sker i heltal, og der formateres først i visningen. |
| Entydige identifikatorer | UUID v7 (tidssorterbare) som `TEXT`. Loggen bruger fortløbende `INTEGER`. |
| Referentiel integritet | `FOREIGN KEY` overalt. `PRAGMA foreign_keys = ON` sættes ved hver forbindelse. |
| Dobbelt bogføring | `posteringer` (hoved) og `posteringslinjer` (debet/kredit pr. konto). Hver linje har præcis én side > 0 (`CHECK`). |
| Kun bogført er endeligt | Triggere afviser ændring og sletning af bogførte posteringer, deres linjer og bilagsrelationer. |
| Balance | Trigger ved skift fra `kladde` til `bogfoert`: Σdebet = Σkredit, mindst 2 linjer, bilagsnummer findes, og året er ikke låst. |
| Atomiske handlinger | Bogføring sker i én databasetransaktion: postering, linjer, bilagsrelationer, bankmatch og logrække gemmes alle eller slet ingen. |
| Ingen sletning af historik | Roller, bilagsrelationer og bankmatch afsluttes med tidsstempler (`gyldig_til`, `fjernet_tid`, `ophaevet_tid`) i stedet for at blive slettet. |

## Entiteter (dækker § 28)

| § 28-krav | Tabel(ler) |
|---|---|
| Forening | `forening` |
| Brugere, roller, rettigheder | `brugere`, `roller`, `rettigheder`, `rolle_rettigheder`, `brugerroller`, `rolleanmodninger`, `invitationer`, `sessioner`, `loginforsoeg` |
| Regnskabsår | `regnskabsaar` |
| Regnskabskonti, kontogrupper | `konti`, `kontogrupper`, `kontonummer_historik` |
| Bankkonti | `bankkonti` |
| Posteringer, posteringslinjer | `posteringer`, `posteringslinjer` |
| Bilag, bilagsrelationer | `bilag`, `bilagsrelationer` |
| Bankimporter, bankbevægelser, bankafstemninger | `bankimporter`, `bankbevaegelser`, `bankmatch`, `bankafstemninger` |
| Budgetter, budgetlinjer, budgetversioner | `budgetter`, `budgetversioner`, `budgetlinjer` |
| Medlemmer, kontingentopkrævninger og -betalinger | `medlemmer`, `kontingentopkraevninger`, `kontingentbetalinger` |
| Regnskabsversioner | `regnskabsversioner`, `regnskabsversion_posteringer` |
| Revisionsforløb, -kontroller, -stikprøver | `revisionsforloeb`, `revisionsopgaver`, `revisionskontroller`, `revisionsstikproever`, `revisionsstikproeve_posteringer`, `bankkontroller` |
| Interne revisionsnoter | `interne_revisionsnoter` |
| Revisionshenvendelser og -besvarelser | `revisionshenvendelser`, `revisionsbesvarelser` |
| Revisionschecklister, -godkendelser, -påtegninger | `revisionschecklister`, `checklistepunkter`, `revisionsgodkendelser`, `revisionspaategninger` |
| Offentliggjorte regnskaber og indstillinger | `offentliggjorte_regnskaber`, `offentliggoerelsesindstillinger`, `medlemsvisning_status` |
| Notifikationer, ændringslog | `notifikationer`, `aendringslog` |
| (ekstra) | `indstillinger`, `backupkoersler` |

## Vigtige forløb i modellen

### Almindelig udgift (uden debet og kredit for brugeren)
Kassereren angiver: dato, beløb 1.250,00 kr., "Hvad gik pengene til?" = 4800 Materialer, "Betalt fra" = 5000 Bank. API'et danner:

| konto | debet_oere | kredit_oere |
|---|---|---|
| 4800 | 125000 | 0 |
| 5000 | 0 | 125000 |

### Rettelse
Hvis bilag 147 er bogført på den forkerte konto (4300 i stedet for 4100), dannes en ny postering med `type='rettelse'` og `retter_postering_id = 147`. Den har én linje, der modposterer 4300, og én, der bogfører på 4100. Begge posteringer bliver stående og kan ses i journalen.

### Årets resultat uden dobbelttælling (§ 9)
Konto 6900 *Årets resultat* bogføres **ikke** løbende. Under året beregner balancen årets resultat som Σindtægter − Σudgifter og viser det på linje 6900. Ved årsafslutning laves én postering af typen `aarsafslutning`, som nulstiller indtægts- og udgiftskonti mod 6000 Egenkapital. Primobalancen i det nye år dannes ud fra balancekontiene alene. Kontienes `systemrolle` gør logikken uafhængig af kontonumre, der kan ændres.

### Regnskabsversioner og fornyet kontrol (§ 15.8)
1. **Aflevering til revision** opretter `regnskabsversioner` (v1). Systemet gemmer et frosset JSON-øjebliksbillede i den private filmappe og en række i `regnskabsversion_posteringer` pr. postering med en hash af linjer og aktive bilag. Året låses (`laast = 1`).
2. **Revisors kontrol** gemmer `postering_hash` på kontroltidspunktet i `revisionskontroller`.
3. **Rettelse under revision:** Revisor anmoder via en henvendelse, og kassereren laver en rettelsespostering. Låsen ophæves kun for den handling, og den registreres i loggen. Derefter oprettes v2. For hver postering, hvis hash er ændret, eller som er ny, og som har en kontrol, sættes `kraever_fornyet = 1`, og revisor får en notifikation.
4. **Forskelle mellem versioner** findes ved at sammenligne `regnskabsversion_posteringer` for v1 og v2.
5. **Godkendelser** (`revisionsgodkendelser`) er knyttet til én `regnskabsversion_id` og kan ikke ændres. En ny version kræver nye godkendelser (§ 14: godkendelser overføres ikke automatisk).

### Adskillelse af interne noter og henvendelser (§ 15.4)
`interne_revisionsnoter` og `revisionshenvendelser` er **forskellige tabeller**. Der findes ingen kolonne, der kan gøre en note "offentlig". Kassererens API-endpoints spørger aldrig på tabellerne `revisions*`, `interne_*`, `bankkontroller` eller `checklistepunkter`. De har kun adgang til `revisionshenvendelser` og `revisionsbesvarelser`, filtreret til henvendelser, der er sendt. Tekst i interne noter krypteres desuden med en separat nøgle (se [08-sikkerhedsmodel.md](08-sikkerhedsmodel.md)).

### Dubletter i bankimport (§ 8)
`fingeraftryk` = dato + beløb + normaliseret tekst + løbenummer samme dag. Det har `UNIQUE (bankkonto_id, fingeraftryk)`. Hvis det samme kontoudtog importeres to gange, springes de rækker over, og antallet vises i forhåndsvisningen. Et delvist unikt indeks sikrer, at én bankbevægelse kun kan *oprette* én postering.

## Bilag på disk

Bilagsfiler gemmes i en privat mappe uden for webroden (`private/bilag/ÅÅÅÅ/<uuid>`). Tabellen `bilag` holder metadata og `fil_noegle` (den relative sti). Filer ændres aldrig, når de er gemt. Ved hentning kontrolleres SHA-256, så en ændret fil opdages.

## Indekser
Indekserne dækker de typiske forespørgsler: posteringer pr. år og dato, linjer pr. konto (saldi og rapporter), uafstemte bankbevægelser, bilagsstatus og -hash (dubletter), aktive roller, log pr. område og notifikationer pr. bruger.

## Overførsel til MySQL/MariaDB (webhotel)
Skemaet bruger kun standard-SQL og SQLite-triggere. I MySQL 8 og MariaDB ≥ 10.4 oversættes `RAISE(ABORT, …)` til `SIGNAL SQLSTATE '45000'`, og `CHECK`-betingelser understøttes. Delvise indekser (`WHERE`) skal i MySQL erstattes af en genereret kolonne med et unikt indeks.
