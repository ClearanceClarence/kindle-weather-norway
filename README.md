<p align="center">
  <img src="docs/social-preview.png" width="860" alt="mist: three Kindles showing the weather, bus departures and flights overhead">
</p>

<h1 align="center"><img src="docs/logo.svg" width="40" height="40" alt="" align="top"> mist</h1>

<p align="center">
  <b>An old Kindle, turned into an always-on weather display.</b><br>
  Forecast from MET Norway, weather alerts, aurora, bus departures, waste pickup and the aircraft over your house, drawn for e-ink.
</p>

<p align="center">
  <img alt="PHP 8.1 or newer" src="https://img.shields.io/badge/PHP-8.1%2B-1f4e6b?style=flat-square&labelColor=557080">
  <img alt="Kindle Paperwhite 4" src="https://img.shields.io/badge/Kindle-Paperwhite%204-1f4e6b?style=flat-square&labelColor=557080">
  <img alt="Data from MET Norway" src="https://img.shields.io/badge/data-MET%20Norway-1f4e6b?style=flat-square&labelColor=557080">
  <img alt="English and Norwegian" src="https://img.shields.io/badge/languages-English%20%C2%B7%20norsk-1f4e6b?style=flat-square&labelColor=557080">
  <img alt="MIT license" src="https://img.shields.io/badge/license-MIT-1f4e6b?style=flat-square&labelColor=557080">
</p>

<p align="center">
  <a href="#quick-start"><b>Quick start</b></a> ·
  <a href="#screens">Screens</a> ·
  <a href="#configuration">Configuration</a> ·
  <a href="#faq">FAQ</a> ·
  <a href="#troubleshooting">Troubleshooting</a> ·
  <a href="#development">Development</a>
</p>

<table>
  <tr>
    <td><img src="docs/screenshots/en/now.png" width="170" alt="Kindle weather screen: current conditions, rain for the next 90 minutes and the hours ahead"></td>
    <td><img src="docs/screenshots/en/big.png" width="170" alt="Kindle weather screen with one large temperature, readable from a distance"></td>
    <td><img src="docs/screenshots/en/graph.png" width="170" alt="Meteogram on a Kindle: temperature, precipitation and wind for the next 24 hours"></td>
    <td><img src="docs/screenshots/en/week.png" width="170" alt="Seven-day forecast on a Kindle"></td>
    <td><img src="docs/screenshots/en/hours.png" width="170" alt="Hour-by-hour forecast on a Kindle"></td>
  </tr>
  <tr>
    <td align="center"><b>Now</b><br>everything on one screen</td>
    <td align="center"><b>Big</b><br>readable across the room</td>
    <td align="center"><b>Graph</b><br>the next 24 hours</td>
    <td align="center"><b>Week</b><br>seven days ahead</td>
    <td align="center"><b>Hours</b><br>hour by hour, three pages</td>
  </tr>
</table>

## Overview

