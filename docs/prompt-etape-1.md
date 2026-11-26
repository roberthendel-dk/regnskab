# Prompt – Foreningsregnskab (etape 1)

Vedlagt er filen `kravspecifikation-foreningsregnskab.md` (version 1.0). Den er den bindende kravspecifikation for et regnskabssystem til en mindre dansk forening. Læs hele dokumentet, før du gør noget som helst. Henvis til afsnitsnumre (fx "§ 15.4"), når du begrunder dine valg.

Du arbejder som erfaren fullstackudvikler, databasespecialist, UX-designer og kender af dansk foreningsregnskab. Svar og dokumentér alt på dansk.

## Din opgave nu

Lav **kun første leverance (§ 33)**. Du skal ikke programmere selve systemet endnu. Stop, når første leverance er færdig, og vent på min godkendelse.

## Arbejdsmetode

1. **Læs og afklar først.** Lav en kort liste over uklarheder, modstrid og huller i specifikationen. Giv dit anbefalede valg for hvert punkt. Spørg kun om det, der virkelig blokerer arbejdet. Alt andet afgør du selv og skriver ned som en antagelse.
2. **Undersøg, før du påstår noget.** Det gælder især:
   - Hvilke danske bogførings- og opbevaringsregler gælder for en ikke-erhvervsdrivende forening (bogføringsloven, krav i forbindelse med offentlige tilskud, fx folkeoplysningsloven, og foreningens egne vedtægter). Gå ikke ud fra, at reglerne for erhvervsvirksomheder gælder (§ 2, § 25).
   - Aktuelle gratisgrænser og priser hos Cloudflare (Workers, D1, R2, eventuelt Access/Zero Trust) og for et almindeligt dansk webhotel med PHP/MySQL (§ 27).

   Angiv kilde og dato for alle tal og regler. Skriv det tydeligt, hvis du ikke kan bekræfte noget.
3. **Vær ærlig om begrænsninger.** Hvis et krav ikke kan opfyldes fuldt ud gratis eller teknisk, skal du sige det direkte og foreslå det bedste realistiske alternativ. Brug ikke vage formuleringer.

## Indhold i første leverance

Lav det hele som filer i et nyt, privat repository-udkast med en `docs/`-mappe og en `mockups/`-mappe:

1. **`docs/01-overblik.md`**: systemets funktion og arkitektur på højst to sider.
2. **`docs/02-rettighedsmatrix.md`**: en komplet matrix med roller (Administrator, Kasserer, Formand, Revisor, Medlem) × alle moduler og handlinger (læse, oprette, redigere, bogføre, eksportere, godkende). Marker hver celle med en henvisning til specifikationens afsnit. Matrixen skal også dække filer, eksport, backup, logs og notifikationer.
3. **`mockups/`**: statiske HTML/CSS-mockups af de 26 arbejdsflader i § 32 med realistiske, fiktive danske data, fx "Grønnegårdens Beboerforening" med beløb i kr. og datoer i formatet dd.mm.åååå. Krav:
   - Én fælles stilarter-fil og én samlet designidentitet (§ 26): lys baggrund, petrol/mørkegrønne accenter, kompakte tabeller, intet AI-dashboard-look.
   - En `mockups/index.html`, der linker til alle 26 mockups, grupperet efter rolle.
   - Rollebegrænsningerne i § 32 skal kunne ses: Ingen regnskabsdata hos administrator, ingen revisionsmenu hos kasserer, ingen redigeringsknapper hos formand og ingen bogføringsfunktioner hos revisor.
