# Kravspecifikation – Foreningsregnskab
Version 1.0

## 1. Rolle og formål

Du er en erfaren fullstackudvikler, UX-designer, databasespecialist og specialist i dansk foreningsregnskab.

Du skal udvikle et komplet, moderne og brugervenligt regnskabssystem til en mindre dansk forening.

Systemet skal kunne anvendes af frivillige uden særlige regnskabsmæssige eller tekniske forudsætninger.

Formålet er at samle foreningens økonomistyring i ét system, som understøtter hele processen fra den daglige bogføring til revision og godkendelse af årsregnskabet på generalforsamlingen.

Systemet skal indeholde:

- Økonomisk overblik.
- Bogføring.
- Digital bilagshåndtering.
- Bankimport og bankafstemning.
- Kontoplan.
- Budgetstyring.
- Kontingentstyring.
- Regnskabsrapporter.
- Årsregnskab.
- Intern revision.
- Revisionshenvendelser.
- Formandens løbende læseadgang.
- Medlemsvisning og preview.
- Brugeradministration.
- Backup og eksport.

Systemet skal være en fuldt fungerende webapp med permanent datalagring, sikker adgangsstyring og en rigtig database.

## 2. Grundlæggende principper

- Systemet skal være på dansk.
- Valuta skal være danske kroner.
- Datoer skal vises i dansk format.
- Systemet skal være intuitivt og hurtigt at arbejde i.
- Almindelige posteringer skal kunne oprettes med få klik.
- Systemet skal understøtte dobbelt bogføring.
- Brugeren skal ikke behøve at kende begreberne debet og kredit ved almindelig bogføring.
- Alle beregninger skal foretages automatisk.
- Regnskabsdata skal gemmes permanent.
- Systemet skal understøtte flere regnskabsår.
- Regnskabet skal tilhøre foreningen og ikke den enkelte kasserer.
- Systemet skal kunne overdrages til nye tillidspersoner uden tab af data.
- Systemet skal så vidt muligt kunne drives uden løbende abonnementsudgifter.
- Systemet må ikke være afhængigt af betalte API'er eller AI-tjenester.
- Alle væsentlige indstillinger skal kunne ændres uden ændringer i kildekoden.

Udgangspunktet er en mindre dansk forening uden komplicerede momsforhold, lønadministration eller erhvervsmæssig fakturering.

Undersøg, hvilke danske bogføringsregler der konkret gælder for foreningen. Antag ikke automatisk, at alle regler for erhvervsvirksomheder gælder.

## 3. Brugerroller og adgangsrettigheder

Systemet skal have fem selvstændige brugerroller:

1. Administrator.
2. Kasserer.
3. Formand.
4. Revisor.
5. Medlem.

Hver rolle skal have sin egen arbejdsflade og navigation.

### 3.1 Administrator

Administratorens funktion er udelukkende brugeradministration og teknisk administration.

Administrator skal kunne:

- Invitere nye brugere.
- Oprette brugere.
- Tildele roller og beføjelser.
- Ændre brugerrettigheder.
- Deaktivere og genaktivere brugere.
- Tilbagekalde adgang.
- Iværksætte sikker nulstilling af brugeradgang.
- Se seneste login.
- Se afventende invitationer.
- Se brugeradministrationens ændringshistorik.
- Administrere foreningens grundoplysninger.
- Administrere tekniske systemindstillinger.
- Se teknisk driftsstatus.
- Se backupstatus.

Administrator må ikke have adgang til:

- Regnskabsdata.
- Økonomiske nøgletal.
- Posteringer.
- Bilag.
- Bankoplysninger.
- Budgetter.
- Kontoplan.
- Kontingentoplysninger.
- Årsregnskaber.
- Revisionsmodulet.
- Revisionshenvendelser.
- Interne revisionsnoter.
- Medlemsvisningen.
- Regnskabseksporter.
- Læsbare backupfiler med regnskabsdata.

Administrator må ikke kunne tildele sin egen konto adgang til andre moduler.

Administrator må ikke kunne overtage andre brugeres konti eller logge ind på deres vegne.

Administratorrollen må ikke fungere som en superbrugerrolle med automatisk adgang til alle funktioner.

### 3.2 Kasserer

Kassereren skal have adgang til den daglige økonomistyring.

Kassereren skal kunne:

- Se foreningens samlede økonomi.
- Registrere indtægter og udgifter.
- Bogføre posteringer.
- Oprette rettelsesposteringer.
- Uploade og administrere bilag.
- Importere kontoudtog.
- Foretage bankafstemning.
- Administrere kontoplanen.
- Oprette og redigere budgetter.
- Administrere kontingenter.
- Udarbejde årsregnskaber.
- Administrere regnskabsår.
- Aflevere regnskabet til revision.
- Besvare revisionshenvendelser.
- Modtage den endelige revisionspåtegning.
- Offentliggøre regnskabsoplysninger til medlemmerne.
- Forhåndsvise medlemsvisningen.
- Eksportere regnskabsdata.

Kassereren må ikke kunne:

- Tilgå revisionsmodulet.
- Se revisionens interne fremdrift.
- Se interne revisionsnoter.
- Se revisorernes stikprøver.
- Se revisorernes kontrolregistreringer.
- Se revisorernes interne drøftelser.
- Se foreløbige revisionsvurderinger.
- Godkende bilag på revisorernes vegne.
- Ændre eller slette revisionsmateriale.
- Administrere brugerroller.

Kassereren skal alene kunne se de revisionshenvendelser, som revisorerne aktivt har sendt til vedkommende.

### 3.3 Formand

Formanden skal have løbende læseadgang til foreningens aktuelle regnskab.

Adgangen må ikke være afhængig af, om kassereren har offentliggjort oplysningerne i medlemsvisningen.

Formanden skal kunne se:

- Bankbeholdning.
- Kontantbeholdning.
- Samlede indtægter.
- Samlede udgifter.
- Årets resultat.
- Egenkapital.
- Bogførte posteringer.
- Originale bilag.
- Kontoplan.
- Bankafstemning.
- Kontoudtog.
- Budget.
- Budgetopfølgning.
- Resultatopgørelse.
- Balance.
- Foreløbige årsregnskaber.
- Afsluttede årsregnskaber.
- Tidligere regnskabsår.
- Endelige revisionspåtegninger.

Formanden skal kunne søge, filtrere og eksportere de oplysninger, vedkommende har adgang til.

Formanden må ikke kunne:

- Bogføre.
- Redigere eller slette posteringer.
- Ændre bilag.
- Ændre budgetter.
- Ændre kontoplanen.
- Foretage bankafstemning.
- Administrere brugerrettigheder.
- Tilgå revisionsmodulet.
- Se interne revisionsnoter.
- Se revisorernes stikprøver eller kontrolregistreringer.

Formandens adgang skal være reel læseadgang til det løbende regnskab.

### 3.4 Revisor

Revisorrollen er beregnet til foreningens internt udpegede revisorer.

