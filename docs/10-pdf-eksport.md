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

| | **1. PDF-bibliotek i browseren** (pdfmake) | **2. På serveren med headless browser** (Cloudflare Browser Rendering) | **3. Print-stylesheet + "Gem som PDF"** |
|---|---|---|---|
| Gratis drift | Ja. Ingen serverbelastning | Gratisplanen giver 10 browserminutter/dag og 3 samtidige browsere. Det rækker til nogle få PDF'er om dagen | Ja |
| Kvalitet og ensartethed | Høj. Samme resultat i alle browsere, ægte vektortekst og præcise sideskift | Høj (Chrome-rendering af HTML) | Varierer mellem browsere. Sidehoveder og sidetal styres dårligt |
| Danske tegn (æøå) | Ja, med indlejret skrifttype (fx Source Sans 3, Open Font License) | Ja | Ja |
| Sideskift i lange tabeller | Ja. `headerRows` gentager kolonneoverskrifter på hver side, og `dontBreakRows` forhindrer, at rækker deles | Ja, via CSS (`thead` gentages) | Delvist |
| Grænser i hostingen | Ingen. Kører uden om 10 ms-grænsen | Kræver Browser Rendering-binding. Gratisgrænsen kan blive for lille omkring generalforsamlingen | Ingen |
| Kan gemmes og arkiveres automatisk | Ja. Browseren kan uploade PDF'en til R2, fx den endelige årsrapport | Ja | Nej, brugeren gemmer selv |
| Ulempe | Layout defineres i JavaScript, ikke HTML/CSS. pdfmake + skrifttype ≈ 1 MB, men det indlæses kun, når der trykkes "Dan PDF" | Ekstra afhængighed. Usikkert, om gratisgrænsen bevares | Opfylder ikke kravet om et selvstændigt, professionelt dokumentlayout (§ 13.2) |

## Anbefaling: pdfmake i browseren

Det er den eneste løsning, der både er gratis, uafhængig af Cloudflares grænser og giver et ensartet, professionelt dokument. Print-stylesheetet laves også som "Udskriftsvenlig version" (§ 13.2), men er ikke hovedløsningen.

**Arkivering:** Når årsregnskabet registreres som godkendt på generalforsamlingen, dannes PDF'en én gang. Dens SHA-256 gemmes, og den uploades til R2. Medlemmer og senere opslag får præcis den fil, ikke en ny dannelse.

**Acceptkriterier (etape 3):**
1. PDF af årsregnskab, budget og alle rapporter i § 12 kan dannes for valgt år og periode.
2. Tallene i PDF'en er identiske med skærmvisningen. En automatisk test sammenligner totaler.
3. En tabel på 40 sider gentager kolonneoverskrifter og deler ikke rækker.
4. æøå og beløbsformat er korrekte.
5. En test bekræfter, at PDF-data aldrig indeholder felter fra revisionstabellerne.

## Kilder

- Cloudflare Browser Rendering, gratisgrænse (10 minutter/dag, 3 samtidige browsere) – https://www.cloudflare.com/plans
- pdfmake – https://pdfmake.github.io/docs/ (open source, MIT)
