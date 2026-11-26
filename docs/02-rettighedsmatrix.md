# 02 – Rettighedsmatrix

**Forkortelser:** L = læse · O = oprette · R = redigere · S = slette · B = bogføre · E = eksportere/PDF · G = godkende/afslutte · **—** = ingen adgang (serveren svarer 404, se nedenfor)
Kun kladder kan slettes. Bogførte data kan aldrig slettes, heller ikke af kassereren.

Matrixen håndhæves på serveren med én fælles funktion, `can(user, action, resource)`, som kaldes ved alle anmodninger (§ 3.6, § 24). Tabellen herunder er den menneskeligt læsbare udgave af regelsættet og bruges direkte som tjekliste til sikkerhedstestene i etape 2–6.

**Afviste anmodninger:** Når en bruger forsøger at åbne en ressource, rollen slet ikke har adgang til, svarer serveren **404 Ikke fundet** i stedet for 403. Det gælder fx revisionsmodulet for kasserer og administrator. Så kan svaret ikke afsløre, om fx en intern note findes. Der svares 403, når brugeren må se ressourcen, men ikke må udføre handlingen.

## 1. Regnskabsdata

| Ressource / handling | Kasserer | Formand | Revisor | Medlem | Admin | § |
|---|---|---|---|---|---|---|
| Overblik og nøgletal | L | L | L (eget revisionsoverblik) | Kun offentliggjort | — | 5, 17 |
| Regnskabsår: opret, skift, afslut, lås | L O R G | L | L | — | — | 14 |
| Genåbning af afsluttet år | Anmoder | **G** (godkender) | L | — | — | 14 |
| Posteringer: kladder | L O R S | — | — | — | — | 6 |
| Posteringer: bogførte | L B E | L E | L E | Kun udvalgte, offentliggjorte | — | 6 |
| Rettelsesposteringer | O B | L | L | — | — | 6 |
| Massehandlinger | ✓ (med samme kontroller) | — | — | — | — | 6.2 |
| Bilagsbakke (ubogførte) | L O R S | L | — | — | — | 7.1 |
| Originale bilag (bogførte) | L O, erstat med historik | L E | L E | — | — | 7 |
| Redigeret/anonymiseret bilagskopi | L O S | L | L | Kun offentliggjort | — | 18.4 |
| Bankkonti (stamdata) | L O R | L | L | — | — | 8 |
| Bankimport og kontoudtog | L O E | L E | L E | — | — | 8 |
| Bankafstemning | L O R | L | L | — | — | 8.3 |
| Kontoplan | L O R (deaktivér) | L | L | — | — | 9 |
| Budget, budgetrevisioner | L O R E | L E | L E | Kun offentliggjort | — | 10 |
| Kontingenter (medlemmer, betalinger) | L O R E | L (kun aggregeret*) | L | Kun egen status** | — | 11 |
| Rapporter (resultat, balance m.fl.) | L E | L E | L E | Kun offentliggjort | — | 12 |
| Årsregnskab: tal | L E (dannes automatisk) | L E | L E | Kun offentliggjort | — | 13 |
| Årsregnskab: noter og ledelsesberetning | L R | L | L | Kun offentliggjort | — | 13 |
| Årsregnskab: registrér GF-godkendelse | O | L | L | — | — | 13.1 |
| Regnskabsindstillinger (§ 23, kasserer) | L R | — | — | — | — | 23 |
| Revisorpakke (ZIP) | E | E | E | — | — | 22.1 |
| ZIP-eksport af alle regnskabsdata og bilag | E | E | — | — | — | 22 |

\* Specifikationen nævner ikke kontingentmodulet under formandens adgang (§ 3.3). Jeg foreslår, at formanden ser aggregerede tal, men ikke individuelle restancer. Se [00-afklaringer.md](00-afklaringer.md), punkt 6.
\*\* Medlemmer må ikke se andres betalingsstatus (§ 11). Det er en åben afklaring, om medlemmet må se sin egen.

## 2. Revision

| Ressource / handling | Kasserer | Formand | Revisor | Medlem | Admin | § |
|---|---|---|---|---|---|---|
| Revisionsmodulet (alle sider) | — | — | L | — | — | 15 |
| Aflevér til revision | **O** (ét klik) | — | L | — | — | 15.8 |
| Revisionsforløb og fremdrift | Kun status ("Under revision") | Kun status | L R | — | — | 15.1 |
| Kontrolregistreringer | — | — | L O R (egne) | — | — | 15.2 |
| Stikprøver | — | — | L O | — | — | 15.3 |
| Interne revisionsnoter | — | — | L O R (egne) | — | — | 15.4 |
| Bankkontrol | — | — | L O | — | — | 15.5 |
| Revisionscheckliste | — | — | L O R | — | — | 15.6 |
| Opgavefordeling | — | — | L O R | — | — | 15.7 |
| Revisionshenvendelser (sendte) | L, besvar, upload, send til fornyet kontrol | — | L O, afslut (opretter eller udpeget) | — | — | 16 |
| Individuel revisorvurdering | — | — | O (egen) | — | — | 15.9 |
| Revisionspåtegning: kladde | — | — | L O R | — | — | 15.9 |
| Revisionspåtegning: frigivet | L E | L E | L E | Kun offentliggjort | — | 15.9 |
| Revisionsarkiv (internt) | — | — | L | — | — | 15.10 |
| Revisionsindstillinger | — | — | L R | — | — | 23 |

