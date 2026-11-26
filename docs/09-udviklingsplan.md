# 09 – Udviklingsplan

Hver etape afleveres med kode, migreringer, kørte tests og en kort demo. En funktion er først **færdig**, når den er implementeret og testet med fiktive data (§ 30). Rettighedstests skrives **før** funktionen, ud fra [rettighedsmatrixen](02-rettighedsmatrix.md).

## Etape 1 – Design og arkitektur *(denne leverance)*
Mockups, rettighedsmatrix, databaseskema, arkitektur, hostingvalg, sikkerhedsmodel og PDF-løsning.
**Accept:** Du godkender design og arkitektur og besvarer [00-afklaringer.md](00-afklaringer.md).

## Etape 2 – Fundament og grundlæggende regnskab
| Delleverance | Acceptkriterier | Sikkerhedstests (§ 30) |
|---|---|---|
| 2.1 Projektskelet: PHP-app, MySQL-migreringer, privat filmappe, CI (PHPUnit mod MySQL), udrulning via SFTP/SSH | Kører lokalt og på et testsubdomæne. Installationstest viser, at webhotellet opfylder kravene. Triggertests kører grønt **i MySQL/MariaDB** | – |
| 2.2 **Autentifikation og adgangskontrol** (Argon2id, obligatorisk TOTP for tillidsfolk, sessioner, rate limiting, `can()`, 404/403, log) | Alle fem roller kan logge ind. Et endpoint uden registreret rettighed får CI til at fejle | Direkte URL/API omgår ikke kontrollen. Deaktiverede brugere mister straks adgangen. Admin kan ikke tilgå regnskab eller give sig selv følsomme rettigheder |
| 2.3 Brugeradministration (minimal) + four-eyes-godkendelse | Admin inviterer, formand godkender. Selvgodkendelse afvises | Som 2.2 |
| 2.4 Regnskabsår og kontoplan | Opret år, standardkontoplan, omnummerering med historik. Konto med posteringer kan ikke slettes | Formand og revisor kan ikke ændre kontoplanen |
| 2.5 Bogføring (indtægt, udgift, overførsel, sammensat, kladde/bogfør, rettelse) | Debet = kredit, øre-præcision, fortløbende bilagsnummer, bogført kan ikke ændres. Massebogføring af kontrollerede kladder | Formand og revisor kan ikke bogføre |
| 2.6 Bilag (upload, mobilfoto, bilagsbakke, visning, historik) | PDF/JPG/PNG/HEIC. Filtypekontrol på indholdet. Ingen offentlige links | Bilag kan ikke hentes uden rettighed |
| 2.7 Bankimport og bankafstemning | CSV/Excel, danske formater, kolonnevalg der huskes, dubletkontrol, match (1:1 og n:1), opret postering fra bevægelse, ingen dobbelt bogføring | – |

## Etape 3 – Økonomistyring
| Delleverance | Acceptkriterier |
|---|---|
| 3.1 Kassererens overblik | Alle nøgletal beregnes fra bogføringslinjer og stemmer med balancen |
| 3.2 Budget | Kopiér sidste år, vedtaget version bevares, budgetrevisioner med begrundelse, afvigelse i kr. og % |
| 3.3 Kontingenter (valgfrit modul) | Import af medlemmer, match med bank, ingen dobbelt betaling, modulet kan slås fra |
| 3.4 Rapporter | Alle 8 rapporter i § 12, sammenligning med sidste år, Excel-eksport |
| 3.5 **PDF-eksport** (pdfmake) | Se acceptkriterier i [10-pdf-eksport.md](10-pdf-eksport.md) |
| 3.6 Årsregnskab og årsafslutning | Statusforløb, GF-godkendelse med dato og referat, nulstilling af resultatkonti, primo = ultimo, låsning, genåbning kræver godkendelse |

## Etape 4 – Intern revision
| Delleverance | Acceptkriterier | Sikkerhedstests |
|---|---|---|
| 4.1 Aflevering til revision og regnskabsversioner | Ét klik giver frossen version og låser året | Kassereren kan ikke tilgå revisionsmodulet |
| 4.2 Bilagskontrol (to-delt skærm, tastaturgenveje) | Kontrol gemmes med revisor, tid, version og hash | Revisor kan ikke ændre bogføringen |
| 4.3 Stikprøver (alle 9 metoder, reproducerbar tilfældighed) | Udvælgelsen dokumenteres. Poster uden for stikprøven vises aldrig som kontrolleret | Kasserer og formand kan ikke se stikprøver |
| 4.4 Interne noter + henvendelser (adskilte objekter) | Note ≠ henvendelse. Kronologisk tråd. Kun opretter eller udpeget revisor kan afslutte | Interne noter lækker aldrig: API, eksport, notifikationer og PDF testes |
| 4.5 Bankkontrol, checkliste, opgavefordeling | Revisorens kontrol er adskilt fra kassererens afstemning | – |
| 4.6 Fornyet kontrol, versionsforskelle, individuel godkendelse, påtegning (PDF) | Ændring markerer automatisk til fornyet kontrol. Godkendelser overføres ikke til en ny version | Almindelige eksporter indeholder ingen revisionsdata |

## Etape 5 – Øvrige arbejdsflader
| Delleverance | Acceptkriterier | Sikkerhedstests |
|---|---|---|
| 5.1 Formandens arbejdsflade | Fuld læseadgang, søgning, eksport og PDF. Tydeligt mærket "Læseadgang" | Formanden kan ikke ændre regnskabet og kan ikke tilgå revisionsmodulet |
| 5.2 Medlemsportal | Kun offentliggjorte øjebliksbilleder. Skift mellem år. PDF-download | Medlemmer kan ikke se ikke-offentliggjorte oplysninger |
| 5.3 Offentliggørelse og "Vis som medlem" | Manuel offentliggørelse som standard. Tilbagetrækning. Midlertidig lukning. Preview bruger samme funktion som portalen | Som 5.2 |
| 5.4 Notifikationer | Interne notifikationer. E-mail valgfri | Notifikationer afslører ikke data, modtageren ikke har adgang til |

## Etape 6 – Drift og kvalitetssikring
Natlig krypteret backup og kvartalsvis gendannelsestest, ZIP-eksport og revisorpakke, samlet kørsel af sikkerhedstests, brugertest med en rigtig kasserer og en revisor, installationsvejledning og brugervejledninger for de fire roller.
**Accept:** Gendannelse er gennemført og dokumenteret. Alle tests i § 30 er grønne. Vejledningerne er afprøvet af en person, der ikke har bygget systemet.
