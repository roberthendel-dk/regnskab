# 07 – Tekniske begrænsninger og fravalg

Denne side beskriver, hvad der **ikke** kan lade sig gøre fuldt ud, eller kun med kompromiser, og hvordan systemet håndterer det.

## 1. 10 ms CPU-tid pr. anmodning (Cloudflare Workers Free)

Workers Free giver 10 ms CPU-tid pr. anmodning. Ventetid på D1 og R2 tæller ikke med. Det rækker fint til almindelige API-kald, men ikke til tunge beregninger.

| Opgave | Konsekvens | Løsning |
|---|---|---|
| Hashing af adgangskoder | PBKDF2 i Workers er begrænset til højst 100.000 iterationer. OWASP anbefaler 600.000 for PBKDF2-SHA256. 100.000 iterationer kan desuden overskride 10 ms | **Tillidsfolk:** Ingen adgangskoder. Login via Cloudflare Access. **Medlemmer:** Egen login med PBKDF2 ved det højeste antal iterationer, der kan holde sig inden for grænsen. Antallet måles i etape 5 og kombineres med rate limiting. Risikoen vurderes som acceptabel, fordi medlemmer kun ser offentliggjorte oplysninger. Ellers kan der skiftes til Workers Paid (ca. 500 kr./år) |
| PDF-dannelse | Kan ikke ske på serveren | Laves i browseren med pdfmake (se [10-pdf-eksport.md](10-pdf-eksport.md)) |
| Tolkning af CSV- og Excel-kontoudtog | Store filer kan overskride grænsen | Filen tolkes i browseren (SheetJS CE). Serveren modtager validerede rækker i bidder á 200. Det originale kontoudtog gemmes uændret som dokumentation |
| HEIC → JPEG og komprimering af fotos | Kan ikke ske på serveren | Laves i browseren (libheif-wasm). Hvis browseren ikke kan konvertere, gemmes HEIC-originalen alligevel, og der vises en besked om, at forhåndsvisning ikke er mulig i den browser |
| Store rapporter (resultat/balance) | Summering over få tusind linjer klares i SQL (`SUM … GROUP BY`) på D1's side | Ingen tung beregning i JavaScript på serveren |
| Natlig backup | En Cron-kørsel i Workeren har samme CPU-grænse | Backup køres af GitHub Actions (gratis), se [08-sikkerhedsmodel.md](08-sikkerhedsmodel.md) |

## 2. Brugergrænse i Cloudflare Access

Access er gratis op til 50 brugere. En forening med 150 medlemmer kan derfor ikke lade alle medlemmer logge ind via Access gratis.
**Valg:** Kun tillidsfolk (typisk 4–8 personer) bruger Access. Medlemsportalen har sin egen enkle login (e-mail + adgangskode, rate limiting og nulstilling af adgangskode via et link fra kassereren). Hvis foreningen har under ca. 40 medlemmer med portaladgang, kan alle bruge Access. Se [00-afklaringer.md](00-afklaringer.md), punkt 2.

## 3. E-mail uden abonnement

Cloudflare kan ikke sende e-mails til vilkårlige modtagere gratis fra en Worker. Derfor:
- **Interne notifikationer** i systemet virker altid. De vises med en klokke og et tal i menuen.
- **E-mailnotifikationer er valgfrie** (§ 20). De kan aktiveres med en gratis e-mailtjeneste, som administratoren indtaster en API-nøgle til. Udbydere med gratisplan findes, men grænser og vilkår er **ikke** undersøgt i etape 1.
- Engangskoder til Access sendes af Cloudflare selv og kræver intet.
- Invitationer til medlemmer: kassereren eller administratoren kan kopiere invitationslinket og sende det fra foreningens egen mail.

## 4. OCR og automatisk aflæsning af bilag

Der er ingen betalt OCR eller AI (§ 2). Beløb og dato på et bilag indtastes af kassereren. Automatisk aflæsning med fx Tesseract.js i browseren er muligt, men upålideligt på kvitteringer og vælges derfor fra i første version.

## 5. Bankintegration

Der er ingen direkte bankforbindelse (§ 8). Kontoudtog importeres som CSV eller Excel. Der laves standardimportprofiler for de mest almindelige danske banker, hvis du kan skaffe anonymiserede eksempelfiler. Ellers vælges kolonnerne manuelt første gang, og systemet husker valget.

## 6. Digital underskrift

Godkendelser i systemet er registreringer med navn, tidspunkt og version. De er **ikke** juridisk bindende digitale underskrifter (§ 15.9). PDF'er af årsregnskab og påtegning har underskriftsfelter til fysisk underskrift eller underskrift med MitID uden for systemet.

## 7. Hostingejeren kan teknisk se data

Det kan ikke løses fuldt ud teknisk i et system uden abonnement. Se [08-sikkerhedsmodel.md](08-sikkerhedsmodel.md), afsnit 4, for de konkrete tiltag, der begrænser risikoen.

## 8. Fravalg i første version

- Moms, løn og fakturering (§ 2).
- Flere valutaer.
- Fuldt offline-brug. Systemet kræver internet. Bilag kan dog fotograferes og uploades senere.
- Automatisk tilbagerulning af D1 til mere end 7 dage. Ældre gendannelse sker fra den krypterede natlige backup.

## 9. Ikke verificeret endnu (afklares i etape 2)

- Om D1 accepterer alle triggere i `schema.sql` uændret. Skemaet er testet i SQLite 3.53.
- Om R2-buckets kan placeres i EU-jurisdiktion på gratisplanen.
- Om R2 kræver et betalingskort på kontoen, selvom forbruget er inden for gratisgrænsen.
- Hvor mange PBKDF2-iterationer der rent faktisk kan klares inden for 10 ms i Workers.