## 3. Medlemsvisning

| Ressource / handling | Kasserer | Formand | Revisor | Medlem | Admin | § |
|---|---|---|---|---|---|---|
| Offentliggørelsesindstillinger | L R | L | — | — | — | 18.1 |
| Offentliggør, tilbagetræk, luk midlertidigt | O G | — | — | — | — | 18.2 |
| "Vis som medlem" (preview) | L | L | — | — | — | 18.3 |
| Medlemsportal | L (via preview) | L (via preview) | — | L | — | 18 |

## 4. Brugere, teknik og log

| Ressource / handling | Kasserer | Formand | Revisor | Medlem | Admin | § |
|---|---|---|---|---|---|---|
| Brugeroversigt (navn, e-mail, rolle, status, seneste login) | — | L | — | — | L | 19 |
| Invitér og opret bruger | — | — | — | — | O | 19 |
| Tildel rollen *medlem* | — | — | — | — | O G | 3.6 |
| Tildel følsom rolle (kasserer, formand, revisor, administrator) | — | **G** (godkender) | **G** når formandsrollen ændres | — | O (forslag) | 3.6, 19 |
| Ændr e-mail på eksisterende bruger | — | **G** | — | — | O (forslag) | 3.6 |
| Deaktivér bruger (straks) | — | O | — | — | O | 3.6 |
| Ændr egen rolle | — | — | — | — | **Aldrig** | 3.6 |
| Godkend egen anmodning | **Aldrig** (ingen må godkende egne anmodninger) | | | | | 3.6 |
| Log ind som anden bruger / overtag session | Ingen rolle | | | | | 3.1 |
| Se eller vælg adgangskoder | Ingen rolle (adgangskoder gemmes kun som hash) | | | | | 19 |
| Foreningsoplysninger (navn, logo, CVR, adresse) | L | L | L | L (navn, logo) | L R | 23 |
| Tekniske indstillinger og driftsstatus | — | — | — | — | L R | 23 |
| Backupstatus | — | L | — | — | L | 22.2 |
| Gendannelse af backup | Krav: kasserer **og** formand med nøgle | | — | — | Starter teknisk, kan ikke dekryptere | 22.2 |
| Ændringslog: regnskab | L | L | L | — | — | 21 |
| Ændringslog: revision | — | — | L | — | — | 21 |
| Ændringslog: brugere og teknik | — | L | — | — | L | 21 |
| Ret eller slet logrækker | Ingen rolle (databasen afviser det med en trigger) | | | | | 21 |

## 5. Notifikationer (§ 20)

En notifikation må kun henvise til objekter, som modtageren har adgang til. Indholdet dannes ud fra modtagerens rettigheder. Kassereren kan fx få "Ny henvendelse fra revisor: *Bilag 147 – Lokaleleje*", men ikke "Revisor har noteret...". Teksten i en intern note sendes aldrig ud.

| Hændelse | Kasserer | Formand | Revisor | Admin |
|---|---|---|---|---|
| Ny revisionshenvendelse | ✓ | | | |
| Manglende bilag, uafstemte bevægelser, restancer | ✓ | | | |
| Regnskab returneret fra eller afsluttet i revision | ✓ | ✓ (afsluttet) | | |
| Regnskab afleveret, svar fra kasserer, ny dokumentation, fornyet kontrol | | | ✓ | |
| Nyt årsregnskab, væsentlig budgetafvigelse (hvis slået til) | | ✓ | | |
| Afventende invitationer, sikkerhedshændelser, backupfejl, driftsproblemer | | | | ✓ |
| Anmodning om godkendelse af følsom rolle eller genåbning | | ✓ | (✓ ved formandsskifte) | |

## 6. Valgte løsninger og begrundelse

- **Formanden som godkender.** Specifikationen kræver "uafhængig godkendelse fra en anden autoriseret person" (§ 3.6). Administratoren må ikke se regnskabet, og kassereren må ikke administrere roller. Formanden er derfor den naturlige godkender. Hvis selve formandsrollen ændres, godkender en revisor. Ingen kan godkende sin egen anmodning.
- **Formanden kan deaktivere brugere** som nødstop, fx hvis en konto er kompromitteret. Det giver ikke adgang til at tildele roller.
- **Én rolle pr. konto.** En kasserer eller formand, der også er medlem, har ikke brug for en ekstra medlemskonto, fordi de kan se medlemsvisningen via preview. Serveren afviser kombinationerne kasserer og revisor, formand og revisor, administrator og kasserer samt administrator og revisor, fordi rollerne skal være adskilt (§ 3.6).
