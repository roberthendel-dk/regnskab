# 10 – PDF-eksport for kasserer og formand

## Hvilke dokumenter

| Dokument | Kasserer | Formand | Revisor | Medlem | § |
|---|---|---|---|---|---|
| Årsregnskab/årsrapport til generalforsamlingen | ✓ | ✓ | ✓ | Kun offentliggjort version | 13 |
| Budget (vedtaget + eventuelle revisioner) | ✓ | ✓ | ✓ | Kun offentliggjort | 10 |
| Budgetopfølgning | ✓ | ✓ | ✓ | Kun offentliggjort | 10 |
| Resultatopgørelse, balance, saldobalance | ✓ | ✓ | ✓ | – | 12 |
| Kontospecifikationer, posteringsjournal, bilagsoversigt | ✓ | ✓ | ✓ | – | 12 |
| Bankafstemningsrapport | ✓ | ✓ | ✓ | – | 12 |
| Revisorpakkens rapporter (i ZIP) | ✓ | ✓ | ✓ | – | 22.1 |
| Revisionspåtegning (frigivet) | ✓ | ✓ | ✓ | Kun offentliggjort | 15.9 |

## Fælles layout

- A4 stående. Brede tabeller som saldobalance kan være liggende.
- **Sidehoved:** foreningens logo og navn, dokumenttitel, regnskabsperiode.
- **Statusmærke** øverst til højre: *Foreløbigt*, *Under revision*, *Revideret*, *Godkendt på generalforsamlingen dd.mm.åååå*. Hvis et regnskab ikke er godkendt, står det med et diskret vandmærke, *"Foreløbigt – ikke godkendt"*.
- **Sidefod:** "Dannet dd.mm.åååå kl. tt:mm af [navn] · Regnskabsversion v[n] · Side x af y".
- Beløb i dansk format: `1.234,56`. Negative beløb med minus. Kolonnerne er højrestillede med tabelcifre.
- Sammenligningskolonner, hvor det er relevant: *Sidste år* og *Budget*.
- Årsregnskabet har en forside, ledelsesberetning (valgfri), resultatopgørelse, balance, noter, revisionspåtegning og underskriftsfelter for bestyrelse og revisorer med navn, dato og linje.
- **Ingen interne revisionsoplysninger.** PDF-dannelsen henter data fra de samme API-endpoints som skærmvisningen. Endpointsene har ingen adgang til revisionstabellerne.
- Kassereren vælger regnskabsår og eventuelt en periode (fra/til), før PDF'en dannes. For afsluttede år bruges den frosne regnskabsversion, så PDF'en altid svarer til det godkendte regnskab.

Se mockupperne `mockups/pdf-aarsregnskab.html` og `mockups/pdf-budget.html`.

## Teknisk løsning – sammenligning

| | **1. På serveren med PHP** (dompdf) | **2. PDF-bibliotek i browseren** (pdfmake) | **3. Print-stylesheet + "Gem som PDF"** |
|---|---|---|---|
| Gratis drift | Ja. Open source (LGPL), kører på webhotellet | Ja | Ja |
| Kvalitet og ensartethed | Høj. Samme resultat uanset brugerens browser | Høj | Varierer mellem browsere. Sidehoveder og sidetal styres dårligt |
| Danske tegn (æøå) | Ja, med indlejret Unicode-skrifttype (fx DejaVu Sans eller Source Sans 3) | Ja | Ja |
| Sideskift i lange tabeller | Ja. `<thead>` gentages på hver side, og `page-break-inside: avoid` på rækker | Ja | Delvist |
| Vedligehold | Samme HTML-skabeloner som skærmvisningen, bare med print-CSS | Layoutet skal beskrives en gang til i JavaScript | Let |
| Arkivering | Serveren gemmer den godkendte PDF direkte i den private filmappe | Browseren skal uploade filen | Nej |
| Risiko | Hukommelse og tid på et delt webhotel ved meget lange journaler (testes i etape 3) | Ca. 1 MB JavaScript, der indlæses ved "Dan PDF" | Opfylder ikke kravet om selvstændigt layout (§ 13.2) |

## Anbefaling: dompdf på serveren

Når systemet ligger på et webhotel, er PDF-dannelse på serveren den enkleste og mest ensartede løsning. Den bruger de samme skabeloner som skærmvisningen og kan arkivere den godkendte årsrapport direkte. Hvis en meget lang posteringsjournal bliver for tung for webhotellet, dannes den som et baggrundsjob via cron. Ellers bruges pdfmake i browseren som reserve for netop den rapport. Print-stylesheetet laves også som "Udskriftsvenlig version" (§ 13.2).

**Arkivering:** Når årsregnskabet registreres som godkendt på generalforsamlingen, dannes PDF'en én gang. Dens SHA-256 gemmes, og den lægges i den private filmappe. Medlemmer og senere opslag får præcis den fil, ikke en ny dannelse.

**Acceptkriterier (etape 3):**
1. PDF af årsregnskab, budget og alle rapporter i § 12 kan dannes for valgt år og periode.
2. Tallene i PDF'en er identiske med skærmvisningen. En automatisk test sammenligner totaler.
3. En tabel på 40 sider gentager kolonneoverskrifter og deler ikke rækker.
4. æøå og beløbsformat er korrekte.
5. En test bekræfter, at PDF-data aldrig indeholder felter fra revisionstabellerne.

## Kilder

- dompdf – https://github.com/dompdf/dompdf (LGPL-2.1)
- pdfmake – https://pdfmake.github.io/docs/ (MIT)
