<h1 align="center">Værvarsel for Kindle</h1>

<p align="center">
  <b>Gjør en gammel Kindle om til en værskjerm som alltid står på.</b><br>
  Varsel fra Meteorologisk institutt, farevarsler, nordlys og flyene over huset ditt, tegnet for e-blekk.
</p>

<p align="center">
  <img alt="PHP 8.1 eller nyere" src="https://img.shields.io/badge/PHP-8.1%2B-111111?style=flat-square&labelColor=555555">
  <img alt="Kindle Paperwhite 4" src="https://img.shields.io/badge/Kindle-Paperwhite%204-111111?style=flat-square&labelColor=555555">
  <img alt="Data fra MET Norway" src="https://img.shields.io/badge/data-MET%20Norway-111111?style=flat-square&labelColor=555555">
  <img alt="Norsk og engelsk" src="https://img.shields.io/badge/spr%C3%A5k-norsk%20%C2%B7%20English-111111?style=flat-square&labelColor=555555">
  <img alt="MIT-lisens" src="https://img.shields.io/badge/lisens-MIT-111111?style=flat-square&labelColor=555555">
</p>

<p align="center">
  <a href="#kom-i-gang"><b>Kom i gang</b></a> ·
  <a href="#skjermene">Skjermene</a> ·
  <a href="#innstillinger">Innstillinger</a> ·
  <a href="#ofte-stilte-spørsmål">Spørsmål og svar</a> ·
  <a href="#hvis-noe-ikke-virker">Feilsøking</a> ·
  <a href="#in-english">In English</a>
</p>

<table>
  <tr>
    <td><img src="docs/screenshots/now.png" width="170" alt="Værskjerm på Kindle: været nå, nedbør de neste 90 minuttene og timene framover"></td>
    <td><img src="docs/screenshots/big.png" width="170" alt="Værskjerm på Kindle med stor temperatur som leses på avstand"></td>
    <td><img src="docs/screenshots/graph.png" width="170" alt="Meteogram på Kindle: temperatur, nedbør og vind de neste 24 timene"></td>
    <td><img src="docs/screenshots/week.png" width="170" alt="Langtidsvarsel på Kindle for sju dager"></td>
    <td><img src="docs/screenshots/hours.png" width="170" alt="Værvarsel time for time på Kindle"></td>
  </tr>
  <tr>
    <td align="center"><b>Nå</b><br>alt på én skjerm</td>
    <td align="center"><b>Stor</b><br>leses fra andre siden av rommet</td>
    <td align="center"><b>Graf</b><br>de neste 24 timene</td>
    <td align="center"><b>Uke</b><br>sju dager fram</td>
    <td align="center"><b>Timer</b><br>time for time, tre sider</td>
  </tr>
</table>