Systemet skal understøtte flere samtidige revisorer.

Revisorerne skal have:

- Læseadgang til regnskabet.
- Adgang til originale bilag.
- Adgang til kontoudtog.
- Adgang til bankafstemning.
- Adgang til budgetter.
- Adgang til årsregnskaber.
- Adgang til historiske regnskaber.
- Adgang til et selvstændigt, lukket revisionsmodul.
- Mulighed for bilagskontrol.
- Mulighed for stikprøvekontrol.
- Mulighed for interne revisionsnoter.
- Mulighed for at stille spørgsmål til kassereren.
- Mulighed for at udarbejde revisionspåtegninger.

Revisorerne må ikke kunne:

- Ændre bogføringen.
- Oprette regnskabsposteringer.
- Ændre originale bilag.
- Ændre budgetter.
- Ændre kontoplanen.
- Administrere brugerrettigheder.

### 3.5 Medlem

Medlemmerne skal have adgang til en særskilt medlemsportal.

Medlemmerne må alene kunne se de regnskabsoplysninger, som kassereren har offentliggjort.

Medlemmerne må ikke kunne redigere, bogføre eller tilgå administrative funktioner.

### 3.6 Adskillelse af roller

Alle adgangsrettigheder skal håndhæves på server- og API-niveau.

Det er ikke tilstrækkeligt blot at skjule knapper eller menupunkter.

Administrator-, kasserer- og revisorroller skal være adskilt.

Administrator må ikke kunne omgå adgangsbegrænsninger ved at:

- Ændre sin egen rolle.
- Oprette en alternativ konto til eget brug.
- Overtage andre brugeres sessioner.
- Nulstille andre brugeres adgangskoder til eget brug.

Tildeling af følsomme roller skal kunne kræve uafhængig godkendelse fra en anden autoriseret person.

Alle ændringer i brugerroller skal registreres i en beskyttet ændringslog.

Adgang skal tilbagekaldes øjeblikkeligt ved deaktivering eller ændring af rettigheder.

## 4. Navigation

Systemet skal have en fast venstremenu, som kan foldes sammen.

Menupunkterne skal automatisk tilpasses brugerens rolle.

### Kassererens navigation

- Overblik
- Posteringer
- Bilag
- Bankafstemning
- Budget
- Kontoplan
- Kontingenter
- Årsregnskab
- Revisionshenvendelser
- Medlemsvisning
- Regnskabsindstillinger

### Formandens navigation

- Overblik
- Posteringer
- Bilag
- Bankafstemning
- Budget
- Kontoplan
- Årsregnskab
- Regnskabsarkiv

### Revisorernes navigation

- Revisionsoverblik
- Bilagskontrol
- Bankkontrol
- Stikprøver
- Interne noter
- Henvendelser
- Checkliste
- Årsregnskab
- Revisionspåtegning
- Revisionsarkiv

### Administratorens navigation

- Brugere
- Roller og rettigheder
- Foreningsoplysninger
- Adgangslog
- Systemstatus
- Tekniske indstillinger

### Medlemmernes navigation

- Økonomisk overblik
- Resultatopgørelse
- Balance
- Budget
- Offentliggjorte regnskaber
- Dokumenter

De enkelte roller må ikke få vist menupunkter til funktioner, de ikke har adgang til.

## 5. Kassererens overblik

Forsiden skal give et hurtigt overblik over foreningens økonomi.

Vis følgende nøgletal:

- Bankbeholdning.
- Kontantbeholdning.
- Samlede indtægter.
- Samlede udgifter.
- Årets resultat.
- Egenkapital.
- Udestående kontingenter.

Vis desuden:

- Indtægter og udgifter måned for måned.
- Udviklingen i bankbeholdningen.
- Fordeling af indtægter.
- Fordeling af udgifter.
- Budget sammenholdt med faktisk forbrug.
- Seneste posteringer.
- Antal posteringer uden bilag.
- Antal uafstemte bankbevægelser.
- Antal bilag, der afventer bogføring.
- Åbne revisionshenvendelser.

Tilføj hurtige genveje til:

- Registrer indtægt.
- Registrer udgift.
- Upload bilag.
- Importer kontoudtog.

Det skal være muligt at vælge regnskabsår direkte fra forsiden.

Alle nøgletal skal beregnes automatisk ud fra faktiske regnskabsdata.

## 6. Bogføring og posteringer

Systemet skal understøtte dobbelt bogføring.

Kassereren skal kunne registrere:

- Indtægter.
- Udgifter.
- Overførsler mellem egne konti.
- Tilbagebetalinger.
- Åbningsbalancer.
- Manuelle regnskabsposteringer.
- Rettelsesposteringer.
- Sammensatte posteringer med flere regnskabskonti.

Hver postering skal indeholde:

- Automatisk bilagsnummer.
- Bogføringsdato.
- Beskrivelse.
- Beløb.
- Regnskabskonto.
- Betalingskonto.
- Eventuel modpart.
- Eventuelle bilag.
- Interne bemærkninger.
- Afstemningsstatus.
- Oprettelsestidspunkt.
- Oplysning om, hvem der har bogført posteringen.

Ved almindelige indtægter og udgifter skal systemet automatisk oprette de nødvendige modposteringer.

Brugeren skal kunne vælge mellem:

- Gem som kladde.
- Bogfør endeligt.

Kladder skal kunne redigeres og slettes.

Bogførte posteringer må ikke overskrives eller slettes. Fejl skal korrigeres gennem dokumenterede rettelsesposteringer.

Systemet skal kontrollere, at debet og kredit altid balancerer.

Beløb skal lagres i hele øre eller med en anden præcis decimalbaseret metode, så afrundingsfejl undgås.

### 6.1 Posteringsoversigt

Vis posteringerne i en kompakt tabel med følgende kolonner:

- Bilagsnummer.
- Dato.
- Beskrivelse.
- Kontonummer.
- Kontonavn.
- Indtægt.
- Udgift.
- Bilagsstatus.
- Afstemningsstatus.

Understøt:

- Fritekstsøgning.
- Sortering.
- Datofiltrering.
- Filtrering efter konto.
- Filtrering efter beløb.
- Filtrering efter bilagsstatus.
- Filtrering efter afstemningsstatus.
- Eksport af filtrerede posteringer.

Klik på en postering skal åbne dens detaljer og dokumentation.

### 6.2 Massehåndtering

Det skal være muligt at vælge flere posteringer samtidigt.

Understøt massehandlinger for:

- Kategorisering af kladder.
- Bogføring af kontrollerede kladder.
- Tilknytning af relevante bilag.
- Godkendelse af foreslåede bankmatch.
- Eksport af udvalgte posteringer.

Massehandlinger må ikke kunne omgå kravene til dokumentation og rettelsesposteringer.

## 7. Digital bilagshåndtering

Systemet skal indeholde et digitalt bilagsarkiv.

Understøt upload af:

