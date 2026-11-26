# 06 – Forventede driftsudgifter (webhotel)

## Forudsætninger (eksempel)

| Parameter | Værdi |
|---|---|
| Medlemmer | 150 (heraf ca. 60 med portallogin) |
| Tillidsfolk | 5 (administrator, kasserer, formand, 2 revisorer) |
| Posteringer pr. år | 600 (ca. 1.500 posteringslinjer) |
| Bankbevægelser pr. år | ca. 700 |
| Bilag pr. år | ca. 1 GB (600 bilag á ca. 1,5 MB). Fotos komprimeres i browseren, så 0,4–0,6 GB er realistisk |
| Opbevaring | 5 år efter regnskabsårets udløb → op til 6–7 årgange ad gangen |

## Pladsforbrug

| Indhold | Efter 1 år | Når opbevaringsperioden er nået |
|---|---|---|
| Database (MySQL) | ca. 10 MB | under 100 MB |
| Bilag og kontoudtog | 0,5–1 GB | 3–7 GB |
| Krypteret backup på webhotellet (database: 30 nætter; bilag: kopieres én gang) | 0,5–1 GB | 3–7 GB |
| **I alt** | **1–2 GB** | **6–14 GB** |

Backup af bilag kopieres kun én gang, fordi bilag aldrig ændres. Hvis pakken bliver for lille, kan backup af bilag flyttes til foreningens eget arkiv (månedlig krypteret download, se [08](08-sikkerhedsmodel.md)). Så halveres pladsbehovet.

## Årlige udgifter

| Situation | Udgift pr. år |
|---|---|
| Foreningen har allerede et webhotel med PHP 8.2+, MySQL og plads nok | **0 kr. ekstra** |
| Nyt webhotel, fx Simply.com Basic Suite | ca. 48 kr. det første år, derefter ca. 670 kr. ekskl. moms (prisniveau oktober 2026). Pakkens diskplads skal kontrolleres |
| Domæne | 0 kr., hvis der bruges et subdomæne på foreningens eksisterende domæne |
| E-mail, SSL og backup | Normalt inkluderet i webhotellet |
| Betalte API'er, AI-tjenester, abonnementer | **Ingen** |
| Betalingskort i systemet | **Ingen**. Webhotellet købes af foreningen hos udbyderen |

## Under udviklingen

0 kr. Systemet kører lokalt og i GitHub Actions (gratis for private repositories inden for GitHubs gratis minutter) indtil det lægges på webhotellet.

## Kilder
Se [05-arkitektur.md](05-arkitektur.md). Priser kontrolleret 26.11.2026.
