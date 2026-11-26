# 07 – Tekniske begrænsninger og fravalg

Denne side beskriver, hvad der **ikke** kan lade sig gøre fuldt ud, eller kun med kompromiser, og hvordan systemet håndterer det. Grundlaget er den valgte løsning: PHP + MySQL på et dansk webhotel, uden betalingskort og uden betalte tjenester (se [05](05-arkitektur.md)).

## 1. Delt webhotel

| Begrænsning | Løsning |
|---|---|
| Begrænset CPU og hukommelse pr. anmodning (fair use) | Tunge opgaver deles op. Bankimport læses i browseren og sendes i bidder á 200 rækker. ZIP-eksport og revisorpakke dannes som et baggrundsjob via cron og hentes, når de er klar |
| Composer kan måske ikke køres på webhotellet | `vendor/` bygges i GitHub Actions og udrulles sammen med koden |
| Cron kan kun køre med et bestemt interval (fx hvert 5. minut eller hver nat) | Notifikationer og backup tåler forsinkelse. Alt, der skal ske med det samme, sker i selve anmodningen |
| PHP-version og udvidelser afhænger af udbyderen | Krav er listet i [05](05-arkitektur.md). En installationstest (`/install/check`) viser, om webhotellet opfylder dem |
| Diskplads | Fotos komprimeres i browseren. Backup af bilag kan flyttes til foreningens arkiv (se [06](06-hosting-og-driftsudgifter.md)) |

## 2. E-mail

Webhotellets SMTP bruges til invitationer, nulstilling af adgangskode, nye totrinskoder og valgfrie notifikationer (§ 20). Det kræver ingen ekstra tjeneste. Mails kan havne i spam, hvis domænets SPF/DKIM ikke er sat op. Det tjekkes ved installationen. Interne notifikationer i systemet virker altid.

## 3. OCR og automatisk aflæsning af bilag

Der er ingen betalt OCR eller AI (§ 2). Beløb og dato på et bilag indtastes af kassereren. Automatisk aflæsning i browseren (fx Tesseract.js) er upålidelig på kvitteringer og vælges fra i første version.

## 4. HEIC-billeder (iPhone)

Konvertering til JPEG sker i browseren (libheif-wasm), og HEIC-originalen gemmes også. Hvis browseren ikke kan konvertere, gemmes HEIC-filen alligevel, og der vises en besked om, at forhåndsvisning ikke er mulig. Mange webhoteller har ikke HEIC-understøttelse i Imagick, så serveren konverterer ikke.

## 5. Bankintegration

Der er ingen direkte bankforbindelse (§ 8). Kontoudtog importeres som CSV eller Excel. Hvis du kan skaffe anonymiserede eksempelfiler, laves der standardprofiler for de mest almindelige danske banker. Ellers vælges kolonnerne første gang, og systemet husker valget.

## 6. Digital underskrift

Godkendelser i systemet er registreringer med navn, tidspunkt og version. De er **ikke** juridisk bindende digitale underskrifter (§ 15.9). PDF'er har underskriftsfelter til fysisk underskrift eller underskrift med MitID uden for systemet.

## 7. Hostingejeren kan teknisk se data

Den, der har adgang til webhotellets kontrolpanel, FTP og phpMyAdmin, kan læse databasen og bilagene. Det kan ikke løses helt teknisk. Se [08-sikkerhedsmodel.md](08-sikkerhedsmodel.md), afsnit 4.

## 8. Ingen betalinger og intet betalingskort

Systemet kan ikke betale, modtage betalinger eller gemme kortoplysninger. Kontingenter registreres ud fra importerede bankbevægelser. Det er en bevidst afgrænsning: systemet bruges kun til regnskab og tilsyn.

## 9. Fravalg i første version

- Moms, løn og fakturering (§ 2).
- Flere valutaer.
- Offline-brug. Bilag kan dog fotograferes og uploades senere.
- Tilbagerulning af databasen til et vilkårligt minut. Gendannelse sker fra natlig backup og udbyderens backup.

## 10. Ikke verificeret endnu (afklares i etape 2)

- Om foreningens webhotel opfylder kravene i [05](05-arkitektur.md): PHP-version, udvidelser, cron, SSH/SFTP og diskplads.
- Om udbyderen kan betales uden kort.
- Om alle triggere i `schema.sql` kan oversættes direkte til den MySQL/MariaDB-version, webhotellet bruger. Skemaet er testet i SQLite 3.53.