- PDF.
- JPG.
- JPEG.
- PNG.
- HEIC, hvis teknisk muligt.

Det skal være muligt at:

- Trække filer direkte ind i systemet.
- Vælge filer fra computer eller mobiltelefon.
- Fotografere kvitteringer direkte fra mobiltelefonen.
- Uploade flere filer samtidigt.
- Tilknytte flere bilag til samme postering.
- Uploade bilag inden bogføring.
- Se PDF-filer og billeder direkte i systemet.
- Downloade originale bilag.
- Søge og filtrere i bilagsarkivet.

Originale bilagsfiler skal bevares.

Systemet skal kontrollere filtype, filstørrelse og uploadrettigheder.

Bilag må ikke være tilgængelige via ubeskyttede offentlige links.

### 7.1 Bilagsbakke

Opret en digital bilagsbakke til dokumenter, der endnu ikke er bogført.

Vis:

- Filnavn.
- Uploadtidspunkt.
- Dokumenttype.
- Eventuel beskrivelse.
- Eventuelt beløb.
- Status.
- Bruger, der har uploadet dokumentet.

Kassereren skal kunne åbne et bilag og oprette en postering direkte fra bilagsbakken.

Bilagsbakken skal have følgende statusser:

- Afventer bogføring.
- Tilknyttet kladde.
- Bogført.

Systemet skal desuden vise posteringer, hvor dokumentation mangler.

Bogførte bilag må ikke fjernes eller erstattes uden dokumenteret historik.

### 7.2 Bilagsvisning

Ved åbning af en postering skal bogføringsoplysninger og originalt bilag kunne vises side om side.

Bilagsvisningen skal understøtte:

- Zoom.
- Rotation.
- Sideskift i PDF-filer.
- Fuldskærmsvisning.
- Download.

Kassereren, formanden og revisorerne skal kunne se originale bilag i overensstemmelse med deres adgangsrettigheder.

Administrator må ikke kunne tilgå bilagene.

## 8. Bankimport og bankafstemning

Systemet skal kunne importere kontoudtog fra foreningens bank.

Understøt CSV og Excel.

Ved import skal systemet:

- Genkende dato, tekst og beløb.
- Understøtte danske datoformater.
- Understøtte danske beløbsformater.
- Lade brugeren vælge kolonner manuelt.
- Understøtte separate indtægts- og udgiftskolonner.
- Understøtte én samlet beløbskolonne.
- Identificere mulige dubletter.
- Huske tidligere anvendte importindstillinger.
- Vise en forhåndsvisning inden import.

Originale kontoudtog skal kunne gemmes som dokumentation.

### 8.1 Automatisk match

Systemet skal foreslå match mellem bankbevægelser og eksisterende posteringer på baggrund af:

- Beløb.
- Dato.
- Beskrivelse.
- Betalingsreference.

Kassereren skal godkende foreslåede match.

Understøt både simple match og tilfælde, hvor flere posteringer tilsammen svarer til én bankbevægelse.

### 8.2 Bogføring fra kontoudtog

Kassereren skal kunne oprette en postering direkte fra en importeret bankbevægelse.

Dato, beløb og banktekst skal automatisk overføres.

Kassereren skal herefter kunne vælge regnskabskonto, tilføje beskrivelse og vedhæfte bilag.

En bankbevægelse må ikke bogføres dobbelt.

### 8.3 Afstemningsoversigt

Vis:

- Bankens primosaldo.
- Bankens ultimosaldo.
- Regnskabets saldo.
- Afstemte bankbevægelser.
- Uafstemte bankbevægelser.
- Posteringer uden tilhørende bankbevægelse.
- Eventuelle differencer.
- Dato for seneste afstemning.

Systemet skal understøtte flere bankkonti.

Der må ikke være krav om direkte bankintegration eller betalte bank-API'er.

## 9. Kontoplan

Systemet skal leveres med en standardkontoplan til mindre foreninger.

### Indtægter

- 1000 Kontingenter
- 1100 Tilskud
- 1200 Sponsorater
- 1300 Donationer
- 1400 Arrangementer
- 1500 Salg
- 1600 Renteindtægter
- 1900 Øvrige indtægter

### Udgifter

- 4000 Administration
- 4100 Lokaleleje
- 4200 Møder og generalforsamling
- 4300 Arrangementer
- 4400 Forsikringer
- 4500 Hjemmeside og IT
- 4600 Transport
- 4700 Bankgebyrer
- 4800 Materialer og udstyr
- 4900 Øvrige udgifter

### Aktiver

- 5000 Bank
- 5100 Kontantbeholdning
- 5200 Tilgodehavender
- 5900 Øvrige aktiver

### Passiver

- 6000 Egenkapital
- 6100 Skyldige omkostninger
- 6200 Gæld
- 6900 Årets resultat

Kontoplanen skal kunne tilpasses den enkelte forening.

Kassereren skal kunne:

- Oprette konti.
- Omdøbe konti.
- Ændre kontonumre under hensyntagen til historiske referencer.
- Oprette kontogrupper.
- Ændre visningsrækkefølgen.
- Deaktivere konti.

Konti med historiske posteringer må ikke slettes.

Kontoplanen må ikke være hardkodet.

Årets resultat skal håndteres automatisk ved rapportering og årsafslutning, så resultatet ikke medregnes dobbelt.

## 10. Budget

Systemet skal understøtte budgetter for hvert regnskabsår.

Budgettet skal kunne fordeles på de enkelte indtægts- og udgiftskonti.

Vis følgende kolonner:

- Kontonummer.
- Kontonavn.
- Sidste års regnskab.
- Årets budget.
- Årets faktiske regnskab.
- Afvigelse i kroner.
- Afvigelse i procent.

Vis tydeligt, om afvigelsen er gunstig eller ugunstig.

Kassereren skal kunne:

- Oprette budgetter.
- Redigere budgetkladder.
- Kopiere tidligere års budgetter.
- Anvende sidste års regnskab som udgangspunkt.
- Registrere et vedtaget budget.
- Oprette dokumenterede budgetrevisioner.
- Eksportere budgettet til PDF og Excel.

Det oprindeligt vedtagne budget skal bevares, selv om budgettet senere revideres.

Budgetopfølgningen skal automatisk opdateres ved bogføring.

Budgettet skal kunne vises både som tabel og grafisk overblik.

## 11. Kontingentstyring

Kontingentmodulet skal være valgfrit.

Det skal kunne deaktiveres, hvis foreningen allerede anvender et medlemssystem.

Registrer:

- Medlemsnummer.
- Navn.
- E-mail.
- Medlemskategori.
- Kontingentbeløb.
- Betalingsfrist.
- Betalingsdato.
- Betalingsstatus.

Understøt import fra Excel og CSV.

Vis:

- Samlet forventet kontingentindtægt.
- Samlet modtaget kontingent.
- Udestående kontingenter.
- Medlemmer, der har betalt.
- Medlemmer, der mangler at betale.

Kontingentbetalinger skal kunne matches med importerede bankbevægelser.