**kindle-weather-norway** er en værstasjon for e-blekk som du drifter selv. En liten PHP-server tegner varselet fra [Meteorologisk institutt](https://api.met.no/) (de samme dataene som Yr bruker) som et bilde, og et skript på en jailbreaket Kindle henter bildet hvert tiende minutt og viser det i fullskjerm. Ingen app, ingen konto og ingen API-nøkkel.

Skjermene og innstillingssiden finnes på norsk og engelsk. Koden og kommentarene er på engelsk.

## Innhold

- [Høydepunkter](#høydepunkter)
- [Skjermene](#skjermene)
- [In English](#in-english)
- [Dette trenger du](#dette-trenger-du)
- [Kom i gang](#kom-i-gang)
- [Slik bruker du den](#slik-bruker-du-den)
- [Innstillinger](#innstillinger)
- [Ofte stilte spørsmål](#ofte-stilte-spørsmål)
- [Hvis noe ikke virker](#hvis-noe-ikke-virker)
- [Slik virker det](#slik-virker-det)
- [Utvikling](#utvikling)
- [Kjente begrensninger](#kjente-begrensninger)
- [Personvern](#personvern)
- [Takk til](#takk-til) og [lisens](#lisens)

## Høydepunkter

### Været

- **Fem luftige skjermer** du bytter mellom med fanene nederst: Nå, Stor, Graf, Uke og Timer.
- **Været nå** med vindretning og vindkast, soloppgang og solnedgang, og UV-indeks. Tørre timer og dager viser ingen nedbørstall, så det som faktisk kommer, er lett å se.
- **Radarstripe** som viser om det kommer nedbør de neste 90 minuttene.
- **Meteogram for 24 timer** med temperatur, «føles som», nedbør og vind. Nedbøren henger som søyler under grafen, med mengde og sjanse bare der det kommer noe. Soloppgang og solnedgang er merket.
- **Skumring og mørketid i grafen.** Timene når sola er nede skygges i tre trinn, mørkere jo lenger ned den er: lysest i skumringen (sola opptil 6° under horisonten), mørkere i tussmørket (6–12°) og mørkest når det er natt. En lys sommernatt ser derfor annerledes ut enn en mørk vinternatt. Tidene regnes ut på serveren fra stedet ditt.

### Varsler

- **Farevarsler fra Meteorologisk institutt** som banner og varseltrekant. Banneret på Nå viser også hva som er ventet, og et trykk på banneret eller trekanten åpner en egen skjerm med hele varselet: nivå, tidsrom, område, hva som skjer, råd og konsekvenser.
- **Nordlysvarsel:** et banner på Nå når NOAA venter nok geomagnetisk aktivitet (Kp) i de mørke timene det neste døgnet, med en merknad hvis varselet sier skyet.
- **Renovasjon:** en egen skjerm med de neste hentedagene og de nasjonale avfallssymbolene, åpnet med søppeldunken ved siden av bussknappen. Kvelden før og morgenen når avfallet hentes, viser Nå og Stor også et bånd med hva som skal ut, for eksempel «Papir og Plast hentes i morgen». For kommunene som bruker appen MinRenovasjon.
- **Beskjed når noe er galt:** lavt batteri eller gammelt varsel. Mister Kindle forbindelsen, viser den det sist kjente varselet og timene framover, og prøver igjen av seg selv.

### Fly over oss

- **Et kart med flyene i nærheten**, åpnet med en flyknapp. Trykk på et fly for å se flyselskapet, ruten, omtrent hvor lenge det har fløyet og har igjen, høyde, fart og flytype.
- **Flybanen:** kartet viser hvor flyet har fløyet og hvor det er på vei hvis det holder kursen.
- **Fjorten flytegninger** etter virkelige modeller, fra A320 og Boeing 737 til propellfly, småfly, jagerfly og helikopter. Flyet du har valgt, skiller seg tydelig ut.
- **Valgfri rekkevidde** på 25, 50, 100 eller 200 km, og oppdatering så ofte som hvert 30. sekund.

### Bussavganger

- **En busskjerm**, åpnet med en bussknapp ved siden av flyknappen: neste buss fra holdeplassen din i begge retninger, med de fire neste avgangene under.
- **To holdeplasser til**, hver med sin egen knapp: alle bussene som går derfra, eller bare de som kjører videre til den andre. Nyttig for turen hjem fra to byer eller terminaler.
- **Sanntid når den finnes.** Tidene kommer fra [Entur](https://developer.entur.no/), som dekker hele Norge. Avganger med sanntid er merket; resten er rutetider.

### Laget for en skjerm som alltid står på

- **Stilletid** med en rolig nattskjerm i hvitt på svart: månen, dagen som kommer, og når det blir lyst og mørkt.
- **Oppdateringer uten blink**, og frontlyset av for å spare batteri. Står Kindle til lading, kan lyset være på hele dagen.
- **Rundgang og låst berøring:** skjermen kan gå gjennom fanene av seg selv og bli en ren visningstavle.
- **Versjonen nederst på hver skjerm**, så du ser med ett blikk hvilket skript Kindle kjører.

### Alt styres fra nettleseren

- **En passordbeskyttet innstillingsside** for sted, skrift, ikoner, faner, oppdateringstider, fly, nordlys og frontlys, med forhåndsvisning. Kindle henter endringene selv.
- **Kindle-loggen på innstillingssiden**, så du ser hva Kindle gjør uten USB-kabel.
- **Seks innebygde skrifter**, alle skrifter fra Google Fonts ved behov, og fem ikonsett.
- **Seks topper og seks fanelinjer** å velge mellom, fra klassisk til svart bånd, blokker og minimal.
- **Norsk eller engelsk** på skjermene og innstillingssiden. Du velger selv.
- **Valgfrie enheter, klokke og datoformat:** °C eller °F, m/s, km/t, mph eller knop, mm eller tommer, 24 eller 12 timer.

## Skjermene

<table>
  <tr>
    <td><img src="docs/screenshots/flights-tapped.png" width="215" alt="Flykart på Kindle: fly over oss med rute, høyde og fart for det valgte flyet"></td>
    <td><img src="docs/screenshots/farevarsel.png" width="215" alt="Farevarsel fra Meteorologisk institutt vist på Kindle"></td>
    <td><img src="docs/screenshots/night.png" width="215" alt="Nattskjerm på Kindle i hvitt på svart med månefase"></td>
    <td><img src="docs/screenshots/aurora.png" width="215" alt="Nordlysvarsel på værskjermen"></td>
  </tr>
  <tr>
    <td align="center"><b>Fly over oss</b><br>trykk på et fly for ruten</td>
    <td align="center"><b>Farevarsel</b><br>hele varselet fra MET</td>
    <td align="center"><b>Natt</b><br>rolig skjerm i stilletiden</td>
    <td align="center"><b>Nordlys</b><br>banner når Kp er høy nok</td>
  </tr>
</table>

Flere skjermer: [buss fra holdeplassen](docs/screenshots/bus.png), [bussliste](docs/screenshots/bus-list.png), [renovasjon](docs/screenshots/waste-screen.png), [varsel om henting](docs/screenshots/waste.png), [fly over oss](docs/screenshots/flights.png), [tom himmel](docs/screenshots/flights-empty.png), [farevarsel som banner](docs/screenshots/alert.png), [lavt batteri](docs/screenshots/low-battery.png), [ingen forbindelse](docs/screenshots/offline.png), [lukker](docs/screenshots/closing.png). De samme skjermene på engelsk ligger i [docs/screenshots/en](docs/screenshots/en).

**Innstillingssiden** har alt på ett sted, med status fra Kindle øverst og forhåndsvisning til høyre:

![Innstillingssiden for værskjermen: sted, faner, oppdatering, fly, nordlys og lys, med forhåndsvisning av Kindle-skjermen](docs/screenshots/admin.png)

## In English

**kindle-weather-norway** turns an old, jailbroken Kindle into an always-on e-ink weather display. A small self-hosted PHP server renders the forecast from MET Norway (the Norwegian Meteorological Institute, the data behind Yr) as a grayscale PNG, and a shell script on the Kindle fetches and shows it full screen. There is no app, no account, and no API key.

- **Screens:** now, large, 24-hour meteogram, 7-day forecast, hour by hour, weather alerts, aurora (northern lights) notice, a night screen, and a live map of the aircraft overhead (ADS-B).
- **Languages:** every screen and the settings page are available in English. Pick the language in the settings page. English screenshots are in [docs/screenshots/en](docs/screenshots/en).
- **Coverage:** the forecast works worldwide. The 90-minute precipitation radar covers the Nordics, and the weather alerts cover Norway.
- **Requirements:** a jailbroken Kindle (built and tested on a Paperwhite 4, 1072 × 1448) and any web host with PHP 8.1 or newer and the `gd` extension.
- **Setup:** upload the `server` folder, open `admin.php` to choose a password and a place, then download `kindle-weather.sh` from the settings page and copy it to the `documents` folder on the Kindle.

The rest of this document is in Norwegian. The steps under [Kom i gang](#kom-i-gang) are short and follow the same order as the setup line above.

## Dette trenger du

- **En Kindle som er jailbreaket.** Laget og testet på Kindle Paperwhite 4 (10. generasjon), programvare 5.18.1. Andre modeller med samme skjerm (1072 × 1448) skal fungere. Andre skjermstørrelser krever at oppsettet tilpasses.
- **Et webhotell med PHP 8.1 eller nyere** og utvidelsene `gd` (med FreeType), `zlib` og `openssl`. De fleste vanlige webhoteller har det. Kindle må kunne nå serveren, og serveren må kunne hente data over HTTPS. Du kan også bruke en PC eller Raspberry Pi hjemme, se under.
- **Et sted Meteorologisk institutt dekker.** Varselet gjelder hele verden. Radarstripen dekker Norden, og farevarslene dekker Norge.

Kindle må stå i laderen. Skjermen holder den våken med Wi-Fi på.

## Kom i gang

Du trenger ikke redigere noen filer. Alt gjøres i nettleseren, bortsett fra å kopiere én fil til Kindle.

### 1. Jailbreak Kindle

Følg veiviseren på [Kindle Modding Wiki](https://kindlemodding.org/) (på engelsk). Den forteller hvilken metode som passer for modellen og programvareversjonen din. Prosjektet trenger støtte for «scriptlets», som dagens jailbreak-metoder har, og automatiske oppdateringer må være blokkert slik at jailbreaken overlever.

### 2. Legg serveren på nett

1. Last ned prosjektet (den grønne «Code»-knappen på GitHub, så «Download ZIP») og pakk det ut.
2. Last opp innholdet i mappen `server` til en mappe på webhotellet ditt.
3. Åpne `admin.php` i nettleseren **med en gang**, for eksempel `https://dittnavn.no/vaer/admin.php`, og velg et passord. Den første som åpner siden bestemmer passordet, så ikke la en ny installasjon stå uten.
4. Under «Sted»: søk etter adressen din eller et stedsnavn og velg riktig treff. Søket bruker Kartverkets åpne registre og kjenner alle norske adresser. Utenfor Norge skriver du inn koordinatene selv eller trykker «Bruk posisjonen min».
5. Under «Kontakt»: skriv inn e-postadressen eller nettstedet ditt. Meteorologisk institutt krever at alle som henter data oppgir det, og kan blokkere dem som ikke gjør det. Den sendes bare til dem.
6. Trykk «Lagre innstillinger». Forhåndsvisningen til høyre skal nå vise varselet ditt.

Mangler webhotellet noe, står det øverst på siden hva som må ordnes.

### 3. Legg det på Kindle

1. Åpne «Få det på Kindle» på innstillingssiden og trykk «Last ned kindle-weather.sh». Adressen til serveren din er allerede skrevet inn i filen, og den står under knappen så du kan se at den stemmer.
2. Koble Kindle til PC-en med USB og kopier filen til mappen `documents`.
3. Løs ut Kindle, slå på Wi-Fi og trykk **én gang** på «Værvarsel» i biblioteket.

Biblioteket blir stående mens Kindle henter det første bildet. Det kan ta opptil et halvt minutt. Et trykk til på «Værvarsel» stopper den igjen, så trykk én gang og vent.

Ferdig. Alt annet (faner, tider, skrift, ikoner) endrer du på innstillingssiden, og Kindle henter endringene selv.

**Bruk filen fra nedlastingsknappen, ikke den som ligger i zip-filen.** Kopien i `server/kindle/` har en eksempeladresse (`https://example.com/weather/`) og når ikke serveren din før adressen er byttet. Vil du bruke den likevel, se «For hånd» under.

### Hva ligger hvor

Det er lett å blande, så her er hele bildet.

**På webhotellet:** hele innholdet i mappen `server`, også undermappen `kindle`. Nedlastingsknappen leser `kindle/kindle-weather.sh` derfra og fyller inn adressen, så uten den mappen får du feilmeldingen «Finner ikke filen kindle/kindle-weather.sh på serveren».

**På Kindle** (slik den ser ut over USB):

```
documents/
  kindle-weather.sh       skriptet; det eneste du må kopiere selv
kindle-weather/           lages av skriptet første gang det kjører
  log.txt                 logg over oppdateringer og trykk
  settings.sh             valgfri: dine egne innstillinger (se «For hånd»)
  server-settings.txt     innstillingene Kindle hentet fra serveren sist
  weather.png  og flere   bildene som vises
```

Ingenting annet fra prosjektet skal til Kindle. `tools/`, `docs/` og README hører bare hjemme i prosjektet.

**To vanlige feil:**

- `settings.sh` lagt i `documents`. Der leses den ikke, og den dukker opp i biblioteket som noe du kan starte. Den skal ligge i `kindle-weather`.
- `kindle-weather.sh` kopiert rett fra zip-filen. Da stopper den med «Ingen kontakt med serveren» og viser eksempeladressen.

### Når du oppdaterer til en ny versjon

Versjonene heter `v` og utgivelsesdatoen, for eksempel `v20261116`. Kommer det to på samme dag, får den andre `.2` bak. Serveren har nummeret til siste utgivelse (`APP_VERSION` i `server/src/bootstrap.php`). Kindle-skriptet har nummeret til den utgivelsen det sist ble endret i (`SCRIPT_VERSION`), så du trenger bare å bytte filen på Kindle når innstillingssiden sier at versjonene er ulike.

1. Lukk værskjermen på Kindle med krysset.
2. Last opp hele mappen `server` på nytt. Innstillingene dine ligger i `data/` og blir ikke overskrevet.
3. Last ned `kindle-weather.sh` fra innstillingssiden på nytt og kopier den til `documents`, hvis skriptet er endret. Er du usikker, gjør det uansett.

### Uten webhotell

En datamaskin hjemme som alltid står på kan være server, for eksempel en Raspberry Pi med PHP installert:

```
php -S 0.0.0.0:8000 -t server
```

Åpne så `http://<maskinens adresse>:8000/admin.php` fra en annen enhet på samme nett, og fortsett fra punkt 3 under «Legg serveren på nett».

### For hånd

Det stegene over ordner for deg, hvis du heller vil bruke filer:

- **Server:** kopier `server/config.example.php` til `server/config.php` og fyll den ut. Innstillingssiden vinner over filen.
- **Kindle:** kopier `server/kindle/kindle-weather.sh` til `documents`. Lag så en mappe som heter `kindle-weather` øverst på Kindle, ved siden av `documents`, og legg en fil som heter `settings.sh` der med denne linjen, med din egen adresse:

  ```
  SERVER_URL="https://dittnavn.no/vaer/"
  ```

  `server/kindle/settings.example.sh` er en mal med flere innstillinger. Det som står i `settings.sh` vinner over det som står i skriptet, så dette virker også med en nedlastet fil. Behold Unix-linjeskift (LF): rediger med VS Code eller Notepad++, ikke Notisblokk.
- **Første test på en uprøvd Kindle-modell:** sett `STOP_GUI=0` i `settings.sh`. Da fortsetter Kindles eget grensesnitt å kjøre, slik at du kan stoppe værskjermen ved å trykke på «Værvarsel» igjen, også hvis trykk på skjermen ikke virker på din modell.

## Slik bruker du den

- **Bytt skjerm:** trykk på en fane nederst. Kindle husker valget.
- **Oppdater nå:** trykk på øvre halvdel av skjermen.
- **Låst berøring:** for en skjerm som henger i ro kan du slå på «Lås berøring» på innstillingssiden. Da virker bare lukkeknappen, og fanene og flyknappen tegnes ikke. Sammen med rundgangen blir skjermen en ren visningstavle.
- **Rundgang:** slår du på «Bytt til neste fane ved hver oppdatering» på innstillingssiden, viser skjermen fanene etter tur, én for hver oppdatering, og flyskjermen også hvis du velger det. Et trykk på en fane virker som før, og runden fortsetter derfra.
- **Bla i timene:** fanen Timer har tre sider med åtte timer på hver. Sveip opp for de neste timene og ned for de forrige. Et trykk på nedre halvdel går til neste side, og fra den siste tilbake til den første. En vanlig oppdatering går tilbake til første side.
- **Lese et farevarsel:** når det er sendt ut farevarsel, åpner et trykk på banneret (på Nå og Stor) eller på stedsnavnet med varseltrekanten en skjerm med hele varselet. Er det flere varsler, blar du med sveip eller trykk. Linjen nederst fører tilbake til været, og det gjør også neste vanlige oppdatering. Tekstene kommer rett fra Meteorologisk institutt.
- **Nederste linje:** fanene for været står til venstre, og ikonene for renovasjon, buss og fly til høyre på samme linje. Skjermen som er åpen, er svart. Fra en av de andre skjermene trykker du på en fane for å gå tilbake til været.
- **Se på fly:** trykk på flyet nederst til høyre for å åpne «Fly over oss». Trykk på et fly på kartet for å se mer om det. Knappene til høyre for kartet bytter rekkevidden. Skjermen oppdateres hvert halve minutt (du velger selv hvor ofte på innstillingssiden) og går tilbake til været av seg selv etter et kvarter. «Tilbake til været» nederst lukker den med en gang.
- **Lukk:** trykk på det svake krysset øverst til høyre. Kindle viser en avskjedsskjerm mens dens eget grensesnitt starter igjen, noe som tar omtrent et halvt minutt.

Slutter skjermen å svare, holder du inne av/på-knappen i omtrent 40 sekunder til Kindle starter på nytt. Ingenting endres permanent. Etter en omstart er det en vanlig Kindle igjen.

## Innstillinger

**Innstillingssiden** (`admin.php` på serveren) er det enkleste stedet å endre noe. Den er beskyttet med passord og dekker:

- språk: norsk eller engelsk (se under)
- stedsnavn og koordinater
- kontaktadressen som sendes til Meteorologisk institutt
- enheter: °C eller °F, vind i m/s, km/t, mph eller knop, og nedbør i mm eller tommer
- klokke: 24 timer, eller 12 timer med am/pm, på alle skjermene
- dato: ferdige formater for datoen øverst på skjermene, eller ditt eget skrevet som i PHPs `date()`, slik WordPress gjør (for eksempel `l j. F Y` for «Mandag 30. november 2026»). Ukedager og måneder følger språket.
- skrift og ikonsett (se under)
- hvilke faner som vises, hvilken som kommer først, om skjermen skal gå gjennom dem av seg selv og hvor ofte, og om berøring skal låses
- hvor ofte skjermen oppdateres, stilletid, og hvor ofte skjermen blinker helt
- renovasjon: egen skjerm og varsel om henting, med nøkkel, adresse, og når varselet skal vises (se under)
- busskjermen: av eller på, holdeplassene, og hvor ofte den oppdateres (se under)
- flyskjermen: av eller på, hvor langt den ser, hvor ofte den oppdateres, og om huset i midten og flyplassene skal vises
- nordlysvarselet: av eller på, og Kp-grensen som utløser det
- frontlysets styrke og tider, og en egen styrke når Kindle står til lading
- Kindle-loggen, og om Kindle skal sende den

Øverst på siden står versjonen Kindle kjører, serverens versjon, når Kindle sist meldte seg og batterinivået.

Kindle spør serveren om innstillingene ved hver vanlige oppdatering, så endringer vises innen ett intervall uten at du rører Kindle.

Innstillingene leses i denne rekkefølgen, der de siste vinner: innebygde standardverdier, `server/config.php`, innstillingssiden. På Kindle: standardverdiene i `kindle-weather.sh`, `settings.sh`, og til slutt det serveren sender. Det du lagrer på innstillingssiden ligger i `server/data/store.php`, som ikke er med i git og ikke kan leses over nettet. Glemmer du passordet, sletter du den filen og setter det opp på nytt.

**Språk**

Velg norsk eller engelsk under «Språk» på innstillingssiden. Valget gjelder både skjermene på Kindle og innstillingssiden, og farevarslene hentes på samme språk fra Meteorologisk institutt. Første gang du åpner innstillingssiden følger den språket i nettleseren. I `config.php` heter innstillingen `language`, med verdien `no` eller `en`.

De få tekstlinjene Kindle skriver selv mens den starter, og navnet i biblioteket («Værvarsel» eller «Weather»), følger språket som var valgt da du lastet ned `kindle-weather.sh`. Last ned filen på nytt hvis du vil bytte dem også, eller sett `LANGUAGE=en` i `settings.sh`.

**Skrifter**

| Nøkkel | Skrift | Preg |
| --- | --- | --- |
| `inter` | Inter | Nøytral grotesk (standard) |
| `atkinson` | Atkinson Hyperlegible | Laget for å være lett å lese på avstand |
| `poppins` | Poppins | Rund og geometrisk |
| `barlow` | Barlow Condensed | Smal, som en avgangstavle |
| `spectral` | Spectral | Med seriffer |
| `plexmono` | IBM Plex Mono | Fast bredde |

Alle skrifter fra [Google Fonts](https://fonts.google.com/) kan legges til på innstillingssiden: skriv navnet under «Legg til fra Google Fonts». Serveren laster ned en vanlig og en fet vekt én gang, lagrer dem i `server/data/fonts/`, sjekker at skriften har æ, ø og å, og velger en størrelsesfaktor ved å sammenligne bredden med Inter. Kindle har aldri kontakt med Google. Den får bare ferdige bilder. Opptil 12 kan være installert, og hver har en «Fjern»-lenke.

Vil du heller bygge inn en skrift, legger du en vanlig og en fet fontfil i `server/fonts/` og en linje i `FONTS` i `server/src/settings.php`. Tallet `scale` jevner ut hvor stor en skrift faller. Senk det hvis tekst kolliderer.

**Ikonsett**

| Nøkkel | Stil | Kilde |
| --- | --- | --- |
| `outline` | Strektegninger, tegnet i kode | dette prosjektet |
| `duotone` | De samme strekene med grå fyll | dette prosjektet |
| `yr` | Yrs offisielle symboler, i gråtoner | [Yr weather icons](https://github.com/metno/weathericons) |
| `meteocons` | Tofargede omriss | [Meteocons](https://github.com/basmilius/weather-icons) |
| `bold` | Kraftige strekikoner | [Weather Icons](https://github.com/erikflowers/weather-icons) |

Bildesettene ligger som PNG-filer i `server/icons/`. `tools/build-icons.py` bygger dem på nytt fra originalfilene.

**Renovasjon**

Under «Renovasjon» slår du på renovasjonsskjermen og varselet om henting. Skjermen åpnes med søppeldunken nederst til høyre, til venstre for buss og fly, og viser neste henting stort og de neste hentedagene under. Hentedagene kommer fra Norkart (Komtek), som står bak appen MinRenovasjon; finner du adressen din i appen, virker det her også.

- **Nøkkel:** tjenesten krever en nøkkel (`RenovasjonAppKey`) som du får fra Norkart. Den lagres bare i innstillingene dine.
- **Adressen:** søk den opp, så fylles kommunenummer, gatenavn, gatekode (adressekoden) og husnummer ut fra Kartverkets adresseregister.
- **Når varselet vises:** dagen før fra klokka du velger (16 som standard), og på hentedagen fram til klokka 12. Et farevarsel, nordlysvarsel eller lavt batteri går foran.
- **I runden:** med rundgang på kan renovasjonsskjermen ta en tur etter fanene, enten alltid, eller bare dagen før og på hentedagen.
- **Symbolene** er de nasjonale avfallssymbolene. Serveren henter dem én gang og gjør dem om til gråtoner.
- Norkart oppgir de to neste hentingene for hver avfallstype, så skjermen viser noen få hentedager fram i tid og ikke en hel kalender. Rapporten `waste.php?debug=1` viser hva Norkart svarte.

I `config.php` heter innstillingene `waste`, `waste_key`, `waste_municipality`, `waste_street`, `waste_street_code`, `waste_house`, `waste_from` og `waste_rotate` (`off`, `pickup` eller `always`).

**Buss**

Under «Buss» slår du på bussknappen og velger holdeplasser. De skrives som Entur-nummer, for eksempel `NSR:StopPlace:337`; et bart tall holder. Du finner nummeret ved å søke opp holdeplassen på [stoppested.entur.org](https://stoppested.entur.org/).

- **Navn på skjermen:** hver holdeplass kan få et eget, kortere navn på knappen og i overskriften, for eksempel «Landmannstorget» i stedet for Enturs «Skien Landmannstorget». Står feltet tomt, brukes navnet fra Entur.
- **Avvik og avlysninger:** en melding fra Entur om forsinkelser, omkjøringer eller annet som gjelder avgangene, vises i et svart bånd nederst. Innstilte avganger er strøket over i listene; fra hjemmeholdeplassen vises neste buss som faktisk går, med en melding om den innstilte.
- **Gangtid:** oppgir du hvor mange minutter det tar å gå til hjemmeholdeplassen, viser skjermen den første bussen du rekker, og «Gå om 12 min».
- **Skjul linjer:** linjenumre du aldri tar, skilt med komma.
- **I runden:** med rundgang på kan busskjermen ta en tur mellom to klokkeslett, om ønskelig bare mandag til fredag.
- **Utseende:** «Klassisk» viser klokkeslettet stort, med en prikk for sanntid. «Tavle» følger tavlene på holdeplassene: minuttene som står igjen er det store tallet, «ca» foran betyr rutetid uten sanntid, annenhver rad er skyggelagt, og ti avganger får plass i stedet for åtte.
- **Hjemmeholdeplass:** vises først, med neste buss i hver retning (hver side av veien) i stor skrift.
- **Holdeplass A og B:** hver får sin egen knapp på busskjermen og viser alle bussene som går derfra. Slår du på «Vis bare bussene mellom de to», vises fra A bare bussene som senere stopper på B, og fra B bare de som senere stopper på A; feltet «Retningen kalles» bestemmer da linjen under overskriften, for eksempel «Busser mot Skien».
- **Oppdatering:** busskjermen hentes på nytt hvert minutt mens den er åpen (30–600 sekunder), uten at hele skjermen blinker, og går tilbake til været av seg selv etter et kvarter.

I `config.php` heter innstillingene `bus`, `bus_stop`, `bus_name`, `bus_stop_a`, `bus_name_a`, `bus_toward_a`, `bus_stop_b`, `bus_name_b`, `bus_toward_b`, `bus_only_between`, `bus_style` (`classic` eller `board`), `bus_hide_lines`, `bus_walk`, `bus_rotate`, `bus_rotate_from`, `bus_rotate_to`, `bus_rotate_weekdays` og `bus_interval`. Bussrapporten, `bus.php?debug=1`, viser hva Entur svarte for hver holdeplass.

**Serverfil** (`server/config.php`, valgfri): de samme serverinnstillingene som en fil. Se `config.example.php`.

**Kindle** (`kindle-weather/settings.sh` på Kindle, valgfri): det du setter her erstatter standardverdien øverst i `kindle-weather.sh`, så en ny versjon av skriptet overskriver aldri innstillingene dine. Innstillingene merket med * erstattes av verdiene fra innstillingssiden så snart Kindle har nådd serveren.

<details>
<summary><b>Alle innstillingene i settings.sh</b></summary>

| Innstilling | Standard | Betydning |
| --- | --- | --- |
| `SERVER_URL` | | Adressen til serveren. Allerede fylt inn i filen du laster ned fra innstillingssiden |
| `INTERVAL_MIN` * | `10` | Minutter mellom oppdateringene |
| `QUIET_START`, `QUIET_END` * | `0`, `7` | Stilletid (24-timers klokke). Skjermen viser en nattskjerm og slutter å oppdatere. Sett begge til samme tall for å slå det av |
| `FULL_REFRESH_EVERY` * | `6` | Hver n-te gang skjermen tegnes (ved trykk eller vanlig oppdatering) blinker den for å fjerne skygger. De andre gangene oppdateres den stille |
| `ROTATE` * | `0` | `1` viser neste fane ved hver vanlige oppdatering, i stedet for den samme |
| `ROTATE_MIN` * | `0` | Minutter mellom fanebyttene når rundgangen er på. `0` bytter ved hver vanlige oppdatering. Hvert bytte henter et nytt bilde, så korte tider bruker mer batteri |
| `TOUCH_LOCK` * | `0` | `1` lar bare lukkeknappen reagere på berøring |
| `ROTATE_FLIGHTS` * | `0` | `1` lar flyskjermen få en tur i runden, etter den siste fanen. Krever at flyknappen er på. Er det ingen fly innen rekkevidde, hoppes turen over |
| `LIGHT_CONTROL` | `1` | La skriptet styre frontlyset. `0` lar det være i fred |
| `LIGHT_LEVEL` * | `0` | `0` holder frontlyset av hele døgnet, som sparer mest batteri. `1`–`24` slår det på med den styrken om kvelden |
| `LIGHT_FROM`, `LIGHT_TO` * | `16`, `24` | Timene lyset er på, når `LIGHT_LEVEL` er over 0 |
| `LIGHT_CHARGING` * | `10` | Lysstyrken mens Kindle står til lading. Da er lyset på hele dagen, unntatt i stilletiden. `0` gir ingen forskjell |
| `STOP_GUI` | `1` | Stopp Kindles grensesnitt mens værskjermen kjører. `0` lar det kjøre, for testing |
| `TOUCH_CONTROLS` | `1` | Faner, trykk for å oppdatere, sveip og lukkeknappen |
| `FLIGHTS` * | `1` | Vis flyknappen |
| `FLIGHT_INTERVAL_SEC` * | `30` | Sekunder mellom oppdateringene mens flyskjermen vises (30–600 på innstillingssiden) |
| `FLIGHT_FLASH_SEC` | `600` | Flyskjermen blinker bare så sjelden, for å fjerne skygger; ellers oppdateres den uten blink |
| `FLIGHT_TIMEOUT_MIN` | `15` | Gå tilbake til været av seg selv etter så mange minutter |
| `TABS`, `DEFAULT_VIEW` * | `now big graph week hours`, `now` | Hvilke skjermer som vises som faner, og hvilken som vises først |

</details>

## Ofte stilte spørsmål

**Må Kindle være jailbreaket?**
Ja. Skriptet kjører som en «scriptlet», og det krever jailbreak. [Kindle Modding Wiki](https://kindlemodding.org/) viser hvilken metode som passer for modellen din.

**Hvilke Kindle-modeller virker?**
Laget og testet på Kindle Paperwhite 4 (10. generasjon). Andre modeller med samme skjerm (1072 × 1448) skal fungere. Andre skjermstørrelser krever at oppsettet tilpasses.

**Virker det utenfor Norge?**
Varselet gjelder hele verden. Radarstripen dekker Norden, og farevarslene dekker Norge. Utenfor Norge skriver du inn koordinatene selv.

**Koster det noe?**
Nei. Prosjektet er åpen kildekode under MIT-lisens, og datakildene er åpne og krever verken konto eller API-nøkkel. Du trenger et webhotell med PHP, eller en maskin hjemme som alltid står på.

**Hvor lenge holder batteriet?**
Skjermen holder Kindle våken med Wi-Fi på, så den må stå i laderen. En modus som sover mellom oppdateringene finnes ikke ennå.

**Blir Kindle ødelagt som lesebrett?**
Nei. Ingenting endres permanent. Lukk værskjermen med krysset, eller start Kindle på nytt, så er den en vanlig Kindle igjen.

**Kan jeg få skjermene på engelsk?**
Ja. Velg språk under «Språk» på innstillingssiden.

**Hvem får vite hvor jeg bor?**
Stedet lagres bare på din egen server. [Personvern](#personvern) viser nøyaktig hva som sendes til hvem.

## Hvis noe ikke virker

Start med statusrapporten: åpne `/?view=status` på serveren. Den viser hvor lang tid en skjerm tar å tegne og hvordan siste kontakt med Meteorologisk institutt gikk, uten å røpe stedet eller kontaktadressen din.

Serveren rydder selv i mappen `server/cache/` én gang i døgnet, når Kindle henter innstillingene sine. Ruter for fly som ikke er sett på en uke, flyposisjoner eldre enn et døgn, og varsler og kart for steder du ikke lenger bruker, blir slettet. Kartene for stedet ditt beholdes. Du kan også tømme mappen for hånd når som helst; alt i den hentes på nytt ved behov.

Skriptet på Kindle fører logg i `kindle-weather/log.txt`, som du ser over USB. Den noterer hver oppdatering og hvert trykk med posisjon. Loggen er på engelsk. Ved hver oppdatering sender Kindle også de 200 nyeste linjene til din egen server, og innstillingssiden viser dem under «Kindle-logg», så du slipper USB-kabelen. Bryteren samme sted slår sendingen av. Adressen som tar imot loggen er åpen, slik som bildene, så serveren kutter teksten til 200 linjer og fjerner kontrolltegn, og siden viser den bare som ren tekst.

| Dette ser du | Sannsynlig årsak |
| --- | --- |
| «Ingen kontakt med serveren» ved første start | Skjermen viser adressen den prøvde. Er det `https://example.com/weather/`, kommer filen fra zip-filen: last den ned fra innstillingssiden i stedet. Er adressen riktig, er Wi-Fi av eller serveren nede |
| Skjermen viser «Ingen forbindelse» om morgenen | Kindle kan miste Wi-Fi i løpet av natten. Skriptet ber den koble til igjen, og slår Wi-Fi av og på hvis det ikke hjelper. Se etter linjer med `wifi:` i loggen |
| Usikker på hvilken versjon som kjører | Innstillingssiden viser serverens versjon og hvilken versjon Kindle kjører, og sier fra når de er ulike. «Ukjent» betyr at Kindle ikke har meldt fra ennå, eller kjører en fil fra før versjonsnumrene. Loggen på Kindle sier også `started (version …)` ved hver start. Lukk skjermen med krysset og start på nytt etter at du har byttet filen |
| Skjermen blinker og går tilbake til biblioteket | Værskjermen ble stoppet av et trykk til på «Værvarsel» mens den startet. Trykk én gang og vent, opptil et halvt minutt |
| «Finner ikke filen kindle/kindle-weather.sh på serveren» på innstillingssiden | Mappen `kindle` mangler på webhotellet. Last opp hele mappen `server` |
| «Værvarsel» står to ganger i biblioteket | En gammel fil ligger igjen i `documents`. Slett den du ikke bruker |
| «Ingen forbindelse» på skjermen | En oppdatering feilet. Kindle viser den lagrede kopien og prøver igjen |
| «Ingen værdata» på skjermen | Serveren får ikke kontakt med Meteorologisk institutt. Sjekk at kontakt er fylt inn |
| Radarstripen sier «Ingen radardata» | Stedet har ikke radardekning, eller forespørselen feilet |
| Trykk virker ikke | Se etter «touch controls active» i loggen. Mangler den, ble ikke berøringsskjermen funnet |
| Trykk treffer feil fane | Din Kindle melder trykk i en annen målestokk enn skjermen. Juster områdene øverst i skriptet |
| Sertifikatfeil fra curl i loggen | Kindle stoler ikke på HTTPS-sertifikatet til serveren. Bruk `http://` hvis webhotellet tilbyr det |
| Skygger bygger seg opp | Senk «Full oppfrisking» på innstillingssiden |
| «Ingen avganger å vise» på busskjermen | Teksten under sier hvorfor: ingen kontakt med Entur, ukjent holdeplass, eller ingen busser de neste timene. Åpne `bus.php?debug=1` for å se svaret fra Entur |
| «Får ikke kontakt med flytjenesten» | Serveren når ikke adsb.lol eller adsb.fi. Skjermen prøver igjen ved neste oppdatering |
| Flykartet har land der det skal være vann, eller omvendt | Silhuetten lages ut fra fargene i kartet. Juster `WATER_BLUENESS` i `src/flightmap.php` og slett filene som begynner med `map_` i `cache` |
| Flykartet viser bare en grov kystlinje | Serveren fikk ikke hentet kartet fra Kartverket eller OpenStreetMap. Den prøver igjen etter seks timer. Utenfor Norden er reservekystlinjen svært grov |
| Glemt passordet | Slett `data/store.php` på serveren og sett det opp på nytt |

## Slik virker det

```
Meteorologisk institutt  ──JSON──▶  PHP-server  ──PNG──▶  Kindle
(api.met.no)                        (server/)             (kindle-weather.sh)
```

1. Kindle ber serveren om en skjerm, for eksempel `/?view=graph&batt=84&x=1`.
2. Serveren laster ned varselet fra Meteorologisk institutt, eller bruker den lagrede kopien til MET sier at den er utløpt.
3. Serveren tegner skjermen som en PNG på 1072 × 1448 punkter i 8-biters gråtoner og sender den tilbake.
4. Kindle viser bildet med det innebygde verktøyet `eips`, og venter på neste oppdatering eller et trykk.

Kindle tegner ingenting selv. Alt det visuelle ligger på serveren, så du endrer en skjerm ved å redigere PHP, og Kindle viser den ved neste oppdatering.

## Utvikling

### Mappene i prosjektet

<details>
<summary><b>Vis hele mappetreet</b></summary>

```
server/                     bildeserveren (last opp denne mappen)
  index.php                 inngangen: én forespørsel inn, én PNG ut
  admin.php                 innstillingssiden, beskyttet med passord
  flights.php               flyskjermen «Fly over oss», som egen inngang
  bus.php                   busskjermen, som egen inngang
  waste.php                 renovasjonsskjermen, som egen inngang
  config.example.php        mal for den valgfrie config.php (ikke i git)
  fonts/                    skriftene, med lisensene sine
  icons/                    ikonsettene med lisenser
  map/                      for flyskjermen: flyplasser, flyselskaper, og grove kystlinjer (Norden og verden) som reserve for kartet
  src/
    bootstrap.php           laster koden og innstillingene
    i18n.php                språk: oversetter tekstene, datoer og tall
    lang/                   de engelske tekstene (en.php for skjermene, admin.en.php for innstillingssiden)
    settings.php            innstillinger: standardverdier, kontroll, lagring
    fonts.php               skriftlisten og nedlasting fra Google Fonts
    flights.php             flydata: fly i nærheten, ruter, hvilket fly som er valgt
    bus.php                 bussavganger fra Entur, og hvilken holdeplass som vises
    waste.php               hentedager for avfall fra Norkart, og avfallssymbolene
    flightmap.php           kartet under flyene: Kartverket i Norge, OpenStreetMap ellers, kystlinje som reserve
    setup.php               sjekk av webhotellet og Kindle-filen med adressen fylt inn
    app.php                 gangen i en forespørsel: les spørringen, hent data, velg skjerm
    met.php                 henter fra Meteorologisk institutt og NOAA, med mellomlager
    model.php               gjør METs JSON om til «modellen» skjermene leser
    weather.php             hjelpere: symbolnavn, formatering, vindavkjøling, månefase
    Canvas.php              tegneflaten: former, tekst, ikoner, PNG
    layout.php              felles deler: topp, bunn, faner, bannere, rader
    chart.php               meteogrammet
    views.php               listen over faner og skjermer
    views/                  én fil per skjerm
  kindle/                   det som kjører på Kindle (innstillingssiden deler det ut)
    kindle-weather.sh           skriptet; kopieres til mappen documents på Kindle
    settings.example.sh     mal for en valgfri settings.sh på Kindle
    Probe.sh                rapporterer hva Kindle støtter av hvilemodus (endrer ingenting)
tools/
  preview.php               tegner alle skjermene med eksempeldata
  sample-data.php           eksempeldataene den bruker
  build-icons.py            gjør de nedlastede ikonsettene om til PNG
  build-coast.py            lager den grove kystlinjen i server/map/
  build-airports.py         lager listen over flyplasser i server/map/
  build-airlines.py         lager listen over flyselskaper i server/map/
docs/screenshots/           bildene i denne filen
```

</details>

### Forhåndsvis uten Kindle

```
php tools/preview.php
```

Dette tegner alle skjermene med oppdiktet vær til `docs/screenshots/`, uten å kontakte Meteorologisk institutt og uten å lese `config.php`. Kjør det etter at du har endret en skjerm for å se resultatet. Oppgi et mappenavn for å skrive bildene et annet sted. `php tools/preview.php docs/screenshots/en outline inter en` tegner dem på engelsk.

For å prøve den ekte serveren lokalt kjører du `php -S localhost:8000 -t server` og åpner `http://localhost:8000/?view=now&x=1`.

### Slik er en skjerm bygget

En skjerm er en funksjon som får modellen og gir tilbake en PNG. Et nedstrippet eksempel:

```php
function render_big(array $m, array $req, array $config): string
{
    $c = new Canvas($config['width'], $config['height'], $config['font_dir']);
    draw_header($c, $m['place'], $m['date'], $req['batt'], $req['touch']);
    $c->text($m['temp'], 536, 622, 520, 'Bold', INK, 'center');
    draw_footer($c, $m['updated'], $req['touch'], 'big', $m['stale']);
    return $c->png();
}
```

- `$m` er modellen: alt som er verdt å vise, ferdig formulert på norsk. Feltene står øverst i `src/model.php`.
- `$req` er forespørselen: batterinivå, om trykkflatene skal tegnes, og så videre.
- `Canvas` plasserer alt i skjermpunkter. Tekst plasseres etter midten av de store bokstavene, så den er lett å stille på linje med ikoner.

Oppsettet er håndplasserte koordinater, ikke en layoutmotor. Hver skjermfil starter med en kort beskrivelse av hva som står hvor.

### Legg til en fane

1. Kopier en fil i `server/src/views/` og skriv funksjonen `render_<navn>()`.
2. Legg den til i `TAB_LABELS` og `SCREENS` i `server/src/views.php`.
3. Slå den på under «Faner» på innstillingssiden. Kindle får fanelisten fra serveren.

Fanelinjen deler bredden likt, så Kindle regner ut hvilken fane som ble trykket ut fra antallet faner alene.

### Vis mer data

1. Finn feltet i svaret fra Meteorologisk institutt. [Datamodellen](https://api.met.no/doc/locationforecast/datamodel) viser hva som finnes.
2. Les det i `flatten_timeseries()` i `src/model.php` og legg det til modellen i `build_model()`.
3. Tegn det i en skjerm.

### Språk og oversettelser

Tekstene i koden er norske. Funksjonen `t()` i `server/src/i18n.php` slår dem opp i `server/src/lang/en.php` når språket er engelsk, og gir teksten uendret tilbake hvis den ikke står der. Legger du til en ny tekst på en skjerm, skriver du `t('Ny tekst')` og legger den engelske varianten i `en.php`. Setninger som settes sammen av flere deler, oversettes del for del, og delene beholder mellomrommene sine. Datoer lages med `date_text()`, og desimaltegnet kommer fra `decimal_mark()`.

Innstillingssiden er skrevet på norsk i `admin.php`. For engelsk byttes de faste tekstene ut på vei til nettleseren, etter listen i `lang/admin.en.php`. Et nytt språk trenger en ny fil ved siden av `en.php`, en linje i `LANGUAGES` og et par tilpasninger i `i18n.php`.

### Trykkflatene

Kindle avgjør hva et trykk betyr ut fra faste områder på skjermen: hjørnet med lukkeknappen, fanelinjen og øvre halvdel. En finger som flytter seg mer enn `SWIPE_MIN` punkter opp eller ned regnes som et sveip. Tallene står øverst i `server/kindle/kindle-weather.sh` og må stemme med det serveren tegner (`TAB_TOP` i `src/layout.php` og lukkeknappen i `draw_header()`). Flytter du det ene, må du endre begge.

### Flyskjermen

`server/flights.php` er en egen inngang som tegner «Fly over oss». Den henter flyene innen rekkevidde fra et åpent ADS-B-nettverk (adsb.lol, med adsb.fi som reserve), slår opp ruten til det valgte flyet, og legger alt oppå et kart.

- **Kartet:** en silhuett av land og vann, uten veier og navn. Den lages én gang per sted av et vanlig kart: alt kartet farger blått (sjø, innsjøer, brede elver) blir hvitt, resten lysegrått, og bildet lagres i `cache`. I Norge brukes Kartverkets topografiske kart. Utenfor Norge, og der Kartverkets kart har hull fordi stedet ligger ved grensen, brukes OpenStreetMap. Får serveren ikke tak i noen av dem, tegner den en grov kystlinje fra Natural Earth (`map/coast.json` for Norden, `map/coast-world.json` for resten av verden) og prøver igjen etter seks timer. Grensen for hva som regnes som blått er `WATER_BLUENESS` i `src/flightmap.php`. En annen kartkilde kan settes som `map_tiles` i `config.php`, med `%1$d` for zoom, `%2$d` for kolonne og `%3$d` for rad.
- **Retningen:** rutedatabasene har ofte bare én av de to retningene for et kallesignal. Et fly som stiger bort fra «målet», synker mot «avgangsstedet» eller flyr motsatt vei midt på ruten, vises derfor med ruten snudd. Flyrapporten (`flights.php?debug=1`) sier fra når en rute er snudd.
- **Flybanen:** den stiplede pilen viser hvor det valgte flyet havner hvis det holder kursen. Den grå linjen med prikker viser hvor det har fløyet. Flytjenestene oppgir bare hvor et fly er nå, så sporet er de posisjonene serveren selv har sett (`flight_tracks.json` i mellomlageret). Det begynner derfor når flyet først dukker opp på kartet ditt, og vokser for hver oppdatering.
- **Flyselskapet:** navnet kommer fra rutedatabasen når den oppgir det, ellers fra de tre første bokstavene i kallesignalet, slått opp i en kort liste i `src/flights.php` og deretter i `server/map/airlines.json`.
- **Tidene:** «dro for ca. … siden» og «lander om ca. …» er anslag. Ingen åpne kilder oppgir virkelige avgangs- og ankomsttider, så de regnes ut fra avstanden flyet har lagt bak seg og har igjen, med vanlig marsjfart for flytypen (`flight_times()`).
- **Ruten:** to åpne rutedatabaser spørres, først adsb.lol, så adsbdb.com. Flyselskapene bruker kallesignaler om igjen, så svarene kan være utdaterte. Derfor vises en rute bare når den kan stemme med hvor flyet er og hvilken vei det flyr (`route_is_plausible()`). Ellers står det «Ruten er ikke kjent».
- **Flyplasser:** store og mellomstore flyplasser innen rekkevidde merkes på kartet med en liten svart firkant og koden sin, for eksempel TRF for Torp. Listen ligger i `server/map/airports.json`.
- **Rekkevidde:** knappene til høyre for kartet (25, 50, 100 og 200 km, pluss rekkevidden fra innstillingene hvis den er en annen) bytter hvor stort område kartet viser. Valget står til du velger noe annet eller endrer rekkevidden på innstillingssiden. Første gang en rekkevidde brukes, lager serveren kartet for den, så det bildet kan ta noen sekunder lenger. Knappene vises ikke når berøring er låst.
- **Trykk:** Kindle sender posisjonen til trykket (`?tap=x,y`). Serveren husker hvor hvert fly ble tegnet sist og velger det nærmeste. Valget står til flyet er ute av rekkevidde eller skjermen åpnes på nytt.
- **Tegningene:** flyene tegnes sett ovenfra som fjorten familier av virkelige fly (A320, Boeing 737, langdistansefly med to og fire motorer, regionale jetfly, jetfly med motorer bak, forretningsjet, ATR, Dash 8, små tomotors propellfly, firemotors transportfly, småfly, jagerfly og helikopter), i riktige proporsjoner og riktig størrelse i forhold til hverandre. `AIRCRAFT_SHAPES` i `src/flights.php` sier hvilken tegning hver flytype får, og målene står i `AIRCRAFT` i `src/Canvas.php`. Ukjente typer gjettes ut fra størrelsesklasse, fart og høyde. Flyet du har valgt, tegnes større og med en ring rundt.

## Kjente begrensninger

- Skjermen holder Kindle våken med Wi-Fi på, så den må stå i laderen. En modus som sover mellom oppdateringene finnes ikke ennå.
- Etter at værskjermen lukkes, kan Kindle vise «Application Error» én gang. Lukk meldingen. Kindle virker som normalt etterpå.
- Testet på én enhet, en Paperwhite 4. Skjermstørrelse, berøring, sveip og frontlys kan oppføre seg annerledes på andre modeller.
- En skrift fra Google Fonts får en automatisk størrelsesfaktor. Uvanlig brede eller høye skrifter kan likevel kollidere et sted. Se på forhåndsvisningen etter at du har lagt til en.
- Nordlysvarselet er en grov pekepinn. Kp er ett tall for hele kloden, varslet i steg på tre timer. Standardgrensen 5 passer for Sør-Norge, og nordlyset kan likevel utebli, eller dukke opp en natt uten varsel. Lesingen av NOAAs data er skrevet etter dokumentasjonen og ikke prøvd mot den ekte tjenesten ennå.
- Flyskjermen viser bare fly som frivillige mottakere i nærheten fanger opp, så lavtflygende småfly og helikoptre kan mangle. Ruten finnes ikke for alle fly, og ruter som ikke kan stemme med hvor flyet er og hvilken vei det flyr, vises ikke. Tidene på flyskjermen er anslag og kan bomme med ti minutter eller mer. Silhuetten utenfor Norge lages av OpenStreetMap og er ikke prøvd mot det ekte kartet ennå.
- Mappene `cache` og `data` er stengt for besøkende med `.htaccess`-filer, som bare Apache-lignende servere følger. På nginx må de to mappene stenges i serveroppsettet.
- Innstillingssiden har ett passord og ingen brukerkontoer. Bruk HTTPS.
- Lesingen av radar- og farevarseldata fra Meteorologisk institutt er skrevet etter dokumentasjonen og lite brukt i praksis så langt. Det samme gjelder stedssøket mot Kartverket.

## Personvern

- Stedet og kontaktadressen din lagres bare på din egen server.
- Kontaktadressen sendes bare til Meteorologisk institutt.
- Stedssøket går fra nettleseren din rett til Kartverket.
- Varselet om søppelhenting sender adressen (kommunenummer, gatenavn, gatekode og husnummer) og nøkkelen til Norkart, og henter avfallssymbolene derfra. Det skjer bare når varselet er slått på.
- Busskjermen sender numrene på holdeplassene du har valgt til Entur, sammen med navnet på programmet (`kindleweathernorway-busscreen`). Verken stedet ditt eller kontaktadressen sendes. Slår du av bussknappen, og ingen åpner `bus.php`, skjer ikke dette.
- Flyskjermen sender koordinatene dine (avrundet til fire desimaler) til adsb.lol eller adsb.fi for å spørre etter fly i nærheten, kallesignalet til det valgte flyet til adsb.lol og adsbdb.com, og ber Kartverket (i Norge) eller OpenStreetMap (ellers) om kartet rundt stedet ditt, én gang per sted. Kontaktadressen sendes ikke til noen av dem. Slår du av flyknappen, og ingen åpner `flights.php`, skjer ingenting av dette.
- Kindle snakker bare med din egen server.

## Takk til

- Værdata fra [Meteorologisk institutt](https://api.met.no/), lisensiert under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). Skjermen krediterer dem på hver skjerm, slik vilkårene ber om.
- Stedssøk: [Kartverkets](https://www.kartverket.no/api-og-data) åpne adresse- og stedsnavnregistre.
- Hentedager og avfallssymboler: [Norkart](https://www.norkart.no/) (Komtek, MinRenovasjon).
- Bussavganger: [Entur](https://developer.entur.no/), under Norsk lisens for offentlige data (NLOD).
- Flydata: [adsb.lol](https://adsb.lol/) og [adsb.fi](https://adsb.fi/), drevet av frivillige med egne mottakere. Ruter fra adsb.lol og [adsbdb.com](https://www.adsbdb.com/).
- Flykart: silhuetten lages av det topografiske kartet fra [Kartverket](https://www.kartverket.no/api-og-data) (CC BY 4.0) i Norge og av kartet fra [OpenStreetMap](https://www.openstreetmap.org/copyright) (© OpenStreetMap-bidragsyterne, ODbL) ellers, med kystlinje fra [Natural Earth](https://www.naturalearthdata.com/) (fritt å bruke) som reserve.
- Flyplasser: [OurAirports](https://ourairports.com/) (fritt å bruke).
- Flyselskaper: [OpenFlights](https://openflights.org/data) sin flyselskapsdatabase. Filen `server/map/airlines.json` er et utdrag av den og har samme lisens, Open Database License (ODbL), ikke MIT som resten av prosjektet.
- Nordlysvarsel: Kp-varsel fra [NOAA Space Weather Prediction Center](https://www.swpc.noaa.gov/). Kontaktadressen sendes ikke til NOAA.
- Skrifter: [Inter](https://rsms.me/inter/), [Atkinson Hyperlegible](https://www.brailleinstitute.org/freefont/), [Poppins](https://github.com/itfoundry/Poppins), [Barlow](https://github.com/jpt/barlow), [Spectral](https://github.com/productiontype/Spectral) og [IBM Plex](https://github.com/IBM/plex), alle under SIL Open Font License. Lisenstekstene ligger i `server/fonts/`.
- Ikoner: [Yr weather icons](https://github.com/metno/weathericons) fra NRK og Meteorologisk institutt (MIT), [Meteocons](https://github.com/basmilius/weather-icons) av Bas Milius (MIT) og [Weather Icons](https://github.com/erikflowers/weather-icons) av Erik Flowers (SIL OFL). Lisenstekstene ligger i hver mappe under `server/icons/`.
- Jailbreak og støtte for «scriptlets» fra miljøet rundt [Kindle Modding](https://kindlemodding.org/).

## Lisens

MIT. Se [LICENSE](LICENSE). Unntaket er `server/map/airlines.json`, som er et utdrag av OpenFlights og følger Open Database License (ODbL).
