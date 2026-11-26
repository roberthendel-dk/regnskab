# 01 – Systemets funktion og arkitektur

## Hvad systemet gør

Systemet er ét samlet regnskabsprogram til en lille dansk forening. Det følger hele året: daglig bogføring, bilag, bankafstemning, budget, kontingenter, årsregnskab, intern revision og godkendelse på generalforsamlingen. Regnskabet tilhører foreningen. Når kasserer, formand eller revisor skiftes ud, sker det ved at ændre brugerroller, så data og historik bevares.

Systemet har fem roller, og hver rolle har sin egen arbejdsflade:

| Rolle | Arbejdsflade | Kerne |
|---|---|---|
| Kasserer | Den daglige økonomi | Bogfører, håndterer bilag, afstemmer, budgetterer, laver årsregnskab, PDF og offentliggørelse |
| Formand | Læseadgang til det løbende regnskab | Ser alt regnskabsmateriale og kan eksportere og danne PDF, men kan ikke ændre noget |
| Revisor | Lukket revisionsmodul | Kontrollerer bilag og bank, tager stikprøver, skriver interne noter, sender henvendelser og laver påtegning |
| Medlem | Medlemsportal | Ser kun det, kassereren har offentliggjort |
| Administrator | Brugeradministration og teknik | Ingen adgang til regnskabsdata |

## Arkitektur (valgt: dansk webhotel med PHP + MySQL)

```
 Browser (dansk UI, responsiv)
   │  HTTPS
   ▼
 Webhotel (fx Simply.com)
   PHP 8.2+-applikation  ── serverrenderede sider + API
   │  1. session → bruger + aktiv rolle   2. can(): tjek rettighed
   │  3. udfør handling i én transaktion   4. skriv ændringslog
   ├──► MySQL/MariaDB       regnskabsdata, roller, log
   ├──► privat filmappe     originale bilag og kontoudtog (uden for webroden)
   └──► privat backupmappe  krypteret natlig backup (cron)
 GitHub (privat repo) ── kildekode; Actions tester og udruller via SFTP/SSH
```

- **Al adgangskontrol sker på serveren.** Hver anmodning kontrolleres, og det gælder også filer, eksport og PDF-data. At menuer skjules i brugerfladen er kun en ekstra bekvemmelighed (§ 3.6, § 24).
- **Bogføring sker atomisk:** En postering med linjer, bilagsrelationer og en logrække gemmes i én databasetransaktion, som enten lykkes helt eller rulles tilbage.
- **Ingen betalingskort og ingen betalinger:** Systemet bruges udelukkende til regnskab og tilsyn. Det kan ikke betale noget og gemmer aldrig kortoplysninger. Der bruges ingen tjenester, der kræver et betalingskort.
- **Kun én kilde til tal:** Alle rapporter, PDF'er og medlemsvisningen beregnes ud fra de samme bogføringslinjer (§ 12). Nøgletal gemmes aldrig som separate værdier.

Cloudflare blev også undersøgt, men er fravalgt (se [05-arkitektur.md](05-arkitektur.md)).

## Centrale designvalg

1. **Brugeren ser ikke debet og kredit.** "Registrer udgift" spørger om beløb, hvad udgiften gik til (regnskabskonto) og hvordan den blev betalt (betalingskonto). Systemet danner selv de to linjer. Sammensatte posteringer findes som en avanceret funktion.
2. **Bogført kan ikke ændres.** En rettelse laves som en ny postering, der henviser til den oprindelige. Systemet kan danne et forslag til rettelsesposteringen automatisk.
3. **Regnskabsversioner.** Når kassereren afleverer til revision, laves et fast øjebliksbillede (version). Revisorernes kontroller gælder for en bestemt version. Hvis en postering ændres efter kontrollen, markeres den automatisk til fornyet kontrol (§ 15.8).
4. **Interne revisionsnoter og henvendelser er forskellige objekter** i hver sin tabel med hver sine rettigheder. En henvendelse bliver aldrig dannet ved at "dele" en note. Revisor skal oprette den bevidst (§ 15.4).
5. **Medlemsvisningen og kassererens preview bruger den samme funktion**, som kun læser fra offentliggjorte øjebliksbilleder. Så kan preview ikke vise mere end portalen (§ 18.3).