Betalinger må ikke bogføres dobbelt.

Almindelige medlemmer må ikke kunne se andre medlemmers betalingsstatus eller personoplysninger.

## 12. Regnskabsrapporter

Systemet skal automatisk kunne generere:

- Resultatopgørelse.
- Balance.
- Saldobalance.
- Kontospecifikationer.
- Posteringsjournal.
- Budgetopfølgning.
- Bilagsoversigt.
- Bankafstemningsrapport.

Rapporter skal kunne afgrænses efter regnskabsår og relevante datointervaller.

Rapporter skal kunne vises direkte i webappen og eksporteres som PDF og Excel.

Alle rapporter skal anvende samme underliggende bogføringsdata.

Rapporter skal kunne sammenlignes med tidligere regnskabsår.

## 13. Årsregnskab

Systemet skal automatisk kunne generere et professionelt opsat årsregnskab til generalforsamlingen.

Årsregnskabet skal indeholde:

- Foreningens navn.
- Foreningens logo.
- Eventuelt CVR-nummer.
- Regnskabsperiode.
- Resultatopgørelse.
- Balance.
- Årets resultat.
- Sammenligning med sidste års regnskab.
- Sammenligning med årets budget.
- Regnskabsnoter.
- Eventuel ledelsesberetning.
- Endelig revisionspåtegning.
- Relevante underskriftsfelter.

Kassereren skal kunne redigere regnskabsnoter og eventuel ledelsesberetning.

Regnskabets tal skal genereres automatisk og må ikke kunne ændres manuelt uden bogføring.

### 13.1 Regnskabsstatus

Understøt følgende statusser:

- Under udarbejdelse.
- Klar til revision.
- Under revision.
- Returneret til kassereren.
- Revision afsluttet.
- Klar til generalforsamling.
- Godkendt på generalforsamlingen.
- Afsluttet.

Status skal tydeligt fremgå af regnskabet.

Registrering af generalforsamlingens godkendelse skal indeholde dato og eventuelt reference til referatet.

Revisorernes godkendelse og generalforsamlingens godkendelse skal registreres som forskellige handlinger.

### 13.2 Eksport

Årsregnskabet skal kunne eksporteres som:

- PDF.
- Excel.
- Udskriftsvenlig version.

PDF-versionen skal have et selvstændigt, professionelt dokumentlayout og må ikke blot være et skærmbillede af webappen.

## 14. Regnskabsår

Systemet skal understøtte flere regnskabsår.

Kassereren skal kunne:

- Oprette et nyt regnskabsår.
- Vælge start- og slutdato.
- Skifte mellem regnskabsår.
- Sammenligne regnskabsår.
- Afslutte regnskabsår.
- Låse afsluttede regnskabsår.
- Overføre relevante ultimobalancer som primobalancer.

Indtægts- og udgiftskonti skal nulstilles ved overgangen til et nyt regnskabsår efter korrekt årsafslutning.

Historiske regnskaber skal bevares.

Eventuel genåbning af et afsluttet regnskabsår skal kræve særskilt autorisation og registreres i ændringsloggen.

Ændringer efter revision eller generalforsamlingsgodkendelse skal medføre en ny dokumenteret regnskabsversion.

Tidligere godkendelser må ikke automatisk overføres til ændrede regnskabsversioner.

## 15. Internt revisionsmodul

Systemet skal indeholde et selvstændigt, adgangsbeskyttet revisionsmodul.

Modulet er beregnet til foreningens internt udpegede revisorer og ikke nødvendigvis professionelle eller statsautoriserede revisorer.

Kun autoriserede revisorer må have adgang.

Hver revisor skal have sin egen personlige brugerkonto.

Kassereren, formanden, administratoren og medlemmerne må ikke kunne tilgå revisionsmodulet.

### 15.1 Revisionsoverblik

Vis:

- Samlet antal posteringer.
- Antal kontrollerede posteringer.
- Antal posteringer, der afventer kontrol.
- Antal posteringer med bemærkninger.
- Manglende bilag.
- Uafstemte bankbevægelser.
- Ubesvarede spørgsmål.
- Revisionens samlede fremdrift.
- Status for de enkelte revisorers gennemgang.

Vis revisionens fremdrift grafisk.

Ved stikprøvekontrol skal fremdriften skelne mellem det samlede antal posteringer og de udvalgte posteringer.

### 15.2 Bilagskontrol

Revisorernes bilagskontrol skal være en central funktion.

Arbejdsfladen skal opdeles i to områder.

Venstre side:

- Posteringsoversigt.
- Bilagsnummer.
- Dato.
- Beskrivelse.
- Beløb.
- Kontrolstatus.

Højre side:

- Originalt bilag.
- Bogføringsoplysninger.
- Regnskabskonto.
- Betalingskonto.
- Tilhørende bankbevægelse.
- Eventuelle rettelsesposteringer.
- Relevant dokumentation fra kassereren.
- Revisors kontrolregistrering.

Revisoren skal kunne sammenholde bogføringen, bankbevægelsen og det originale bilag uden at åbne flere vinduer.

Understøt følgende kontrolstatusser:

- Ikke kontrolleret.
- Under kontrol.
- Kontrolleret uden bemærkninger.
- Afventer afklaring.
- Mangler dokumentation.
- Kontrolleret med bemærkninger.
- Udtaget til stikprøvekontrol.

Systemet skal registrere:

- Hvilken revisor der har foretaget kontrollen.
- Tidspunkt for kontrollen.
- Den kontrollerede regnskabsversion.
- Eventuelle bemærkninger.

Revisoren skal kunne vælge:

- Godkend bilag og gå videre.
- Anmod om afklaring.
- Markér manglende dokumentation.
- Tilføj intern note.
- Gå til næste bilag.
- Gå til forrige bilag.

Understøt tastaturgenveje, så en revisor hurtigt kan gennemgå mange bilag.

### 15.3 Stikprøvekontrol

Revisionen skal kunne gennemføres som fuld gennemgang eller stikprøvekontrol.

Understøt udvælgelse efter:

- Tilfældig stikprøve.
- Beløb over en selvvalgt grænse.
- Bestemte regnskabskonti.
- Bestemte perioder.
- Kontante betalinger.
- Manglende bilag.
- Rettelsesposteringer.
- Mulige dubletter.
- Manuel udvælgelse.

Revisoren skal kunne vælge antal eller procentdel af posteringerne.

Systemet skal dokumentere udvælgelsesmetoden og de udvalgte posteringer.

Posteringer uden for stikprøven må ikke fremstå som kontrollerede.

Kassereren og formanden må ikke kunne se revisorernes stikprøver.

### 15.4 Interne revisionsnoter

Revisorerne skal kunne oprette interne noter på:

- Enkeltposteringer.
- Bilag.
- Regnskabskonti.
- Bankafstemninger.
- Det samlede regnskab.

Interne noter må kun være synlige for autoriserede revisorer.