**mist** is a self-hosted weather station for e-ink (the repository keeps its first name, `kindle-weather-norway`). A small PHP server draws the forecast from [MET Norway](https://api.met.no/) (the Norwegian Meteorological Institute, the data behind Yr) as a grayscale picture, and a script on a jailbroken Kindle fetches that picture every ten minutes and shows it full screen.

- **No app, no account, no API key** for the weather. You host the server; the Kindle talks only to it.
- **Nothing to edit.** Setup happens in the browser, apart from copying one file to the Kindle.
- **English or Norwegian** on every screen and on the settings page.

The forecast works worldwide. The 90-minute precipitation radar covers the Nordics; weather alerts, bus departures and waste pickup cover Norway.

## Contents

- [Features](#features)
- [Screens](#screens)
- [Requirements](#requirements)
- [Quick start](#quick-start)
- [Using the display](#using-the-display)
- [Configuration](#configuration)
- [FAQ](#faq)
- [Troubleshooting](#troubleshooting)
- [How it works](#how-it-works)
- [Development](#development)
- [Known limitations](#known-limitations)
- [Privacy](#privacy)
- [Credits](#credits) and [license](#license)

## Features

### Weather

- **Five uncluttered screens** behind the tabs at the bottom: Now, Big, Graph, Week and Hours.
- **Current conditions** with wind direction and gusts, sunrise and sunset, and the UV index. Dry hours and days show no precipitation figures, so what is actually coming stands out.
- **Radar strip** that shows whether precipitation is on its way in the next 90 minutes.
- **24-hour meteogram** with temperature, "feels like", precipitation and wind. Precipitation hangs as bars under the plot, with amount and chance only where there is any.
- **Twilight in the graph.** The hours with the sun down are shaded in three steps, darker the lower the sun: civil twilight, nautical twilight, and night. A light summer night looks different from a dark winter one.

### Notices

- **Weather alerts from MET Norway** as a banner and a warning triangle. A tap opens the whole alert: level, period, area, what is expected, advice and consequences.
- **Aurora notice** on Now when NOAA forecasts enough geomagnetic activity (Kp) during the dark hours of the next day, with a remark when the forecast says cloudy.
- **Waste pickup banner** the evening before and the morning of a pickup, such as "Paper and Plastic collected tomorrow".
- **Trouble, said plainly:** low battery, or a forecast that has gone stale. If the Kindle loses its connection, it shows the last known forecast with the hours ahead and keeps trying.

### Bus departures

- **A bus screen** for your stop in both directions: the next bus in large type, with the four after it.
- **Two more stops**, each with its own button: every bus leaving it, or only the buses that go on to the other one. Handy for the way home from two towns or terminals.
- **Realtime where it exists**, with canceled departures, disruption notices and a "leave in 12 min" hint based on your walk to the stop. Times come from [Entur](https://developer.entur.no/), which covers all of Norway.
- **Two looks:** a classic list, or a board modeled on the departure boards at the stops.

### Waste pickup

- **A screen of its own** with the next pickup in large type, the national waste symbols, and the pickup days after it.
- For the Norwegian municipalities that use the app MinRenovasjon (Norkart).

### Flights overhead

- **A live map of the aircraft nearby.** Tap one to see the airline, the route, roughly how long it has flown and has left, altitude, speed and aircraft type.
- **The flight path:** where the aircraft has been, and where it is heading if it holds its course.
- **Fourteen silhouettes** of real aircraft families, from the A320 and Boeing 737 to turboprops, light aircraft, fighters and helicopters, in true proportions.
- **Range of your choice:** 25, 50, 100 or 200 km, refreshed as often as every 30 seconds.

### Made for a screen that is always on

- **Quiet hours** with a calm night screen in white on black: the moon, the coming day, and when it gets light and dark.
- **Refreshes without the flash**, and the front light off to spare the battery. On the charger, the light can stay on all day.
- **Rotation and touch lock:** the display can step through the tabs and the other screens on its own, as a pure information board.
- **One bottom bar on every screen:** the weather tabs in words, then icons for waste, bus and flights.

### Run from the browser

- **A password-protected settings page** with a preview that follows your choices before you save. The Kindle picks up changes by itself.
- **The Kindle's log on the settings page**, so you can see what it is doing without a USB cable.
- **Six built-in typefaces**, any family from Google Fonts on demand, and five icon sets.
- **Units, clock and date format of your choice:** °C or °F; m/s, km/h, mph or knots; mm or inches; 24 or 12 hours; any date format.

## Screens

<table>
  <tr>
    <td><img src="docs/screenshots/en/bus.png" width="215" alt="Bus departures on a Kindle: the next bus from the home stop in both directions"></td>
    <td><img src="docs/screenshots/en/waste-screen.png" width="215" alt="Waste pickup screen on a Kindle with the next pickup and the waste symbols"></td>
    <td><img src="docs/screenshots/en/flights-tapped.png" width="215" alt="Flight map on a Kindle: aircraft overhead with route, altitude and speed for the selected one"></td>
    <td><img src="docs/screenshots/en/farevarsel.png" width="215" alt="A weather alert from MET Norway shown in full on a Kindle"></td>
  </tr>
  <tr>
    <td align="center"><b>Bus</b><br>the next departures, live</td>
    <td align="center"><b>Waste pickup</b><br>what goes out, and when</td>
    <td align="center"><b>Flights overhead</b><br>tap an aircraft for its route</td>
    <td align="center"><b>Weather alert</b><br>the whole alert from MET</td>
  </tr>
  <tr>
    <td><img src="docs/screenshots/en/night.png" width="215" alt="Night screen on a Kindle in white on black with the moon phase"></td>
    <td><img src="docs/screenshots/en/aurora.png" width="215" alt="Aurora notice on the weather screen"></td>
    <td><img src="docs/screenshots/en/waste.png" width="215" alt="Waste pickup banner on the weather screen"></td>
    <td><img src="docs/screenshots/en/offline.png" width="215" alt="The screen a Kindle shows when it has lost its connection"></td>
  </tr>
  <tr>
    <td align="center"><b>Night</b><br>calm screen during quiet hours</td>
    <td align="center"><b>Aurora</b><br>a banner when Kp is high enough</td>
    <td align="center"><b>Pickup banner</b><br>the evening before</td>
    <td align="center"><b>No connection</b><br>the last forecast, still useful</td>
  </tr>
</table>

More: [bus board](docs/screenshots/en/bus-list.png) · [flights](docs/screenshots/en/flights.png) · [empty sky](docs/screenshots/en/flights-empty.png) · [alert banner](docs/screenshots/en/alert.png) · [low battery](docs/screenshots/en/low-battery.png) · [closing](docs/screenshots/en/closing.png). The same screens in Norwegian are in [docs/screenshots](docs/screenshots).

**The settings page** opens on a front page with the Kindle's status and the screens on the wall. Every other tab has a preview beside the settings, which follows your choices before you save:

![The settings page, called mist: the front page with the Kindle's status, the screens on the wall, and the main settings at a glance](docs/screenshots/en/admin.png)

## Requirements

| | |
| --- | --- |
| **A jailbroken Kindle** | Built and tested on a Kindle Paperwhite 4 (10th generation), firmware 5.18.1. Other models with the same screen (1072 × 1448) should work; other screen sizes need the layout adapted. |
| **A web host with PHP 8.1 or newer** | With the extensions `gd` (with FreeType), `zlib` and `openssl`, which most ordinary hosts have. The Kindle must be able to reach the server, and the server must be able to fetch data over HTTPS. A PC or Raspberry Pi at home works too. |
| **Power** | The display keeps the Kindle awake with Wi-Fi on, so it has to stay on the charger. |

## Quick start

### 1. Jailbreak the Kindle

Follow the guide on the [Kindle Modding Wiki](https://kindlemodding.org/), which tells you the method for your model and firmware. The project needs support for "scriptlets", which today's jailbreaks have, and automatic updates must be blocked so the jailbreak survives.

### 2. Put the server online

1. Download the project (the green "Code" button on GitHub, then "Download ZIP") and unpack it.
2. Upload the contents of the `server` folder to a folder on your web host.
3. Open `admin.php` in a browser **right away**, for example `https://example.com/weather/admin.php`, and choose a password. Whoever opens the page first decides the password, so do not leave a new installation without one.
4. Under **Location**, search for your address or a place name and pick the right hit. The search uses the open registers of Kartverket, the Norwegian mapping authority, and knows every Norwegian address. Outside Norway, type the coordinates or press "Use my location".
5. Under **Contact**, on the same tab, enter your email address or website. MET Norway requires everyone who fetches data to identify themselves, and may block those who do not. It is sent to them only.
6. Press "Save settings". The preview should now show your forecast.

If the web host is missing something, the top of the page says what needs fixing.

### 3. Put it on the Kindle

1. Open the **Kindle** tab on the settings page and, under "Put it on the Kindle", press "Download kindle-weather.sh". Your server's address is already written into the file, and is shown under the button so you can check it.
2. Connect the Kindle to a computer with USB and copy the file to the `documents` folder.
3. Eject the Kindle, turn on Wi-Fi, and tap **once** on "Weather" in the library.

The library stays on screen while the Kindle fetches the first picture, which can take up to half a minute. A second tap on "Weather" stops it again, so tap once and wait.

That is all. Everything else is changed on the settings page, and the Kindle picks the changes up by itself.

> [!IMPORTANT]
> Use the file from the download button, not the one in the zip file. The copy in `server/kindle/` has an example address (`https://example.com/weather/`) and will not reach your server until the address is replaced. To use it anyway, see [Setting it up by hand](#setting-it-up-by-hand).

<details>
<summary><b>What goes where</b></summary>

**On the web host:** the whole contents of the `server` folder, including the subfolder `kindle`. The download button reads `kindle/kindle-weather.sh` from there and fills in the address; without that folder you get the message "Cannot find the file kindle/kindle-weather.sh on the server".

**On the Kindle** (as it looks over USB):

```
documents/
  kindle-weather.sh       the script; the only file you copy yourself
kindle-weather/           made by the script the first time it runs
  log.txt                 log of refreshes and taps
  settings.sh             optional: your own settings (see "Setting it up by hand")
  server-settings.txt     the settings the Kindle last fetched from the server
  weather.png  and more   the pictures on screen
```

Nothing else from the project goes on the Kindle. `tools/`, `docs/` and this README belong in the project only.

**Two common mistakes:**

- `settings.sh` placed in `documents`. It is not read there, and it turns up in the library as something to launch. It belongs in `kindle-weather`.
- `kindle-weather.sh` copied straight from the zip file. It then stops with "No contact with the server" and shows the example address.

</details>

<details>
<summary><b>Updating to a new version</b></summary>

Versions are named `v` and the release date, such as `v20261116`. A second release on the same day gets `.2` at the end. The server carries the number of the latest release (`APP_VERSION` in `server/src/bootstrap.php`). The Kindle script carries the number of the release it last changed in (`SCRIPT_VERSION`), so the file on the Kindle only needs replacing when the settings page says the versions differ.

1. Close the weather display on the Kindle with the cross.
2. Upload the whole `server` folder again. Your settings live in `data/` and are not overwritten.
3. If the script has changed, download `kindle-weather.sh` from the settings page again and copy it to `documents`. When in doubt, do it anyway.

</details>

<details>
<summary><b>Without a web host</b></summary>

A computer at home that is always on can be the server, for example a Raspberry Pi with PHP installed:

```
php -S 0.0.0.0:8000 -t server
```

Then open `http://<the computer's address>:8000/admin.php` from another device on the same network, and continue from step 3 under "Put the server online".

</details>

<details>
<summary id="setting-it-up-by-hand"><b>Setting it up by hand</b></summary>

What the steps above do for you, if you prefer files:

- **Server:** copy `server/config.example.php` to `server/config.php` and fill it in. The settings page wins over the file.
- **Kindle:** copy `server/kindle/kindle-weather.sh` to `documents`. Then make a folder named `kindle-weather` at the top level of the Kindle, beside `documents`, and put a file named `settings.sh` there with this line, using your own address:

  ```
  SERVER_URL="https://example.com/weather/"
  ```

  `server/kindle/settings.example.sh` is a template with more settings. What `settings.sh` says wins over what the script says, so this also works with a downloaded file. Keep Unix line endings (LF): edit with VS Code or Notepad++, not Notepad.
- **First test on an untried Kindle model:** set `STOP_GUI=0` in `settings.sh`. The Kindle's own interface then keeps running, so you can stop the display by tapping "Weather" again, even if taps on the screen do not work on your model.

</details>

## Using the display

| To | Do this |
| --- | --- |
| **Change screen** | Tap a tab at the bottom. The Kindle remembers the choice. |
| **Open bus, waste pickup or flights** | Tap its icon at the right end of the bottom bar. The open screen is the black one. Tap a tab to go back to the weather. |
| **Refresh now** | Tap the upper half of the screen. |
| **Page through the hours** | On Hours, swipe up for the next eight hours and down for the previous. A tap on the lower half goes to the next page. |
| **Read a weather alert** | Tap the banner (on Now and Big) or the place name with the warning triangle. With several alerts, swipe or tap to page. The line at the bottom leads back to the weather. |
| **Look at an aircraft** | On the flight screen, tap an aircraft on the map. The buttons beside the map change the range. |
| **Close** | Tap the faint cross in the top right corner. The Kindle shows a goodbye screen while its own interface starts again, which takes about half a minute. |

The bus, waste and flight screens go back to the weather by themselves after a quarter of an hour.

- **Rotation:** with "Switch to the next tab at every refresh" on, the display shows the tabs in turn. The bus, waste and flight screens can take a turn too. A tap on a tab works as before, and the rotation carries on from there.
- **Touch lock:** for a display that hangs untouched, "Lock touch" leaves only the close button working, and the bottom bar is not drawn.

If the display stops responding, hold the power button for about 40 seconds until the Kindle restarts. Nothing is changed permanently: after a restart it is an ordinary Kindle again.

## Configuration

The **settings page** (`admin.php` on the server) is the easiest place to change anything. It is protected by a password and covers:

| Tab | What it holds |
| --- | --- |
| **Overview** | The weather now, when the Kindle last checked in, its battery level, both versions, and shortcuts to the main settings |
| **Language and units** | English or Norwegian, the date format, 24- or 12-hour clock, units, and wind arrows |
| **Location** | Place name and coordinates, and the contact address sent to MET Norway |
| **Display** | Six built-in typefaces, Google Fonts, and five icon sets |
| **Tabs** | Which tabs are shown, which comes first, rotation, and the touch lock |
| **Refresh** | How often the screen refreshes, quiet hours, how often it flashes fully, and the front light |
| **Flights** | On or off, range, refresh interval, and whether home and airports are marked |
| **Bus** | On or off, the stops, look, rotation, and refresh interval |
| **Waste pickup** | On or off, key, address, when the banner appears, and rotation |
| **Aurora** | On or off, and the Kp level that triggers the notice |
| **Kindle** | The file for the Kindle, and the Kindle's newest log lines |
| **Password** | A new password for the page |

The bar at the top says whether the Kindle has checked in lately, with its battery level. That needs the log upload, which is switched on under **Kindle**.

The Kindle asks the server for its settings at every ordinary refresh, so changes show within one interval without touching the Kindle.

**Where settings come from**, later ones winning: built-in defaults, `server/config.php`, the settings page. On the Kindle: the defaults in `kindle-weather.sh`, `settings.sh`, and last what the server sends. What you save on the settings page is kept in `server/data/store.php`, which is not in git and cannot be read over the web. If you forget the password, delete that file and set it up again.

### Language, clock, date and units

Choose English or Norwegian under **Language and units**. The choice applies to the screens on the Kindle and to the settings page, and weather alerts are fetched from MET Norway in the same language. The first time you open the settings page, it follows the browser's language. In `config.php` the setting is `language`, with the value `en` or `no`.

- **Date:** pick a ready-made format for the date at the top of the screens, or write your own as a PHP `date()` format, the way WordPress does: `l j. F Y` gives "Monday 30. November 2026". Weekdays and months follow the language.
- **Clock:** 24 hours, or 12 hours with am/pm, on every screen.
- **Units:** °C or °F; wind in m/s, km/h, mph or knots; precipitation in mm or inches.
- **Wind arrows:** plain, or with feathers that show the strength on every screen, as on a meteorologist's wind barb: a short feather for 2.5 m/s, a long one for 5 m/s and a flag for 25 m/s. In `config.php` the setting is `wind_arrows`, with the value `plain` or `feathers`.

The few lines of text the Kindle writes itself while starting, and its name in the library ("Weather" or "Værvarsel"), follow the language that was chosen when you downloaded `kindle-weather.sh`. Download the file again to change those too, or set `LANGUAGE=en` in `settings.sh`.

### Typefaces

| Key | Typeface | Character |
| --- | --- | --- |
| `inter` | Inter | Neutral grotesque (default) |
| `atkinson` | Atkinson Hyperlegible | Made to be easy to read at a distance |
| `poppins` | Poppins | Round and geometric |
| `barlow` | Barlow Condensed | Narrow, like a departure board |
| `spectral` | Spectral | With serifs |
| `plexmono` | IBM Plex Mono | Fixed width |

Any family from [Google Fonts](https://fonts.google.com/) can be added on the settings page: type its name under "Add from Google Fonts". The server downloads a regular and a bold weight once, stores them in `server/data/fonts/`, checks that the typeface has æ, ø and å, and picks a size factor by comparing its width with Inter. The Kindle never contacts Google; it only receives finished pictures. Up to 12 can be installed, each with a "Remove" link.

To build a typeface in instead, put a regular and a bold font file in `server/fonts/` and add a line to `FONTS` in `server/src/settings.php`. The `scale` number evens out how large a typeface runs; lower it if text collides.

### Icon sets

| Key | Style | Source |
| --- | --- | --- |
| `outline` | Line drawings, drawn in code | this project |
| `duotone` | The same lines with a gray fill | this project |
| `yr` | Yr's official symbols, in grayscale | [Yr weather icons](https://github.com/metno/weathericons) |
| `meteocons` | Two-tone outlines | [Meteocons](https://github.com/basmilius/weather-icons) |
| `bold` | Heavy line icons | [Weather Icons](https://github.com/erikflowers/weather-icons) |

The picture sets are PNG files in `server/icons/`. `tools/build-icons.py` rebuilds them from the original files.

### Bus

Under **Bus** you switch the bus screen on and choose the stops. They are written as Entur ids, such as `NSR:StopPlace:337`; the bare number is enough. Find the id by looking the stop up at [stoppested.entur.org](https://stoppested.entur.org/).

- **Home stop:** shown first, with the next bus in each direction (each side of the road) in large type.
- **Stop A and B:** each gets its own button and lists every bus leaving it. With "Show only the buses between the two" on, A lists only the buses that later call at B, and B only those that later call at A; "The direction is called" then sets the line under the heading, such as "Buses toward Skien".
- **Names on screen:** each stop can have a shorter name of your own on its button and in the heading. Left empty, Entur's name is used.
- **Disruptions and cancellations:** a notice from Entur about delays or diversions that touch the departures is shown in a black band. Canceled departures are struck through; from the home stop, the next bus that actually runs is shown, with a note about the canceled one.
- **Walking time:** give the minutes it takes to walk to the home stop, and the screen shows the first bus you can catch, and "Leave in 12 min".
- **Hidden lines:** line numbers you never take, separated by commas.
- **Look:** "Classic" shows the clock time in large type, with a dot for realtime. "Board" follows the boards at the stops: the minutes left are the large figure, "ca" in front means a timetable time without realtime, every other row is shaded, and ten departures fit instead of eight.
- **In the rotation:** the bus screen can take a turn between two hours of the day, on weekdays only if you like.
- **Refresh:** every minute while the screen is open (30–600 seconds), without a full flash.

In `config.php` the settings are `bus`, `bus_stop`, `bus_name`, `bus_stop_a`, `bus_name_a`, `bus_toward_a`, `bus_stop_b`, `bus_name_b`, `bus_toward_b`, `bus_only_between`, `bus_style` (`classic` or `board`), `bus_hide_lines`, `bus_walk`, `bus_rotate`, `bus_rotate_from`, `bus_rotate_to`, `bus_rotate_weekdays` and `bus_interval`. The report at `bus.php?debug=1` shows what Entur answered for each stop.

### Waste pickup

Under **Waste pickup** you switch on the waste screen and the pickup banner. The pickup days come from Norkart (Komtek), the company behind the app MinRenovasjon; if the app finds your address, it works here too.

- **Key:** the service needs an app key (`RenovasjonAppKey`) from Norkart. It is kept in your settings only.
- **Address:** search for it, and the municipality number, street name, street code and house number are filled in from Kartverket's address register.
- **When the banner appears:** the day before from the hour you choose (16:00 by default), and on the pickup day until noon. A weather alert, an aurora notice or a low battery comes first.
- **In the rotation:** always, or only on the day before a pickup and on the day itself.
- **Symbols:** the national waste symbols, from the address Norkart gives for each waste type. The server fetches each once and turns it into grayscale.
- **How often it asks:** the pickup days are fetched once a month, and once more the day after each pickup, since a passed pickup uses up one of the two dates.

Norkart gives the next two pickups for each waste type, so the screen shows a few pickup days ahead, not a whole calendar. The report at `waste.php?debug=1` shows what Norkart answered, with the waste types and the address of each symbol, but without your address in it.

In `config.php` the settings are `waste`, `waste_key`, `waste_municipality`, `waste_street`, `waste_street_code`, `waste_house`, `waste_from` and `waste_rotate` (`off`, `pickup` or `always`).

### Files instead of the settings page

**Server file** (`server/config.php`, optional): the same server settings as a file. See `config.example.php`.

**Kindle** (`kindle-weather/settings.sh` on the Kindle, optional): what you set here replaces the default at the top of `kindle-weather.sh`, so a new version of the script never overwrites your settings. Settings marked with * are replaced by the values from the settings page as soon as the Kindle has reached the server.

<details>
<summary><b>Every setting in settings.sh</b></summary>

| Setting | Default | Meaning |
| --- | --- | --- |
| `SERVER_URL` | | The server's address. Already filled in in the file you download from the settings page |
| `INTERVAL_MIN` * | `10` | Minutes between refreshes |
| `QUIET_START`, `QUIET_END` * | `0`, `7` | Quiet hours (24-hour clock). The display shows a night screen and stops refreshing. Set both to the same number to switch them off |
| `FULL_REFRESH_EVERY` * | `6` | Every nth time the screen is drawn, it flashes to clear ghosting. The other times it refreshes quietly |
| `ROTATE` * | `0` | `1` shows the next tab at every ordinary refresh, instead of the same one |
| `ROTATE_MIN` * | `0` | Minutes between tab changes while rotating. `0` changes at every ordinary refresh. Every change fetches a new picture, so short times use more battery |
| `TOUCH_LOCK` * | `0` | `1` leaves only the close button reacting to touch |
| `ROTATE_FLIGHTS` * | `0` | `1` gives the flight screen a turn in the rotation, after the last tab. With no aircraft in range, the turn is skipped |
| `LIGHT_CONTROL` | `1` | Let the script control the front light. `0` leaves it alone |
| `LIGHT_LEVEL` * | `0` | `0` keeps the front light off around the clock, which spares the battery most. `1`–`24` turns it on at that level in the evening |
| `LIGHT_FROM`, `LIGHT_TO` * | `16`, `24` | The hours the light is on, when `LIGHT_LEVEL` is above 0 |
| `LIGHT_CHARGING` * | `10` | The light level while the Kindle is charging. The light is then on all day, except in quiet hours. `0` makes no difference |
| `STOP_GUI` | `1` | Stop the Kindle's interface while the display runs. `0` leaves it running, for testing |
| `TOUCH_CONTROLS` | `1` | Tabs, tap to refresh, swipes and the close button |
| `FLIGHTS` * | `1` | Show the flight icon |
| `FLIGHT_INTERVAL_SEC` * | `30` | Seconds between refreshes while the flight screen is showing (30–600 on the settings page) |
| `FLIGHT_FLASH_SEC` | `600` | The flight, bus and waste screens flash only this seldom, to clear ghosting |
| `FLIGHT_TIMEOUT_MIN` | `15` | Go back to the weather by itself after this many minutes |
| `BUS` * | `0` | Show the bus icon |
| `BUS_INTERVAL_SEC` * | `60` | Seconds between refreshes while the bus screen is showing |
| `WASTE` * | `0` | Show the waste icon |
| `WASTE_INTERVAL_SEC` | `300` | Seconds between refreshes while the waste screen is showing |
| `TABS`, `DEFAULT_VIEW` * | `now big graph week hours`, `now` | Which screens are shown as tabs, and which comes first |

</details>

## FAQ

**Does the Kindle have to be jailbroken?**
Yes. The script runs as a "scriptlet", which needs a jailbreak. The [Kindle Modding Wiki](https://kindlemodding.org/) shows the method for your model.

**Which Kindle models work?**
Built and tested on a Kindle Paperwhite 4 (10th generation). Other models with the same screen (1072 × 1448) should work. Other screen sizes need the layout adapted.

**Does it work outside Norway?**
The forecast works worldwide, and so do the flight screen and the aurora notice. The radar strip covers the Nordics. Weather alerts, bus departures and waste pickup cover Norway. Outside Norway you type the coordinates yourself.

**Does it cost anything?**
No. The project is open source under the MIT license, and the data sources are open. Only waste pickup needs a key. You need a web host with PHP, or a computer at home that is always on.

**How long does the battery last?**
The display keeps the Kindle awake with Wi-Fi on, so it has to stay on the charger. A mode that sleeps between refreshes does not exist yet.

**Does it ruin the Kindle as an e-reader?**
No. Nothing is changed permanently. Close the display with the cross, or restart the Kindle, and it is an ordinary Kindle again.

**Who gets to know where I live?**
The location is stored on your own server only. [Privacy](#privacy) shows exactly what is sent to whom.

## Troubleshooting

Start with the status report: open `/?view=status` on the server. It shows how long a screen takes to draw and how the last contact with MET Norway went, without revealing your location or contact address.

The script on the Kindle keeps a log in `kindle-weather/log.txt`, which you can read over USB. It notes every refresh and every tap with its position. At every refresh the Kindle also sends its newest 200 lines to your own server, and the settings page shows them on the **Kindle** tab, so the USB cable can stay in the drawer. The switch in the same place turns the upload off.

| What you see | Likely cause |
| --- | --- |
| "No contact with the server" at first start | The screen shows the address it tried. If that is `https://example.com/weather/`, the file came from the zip file: download it from the settings page instead. If the address is right, Wi-Fi is off or the server is down |
| "No connection" on the screen | A refresh failed. The Kindle shows its stored copy and tries again |
| "No connection" in the morning | The Kindle can lose Wi-Fi during the night. The script asks it to reconnect, and turns Wi-Fi off and on if that does not help. Look for lines with `wifi:` in the log |
| Unsure which version is running | The front page of the settings page shows the server's version and the version the Kindle runs, and says so when they differ. The log on the Kindle also says `started (version …)` at every start |
| The screen flashes and returns to the library | The display was stopped by a second tap on "Weather" while it was starting. Tap once and wait, up to half a minute |
| "Cannot find the file kindle/kindle-weather.sh on the server" | The `kindle` folder is missing on the web host. Upload the whole `server` folder |
| "Weather" is listed twice in the library | An old file is left in `documents`. Delete the one you do not use |
| "No weather data" on the screen | The server cannot reach MET Norway. Check that the contact field is filled in |
| The radar strip says "No radar data" | The location has no radar coverage, or the request failed |
| Taps do nothing | Look for "touch controls active" in the log. If it is missing, the touch screen was not found |
| Taps hit the wrong tab | Your Kindle reports taps in another scale than the screen. Adjust the areas at the top of the script |
| Certificate errors from curl in the log | The Kindle does not trust the server's HTTPS certificate. Use `http://` if the web host offers it |
| Ghosting builds up | Lower "Full refresh" on the settings page |
| "No departures to show" on the bus screen | The text under it says why: no contact with Entur, an unknown stop, or no buses in the next hours. Open `bus.php?debug=1` to see Entur's answer |
| The waste screen shows no pickup days | Open `waste.php?debug=1` to see what Norkart answered. After a failed request the server waits five minutes before asking again |
| "Cannot reach the flight service" | The server cannot reach adsb.lol or adsb.fi. The screen tries again at the next refresh |
| The flight map has land where there should be water, or the reverse | The silhouette is made from the colors of the map. Adjust `WATER_BLUENESS` in `src/flightmap.php` and delete the files that start with `map_` in `cache` |
| The flight map shows only a coarse coastline | The server could not fetch the map from Kartverket or OpenStreetMap. It tries again after six hours |
| Forgotten password | Delete `data/store.php` on the server and set it up again |

The server tidies its `cache` folder once a day. You can also empty the folder by hand at any time; everything in it is fetched again when needed.

## How it works

```
MET Norway     ──JSON──▶   PHP server   ──PNG──▶   Kindle
(api.met.no)               (server/)               (kindle-weather.sh)
```

1. The Kindle asks the server for a screen, for example `/?view=graph&batt=84&x=1`.
2. The server downloads the forecast from MET Norway, or uses its stored copy until MET says it has expired.
3. The server draws the screen as a PNG of 1072 × 1448 pixels in 8-bit grayscale and sends it back.
4. The Kindle shows the picture with its built-in tool `eips`, and waits for the next refresh or a tap.

The Kindle draws nothing itself. Everything visual lives on the server, so you change a screen by editing PHP, and the Kindle shows it at the next refresh.

## Development

The code and its comments are in English. The texts on the screens are written in Norwegian in the code and translated to English on the way out; see [Languages and translations](#languages-and-translations).

### Project layout

<details>
<summary><b>Show the whole tree</b></summary>

```
server/                     the image server (upload this folder)
  index.php                 the entry point: one request in, one PNG out
  admin.php                 the settings page, protected by a password
  flights.php               the flight screen, as its own entry point
  bus.php                   the bus screen, as its own entry point
  waste.php                 the waste pickup screen, as its own entry point
  config.example.php        template for the optional config.php (not in git)
  assets/                   the settings page's own typefaces, with their licenses
  fonts/                    the typefaces, with their licenses
  icons/                    the icon sets, with their licenses
  map/                      for the flight screen: airports, airlines, and coarse coastlines as a fallback map
  src/
    bootstrap.php           loads the code and the configuration
    i18n.php                language: translates texts, dates and numbers
    lang/                   the English texts (en.php for the screens, admin.en.php for the settings page)
    settings.php            settings: defaults, validation, storage
    fonts.php               the typeface list and downloads from Google Fonts
    flights.php             flight data: aircraft nearby, routes, the selected aircraft
    flightmap.php           the map under the aircraft: Kartverket in Norway, OpenStreetMap elsewhere
    bus.php                 bus departures from Entur
    waste.php               waste pickup days from Norkart, and the waste symbols
    setup.php               host checks, cache clean-up, and the Kindle file with the address filled in
    app.php                 the request flow: read the query, load data, pick a screen
    met.php                 fetches from MET Norway and NOAA, with a cache
    model.php               turns MET's JSON into the "model" the screens read
    weather.php             helpers: symbol names, formatting, wind chill, moon phase
    Canvas.php              the drawing surface: shapes, text, icons, PNG
    layout.php              shared pieces: header, footer, bottom bar, banners
    chart.php               the meteogram
    views.php               the list of tabs and screens
    views/                  one file per screen
  kindle/                   what runs on the Kindle (the settings page hands it out)
    kindle-weather.sh       the script; copied to the documents folder on the Kindle
    settings.example.sh     template for an optional settings.sh on the Kindle
    Probe.sh                reports what sleep modes the Kindle supports (changes nothing)
tools/
  preview.php               draws every screen with sample data
  sample-data.php           the sample data it uses
  build-icons.py            turns the downloaded icon sets into PNG
  build-coast.py            makes the coarse coastline in server/map/
  build-airports.py         makes the airport list in server/map/
  build-airlines.py         makes the airline list in server/map/
docs/
  logo.svg                  the mist mark
  social-preview.png        the banner at the top of this file
  screenshots/              the pictures in this file (en/ holds the English ones)
```

</details>

### Preview without a Kindle

```
php tools/preview.php
```

This draws every screen with made-up weather to `docs/screenshots/`, without contacting MET Norway and without reading `config.php`. Run it after changing a screen to see the result. Give a folder name to write the pictures somewhere else; `php tools/preview.php docs/screenshots/en outline inter en` draws them in English.

To try the real server locally, run `php -S localhost:8000 -t server` and open `http://localhost:8000/?view=now&x=1`.

### Anatomy of a screen

A screen is a function that takes the model and returns a PNG. A stripped-down example:

```php
function render_big(array $model, array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    draw_header($canvas, $model['place'], $model['date'], $request['batt'], $request['touch']);
    $canvas->text($model['temp'], 536, 622, 520, 'Bold', INK, 'center');
    draw_footer($canvas, $model['updated'], $request['touch'], 'big', $model['stale']);
    return $canvas->png();
}
```

- `$model` holds everything worth showing, already worded and formatted. Its fields are listed at the top of `src/model.php`.
- `$request` is the request: battery level, whether to draw the touch controls, and so on.
- `Canvas` places everything in screen pixels. Text is placed by the middle of its capital letters, which makes it easy to line up with icons.

The layout is hand-placed coordinates, not a layout engine. Every screen file starts with a short description of what sits where.

### Add a tab

1. Copy a file in `server/src/views/` and write the function `render_<name>()`.
2. Add it to `TAB_LABELS` and `SCREENS` in `server/src/views.php`.
3. Switch it on under **Tabs** on the settings page. The Kindle gets the tab list from the server.

The bottom bar divides its width evenly between the tabs, so the Kindle works out which tab was tapped from the number of tabs alone.

### Show more data

1. Find the field in MET Norway's answer. The [data model](https://api.met.no/doc/locationforecast/datamodel) shows what there is.
2. Read it in `flatten_timeseries()` in `src/model.php` and add it to the model in `build_model()`.
3. Draw it in a screen.

### Languages and translations

The texts in the code are Norwegian. The function `t()` in `server/src/i18n.php` looks them up in `server/src/lang/en.php` when the language is English, and hands the text back unchanged if it is not listed. For a new text on a screen, write `t('Ny tekst')` and add the English version to `en.php`. Sentences put together from pieces are translated piece by piece, and the pieces keep their spaces. Dates are made with `date_text()`, and the decimal mark comes from `decimal_mark()`.

The settings page is written in Norwegian in `admin.php`. For English, its fixed texts are swapped on the way to the browser, following the list in `lang/admin.en.php`. A new language needs a new file beside `en.php`, a line in `LANGUAGES`, and a few adjustments in `i18n.php`.

### Name and colors

The project is called **mist**, after the morning mist over the fjord; the mark is three layers of haze in a circle (`docs/logo.svg`). The settings page uses these colors and typefaces:

| | |
| --- | --- |
| **Fjord** `#1f4e6b` | The mark, buttons and the chosen tab |
| **Haze** `#eef3f6` | Backgrounds |
| **Breeze** `#9cc3d6` | The light ends in the mark, and hover outlines |
| **Sea** `#2e86ab` | Focus outlines |
| **Outfit**, **Manrope** | Headings and numbers; everything else |

The Kindle screens stay black and white, and the script still appears in the Kindle's library as "Weather".

### Touch areas

The Kindle decides what a tap means from fixed areas of the screen: the corner with the close button, the bottom bar, and the upper half. A finger that moves more than `SWIPE_MIN` pixels up or down counts as a swipe. The numbers are at the top of `server/kindle/kindle-weather.sh` and must match what the server draws (`BAR_TOP` and the icon widths in `src/layout.php`, and `draw_close_button()`). If you move one, change both.

### The flight screen

`server/flights.php` is its own entry point. It fetches the aircraft in range from an open ADS-B network (adsb.lol, with adsb.fi as a fallback), looks up the route of the selected aircraft, and puts it all on a map.

- **The map:** a silhouette of land and water, without roads and names. It is made once per location from an ordinary map: everything the map colors blue becomes white, the rest light gray, and the picture is kept in `cache`. In Norway, Kartverket's topographic map is used; elsewhere, and where Kartverket's map has holes near the border, OpenStreetMap. If neither can be reached, the server draws a coarse coastline from Natural Earth and tries again after six hours. Another tile source can be set as `map_tiles` in `config.php`, with `%1$d` for zoom, `%2$d` for column and `%3$d` for row.
- **The route:** two open route databases are asked, first adsb.lol, then adsbdb.com. Airlines reuse call signs, so answers can be out of date. A route is therefore shown only when it can be true for where the aircraft is and which way it flies (`route_is_plausible()`); otherwise the card says "Route unknown".
- **The direction:** the databases often hold only one of the two directions for a call sign. An aircraft climbing away from its "destination" is shown with the route turned around. The report at `flights.php?debug=1` says when a route was turned.
- **The path:** the dashed arrow shows where the selected aircraft ends up if it holds its course. The gray dotted line shows where it has been. The flight services only say where an aircraft is now, so the trail is the positions this server has seen itself.
- **The times:** "left about … ago" and "lands in about …" are estimates. No open source gives real departure and arrival times, so they are worked out from the distance flown and the distance left, at the usual cruising speed for that kind of aircraft (`flight_times()`).
- **The airline:** from the route database when it names one, otherwise from the first three letters of the call sign, looked up in a short list in `src/flights.php` and then in `server/map/airlines.json`.
- **Airports:** large and medium airports in range are marked with a small black square and their code. The list is `server/map/airports.json`.
- **Taps:** the Kindle sends the position of the tap (`?tap=x,y`). The server remembers where each aircraft was drawn last and picks the nearest.
- **The silhouettes:** fourteen families of real aircraft seen from above, in true proportions and true size relative to each other. `AIRCRAFT_SHAPES` in `src/flights.php` says which silhouette each type code gets, and the measurements are in `AIRCRAFT` in `src/Canvas.php`. Unknown types are guessed from size class, speed and altitude.

## Known limitations

- The display keeps the Kindle awake with Wi-Fi on, so it has to stay on the charger. A mode that sleeps between refreshes does not exist yet.
- After the display is closed, the Kindle may show "Application Error" once. Dismiss the message; the Kindle works normally afterwards.
- Tested on one device, a Paperwhite 4. Screen size, touch, swipes and front light may behave differently on other models.
- A typeface from Google Fonts gets an automatic size factor. Unusually wide or tall typefaces can still collide somewhere. Look at the preview after adding one.
- The aurora notice is a rough pointer. Kp is one number for the whole globe, forecast in three-hour steps. The default level of 5 suits southern Norway, and the aurora may still fail to show, or turn up on a night without a notice. The reading of NOAA's data is written from the documentation and has not been tried against the live service yet.
- The flight screen shows only aircraft that volunteer receivers nearby pick up, so low-flying light aircraft and helicopters can be missing. Not every aircraft has a route, and the times are estimates that can be off by ten minutes or more.
- Waste pickup has been tried against Norkart with one address, in one municipality.
- The `cache` and `data` folders are closed to visitors with `.htaccess` files, which only Apache-like servers follow. On nginx, close the two folders in the server configuration.
- The settings page has one password and no user accounts. Use HTTPS.
- The reading of radar and alert data from MET Norway is written from the documentation and little used in practice so far. The same goes for the place search against Kartverket.

## Privacy

- Your location and contact address are stored on your own server only.
- The contact address is sent to MET Norway only.
- The place and address searches go from your browser straight to Kartverket.
- **Waste pickup** sends the address (municipality number, street name, street code and house number) and the key to Norkart, and fetches the waste symbols from them. This happens only while waste pickup is switched on.
- **The bus screen** sends the ids of the stops you chose to Entur, with the name of the program (`kindleweathernorway-busscreen`). Neither your location nor your contact address is sent.
- **The flight screen** sends your coordinates (rounded to four decimals) to adsb.lol or adsb.fi to ask for aircraft nearby, and the call sign of the selected aircraft to adsb.lol and adsbdb.com. It asks Kartverket (in Norway) or OpenStreetMap (elsewhere) for the map around your location, once per location. The contact address is sent to none of them.
- The troubleshooting reports (`?view=status`, `bus.php?debug=1`, `waste.php?debug=1`, `flights.php?debug=1`) are open to anyone who knows the address, like the pictures themselves. They hold no address and no contact details.
- The Kindle talks to your own server only.

## Credits

- Weather data from [MET Norway](https://api.met.no/), licensed under [CC BY 4.0](https://creativecommons.org/licenses/by/4.0/). The display credits them on every screen, as the terms ask.
- Place and address search: the open registers of [Kartverket](https://www.kartverket.no/api-og-data).
- Bus departures: [Entur](https://developer.entur.no/), under the Norwegian Licence for Open Government Data (NLOD).
- Pickup days and waste symbols: [Norkart](https://www.norkart.no/) (Komtek, MinRenovasjon).
- Flight data: [adsb.lol](https://adsb.lol/) and [adsb.fi](https://adsb.fi/), run by volunteers with their own receivers. Routes from adsb.lol and [adsbdb.com](https://www.adsbdb.com/).
- Flight map: the silhouette is made from [Kartverket's](https://www.kartverket.no/api-og-data) topographic map (CC BY 4.0) in Norway and from [OpenStreetMap](https://www.openstreetmap.org/copyright) (© OpenStreetMap contributors, ODbL) elsewhere, with a coastline from [Natural Earth](https://www.naturalearthdata.com/) as a fallback.
- Airports: [OurAirports](https://ourairports.com/).
- Airlines: the airline database of [OpenFlights](https://openflights.org/data). The file `server/map/airlines.json` is an extract of it and carries the same license, the Open Database License (ODbL), not MIT like the rest of the project.
- Aurora: the Kp forecast from the [NOAA Space Weather Prediction Center](https://www.swpc.noaa.gov/).
- Typefaces: [Inter](https://rsms.me/inter/), [Atkinson Hyperlegible](https://www.brailleinstitute.org/freefont/), [Poppins](https://github.com/itfoundry/Poppins), [Barlow](https://github.com/jpt/barlow), [Spectral](https://github.com/productiontype/Spectral) and [IBM Plex](https://github.com/IBM/plex), all under the SIL Open Font License. The license texts are in `server/fonts/`. The settings page itself is set in [Outfit](https://github.com/Outfitio/Outfit-Fonts) and [Manrope](https://github.com/googlefonts/manrope), under the same license, with the texts in `server/assets/`.
- Icons: [Yr weather icons](https://github.com/metno/weathericons) from NRK and MET Norway (MIT), [Meteocons](https://github.com/basmilius/weather-icons) by Bas Milius (MIT) and [Weather Icons](https://github.com/erikflowers/weather-icons) by Erik Flowers (SIL OFL). The license texts are in each folder under `server/icons/`.
- Jailbreak and scriptlet support from the community around [Kindle Modding](https://kindlemodding.org/).

## License

MIT. See [LICENSE](LICENSE). The exception is `server/map/airlines.json`, which is an extract of OpenFlights and follows the Open Database License (ODbL).