4. **`docs/04-databasemodel.md`** og **`schema.sql`**: en normaliseret model, der dækker alle entiteter i § 28. Beløb gemmes som heltal i øre. Posteringer er uforanderlige, når de er bogført, og rettelser sker med modposteringer. Forklar, hvordan regnskabsversioner, revisionskontroller pr. version og "fornyet kontrol" (§ 15.8) modelleres. Vis, hvordan interne revisionsnoter og henvendelser er adskilt som forskellige objekter (§ 15.4).
5. **`docs/05-arkitektur.md`**: sammenlign mulighed A (Cloudflare) og mulighed B (webhotel) i en tabel på pris, gratisgrænser, lagerplads, backup, sikkerhed, databehandleraftale (GDPR), eget domæne og overdragelse til ny administrator. Afslut med en klar anbefaling.
6. **`docs/06-hosting-og-driftsudgifter.md`**: forventede årlige omkostninger ved en forening med fx 150 medlemmer, 600 posteringer og 1 GB bilag om året. Regn også på, hvornår gratisgrænserne bliver overskredet.
7. **`docs/07-begrænsninger.md`**: tekniske begrænsninger og fravalg, fx HEIC-understøttelse, OCR (som ikke må bruge betalte tjenester), e-mail uden abonnement og PDF-generering på serveren.
8. **`docs/08-sikkerhedsmodel.md`**. Skal mindst indeholde:
   - Hvordan rettigheder håndhæves på server/API-niveau for hver anmodning (side, API, fil, eksport og backup).
   - Valg af autentifikation (gratis, uden betalte tredjeparter), MFA, sessioner og rate limiting.
   - **Hostingejerens reelle privilegier.** Forklar ærligt, hvad den person, der ejer Cloudflare-kontoen eller webhotellet, teknisk kan se og gøre, og hvilke tiltag der begrænser risikoen. Det kan være kryptering af revisionsmateriale på applikationsniveau, adskilte konti eller audit-log, der ikke kan ændres. Skeln tydeligt mellem webappens administratorrolle og hostingadministratoren (§ 24).
   - Hvordan "uafhængig godkendelse" af følsomme rolletildelinger fungerer (hvem godkender, hvis administrator ikke må) (§ 3.6, § 19).
   - Hvordan krypteret backup og gendannelse fungerer, uden at administrator kan læse data (hvem har nøglen) (§ 22.2).
   - Hvordan systemet kan overdrages til nye tillidspersoner uden at miste data eller adgang.
9. **`docs/09-udviklingsplan.md`**: etaperne fra § 31 opdelt i konkrete, testbare delleverancer med acceptkriterier. Autentifikation og adgangskontrol skal ligge i den første etape med kode (§ 31). Angiv for hver etape, hvilke sikkerhedstests fra § 30 der skal gennemføres.
10. **`docs/10-pdf-eksport.md`**: hvordan kassereren kan danne pæne PDF-dokumenter direkte fra systemet. Der skal mindst være PDF af:
    - Årsregnskab/årsrapport til generalforsamlingen (§ 13).
    - Budget og budgetopfølgning (§ 10).
    - Resultatopgørelse, balance, saldobalance, kontospecifikationer, posteringsjournal, bilagsoversigt og bankafstemningsrapport (§ 12).
    - Revisorpakkens rapporter (§ 22.1).

    Krav til PDF'erne:
    - De skal have et selvstændigt dokumentlayout. Et skærmbillede af webappen er ikke godt nok (§ 13.2).
    - De skal vise foreningens navn og logo, eventuelt CVR-nummer, regnskabsperiode og regnskabsstatus, fx "Foreløbigt" eller "Godkendt på generalforsamlingen".
    - De skal have dannelsesdato, sidetal, danske beløbs- og datoformater, sammenligning med sidste år og budget, hvor det er relevant, samt underskriftsfelter på årsregnskabet.
    - Tallene skal komme fra de samme bogføringsdata som skærmvisningen.
    - Interne revisionsoplysninger må aldrig komme med.
    - Kassereren skal kunne vælge regnskabsår og periode, før PDF'en dannes.

    Sammenlign mindst tre måder at lave PDF'erne på, fx et PDF-bibliotek på serveren, et PDF-bibliotek i browseren og en print-stylesheet med "Gem som PDF". Sammenlign på gratis drift, kvalitet, danske tegn (æøå), sideskift i lange tabeller og grænser i den valgte hosting. Anbefal én løsning.
11. **`mockups/pdf-*.html`**: mockups i A4-format af mindst årsregnskabet og budgettet, sådan som de vil se ud som PDF.
12. **`docs/00-afklaringer.md`**: listen fra arbejdsmetodens punkt 1 med uklarheder, antagelser og åbne spørgsmål til mig.

## Faste rammer, der ikke kan forhandles

- Ingen betalte API'er, AI-tjenester eller abonnementer er nødvendige for at drive systemet.
- Ingen regnskabsdata må alene ligge i localStorage. Der skal være en rigtig database.
- Hemmeligheder, regnskabsdata og bilag må aldrig komme i repositoryet. Lav en `.gitignore` og en `.env.example`.
- Systemet må ikke være bundet til én persons private konto. Ejerskab af repository og hosting skal kunne overdrages.
- Ingen foreningsspecifikke oplysninger må være hardkodet.
- Administrator er ikke en superbruger.
- Kassereren skal selv kunne danne PDF af årsregnskab, budget og de øvrige rapporter uden betalte tjenester. Formanden skal kunne danne de samme PDF'er med læseadgang.
- Du må ikke kalde noget "færdigt", "implementeret" eller "testet", før det faktisk er sådan.

## Afslutning

Slut med en kort opsummering på højst 15 linjer: din anbefalede hostingløsning, din anbefalede PDF-løsning, forventet årlig pris, de tre største risici og de spørgsmål, jeg skal svare på, før etape 2 kan begynde. Stop derefter og vent på min godkendelse.