Kassereren, formanden, administratoren og medlemmerne må ikke kunne se dem.

Revisorerne skal aktivt vælge, hvis en bemærkning skal sendes til kassereren.

Interne noter og henvendelser til kassereren skal lagres som særskilte objekter med forskellige adgangsrettigheder.

### 15.5 Bankkontrol

Revisorerne skal have adgang til originale kontoudtog og kassererens bankafstemning.

De skal kunne kontrollere:

- Primo- og ultimosaldo.
- Sammenhæng mellem bankbevægelser og bogføring.
- Uafstemte bevægelser.
- Overførsler mellem egne konti.
- Eventuelle differencer.
- Dokumentation for bankens faktiske saldo.

Revisorens kontrol skal være adskilt fra kassererens bankafstemning.

Revisoren skal selvstændigt kunne markere bankafstemningen som kontrolleret.

Kassereren må ikke kunne ændre revisors kontrolregistrering.

### 15.6 Revisionscheckliste

Systemet skal indeholde en redigerbar checkliste til den årlige revision.

Standardpunkter:

- Kontrol af primobalance.
- Kontrol af bankbeholdning.
- Kontrol af kontantbeholdning.
- Kontrol af indtægter.
- Kontrol af udgifter.
- Kontrol af bilagsdokumentation.
- Kontrol af kontingentindtægter.
- Kontrol af tilgodehavender.
- Kontrol af gæld.
- Kontrol af tilskud.
- Kontrol af periodiseringer.
- Kontrol af resultatopgørelse.
- Kontrol af balance.
- Sammenhæng med sidste års regnskab.
- Kontrol af relevante bestyrelsesbeslutninger.
- Kontrol af relevante generalforsamlingsbeslutninger.

Hvert punkt skal kunne markeres som:

- Ikke påbegyndt.
- Kontrolleret.
- Afventer afklaring.
- Ikke relevant.

Revisorerne skal kunne tilføje egne kontrolpunkter.

### 15.7 Flere revisorer

Systemet skal understøtte flere samtidige revisorer.

Revisorerne skal kunne:

- Fordele revisionsopgaver.
- Se hinandens interne noter.
- Se, hvem der har kontrolleret hvilke posteringer.
- Registrere selvstændige vurderinger.
- Godkende det samlede regnskab individuelt.

Antallet af revisorer og kravene til deres godkendelse skal kunne konfigureres efter foreningens vedtægter.

### 15.8 Aflevering til revision

Kassereren skal kunne aflevere et regnskabsår til revision med ét klik.

Systemet skal oprette en versionsbestemt kopi af det afleverede regnskabsmateriale.

Regnskabsåret skal låses for almindelig bogføring under revisionen.

Revisorerne skal kunne anmode om rettelser.

Eventuelle rettelser skal ske dokumenteret og medføre en ny regnskabsversion.

Hvis en kontrolleret postering eller dens dokumentation ændres, skal den automatisk markeres til fornyet kontrol.

Revisorerne skal kunne se forskelle mellem afleverede regnskabsversioner.

### 15.9 Afslutning af revision

Hver revisor skal kunne registrere sin vurdering:

- Godkendt uden bemærkninger.
- Godkendt med bemærkninger.
- Returneret til kassereren.
- Ikke godkendt.

Systemet skal advare om uafsluttede revisionshenvendelser og manglende kontrolpunkter.

Revisorerne skal kunne udarbejde en intern revisionspåtegning med:

- Foreningens navn.
- Regnskabsperiode.
- Revideret regnskabsversion.
- Revisionens omfang.
- Anvendt kontrolmetode.
- Eventuelle bemærkninger.
- Revisorernes konklusion.
- Revisorernes navne.
- Dato.
- Underskriftsfelter.

Revisionspåtegningen skal kunne eksporteres som PDF.

Den endelige revisionspåtegning skal kunne frigives til kassereren og formanden.

En registreret godkendelse i systemet må ikke automatisk betegnes som en juridisk bindende digital underskrift.

### 15.10 Revisionsarkiv

Tidligere års revisionsmateriale skal bevares.

Kun autoriserede revisorer må have adgang til interne revisionsarkiver.

Kassereren må ikke kunne ændre eller slette revisionsregistreringer.

Interne revisionsoplysninger må ikke indgå i almindelige regnskabseksporter.

## 16. Revisionshenvendelser

Kassereren skal have et særskilt menupunkt med navnet "Revisionshenvendelser".

Dette menupunkt er ikke en del af revisionsmodulet.

Revisorerne skal kunne sende konkrete spørgsmål og anmodninger om dokumentation til kassereren.

En henvendelse skal kunne indeholde:

- Emne.
- Spørgsmål.
- Relevant bilagsnummer.
- Eventuel regnskabskonto.
- Oprettelsesdato.
- Afsender.
- Eventuel svarfrist.
- Status.

Kassereren skal kunne:

- Se modtagne henvendelser.
- Besvare spørgsmål.
- Uploade supplerende dokumentation.
- Foretage dokumenterede rettelser.
- Sende en postering tilbage til fornyet kontrol.

Understøt følgende statusser:

- Afventer svar.
- Besvaret.
- Afventer fornyet kontrol.
- Afsluttet.

Kun revisoren, der har oprettet henvendelsen, eller en særskilt autoriseret revisor må afslutte den.

Kommunikationen skal gemmes kronologisk.

Kassereren må alene kunne se de henvendelser, som revisorerne aktivt har sendt.

Interne revisionsnoter må aldrig blive synlige ved en fejl.

## 17. Formandens økonomiske overblik

Formanden skal have en selvstændig arbejdsflade med løbende læseadgang.

Vis:

- Bankbeholdning.
- Indtægter.
- Udgifter.
- Årets resultat.
- Egenkapital.
- Budgetopfølgning.
- Seneste posteringer.
- Antal posteringer uden bilag.
- Antal uafstemte bankbevægelser.
- Dato for seneste bankafstemning.

Formanden skal kunne åbne posteringer og originale bilag.

Formanden skal kunne se historiske regnskaber og eksportere relevante regnskabsrapporter.

Formanden må ikke have adgang til interne revisionsoplysninger.

Alle redigerings- og bogføringsfunktioner skal være utilgængelige.

Det skal tydeligt fremgå, at formanden har læseadgang.

Formandens økonomiske overblik skal automatisk opdateres, når kassereren bogfører nye posteringer.

## 18. Medlemsvisning og preview

Systemet skal indeholde en særskilt medlemsportal.

Medlemmerne skal kunne logge ind og se offentliggjorte regnskabsoplysninger.

Medlemsvisningen skal være mere præsentabel og mindre detaljeret end kassererens arbejdsflade.

### 18.1 Tilgængelige oplysninger

Kassereren skal kunne vælge, om medlemmerne må se:

- Bankbeholdning.
- Samlede indtægter.
- Samlede udgifter.
- Årets resultat.
- Resultatopgørelse.
- Balance.
- Budget.
- Budgetopfølgning.
- Fordeling af indtægter.
- Fordeling af udgifter.
- Udviklingen i økonomien over tid.
- Offentliggjorte årsregnskaber.
- Regnskabsnoter.
- Endelige revisionspåtegninger.
- Udvalgte posteringer.
- Udvalgte bilag.

Medlemmerne skal kunne skifte mellem offentliggjorte regnskabsår.

Offentliggjorte regnskaber skal kunne downloades som PDF.

### 18.2 Offentliggørelse

Understøt:

- Manuel offentliggørelse af et øjebliksbillede.
- Automatisk offentliggørelse af udvalgte løbende oplysninger.
- Offentliggørelse af afsluttede årsregnskaber.
- Midlertidig lukning af medlemsvisningen.
- Tilbagetrækning af offentliggjorte oplysninger.

Manuel offentliggørelse skal være standardindstillingen.

Det skal tydeligt fremgå, hvornår oplysningerne senest er opdateret.

Vis, om regnskabet er foreløbigt, afsluttet eller godkendt på generalforsamlingen.

### 18.3 Preview

Kassereren skal have en funktion med navnet "Vis som medlem".

Funktionen skal åbne en forhåndsvisning af præcis det indhold, medlemmerne får adgang til.

Kassereren skal kunne kontrollere kommende offentliggørelser, inden de gøres tilgængelige.

Preview skal anvende samme visningslogik og adgangsfiltrering som den egentlige medlemsportal.

### 18.4 Fortrolighed

Medlemmerne må som standard ikke have adgang til:

- Originale bilag.
- Andre medlemmers personoplysninger.
- Individuelle kontingentbetalinger.
- Restancer.
- Interne bemærkninger.
- Bankkontonumre.
- Ikke-offentliggjorte oplysninger.
- Ændringshistorik.
- Internt revisionsmateriale.

Ved offentliggørelse af udvalgte bilag skal kassereren kunne anvende en særskilt redigeret eller anonymiseret kopi.

Originale dokumenter skal fortsat være beskyttet.

## 19. Brugeradministration

Administratorens arbejdsflade skal være enkel og helt adskilt fra regnskabsmodulerne.

Vis:

- Antal brugere.
- Antal aktive brugere.
- Antal deaktiverede brugere.
- Fordeling på roller.
- Seneste login.
- Afventende invitationer.

Brugeroversigten skal indeholde:

- Navn.
- E-mail.
- Rolle.
- Status.
- Seneste login.
- Oprettelsesdato.

Administrator skal kunne søge, filtrere og sortere brugere.

Brugere skal kunne inviteres via en sikker invitationsproces.

Administrator må ikke kunne se eller vælge andre brugeres adgangskoder.

Ved udskiftning af kasserer, formand eller revisor skal tidligere brugerregistreringer bevares som historiske referencer.

Følsomme rolletildelinger skal kunne kræve uafhængig godkendelse og verificeret brugeridentitet.

## 20. Notifikationer

Systemet skal have interne notifikationer.

### Kassereren

Kassereren skal kunne få besked om:

- Nye revisionshenvendelser.
- Manglende bilag.
- Uafstemte bankbevægelser.
- Eventuelle kontingentrestancer.
- Regnskaber, der er returneret fra revision.
- Afsluttet revision.

### Revisorerne

Revisorerne skal kunne få besked om:

- Regnskaber afleveret til revision.
- Svar fra kassereren.
- Ny dokumentation.
- Ændringer, der kræver fornyet kontrol.

### Formanden

Formanden skal kunne få besked om:

- Nye årsregnskaber.
- Afsluttet revision.
- Væsentlige budgetafvigelser, hvis funktionen er aktiveret.

### Administratoren

Administrator skal kunne få besked om:

- Afventende brugerinvitationer.
- Sikkerhedshændelser.
- Fejl i backup.
- Tekniske driftsproblemer.

Notifikationer må ikke afsløre oplysninger, som modtageren ikke har adgang til.

E-mailnotifikationer skal være valgfrie og må ikke kræve et betalt abonnement.

## 21. Ændringshistorik

Systemet skal indeholde en beskyttet ændringslog.

Registrer relevante handlinger med:

- Dato og tidspunkt.
- Brugeridentitet.
- Handlingstype.
- Berørt objekt.
- Oprindelige og nye værdier, hvor relevant.
- Eventuel begrundelse.

Registrer blandt andet:

- Bogføring.
- Rettelsesposteringer.
- Bilagsændringer.
- Bankimport.
- Bankafstemning.
- Budgetændringer.
- Ændringer i kontoplanen.
- Årsafslutning.
- Genåbning af regnskabsår.
- Offentliggørelse.
- Rolleændringer.
- Revisionshandlinger.

Ændringsloggen skal opdeles efter adgangsområde.

Administrator må alene kunne se administrative og tekniske hændelser.

Kassereren må ikke kunne se interne revisionshændelser.

Revisorerne skal kunne se relevante regnskabsændringer og revisionshistorik.

Almindelige brugere må ikke kunne ændre eller slette logregistreringer.

## 22. Backup og eksport

Foreningen skal kunne bevare og flytte sine regnskabsdata uden afhængighed af den valgte hostingplatform.

Understøt:

- CSV.
- Excel.
- PDF.
- ZIP-eksport med regnskabsdata og bilag.
- Dokumenteret databasebackup.

### 22.1 Revisorpakke

Kassereren skal kunne eksportere en komplet regnskabspakke med:

- Årsregnskab.
- Resultatopgørelse.
- Balance.
- Kontospecifikationer.
- Posteringsjournal.
- Kontoplan.
- Bankafstemning.
- Kontoudtog.
- Originale bilag.

Bilag skal navngives eller organiseres efter bilagsnummer.

Pakken må ikke indeholde revisorernes interne arbejdsdokumenter.

### 22.2 Automatisk backup

Systemet skal understøtte automatiseret backup af database og bilagsarkiv.

Backup skal være krypteret og adgangsbeskyttet.

Administrator må kunne se backupstatus, men ikke læse de beskyttede data.

Revisionsmateriale skal være beskyttet særskilt.

Gendannelse skal kræve en autoriseret proces, som ikke giver administratoren mulighed for at omgå adgangsbegrænsningerne.

Backup og gendannelse skal testes.

Foreningen skal kunne overdrage systemet til en ny kasserer eller administrator uden tab af historiske data.

## 23. Indstillinger

Indstillinger skal opdeles efter brugerrolle.

### Administrator

- Foreningens navn.
- Logo.
- CVR-nummer.
- Adresse.
- Tekniske indstillinger.
- Brugere.
- Roller.
- Loginindstillinger.
- Driftsstatus.

### Kasserer

- Regnskabsperiode.
- Kontoplan.
- Bankkonti.
- Bilagsnummerering.
- Regnskabsnoter.
- Budgetindstillinger.
- Kontingentindstillinger.
- Medlemsvisning.
- Aktive regnskabsmoduler.

