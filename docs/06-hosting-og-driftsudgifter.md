# 06 – Forventede driftsudgifter

## Forudsætninger (eksempel)

| Parameter | Værdi |
|---|---|
| Medlemmer | 150 (heraf ca. 60 med portallogin) |
| Tillidsfolk med Access-login | 5 (administrator, kasserer, formand, 2 revisorer) |
| Posteringer pr. år | 600 (ca. 1.500 posteringslinjer inkl. modposter) |
| Bankbevægelser pr. år | ca. 700 |
| Bilag pr. år | ca. 1 GB (600 bilag á ca. 1,5 MB, fotos komprimeres i browseren) |
| Opbevaring | 5 år efter regnskabsårets udløb → op til 6–7 årgange ad gangen |

## Mulighed A – Cloudflare

| Ressource | Forbrug | Gratisgrænse | Overskrides? |
|---|---|---|---|
| Worker-anmodninger | Højst ca. 2.000/dag i travle perioder | 100.000/dag | Nej |
| CPU pr. anmodning | API-kald: 1–5 ms. Tunge opgaver ligger i browseren | 10 ms | Nej, hvis arkitekturen følges (se 07) |
| D1-lager | ca. 5–10 MB/år, under 100 MB efter 10 år | 500 MB/database | Nej |
| D1 læste rækker | Rapporter læser op til ca. 20.000 rækker pr. visning | 5 mio./dag | Nej |
| D1 skrevne rækker | Højst ca. 5.000/dag (bankimport) | 100.000/dag | Nej |
| D1 Time Travel | 7 dage | 7 dage (gratis) | – |
| R2 bilag | +1 GB/år → ca. 6–7 GB i alt, når opbevaringsperioden er nået | 10 GB-måned | **Ja, efter ca. 4–5 år** (bilag + backupkopi + databasebackup) |
| R2-operationer | Få tusinde/md. | 1 mio. A / 10 mio. B | Nej |
| Access-brugere | 5 | 50 | Nej |

### Forventede årlige omkostninger

| Periode | Udgift | Bemærkning |
|---|---|---|
| År 1–4 | **0 kr.** | Alt inden for gratisgrænserne |
| Fra ca. år 5 | **ca. 5–15 kr./år** | R2 over 10 GB: ca. 2–4 GB × 0,015 USD/GB-md. Kræver et betalingskort på Cloudflare-kontoen (se [00-afklaringer.md](00-afklaringer.md), punkt 4) |
| Valgfrit | Eget domæne | Kun hvis foreningen ikke allerede har et. Pris ikke undersøgt |
| Reserve | Workers Paid: 5 USD/md. (ca. 35 kr./md. + moms, ca. 500 kr./år) | Kun hvis CPU-grænsen viser sig at være et problem i praksis, fx ved medlemslogin (se 07) |

**Konklusion A:** 0 kr. de første år og derefter et ubetydeligt beløb. Hvis gratisplanens CPU-grænse viser sig at være utilstrækkelig, er det værste realistiske tilfælde ca. 500 kr./år.

## Mulighed B – Webhotel

| Situation | Årlig udgift |
|---|---|
| Foreningen har allerede et webhotel med PHP 8.2+ og MySQL 8 og tilstrækkelig plads | **0 kr. ekstra** |
| Nyt webhotel, fx Simply.com Basic Suite | ca. 48 kr. første år, derefter ca. 670 kr./år ekskl. moms (prisniveau oktober 2026) |
| Mere plads til bilag efter nogle år | Afhænger af pakken |

## Hvornår bliver det dyrere?

- **Flere end 50 brugere med Access-login.** Derefter koster Access 7 USD pr. bruger pr. md. Derfor logger medlemmer ind med appens egen login (se 07), og kun tillidsfolk bruger Access.
- **Store mængder bilag**, fx hvis der uploades ukomprimerede fotos på 5–10 MB. Fotos komprimeres i browseren til ca. 1 MB uden synligt tab i læsbarheden. PDF-filer gemmes uændret.
- **Hvis backup af bilag tages som fuld kopi hver nat.** Det gøres ikke: bilag ændres aldrig, så de kopieres kun én gang til backup-bucketten (inkrementelt).

## Kilder
Se [05-arkitektur.md](05-arkitektur.md). Priser kontrolleret 26.11.2026. Omregning: 1 USD ≈ 7 kr. (anslået).
