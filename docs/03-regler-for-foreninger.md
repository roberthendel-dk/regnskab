# 03 – Bogførings- og opbevaringsregler for foreningen

*Undersøgt 26.11.2026. Dette er en teknisk vurdering af, hvilke krav systemet bør understøtte, og ikke juridisk rådgivning. Foreningen bør selv bekræfte sin situation, fx med sin kommune eller sin revisor.*

Kravspecifikationen § 2 og § 25 siger, at det skal undersøges, hvilke regler der faktisk gælder, og at man ikke må gå ud fra, at reglerne for erhvervsvirksomheder automatisk gælder.

## 1. Er foreningen omfattet af bogføringsloven?

Det afhænger af foreningens aktiviteter. Ifølge Erhvervsstyrelsens vejledning om bogføringsloven gælder følgende:

| Forhold | Konsekvens |
|---|---|
| Ideel forening med socialt, kulturelt, politisk eller humanitært formål, uden erhvervsaktivitet | **Ikke** erhvervsdrivende. Almindelige kontingenter regnes ikke som erhvervsaktivitet (afsnit 1.5). |
| Ydelser ud over de sædvanlige aktiviteter, fx kurser, cafédrift eller udlejning af lokaler | Erhvervsaktivitet. Hvis aktiviteten er tilbagevendende, er foreningen bogføringspligtig. |
| Enkeltstående aktivitet, fx et loppemarked | Gør ikke i sig selv foreningen erhvervsdrivende. |
| Tilskud fra staten eller EU, hvor der skal afgives regnskabsoplysninger | Omfattet af bogføringsloven for tilskudsaktiviteten (afsnit 1.8). |
| Tilskud fra kommune eller region | Gør **ikke** automatisk foreningen omfattet af bogføringsloven. Kommunen stiller dog typisk egne krav, se afsnit 2. |
| Skatte- eller afgiftspligt | Kan medføre bogføringspligt. |

**Krav om digital bogføring:** Kravet gælder kun for en erhvervsmæssig aktivitet med en nettoomsætning over 300.000 kr. i to år i træk. For ikke-regnskabspligtige virksomheder gælder kravet fra 1. januar 2026. Foreninger, der kun er omfattet på grund af tilskud, er undtaget. Den typiske lille forening, som systemet er lavet til, er altså **ikke** omfattet af kravene til digitale bogføringssystemer. Systemet skal derfor ikke registreres hos Erhvervsstyrelsen som et standardbogføringssystem.

## 2. Folkeoplysningsloven og kommunale tilskud

Mange små foreninger får lokale- eller aktivitetstilskud fra kommunen efter folkeoplysningsloven. Bestyrelsen står til ansvar over for kommunalbestyrelsen for tilskuddet og for regnskab og dokumentation. Kommunerne stiller typisk krav om, at regnskaber, bilag og medlemslister opbevares i mindst 5 år, og at originale bilag kan sendes ind, hvis kommunen beder om det. Ved store aktivitetstilskud kan der stilles krav om en statsautoriseret eller registreret revisor. Det præcise krav afhænger af kommunen.

## 3. Konsekvens for systemet

Det billigste og sikreste valg er at designe systemet, så det **opfylder bogføringslovens grundlæggende krav, også selvom foreningen ikke er omfattet**:

| Krav | Sådan opfylder systemet det |
|---|---|
| Opbevaring i 5 år fra udgangen af regnskabsåret (for tilskudsmodtagere: indeværende periode + 5 år) | Regnskabsår og bilag kan ikke slettes, før perioden er udløbet. Opbevaringsperioden kan indstilles (standard: 5 år efter regnskabsårets udløb). |
| Betryggende opbevaring | Bilag ligger i privat lager med krypteret backup og test af gendannelse (§ 22). |
| Sporbarhed fra bilag til regnskab | Fortløbende bilagsnummerering, bilag knyttet til posteringer og en ændringslog, der ikke kan ændres. |
| Rettelser må ikke slette det oprindelige | Bogførte posteringer kan ikke ændres. Fejl rettes med rettelsesposteringer (§ 6). |
| Kommunens krav om at kunne fremvise bilag og medlemsliste | Revisorpakken (§ 22.1) og eksport af medlemsoversigten. |

**Ikke implementeret:** Krav, der kun gælder for registrerede digitale standardbogføringssystemer, fx automatisk backup hos en EU-udbyder efter bekendtgørelsens tekniske krav og udveksling af e-fakturaer. Hvis foreningen senere får erhvervsaktivitet over grænsen, skal det vurderes på ny. Se [00-afklaringer.md](00-afklaringer.md).

## 4. GDPR

Foreningen er dataansvarlig for medlems- og brugeroplysninger. Systemet gemmer kun det nødvendige (§ 11): medlemsnummer, navn, e-mail, kategori og betalingsoplysninger. Det gemmer ikke CPR-nummer. Medlemsoplysninger, der ikke længere er nødvendige, kan slettes, når opbevaringsperioden for det tilhørende regnskabsmateriale er udløbet. Indtil da erstattes navnet med medlemsnummeret. Hostingudbyderen er databehandler, og der skal indgås en databehandleraftale (se [05-arkitektur.md](05-arkitektur.md)).

## Kilder

- Erhvervsstyrelsen: *Vejledning om bogføringsloven*, afsnit 1.5, 1.8, 6.1 og 6.2 – https://erhvervsstyrelsen.dk/vejledning-bogfoeringsloven
- Folkeoplysningsloven, LBK nr. 1115 af 31.08.2018 – https://www.retsinformation.dk/eli/lta/2018/1115/pdf
- Aarhus Kommune: *Vejledning for bestyrelse og revisorer* (eksempel på kommunale krav) – https://foreningsportalen.aarhuskommune.dk