### Revisor

- Revisionschecklister.
- Stikprøveindstillinger.
- Revisionsarbejdsgang.
- Opgavefordeling.
- Revisionspåtegningens skabelon.

Ingen foreningsspecifikke oplysninger må være hardkodet.

## 24. Sikkerhed

Systemet skal anvende sikker serverbaseret adgangsstyring.

Adgangsbegrænsninger må ikke alene håndhæves ved at skjule menupunkter.

Kontroller brugerrettigheder ved alle relevante:

- Sideforespørgsler.
- API-kald.
- Databaseoperationer.
- Filforespørgsler.
- Eksportfunktioner.
- Backupfunktioner.

Understøt:

- Sikker autentifikation.
- Krypteret forbindelse via HTTPS.
- Sikre sessionscookies.
- Beskyttelse mod almindelige webangreb.
- Sikker adgangskodehåndtering.
- Multifaktorgodkendelse.
- Øjeblikkelig tilbagekaldelse af adgang.
- Begrænsning af gentagne loginforsøg.
- Validering af brugerinput.
- Beskyttet filopbevaring.

Adgangskoder må aldrig gemmes i klartekst.

Administrator må ikke kunne omgå adgangsbegrænsninger gennem brugeradministration.

Hostingadministrator og webappens administrator skal behandles som forskellige funktioner.

Beskriv eksplicit, hvilke tekniske privilegier hostingejeren har, og hvordan risikoen for uautoriseret adgang begrænses.

## 25. GDPR og opbevaring

Systemet skal tage højde for GDPR og relevante danske bogføringsregler.

Indsaml kun nødvendige personoplysninger.

Understøt:

- Adgangsbegrænsning.
- Sikker opbevaring.
- Dataminimering.
- Dokumenterede opbevaringsperioder.
- Sletning af oplysninger, når det er lovligt og relevant.
- Eksport af relevante personoplysninger.

Regnskabsmateriale må ikke automatisk slettes, hvis det fortsat er omfattet af en lovpligtig opbevaringsperiode.

Undersøg konkret, hvilke krav der gælder for den pågældende forening.

## 26. Design og brugeroplevelse

Systemet skal fremstå som et moderne, professionelt og gennemarbejdet produkt.

Hent inspiration fra:

- Apple.
- Linear.
- Moderne nordiske økonomisystemer.
- Professionelle administrative webapps.

Designet skal være roligt, funktionelt og skandinavisk.

### Visuel identitet

Anvend:

- Lys, neutral baggrund.
- Mørkegrønne eller afdæmpede petrolfarvede accenter.
- Eventuelt en mørk venstremenu.
- Tydelig typografi.
- Kompakte tabeller.
- Diskrete skillelinjer.
- Ensartede ikoner.
- God visuel hierarkisering.
- Overskuelig navigation.
- Læsevenlige beløb.
- Begrænset brug af farver.

Undgå:

- Generisk AI-præget dashboarddesign.
- Overdrevne farvegradienter.
- Dekorative illustrationer.
- Overdimensionerede overskrifter.
- Overdreven brug af afrundede kort.
- Store tomme flader.
- Unødvendige animationer.
- Dekorative elementer uden funktion.

Systemet skal primært optimeres til computer, men fungere på tablet og mobil.

Bilagsupload fra mobiltelefon skal være særlig enkel.

Medlemsvisningen skal være mere præsentationsorienteret end de administrative arbejdsflader.

Revisorernes arbejdsflade skal være optimeret til hurtig gennemgang af mange bilag.

Alle brugerroller skal anvende samme visuelle designidentitet.

## 27. Teknisk arkitektur

Udvikl systemet som en responsiv webapp med serverbaseret adgangskontrol og permanent datalagring.

Undersøg følgende tekniske løsninger.

### Mulighed A – Cloudflare

- Cloudflare Workers til backend og hosting.
- Cloudflare D1 til strukturerede regnskabsdata.
- Cloudflare R2 til originale bilag.
- Sikker autentifikationsløsning.
- GitHub til versionsstyring af kildekoden.

### Mulighed B – Traditionelt webhotel

- PHP.
- MySQL eller MariaDB.
- Eksisterende webhotel.
- Privat filopbevaring uden for det offentlige webområde.
- GitHub til versionsstyring af kildekoden.

Prioriter en løsning, der kan drives gratis eller på foreningens eksisterende webhotel uden yderligere abonnement.

Undersøg:

- Aktuelle gratisgrænser.
- Eventuelle betalingskrav.
- Lagerkapacitet.
- Backupmuligheder.
- Sikkerhed.
- Databehandlerforhold.
- Mulighed for eget domæne eller subdomæne.
- Mulighed for overdragelse til en anden administrator.

Regnskabsdata må ikke udelukkende gemmes i browserens localStorage.

Systemet må ikke være afhængigt af en bestemt udviklers private konto.

Kildekoden skal kunne versionsstyres i et privat GitHub-repository.

Hemmeligheder, adgangsnøgler, bilag og regnskabsdata må ikke gemmes i repositoryet.

## 28. Databasemodel

Udarbejd en normaliseret databasemodel.

Databasen skal som minimum understøtte:

- Forening.
- Brugere.
- Roller.
- Rettigheder.
- Regnskabsår.
- Regnskabskonti.
- Kontogrupper.
- Bankkonti.
- Posteringer.
- Posteringslinjer.
- Bilag.
- Bilagsrelationer.
- Bankimporter.
- Bankbevægelser.
- Bankafstemninger.
- Budgetter.
- Budgetlinjer.
- Budgetversioner.
- Medlemmer.
- Kontingentopkrævninger.
- Kontingentbetalinger.
- Regnskabsversioner.
- Revisionsforløb.
- Revisionskontroller.
- Revisionsstikprøver.
- Interne revisionsnoter.
- Revisionshenvendelser.
- Revisionsbesvarelser.
- Revisionschecklister.
- Revisionsgodkendelser.
- Revisionspåtegninger.
- Offentliggjorte regnskaber.
- Offentliggørelsesindstillinger.
- Notifikationer.
- Ændringslog.

Anvend entydige identifikatorer, referentiel integritet og relevante databaseindekser.

Bogføring og andre kritiske handlinger skal gennemføres atomisk, så fejl ikke efterlader ufuldstændige registreringer.

Internt revisionsmateriale skal have særskilte adgangsgrænser.

## 29. Førstegangsopsætning

Systemet skal have en enkel opsætningsguide.

### Administratorens opsætning

1. Opret foreningen.
2. Registrer foreningens grundoplysninger.
3. Upload foreningens logo.
4. Inviter kassereren.
5. Inviter formanden.
6. Inviter revisorerne.
7. Inviter eventuelle medlemmer.

### Kassererens opsætning

1. Opret regnskabsåret.
2. Opret bankkonti.
3. Registrer åbningsbalancer.
4. Vælg og tilpas kontoplanen.
5. Importer eventuelle eksisterende regnskabsdata.
6. Opret budget.
7. Aktiver relevante moduler.

