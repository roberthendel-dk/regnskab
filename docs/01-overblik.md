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

## Arkitektur (anbefalet: Cloudflare)

```
 Browser (dansk UI, responsiv)
   │  HTTPS
   ▼
 Cloudflare Access ── login for tillidsfolk (engangskode på e-mail / GitHub / Google)
   │  signeret JWT
   ▼
 Cloudflare Worker  ── API + statiske sider
   │  1. verificér identitet   2. slå bruger + rolle op i D1   3. tjek rettighed
   │  4. udfør handling i én transaktion (batch)   5. skriv ændringslog
   ├──► D1 (SQLite)   strukturerede regnskabsdata, roller, log
   └──► R2 (privat)   originale bilag, kontoudtog, krypterede backupfiler
 GitHub (privat repo) ── kildekode; Actions bygger, tester og laver natlig krypteret backup
```

- **Al adgangskontrol sker på serveren** i Workeren. Den kontrollerer hver anmodning, og det gælder også filer, eksport og PDF-data. At menuer skjules i brugerfladen er kun en ekstra bekvemmelighed (§ 3.6, § 24).
- **Bogføring sker atomisk:** En postering med linjer, bilagsrelationer og en logrække gemmes i én D1-batch, som enten lykkes helt eller fejler helt.
- **Tunge opgaver kører i browseren:** PDF-dannelse, læsning af CSV- og Excel-filer, HEIC-konvertering og miniaturebilleder sker i browseren. Det skyldes, at Workers Free har en grænse på 10 ms CPU-tid pr. anmodning (se [07-begraensninger.md](07-begraensninger.md)). Serveren validerer alt, der sendes ind.
- **Kun én kilde til tal:** Alle rapporter, PDF'er og medlemsvisningen beregnes ud fra de samme bogføringslinjer (§ 12). Nøgletal gemmes aldrig som separate værdier.

Alternativet er et traditionelt dansk webhotel med PHP og MySQL. Det er beskrevet i [05-arkitektur.md](05-arkitektur.md) og bygger på samme datamodel og rettighedsmodel.

## Centrale designvalg

1. **Brugeren ser ikke debet og kredit.** "Registrer udgift" spørger om beløb, hvad udgiften gik til (regnskabskonto) og hvordan den blev betalt (betalingskonto). Systemet danner selv de to linjer. Sammensatte posteringer findes som en avanceret funktion.
2. **Bogført kan ikke ændres.** En rettelse laves som en ny postering, der henviser til den oprindelige. Systemet kan danne et forslag til rettelsesposteringen automatisk.
3. **Regnskabsversioner.** Når kassereren afleverer til revision, laves et fast øjebliksbillede (version). Revisorernes kontroller gælder for en bestemt version. Hvis en postering ændres efter kontrollen, markeres den automatisk til fornyet kontrol (§ 15.8).
4. **Interne revisionsnoter og henvendelser er forskellige objekter** i hver sin tabel med hver sine rettigheder. En henvendelse bliver aldrig dannet ved at "dele" en note. Revisor skal oprette den bevidst (§ 15.4).
5. **Medlemsvisningen og kassererens preview bruger den samme funktion**, som kun læser fra offentliggjorte øjebliksbilleder. Så kan preview ikke vise mere end portalen (§ 18.3).