### Revisorernes opsætning

1. Tilpas revisionschecklisten.
2. Vælg relevante revisionsindstillinger.
3. Fordel eventuelle revisionsopgaver.

Systemet skal herefter være klar til brug.

## 30. Test og acceptkriterier

Test alle centrale funktioner med realistiske, fiktive regnskabsdata.

Test blandt andet:

- Registrering af indtægt.
- Registrering af udgift.
- Dobbelt bogføring.
- Overførsel mellem egne konti.
- Rettelsesposteringer.
- Massehåndtering.
- Bilagsupload.
- Bilagsvisning.
- Bankimport.
- Dubletkontrol.
- Bankafstemning.
- Budgetopfølgning.
- Kontingentbetalinger.
- Resultatopgørelse.
- Balance.
- Årsafslutning.
- Overførsel af primobalancer.
- Aflevering til revision.
- Bilagskontrol.
- Stikprøvekontrol.
- Revisionshenvendelser.
- Fornyet kontrol efter rettelser.
- Individuel revisionsgodkendelse.
- Medlemsvisning.
- Preview.
- Offentliggørelse.
- Brugeradministration.
- Backup.
- Gendannelse.

Gennemfør særskilte sikkerhedstests, der dokumenterer:

- At administratoren ikke kan tilgå regnskabsmodulerne.
- At administratoren ikke kan tilgå revisionsmodulet.
- At administratoren ikke kan tildele sig selv følsomme rettigheder.
- At kassereren ikke kan tilgå revisionsmodulet.
- At formanden ikke kan ændre regnskabet.
- At formanden ikke kan tilgå revisionsmodulet.
- At revisorerne ikke kan ændre bogføringen.
- At medlemmerne ikke kan se ikke-offentliggjorte oplysninger.
- At direkte URL-adresser og API-kald ikke kan omgå adgangskontrollen.
- At bilag ikke kan hentes uden relevante rettigheder.
- At deaktiverede brugere straks mister adgangen.
- At almindelige regnskabseksporter ikke indeholder interne revisionsoplysninger.

Ingen funktion må betegnes som færdig, før den er implementeret og testet.

## 31. Udviklingsrækkefølge

Udviklingen skal gennemføres i overskuelige etaper.

### Etape 1 – Design og arkitektur

- Visuelle mockups.
- Navigation.
- Brugerroller.
- Rettighedsmatrix.
- Databasemodel.
- Teknisk arkitektur.
- Hostingvalg.
- Sikkerhedsmodel.

### Etape 2 – Grundlæggende regnskab

- Regnskabsår.
- Kontoplan.
- Bogføring.
- Posteringsoversigt.
- Bilag.
- Bankimport.
- Bankafstemning.

### Etape 3 – Økonomistyring

- Overblik.
- Budget.
- Kontingenter.
- Regnskabsrapporter.
- Årsregnskab.

### Etape 4 – Intern revision

- Lukket revisionsmodul.
- Bilagskontrol.
- Bankkontrol.
- Stikprøver.
- Revisionschecklister.
- Interne noter.
- Revisionshenvendelser.
- Revisionspåtegning.

### Etape 5 – Øvrige arbejdsflader

- Formandens læseadgang.
- Medlemsportal.
- Preview.
- Offentliggørelse.
- Brugeradministration.

### Etape 6 – Drift og kvalitetssikring

- Backup.
- Eksport.
- Sikkerhedstest.
- Brugertest.
- Installationsvejledning.
- Brugervejledning.

Grundlæggende autentifikation og adgangsstyring skal implementeres fra begyndelsen og må ikke udskydes til de afsluttende etaper.

## 32. Visuelle mockups

Inden programmeringen påbegyndes, skal du præsentere realistiske, detaljerede mockups af følgende arbejdsflader:

1. Login.
2. Kassererens økonomiske overblik.
3. Posteringsoversigten.
4. Registrering af en indtægt.
5. Registrering af en udgift.
6. Bilagsupload.
7. Bilagsbakken.
8. Bilagsarkivet.
9. Bankimport.
10. Bankafstemning.
11. Kontoplan.
12. Budgetmodulet.
13. Kontingentmodulet.
14. Årsregnskabet.
15. Revisionsoverblikket.
16. Revisorernes bilagskontrol.
17. Stikprøvekontrol.
18. Revisionschecklisten.
19. Interne revisionsnoter.
20. Revisionshenvendelser.
21. Revisionspåtegningen.
22. Formandens arbejdsflade.
23. Medlemsvisningen.
24. Kassererens preview af medlemsvisningen.
25. Administratorens brugeradministration.
26. Administratorens rettighedsstyring.

Mockups skal vise realistiske, fiktive regnskabsdata.

De forskellige brugerroller skal præsenteres særskilt.

Administratorens mockup må ikke indeholde regnskabsdata.

Kassererens mockup må ikke indeholde adgang til revisionsmodulet.

Formandens mockup må ikke indeholde redigeringsfunktioner.

Revisorernes mockup må ikke indeholde bogføringsfunktioner.

Medlemsvisningen må ikke indeholde administrative funktioner.

Mockups skal være visuelt sammenhængende og anvende samme designidentitet.

## 33. Første leverance

Start ikke med at programmere hele systemet.

Præsenter først:

1. En kort beskrivelse af systemets funktion og arkitektur.
2. En komplet rettighedsmatrix.
3. Visuelle mockups af de vigtigste arbejdsflader.
4. Forslag til databasemodel.
5. Forslag til teknisk arkitektur.
6. Anbefaling af hostingløsning.
7. Forventede driftsudgifter.
8. Eventuelle tekniske begrænsninger.
9. Sikkerhedsmodel.
10. Forslag til udviklingsrækkefølge.

Afvent godkendelse af design og arkitektur, inden den fulde implementering påbegyndes.

## 34. Endelig leverance

Den endelige leverance skal indeholde:

- Fuldt fungerende webapp.
- Komplet kildekode.
- Databaseskema.
- Databasemigreringer.
- Sikker adgangsstyring.
- Bilagsopbevaring.
- Regnskabsfunktioner.
- Revisionsmodul.
- Medlemsportal.
- Brugeradministration.
- Dokumenteret installation.
- Dokumenteret backup og gendannelse.
- Testresultater.
- Brugervejledning til kassereren.
- Brugervejledning til formanden.
- Brugervejledning til revisorerne.
- Brugervejledning til administratoren.

Byg ikke blot en visuel prototype med knapper, der ikke virker.

Alle implementerede knapper, formularer, rapporter og arbejdsgange skal fungere med den underliggende database.

Prioriter enkelhed, regnskabsintegritet, sikkerhed og brugervenlighed frem for unødvendige funktioner.

Systemet skal opleves som et enkelt regnskabsprogram for en lille forening, selv om den underliggende arkitektur understøtter avanceret adgangsstyring, dokumentation og intern revision.