#!/bin/sh
# Name: Værvarsel
# Author: ClearanceClarence
# DontUseFBInk

# Kindle weather display - scriptlet for a jailbroken Kindle Paperwhite 4.
#
# Copy this file to the Kindle's "documents" folder and tap "Værvarsel" in
# the library. It downloads a ready-made image from your server, shows it
# full screen, and refreshes it on a schedule. Tapping the screen switches
# design, refreshes, or closes the display.
#
# IMPORTANT: this file must keep Unix (LF) line endings. Edit it with VS Code
# or Notepad++, not Windows Notepad.
#
# How it is organized:
#   1. Settings               what you are meant to change (or override in
#                             kindle-weather/settings.sh on the Kindle)
#   2. Helpers                log, battery, Wi-Fi, download, draw
#   3. Screens                refresh, night screen, front light
#   4. Touch                  finding the touchscreen and reading taps
#   5. Start and stop         launcher, cleanup
#   6. Main loop

# ==============================================================================
# 1. Settings
# ==============================================================================

# Address of the image server (the folder holding index.php).
SERVER_URL="https://example.com/weather/"

# Note: the refresh interval, quiet hours, refresh style, light and tabs
# below can also be set on the server's admin page (admin.php). Once set
# there, the server's values are used and these are only the fallback.

# Minutes between refreshes.
INTERVAL_MIN=10

# 1 = stop the Kindle's own interface while the display runs, so nothing draws
#     over the weather image. Close it with the X in the top right corner.
#     If that ever fails, hold the power button until the Kindle restarts
#     (about 40 seconds).
# 0 = leave the interface running (handy while testing; tap the scriptlet
#     again to stop). The Kindle's clock and menus can draw over the image.
STOP_GUI=1

# 1 = touch controls: an X in the top right corner closes the display, the
#     tabs along the bottom switch between designs, and a tap on the upper
#     half of the screen refreshes right away.
TOUCH_CONTROLS=1

# The tabs, left to right. Normally set on the server's admin page; these
# are the values used until the Kindle has reached the server once.
TABS="now big graph week hours"

# The language of the few lines of text this script prints itself: no or en.
# The pictures follow the language chosen on the admin page.
LANGUAGE=no

# The flight screen ("Fly over oss"), opened with the plane button at the
# right end of the tab bar. FLIGHTS is normally set on the admin page.
FLIGHTS=1                  # 1 = show the plane button
FLIGHT_INTERVAL_SEC=30     # seconds between refreshes while the flight screen is showing
FLIGHT_FLASH_SEC=600       # the flight screen flashes this seldom, to clear ghosting; other refreshes are quiet
FLIGHT_TIMEOUT_MIN=15      # go back to the weather by itself after this long

# The bus screen, opened with the bus button beside the plane button. The
# stops are chosen on the admin page; BUS is normally set there too.
BUS=0                      # 1 = show the bus button
BUS_INTERVAL_SEC=60        # seconds between refreshes while the bus screen is showing

# The waste pickup screen, opened with the bin button left of the others.
# The key and the address are set on the admin page; WASTE is normally set there too.
WASTE=0                    # 1 = show the bin button
WASTE_INTERVAL_SEC=300     # seconds between refreshes while the waste screen is showing

# Rotation: 1 = each scheduled refresh shows the next tab instead of the same
# one. ROTATE_FLIGHTS=1 gives the flight screen a turn too, after the last tab.
# Normally set on the admin page.
ROTATE=0
ROTATE_FLIGHTS=0
ROTATE_MIN=0               # minutes between tab changes while rotating; 0 = at every refresh

# Touch lock: 1 = only the close button reacts to touch. For a display that
# mostly hangs still. Normally set on the admin page.
TOUCH_LOCK=0
LOG_UPLOAD=1                        # 1 = send the newest log lines to the server, for the admin page

# Design shown on first start. After that the Kindle remembers the tab you
# picked last.
DEFAULT_VIEW=now

# Quiet hours: between these hours (24-hour clock) the display shows a night
# screen with the coming day's weather and stops refreshing. Set both to the
# same number to turn quiet hours off.
QUIET_START=0
QUIET_END=7

# A full refresh flashes the screen black and white, which clears ghosting.
# Other refreshes update quietly. 1 = flash every time.
FULL_REFRESH_EVERY=6

# Front light: 1 = let this script set it. By default it is kept off at all
# times, which saves the most battery. For light in the evening, set
# LIGHT_LEVEL (1-24); it is then on between LIGHT_FROM and LIGHT_TO o'clock
# and off the rest of the day and during quiet hours. Your own setting comes
# back when the display closes.
LIGHT_CONTROL=1
LIGHT_FROM=16
LIGHT_TO=24
LIGHT_LEVEL=0
# While the Kindle is charging, the light can be brighter: battery is no concern.
# It is then on all day at this level (1-24), except in quiet hours. 0 = no difference.
LIGHT_CHARGING=10

# ---- End of settings ----------------------------------------------------------

# Where things live on the Kindle.
DIR=/mnt/us/kindle-weather              # images, the log and your settings (visible over USB)

# Your own settings. If the file "kindle-weather/settings.sh" exists on the
# Kindle, the values in it replace the ones above, so you can update this
# script without redoing your settings. See settings.example.sh.
[ -f "$DIR/settings.sh" ] && . "$DIR/settings.sh"

LOG="$DIR/log.txt"
LOG_UPLOAD_LINES=200
RUN=/var/tmp/kindle-weather.sh          # the running copy of this script
PIDFILE=/var/tmp/kindle-weather.pid

# Tap areas, in screen pixels (1072 x 1448). They mirror the layout the
# server draws; see BAR_TOP and draw_header() in the server's src/layout.php.
CLOSE_MIN_X=860                     # close button: right of this ...
CLOSE_MAX_Y=220                     # ... and above this
TABS_MIN_Y=1310                     # tab bar: below this
TABS_LEFT=64                        # the tab bar starts here ...
TABS_WIDTH=944                      # ... and is this wide
SCRIPT_VERSION=v20261201.4           # vYYYYMMDD, the release date; written to the log and reported to the server
POWER_SUPPLIES=/sys/class/power_supply   # where the kernel lists the battery and chargers
SWIPE_MIN=150                       # a finger must move this far up or down to count as a swipe
FLIGHT_BTN_WIDTH=92                 # the first icon's slice of the bar, at its right end
BUS_BTN_WIDTH=80                    # each further icon's slice, left of the first one
REFRESH_MAX_Y=760                   # tap-to-refresh: between the header and this
ALERT_HEADER_MAX_Y=150              # weather alert: the place name and its triangle are above this ...
ALERT_HEADER_MAX_X=500              # ... and left of this
ALERT_NOW_MAX_Y=262                 # the alert banner on Nå ends here
ALERT_BIG_MIN_Y=930                 # the alert banner on Stor is between this ...
ALERT_BIG_MAX_Y=1012                # ... and this

# ==============================================================================
# 2. Helpers
# ==============================================================================

log() {
    echo "$(date '+%Y-%m-%d %H:%M:%S') $*" >> "$LOG"
    # Keep the log small.
    if [ "$(wc -l < "$LOG")" -gt 300 ]; then
        tail -n 150 "$LOG" > "$LOG.tmp" && mv "$LOG.tmp" "$LOG"
    fi
}

# Prints the current hour without a leading zero (0-23).
hour_now() {
    h=$(date +%H)
    echo "${h#0}"
}

# Prints the battery level (0-100), or nothing if it cannot be read.
battery() {
    b=$(lipc-get-prop com.lab126.powerd battLevel 2>/dev/null)
    case "$b" in
        ''|*[!0-9]*) b=$(gasgauge-info -c 2>/dev/null | tr -cd '0-9') ;;
    esac
    echo "$b"
}

# True when the Kindle is connected to a Wi-Fi network.
wifi_connected() {
    [ "$(lipc-get-prop com.lab126.wifid cmState 2>/dev/null)" = "CONNECTED" ]
}

# Waits up to a minute for Wi-Fi. After hours without traffic (the night) the
# Kindle can drop the connection and not pick it up again by itself, so
# when waiting does not help it is told to reconnect: first gently, then by
# switching Wi-Fi off and on.
wait_wifi() {
    i=0
    while [ "$i" -lt 30 ]; do
        wifi_connected && return 0
        if [ "$i" = 5 ]; then
            log "wifi: not connected, asking the Kindle to reconnect"
            lipc-set-prop com.lab126.cmd wirelessEnable 1 2>/dev/null
            wpa_cli -i wlan0 reconnect >/dev/null 2>&1
        elif [ "$i" = 15 ]; then
            log "wifi: still not connected, switching Wi-Fi off and on"
            lipc-set-prop com.lab126.cmd wirelessEnable 0 2>/dev/null
            sleep 3
            lipc-set-prop com.lab126.cmd wirelessEnable 1 2>/dev/null
        fi
        sleep 2
        i=$((i + 1))
    done
    return 1
}

# fetch URL FILE - downloads to FILE, but only if the result is a PNG image.
fetch() {
    rm -f "$2.tmp"
    if command -v curl >/dev/null 2>&1; then
        curl -fsSL -m 60 -o "$2.tmp" "$1" 2>>"$LOG"      # -L: follow a redirect from http to https
    else
        wget -q -T 60 -O "$2.tmp" "$1" 2>>"$LOG"
    fi
    if [ -s "$2.tmp" ] && head -c 4 "$2.tmp" | grep -q PNG; then
        mv "$2.tmp" "$2"
        return 0
    fi
    rm -f "$2.tmp"
    return 1
}

# show FILE [full] - draws an image. "full" flashes the screen; otherwise the
# update is quiet, with a flash every FULL_REFRESH_EVERY draws (taps and
# scheduled refreshes alike) to clear ghosting.
DRAWS=0
show() {
    if [ "$2" = quiet ]; then
        out=$(eips -g "$1" 2>&1) || log "eips failed: $out"
        return
    fi
    DRAWS=$((DRAWS + 1))
    if [ "$2" = full ] || [ "$FULL_REFRESH_EVERY" -le 1 ] || [ $((DRAWS % FULL_REFRESH_EVERY)) -eq 0 ]; then
        out=$(eips -f -g "$1" 2>&1) || log "eips failed: $out"
    else
        out=$(eips -g "$1" 2>&1) || log "eips failed: $out"
    fi
}

# Draws whichever of the forecast or the "no connection" screen is current.
show_current() {
    if [ "$STATE" = ok ]; then
        show "$DIR/weather.png" full
    else
        show "$DIR/offline.png" full
    fi
}

# Reads the settings made on the server's admin page (tabs, refresh interval,
# quiet hours, light) and applies them. They win over the values in this
# script and in settings.sh. If the server cannot be reached, the current
# values stay.
#
# The server sends plain KEY=value lines. Only known keys are accepted, and
# only values made of lowercase letters, digits and spaces, so nothing the
# server sends can run as a command.
load_server_settings() {
    file="$DIR/server-settings.txt"
    rm -f "$file.tmp"
    if command -v curl >/dev/null 2>&1; then
        curl -fsS -m 30 -o "$file.tmp" "$SERVER_URL?view=settings&ver=$SCRIPT_VERSION" 2>>"$LOG" || return 1
    else
        wget -q -T 30 -O "$file.tmp" "$SERVER_URL?view=settings&ver=$SCRIPT_VERSION" 2>>"$LOG" || return 1
    fi
    while IFS='=' read -r key value; do
        case "$value" in
            ''|*[!a-z0-9\ ]*) continue ;;
        esac
        case "$key" in
            TABS)         TABS=$value ;;
            DEFAULT_VIEW) DEFAULT_VIEW=$value ;;
            *)
                # Every other setting is a number.
                case "$value" in *[!0-9]*) continue ;; esac
                case "$key" in
                    INTERVAL_MIN)       [ "$value" -ge 1 ] && INTERVAL_MIN=$value ;;
                    QUIET_START)        QUIET_START=$value ;;
                    QUIET_END)          QUIET_END=$value ;;
                    FULL_REFRESH_EVERY) FULL_REFRESH_EVERY=$value ;;
                    LIGHT_LEVEL)        LIGHT_LEVEL=$value ;;
                    LIGHT_FROM)         LIGHT_FROM=$value ;;
                    LIGHT_TO)           LIGHT_TO=$value ;;
                    LIGHT_CHARGING)     LIGHT_CHARGING=$value ;;
                    FLIGHTS)            FLIGHTS=$value ;;
                    ROTATE)             ROTATE=$value ;;
                    ROTATE_FLIGHTS)     ROTATE_FLIGHTS=$value ;;
                    ROTATE_MIN)         ROTATE_MIN=$value ;;
                    TOUCH_LOCK)         TOUCH_LOCK=$value ;;
                    LOG_UPLOAD)         LOG_UPLOAD=$value ;;
                    FLIGHT_INTERVAL_SEC) [ "$value" -ge 10 ] && FLIGHT_INTERVAL_SEC=$value ;;
                    BUS)                BUS=$value ;;
                    WASTE)              WASTE=$value ;;
                    BUS_INTERVAL_SEC)   [ "$value" -ge 10 ] && BUS_INTERVAL_SEC=$value ;;
                esac
                ;;
        esac
    done < "$file.tmp"
    mv "$file.tmp" "$file"
}

# Sends the newest log lines to the server, where the admin page shows them.
# A failed upload is not logged: the next refresh sends the same lines again.
send_log() {
    [ "$LOG_UPLOAD" = 1 ] || return 0
    tail -n "$LOG_UPLOAD_LINES" "$LOG" > "$LOG.send" 2>/dev/null || return 0
    if command -v curl >/dev/null 2>&1; then
        curl -fsS -m 30 -o /dev/null -H 'Content-Type: text/plain' --data-binary "@$LOG.send" "$SERVER_URL?view=log" 2>/dev/null
    else
        wget -q -T 30 -O /dev/null --post-file="$LOG.send" "$SERVER_URL?view=log" 2>/dev/null
    fi
    rm -f "$LOG.send"
    return 0
}

# Prints the query string every request shares: battery and touch controls.
common_query() {
    q=""
    b=$(battery)
    [ -n "$b" ] && q="$q&batt=$b"
    [ -n "$TOUCH_DEV" ] && q="$q&x=1"
    echo "$q"
}

# ==============================================================================
# 3. Screens
# ==============================================================================

# Reads the tab the user picked last into VIEW, and the page within it
# (only the hour-by-hour tab has more than one) into PAGE.
load_view() {
    VIEW=$(cat "$DIR/view" 2>/dev/null)
    case " $TABS " in
        *" $VIEW "*) ;;
        *) VIEW=$DEFAULT_VIEW ;;
    esac
    PAGE=0
    if [ "$VIEW" = hours ]; then
        case "$(cat "$DIR/page" 2>/dev/null)" in
            [0-9]) PAGE=$(cat "$DIR/page") ;;
        esac
    fi
    # The weather alert screen lies on top of whichever tab is chosen.
    if in_alert; then
        VIEW=alert
        PAGE=$(alert_page)
    fi
}

# True while the weather alert screen is open. The file "alert" holds which
# alert is shown (0 = the most serious).
in_alert() {
    [ -f "$DIR/alert" ]
}

alert_page() {
    case "$(cat "$DIR/alert" 2>/dev/null)" in
        [0-9]) cat "$DIR/alert" ;;
        *)     echo 0 ;;
    esac
}

# How many weather alerts are in force, from the server's last answer.
alert_count() {
    count=$(sed -n 's/^ALERT=\([0-9]\)$/\1/p' "$DIR/server-settings.txt" 2>/dev/null)
    echo "${count:-0}"
}

# True when a tap at ($1, $2) is on something that shows a weather alert:
# the place name with its warning triangle, or the banner on Nå or Stor.
on_alert_mark() {
    [ "$2" -le "$ALERT_HEADER_MAX_Y" ] && [ "$1" -le "$ALERT_HEADER_MAX_X" ] && return 0
    shown=$(cat "$DIR/view" 2>/dev/null)
    case "${shown:-$DEFAULT_VIEW}" in
        big) [ "$2" -ge "$ALERT_BIG_MIN_Y" ] && [ "$2" -le "$ALERT_BIG_MAX_Y" ] ;;
        now) [ "$2" -gt "$ALERT_HEADER_MAX_Y" ] && [ "$2" -le "$ALERT_NOW_MAX_Y" ] ;;
        *)   return 1 ;;
    esac
}

# Moves to the next ("next", "cycle") or previous ("prev") weather alert.
turn_alert() {
    count=$(alert_count)
    [ "$count" -gt 1 ] || return
    current=$(alert_page)
    case "$1" in
        prev) new=$(( (current + count - 1) % count )) ;;
        *)    new=$(( (current + 1) % count )) ;;
    esac
    echo "$new" > "$DIR/alert"
    kill -USR1 "$MAIN_PID"
}

# True while the flight, bus or waste screen is open. The file "mode" holds
# when it was opened; the file "bus" or "waste" says that it is that screen.
in_flights() {
    [ -f "$DIR/mode" ]
}

# Seconds between refreshes of the screen that is open: flights, bus or waste.
special_interval() {
    if [ -f "$DIR/bus" ]; then echo "$BUS_INTERVAL_SEC"
    elif [ -f "$DIR/waste" ]; then echo "$WASTE_INTERVAL_SEC"
    else echo "$FLIGHT_INTERVAL_SEC"; fi
}

# Shows the flight screen, the bus screen or the waste screen. A tap position waiting in the
# file "tap" is passed on, so the server can act on what is under the finger.
FLIGHT_FLASHED=0
refresh_flights() {
    screen=flights
    [ -f "$DIR/bus" ] && screen=bus
    [ -f "$DIR/waste" ] && screen=waste
    base=${SERVER_URL%index.php}
    case "$base" in */) ;; *) base="$base/" ;; esac
    query="interval=$INTERVAL_MIN$(common_query)"
    if [ -f "$DIR/flights_open" ]; then
        rm -f "$DIR/flights_open"
        query="$query&open=1"
        FLIGHT_FLASHED=0            # flash once when the screen opens
    fi
    if [ -f "$DIR/tap" ]; then
        tap=$(cat "$DIR/tap")
        rm -f "$DIR/tap"
        case "$tap" in
            *[!0-9,]*|'') ;;
            *) query="$query&tap=$tap" ;;
        esac
    fi
    if fetch "${base}$screen.php?$query" "$DIR/flights.png"; then
        # The flight screen is redrawn often, so it does not flash, apart
        # from once every FLIGHT_FLASH_SEC to clear ghosting.
        if [ $(( $(date +%s) - FLIGHT_FLASHED )) -ge "$FLIGHT_FLASH_SEC" ]; then
            FLIGHT_FLASHED=$(date +%s)
            show "$DIR/flights.png" full
        else
            show "$DIR/flights.png" quiet
        fi
        STATE=flights
        log "refreshed $screen"
        return 0
    fi
    log "$screen refresh failed"
    return 1
}

# Closes the flight screen, so the next refresh shows the weather again.
leave_flights() {
    rm -f "$DIR/mode" "$DIR/tap" "$DIR/flights_open" "$DIR/flights_turn" "$DIR/bus" "$DIR/waste"
    log "leaving the flight, bus or waste screen"
}

# True when the flight screen has been open for FLIGHT_TIMEOUT_MIN minutes.
flights_expired() {
    opened=$(cat "$DIR/mode" 2>/dev/null)
    case "$opened" in ''|*[!0-9]*) return 0 ;; esac
    [ $(( $(date +%s) - opened )) -ge $((FLIGHT_TIMEOUT_MIN * 60)) ]
}

# refresh [quick|first] - downloads and shows the current design. "quick" is
# used after a tap: it skips waiting for Wi-Fi and the extra download.
# "first" is the refresh at start-up: it also skips the extra download, so
# the picture is on screen as soon as possible.
# STATE records what is on screen: ok, offline, night or flights.
refresh() {
    if in_flights; then
        refresh_flights
        return
    fi
    if [ "$1" != quick ]; then
        # The main loop has already fetched the settings ("loaded") when it
        # needed them to decide what to show.
        if [ "$1" != loaded ]; then
            wait_wifi || log "wifi not connected, trying anyway"
            load_server_settings
        fi
        # A scheduled refresh goes back to the first page: the hours have moved on.
        rm -f "$DIR/page"
        load_view
    fi
    query="interval=$INTERVAL_MIN&view=$VIEW&page=$PAGE$(common_query)"

    if fetch "$SERVER_URL?$query" "$DIR/weather.png"; then
        # Flash only when coming back from the night or no-connection screen,
        # or at start. Taps and scheduled refreshes update quietly; show()
        # still flashes every FULL_REFRESH_EVERY draws to clear ghosting.
        if [ "$STATE" = ok ] || [ "$STATE" = flights ]; then
            show "$DIR/weather.png"
        else
            show "$DIR/weather.png" full
        fi
        STATE=ok
        # On scheduled refreshes, also store the "no connection" screen for
        # this forecast. Skipped after a tap so switching stays quick.
        if [ "$1" != quick ] && [ "$1" != first ]; then
            fetch "$SERVER_URL?$query&view=offline" "$DIR/offline.png"
        fi
        log "refreshed $VIEW (battery $(battery)%)"
        return 0
    fi

    log "refresh failed"
    if [ "$STATE" != offline ] && [ -f "$DIR/offline.png" ]; then
        show "$DIR/offline.png" full
    fi
    STATE=offline
    return 1
}

# True during quiet hours.
is_quiet() {
    [ "$QUIET_START" = "$QUIET_END" ] && return 1
    h=$(hour_now)
    if [ "$QUIET_START" -gt "$QUIET_END" ]; then
        # The quiet period crosses midnight, for example 23 to 6.
        [ "$h" -ge "$QUIET_START" ] || [ "$h" -lt "$QUIET_END" ]
    else
        [ "$h" -ge "$QUIET_START" ] && [ "$h" -lt "$QUIET_END" ]
    fi
}

# Shows the night screen, once, when quiet hours begin.
night() {
    [ "$STATE" = night ] && return 0
    query="view=night&wake=$(printf '%02d:00' "$QUIET_END")$(common_query)"
    if fetch "$SERVER_URL?$query" "$DIR/night.png"; then
        show "$DIR/night.png" full
        STATE=night
        log "quiet hours: night screen shown"
    fi
}

# True while the Kindle is connected to power, and sets POWER_SIGN to what
# said so. Kindle models report this in different places, so several are
# tried: the power service's own answer, its status text, the battery's
# "charging" file, and a charger that reports itself as connected.
#
# A battery also has a file called "online", but there it only means that
# the battery is present, so supplies of the type Battery are skipped.
on_power() {
    POWER_SIGN=""
    if [ "$(lipc-get-prop com.lab126.powerd isCharging 2>/dev/null)" = 1 ]; then
        POWER_SIGN="isCharging"
    elif lipc-get-prop com.lab126.powerd status 2>/dev/null | grep -qi 'charging: *yes'; then
        POWER_SIGN="powerd status"
    else
        for supply in "$POWER_SUPPLIES"/*; do
            if [ "$(cat "$supply/charging" 2>/dev/null)" = 1 ]; then
                POWER_SIGN="$supply/charging"
            elif [ "$(cat "$supply/type" 2>/dev/null)" != Battery ] && [ -r "$supply/type" ] \
                && [ "$(cat "$supply/online" 2>/dev/null)" = 1 ]; then
                POWER_SIGN="$supply/online"
            fi
        done
    fi
    [ -n "$POWER_SIGN" ]
}

# Writes what the Kindle says about power to the log, to show which of the
# places above this model uses.
log_power() {
    log "power: isCharging=$(lipc-get-prop com.lab126.powerd isCharging 2>&1 | head -n 1)"
    log "power: status=$(lipc-get-prop com.lab126.powerd status 2>&1 | tr '\n' ';' | cut -c1-300)"
    for supply in "$POWER_SUPPLIES"/*; do
        [ -d "$supply" ] || continue
        log "power: $supply type=$(cat "$supply/type" 2>/dev/null) online=$(cat "$supply/online" 2>/dev/null) charging=$(cat "$supply/charging" 2>/dev/null) status=$(cat "$supply/status" 2>/dev/null)"
    done
    log "light: control=$LIGHT_CONTROL level=$LIGHT_LEVEL from=$LIGHT_FROM to=$LIGHT_TO charging=$LIGHT_CHARGING quiet=$QUIET_START-$QUIET_END"
}

# Sets the front light for the time of day, brighter while charging.
apply_light() {
    [ "$LIGHT_CONTROL" = 1 ] || return 0
    h=$(hour_now)
    level=0
    if ! is_quiet && [ "$h" -ge "$LIGHT_FROM" ] && [ "$h" -lt "$LIGHT_TO" ]; then
        level=$LIGHT_LEVEL
    fi
    why=""
    if ! is_quiet && [ "$LIGHT_CHARGING" -gt "$level" ] && on_power; then
        level=$LIGHT_CHARGING
        why="on power: $POWER_SIGN"
    fi
    if [ "$level" != "$LIGHT_NOW" ]; then
        lipc-set-prop com.lab126.powerd flIntensity "$level" 2>/dev/null
        log "front light set to $level${why:+ ($why)}"
        LIGHT_NOW=$level
    fi
}

# ==============================================================================
# 4. Touch
# ==============================================================================

# Prints the touchscreen's device file: the first input device that reports
# absolute positions. Prints nothing if there is none.
find_touchscreen() {
    ev=$(awk '/^H: Handlers=/ { h = $0 }
              /^B: ABS=/ && $0 !~ /ABS=0$/ { if (match(h, /event[0-9]+/)) { print substr(h, RSTART, RLENGTH); exit } }' \
        /proc/bus/input/devices 2>/dev/null)
    [ -n "$ev" ] && [ -r "/dev/input/$ev" ] && echo "/dev/input/$ev"
}

# Prints how many tabs there are.
tab_count() {
    set -- $TABS
    echo $#
}

# Prints the name of tab number $1 (0 = leftmost).
nth_tab() {
    n=$1
    set -- $TABS
    [ "$n" -ge $# ] && n=$(($# - 1))
    shift "$n"
    echo "$1"
}

# True when the touch lock is on. Read the same way as flights_on below.
touch_locked() {
    if [ -f "$DIR/server-settings.txt" ]; then
        grep -q '^TOUCH_LOCK=1$' "$DIR/server-settings.txt"
    else
        [ "$TOUCH_LOCK" = 1 ]
    fi
}

# True when the plane button is switched on. The touch watcher runs beside
# the main loop, so it reads the setting from the server's last answer.
flights_on() {
    if [ -f "$DIR/server-settings.txt" ]; then
        grep -q '^FLIGHTS=1$' "$DIR/server-settings.txt"
    else
        [ "$FLIGHTS" = 1 ]
    fi
}

# True when the bus button is switched on. Read the same way as flights_on.
bus_on() {
    if [ -f "$DIR/server-settings.txt" ]; then
        grep -q '^BUS=1$' "$DIR/server-settings.txt"
    else
        [ "$BUS" = 1 ]
    fi
}

# True when the bin button is switched on. Read the same way as flights_on.
waste_on() {
    if [ -f "$DIR/server-settings.txt" ]; then
        grep -q '^WASTE=1$' "$DIR/server-settings.txt"
    else
        [ "$WASTE" = 1 ]
    fi
}

# The icons for the other screens that are switched on, from the right end of the bar.
# Must match bar_buttons() in the server's src/layout.php.
buttons() {
    list=""
    flights_on && list="flights"
    bus_on && list="$list bus"
    waste_on && list="$list waste"
    echo $list
}

# The width the icons take at the right end of the bottom bar.
# Must match bar_buttons_width() in the server's src/layout.php.
buttons_width() {
    set -- $(buttons)
    if [ $# -eq 0 ]; then echo 0; else echo $((FLIGHT_BTN_WIDTH + ($# - 1) * BUS_BTN_WIDTH)); fi
}

# Which icon is at x = $1 in the bottom bar: "flights", "bus",
# "waste", or nothing when the tap is left of them. Each button but the
# leftmost has BUS_BTN_WIDTH; the leftmost has the rest.
button_at() {
    tap_x=$1
    bar_right=$((TABS_LEFT + TABS_WIDTH))
    [ "$tap_x" -ge $((bar_right - $(buttons_width))) ] || return 0
    edge=$bar_right
    last=""
    for name in $(buttons); do
        edge=$((edge - BUS_BTN_WIDTH))
        last=$name
        if [ "$tap_x" -ge "$edge" ]; then
            echo "$name"
            return 0
        fi
    done
    echo "$last"
}

# Opens the flight screen ("flights"), the bus screen ("bus") or the waste screen ("waste").
open_special() {
    rm -f "$DIR/bus" "$DIR/waste"
    case "$1" in bus|waste) : > "$DIR/$1" ;; esac
    date +%s > "$DIR/mode"
    : > "$DIR/flights_open"
    rm -f "$DIR/tap" "$DIR/flights_turn"
}

# Acts on a tap at ($1, $2). Runs inside the touch watcher, so it talks to
# the main loop with signals: TERM = close, USR1 = refresh now.
handle_tap() {
    log "tap at x=$1 y=$2"
    button=""
    [ "$2" -ge "$TABS_MIN_Y" ] && button=$(button_at "$1")
    if [ "$1" -ge "$CLOSE_MIN_X" ] && [ "$2" -le "$CLOSE_MAX_Y" ]; then
        log "close button tapped"
        kill "$MAIN_PID"
    elif touch_locked; then
        :                               # nothing but the close button reacts
    elif in_flights; then
        if [ -n "$button" ]; then
            # An icon: stay on its screen, or change to the other one.
            open_now=flights
            [ -f "$DIR/bus" ] && open_now=bus
            [ -f "$DIR/waste" ] && open_now=waste
            [ "$button" = "$open_now" ] || open_special "$button"
        elif [ "$2" -ge "$TABS_MIN_Y" ]; then
            # A tab: back to the weather, on that tab.
            width=$((TABS_WIDTH - $(buttons_width)))
            tab=$(( ($1 - TABS_LEFT) * $(tab_count) / width ))
            [ "$tab" -lt 0 ] && tab=0
            nth_tab "$tab" > "$DIR/view"
            rm -f "$DIR/page" "$DIR/mode" "$DIR/bus" "$DIR/waste" "$DIR/flights_turn"
        elif [ "$2" -gt "$CLOSE_MAX_Y" ]; then
            # On the screen itself: let the server act on what is under the finger.
            echo "$1,$2" > "$DIR/tap"
        fi
        kill -USR1 "$MAIN_PID"
    elif in_alert; then
        # The bottom bar leads back to the weather; anywhere else shows the next alert.
        if [ "$2" -ge "$TABS_MIN_Y" ]; then
            rm -f "$DIR/alert"
            kill -USR1 "$MAIN_PID"
        else
            turn_alert cycle
        fi
    elif [ "$(alert_count)" -ge 1 ] && on_alert_mark "$1" "$2"; then
        # The alert banner, or the warning triangle by the place name: open the alert.
        echo 0 > "$DIR/alert"
        kill -USR1 "$MAIN_PID"
    elif [ -n "$button" ]; then
        # An icon in the bar: open its screen.
        open_special "$button"
        kill -USR1 "$MAIN_PID"
    elif [ "$2" -ge "$TABS_MIN_Y" ]; then
        # Tab bar: remember the chosen tab, then refresh. The icons,
        # when shown, take their slice off the right end.
        width=$((TABS_WIDTH - $(buttons_width)))
        tab=$(( ($1 - TABS_LEFT) * $(tab_count) / width ))
        [ "$tab" -lt 0 ] && tab=0
        nth_tab "$tab" > "$DIR/view"
        rm -f "$DIR/page"
        kill -USR1 "$MAIN_PID"
    elif [ "$2" -gt "$CLOSE_MAX_Y" ] && [ "$2" -lt "$REFRESH_MAX_Y" ]; then
        # Upper half of the screen: refresh now, same design.
        kill -USR1 "$MAIN_PID"
    elif [ "$(cat "$DIR/view" 2>/dev/null)" = hours ]; then
        # Lower half of the hour-by-hour tab: the next page, and round to the first again.
        turn_page cycle
    fi
}

# The hour-by-hour tab has this many pages (8 hours each). Must match the server.
HOUR_PAGES=3

# Turns the page of the hour-by-hour tab: "next", "prev", or "cycle" (next,
# and from the last page back to the first).
turn_page() {
    [ "$(cat "$DIR/view" 2>/dev/null)" = hours ] || return
    current=$(cat "$DIR/page" 2>/dev/null)
    case "$current" in
        [0-9]) ;;
        *) current=0 ;;
    esac
    case "$1" in
        next)  new=$((current + 1)); [ "$new" -ge "$HOUR_PAGES" ] && return ;;
        prev)  new=$((current - 1)); [ "$new" -lt 0 ] && return ;;
        cycle) new=$(( (current + 1) % HOUR_PAGES )) ;;
        *)     return ;;
    esac
    echo "$new" > "$DIR/page"
    kill -USR1 "$MAIN_PID"
}

# Acts on a finger movement from ($1, $2) to ($3, $4): a tap if it barely
# moved, a swipe if it moved mostly up or down.
handle_touch() {
    dx=$(( $3 - $1 ))
    dy=$(( $4 - $2 ))
    [ "$dx" -lt 0 ] && dx=$(( -dx ))
    if in_flights || touch_locked; then
        handle_tap "$3" "$4"            # no swipes on the flight screen, or with the touch lock on
    elif [ "$dy" -le "-$SWIPE_MIN" ] && [ "$dx" -lt "$(( -dy ))" ]; then
        log "swipe up"
        if in_alert; then turn_alert next; else turn_page next; fi
    elif [ "$dy" -ge "$SWIPE_MIN" ] && [ "$dx" -lt "$dy" ]; then
        log "swipe down"
        if in_alert; then turn_alert prev; else turn_page prev; fi
    else
        handle_tap "$3" "$4"
    fi
}

# Reads the touchscreen and calls handle_touch when a finger is lifted, with
# where it first touched (sx, sy) and where it left (tx, ty).
#
# Linux delivers input as 16-byte events: 8 bytes of time, then a type and a
# code (2 bytes each) and a 4-byte value. "od -d" prints those as an address
# followed by eight 16-bit numbers, so type = $6, code = $7 and value = $8.
#   type 3 (position):  code 53 or 0 = x, code 54 or 1 = y
#   type 3, code 57:    value 65535 (-1) = finger lifted
#   type 1, code 330:   value 0 = finger lifted
touch_watch() {
    exec 3<"$TOUCH_DEV" || return
    tx=0
    ty=0
    sx=0
    sy=0
    while true; do
        set -- $(dd bs=16 count=1 <&3 2>/dev/null | od -d)
        if [ $# -lt 9 ]; then
            sleep 1
            continue
        fi
        case "$6:$7" in
            3:53|3:0) tx=$8; [ "$sx" = 0 ] && sx=$8 ;;
            3:54|3:1) ty=$8; [ "$sy" = 0 ] && sy=$8 ;;
            3:57|1:330)
                if [ "$8" = 65535 ] || [ "$6:$8" = "1:0" ]; then
                    # Both "finger lifted" events can arrive for one tap; the
                    # position is cleared so the second one is ignored.
                    if [ "$tx" -gt 0 ] && [ "$ty" -gt 0 ]; then
                        handle_touch "$sx" "$sy" "$tx" "$ty"
                    fi
                    tx=0
                    ty=0
                    sx=0
                    sy=0
                fi
                ;;
        esac
    done
}

# ==============================================================================
# 5. Start and stop
# ==============================================================================

# Launcher: this part runs when you tap the scriptlet.
if [ "$1" != "--loop" ]; then
    mkdir -p "$DIR"
    if [ -f "$PIDFILE" ] && kill -0 "$(cat "$PIDFILE")" 2>/dev/null; then
        # Already running: tapping again stops it.
        kill "$(cat "$PIDFILE")"
        log "stop requested"
        exit 0
    fi
    # Run a detached copy so it survives the launcher (and the interface) exiting.
    cp "$0" "$RUN"
    if command -v setsid >/dev/null 2>&1; then
        setsid sh "$RUN" --loop "$0" </dev/null >/dev/null 2>&1 &
    else
        sh "$RUN" --loop "$0" </dev/null >/dev/null 2>&1 &
    fi
    exit 0
fi

# Everything below runs in the detached copy.
MAIN_PID=$$
SOURCE=$2                           # the file in "documents" this copy was made from
STATE=""                            # what is on screen: ok, offline or night
SWITCH=0                            # 1 = a tap asked for a refresh
SLEEP_PID=""
TOUCH_PID=""
LIGHT_NOW=""
# A copy that has just replaced an older one (see update_script) takes over
# what that one knew about the Kindle's own state.
RESTARTED=${KW_RESTARTED:-0}
GUI_STOPPED=${KW_GUI_STOPPED:-0}    # 1 = we stopped the Kindle interface
if [ "$RESTARTED" = 1 ]; then
    LIGHT_BEFORE=$KW_LIGHT_BEFORE
else
    LIGHT_BEFORE=$(lipc-get-prop com.lab126.powerd flIntensity 2>/dev/null)
fi
TOUCH_DEV=""
[ "$TOUCH_CONTROLS" = 1 ] && TOUCH_DEV=$(find_touchscreen)

# Puts the Kindle back the way it was.
restore() {
    lipc-set-prop com.lab126.powerd preventScreenSaver 0 2>/dev/null
    if [ "$LIGHT_CONTROL" = 1 ] && [ -n "$LIGHT_BEFORE" ]; then
        lipc-set-prop com.lab126.powerd flIntensity "$LIGHT_BEFORE" 2>/dev/null
    fi
    if [ "$GUI_STOPPED" = 1 ]; then
        start lab126_gui >/dev/null 2>&1
    fi
    # With STOP_GUI=0 the interface keeps running and redraws on the next tap.
}

# Runs when the display is closed (X tapped, or the scriptlet tapped again).
cleanup() {
    [ -n "$SLEEP_PID" ] && kill "$SLEEP_PID" 2>/dev/null
    [ -n "$TOUCH_PID" ] && kill "$TOUCH_PID" 2>/dev/null
    # Restarting the Kindle interface takes about half a minute; say so meanwhile.
    if [ "$GUI_STOPPED" = 1 ] && [ -f "$DIR/closing.png" ]; then
        eips -f -g "$DIR/closing.png" >/dev/null 2>&1
    fi
    restore
    rm -f "$PIDFILE"
    log "stopped"
    exit 0
}
trap cleanup TERM INT
trap 'SWITCH=1' USR1

rm -f "$DIR/mode" "$DIR/tap" "$DIR/flights_open" "$DIR/flights_turn" "$DIR/alert" "$DIR/bus" "$DIR/waste"      # always start on the weather
echo $$ > "$PIDFILE"
log "started (version $SCRIPT_VERSION, interval $INTERVAL_MIN min, server $SERVER_URL)"
load_view

# Give the scriptlet launcher a moment to finish with the screen, so it does
# not paint over the first image.
[ "$RESTARTED" = 1 ] || sleep 3

# The lines of text printed with eips if the first download fails. It prints
# plain ASCII only, so the Norwegian lines avoid the letters ae, o and a with marks.
if [ "$LANGUAGE" = en ]; then
    MSG_NO_SERVER="No contact with the server:"
    MSG_CHECK="Check Wi-Fi, or download the file again from admin.php."
    MSG_LOG="More in kindle-weather/log.txt"
else
    MSG_NO_SERVER="Ingen kontakt med serveren:"
    MSG_CHECK="Sjekk Wi-Fi, eller last ned filen igjen fra admin.php."
    MSG_LOG="Mer i kindle-weather/log.txt"
fi

# The first refresh happens before taking over the screen, so a wrong address
# leaves you with a working Kindle and a message instead of a frozen display.
# Nothing is printed while it downloads: the library stays as it is for the
# few seconds it takes, and then the picture appears.
refresh first
FIRST=$?
if [ "$FIRST" != 0 ] && [ ! -f "$DIR/weather.png" ]; then
    # The library repaints once after the launcher exits, so the message is
    # printed again a little later to stay readable.
    log "first refresh failed, giving up"
    for wait in 0 5; do
        sleep "$wait"
        eips 2 2 "$MSG_NO_SERVER" 2>/dev/null
        eips 2 3 "$SERVER_URL" 2>/dev/null
        eips 2 5 "$MSG_CHECK" 2>/dev/null
        eips 2 6 "$MSG_LOG" 2>/dev/null
    done
    rm -f "$PIDFILE"
    exit 1
fi

# Take over the screen right away. Anything else that needs the server
# waits until the picture is safely up, because the library paints over it
# for as long as the Kindle's interface is running.
lipc-set-prop com.lab126.powerd preventScreenSaver 1 2>/dev/null
log_power
apply_light

if [ "$GUI_STOPPED" = 1 ]; then
    show_current                # the copy before this one had already stopped the interface
elif [ "$STOP_GUI" = 1 ]; then
    if stop lab126_gui >/dev/null 2>&1; then
        GUI_STOPPED=1
        sleep 3
        show_current            # stopping the interface can clear the screen
    else
        log "could not stop the interface, continuing with it running"
    fi
else
    sleep 4
    show_current                # the interface may repaint once after the launcher exits
fi

# Now the two pictures kept in reserve: the goodbye screen and "no connection".
fetch "$SERVER_URL?view=closing" "$DIR/closing.png"
[ "$FIRST" = 0 ] && fetch "$SERVER_URL?$query&view=offline" "$DIR/offline.png"

if [ -n "$TOUCH_DEV" ]; then
    touch_watch &
    TOUCH_PID=$!
    log "touch controls active ($TOUCH_DEV)"
elif [ "$TOUCH_CONTROLS" = 1 ]; then
    log "no touchscreen device found, touch controls disabled"
fi

END_MARKER="# END kindle-weather"

# True when two files have the same contents.
same_file() {
    if command -v cmp >/dev/null 2>&1; then
        cmp -s "$1" "$2"
    else
        [ "$(md5sum < "$1")" = "$(md5sum < "$2")" ]
    fi
}

# When the script in "documents" has been replaced with a new one, starts
# that one in place of this copy, so a new version takes effect without
# closing and reopening the display. A file with errors in it (a copy cut
# short, or saved with Windows line endings) is left alone.
REJECTED=""
update_script() {
    [ -n "$SOURCE" ] && [ -f "$SOURCE" ] || return 0
    same_file "$SOURCE" "$RUN" && return 0
    # The last line of a complete script is the end marker; a copy cut short lacks it.
    if ! sh -n "$SOURCE" 2>/dev/null || [ "$(tail -n 1 "$SOURCE")" != "$END_MARKER" ]; then
        sum=$(md5sum < "$SOURCE")
        [ "$sum" = "$REJECTED" ] || log "the script in documents has changed but has errors; keeping the running one"
        REJECTED=$sum
        return 0
    fi
    log "the script in documents has changed; restarting with it"
    cp "$SOURCE" "$RUN.new" && mv "$RUN.new" "$RUN" || return 0
    [ -n "$TOUCH_PID" ] && kill "$TOUCH_PID" 2>/dev/null
    KW_RESTARTED=1 KW_GUI_STOPPED=$GUI_STOPPED KW_LIGHT_BEFORE=$LIGHT_BEFORE exec sh "$RUN" --loop "$SOURCE"
}

# True when the bus screen takes a turn in the rotation right now. The server
# decides, from the hours and weekdays chosen on the admin page.
bus_turn_now() {
    bus_on && grep -q '^ROTATE_BUS=1$' "$DIR/server-settings.txt" 2>/dev/null
}

# True when the waste screen takes a turn in the rotation right now. The
# server decides: always, or only around a pickup day.
waste_turn_now() {
    waste_on && grep -q '^ROTATE_WASTE=1$' "$DIR/server-settings.txt" 2>/dev/null
}

# Prints what the rotation shows next: the tab after the one on screen, then
# "bus", "waste" and "flights" after the last tab when those screens take part.
next_turn() {
    turns=$TABS
    bus_turn_now && turns="$turns bus"
    waste_turn_now && turns="$turns waste"
    [ "$ROTATE_FLIGHTS" = 1 ] && flights_on && turns="$turns flights"
    load_view
    current=$VIEW
    if [ -f "$DIR/flights_turn" ]; then
        current=flights
        [ -f "$DIR/bus" ] && current=bus
        [ -f "$DIR/waste" ] && current=waste
    fi
    first=""
    found=0
    for turn in $turns; do
        [ -z "$first" ] && first=$turn
        if [ "$found" = 1 ]; then
            echo "$turn"
            return
        fi
        [ "$turn" = "$current" ] && found=1
    done
    echo "$first"
}

# How long a tab stays before the next scheduled refresh, in seconds.
turn_seconds() {
    if [ "$ROTATE" = 1 ] && [ "$ROTATE_MIN" -ge 1 ]; then
        echo $((ROTATE_MIN * 60))
    else
        echo $((INTERVAL_MIN * 60))
    fi
}

# Seconds until the next scheduled refresh is due (0 when it already is).
# NEXT_REFRESH is a clock time, so taps and the flight screen's own
# refreshes in between do not move it.
seconds_left() {
    left=$(( NEXT_REFRESH - $(date +%s) ))
    [ "$left" -gt 0 ] || left=0
    echo "$left"
}

# Sets the time of the next scheduled refresh: one turn after the last one
# was due, so the time the refresh itself takes does not add up. After a
# long gap (quiet hours, an open flight screen) it counts from now.
schedule_next() {
    NEXT_REFRESH=$(( NEXT_REFRESH + $(turn_seconds) ))
    [ "$NEXT_REFRESH" -gt "$(date +%s)" ] || NEXT_REFRESH=$(( $(date +%s) + $(turn_seconds) ))
}

# How many aircraft the flight screen would show, from the server's last
# answer. Empty when the server did not say (an older server, or rotation
# without the flight screen).
aircraft_in_range() {
    sed -n 's/^AIRCRAFT=\([0-9][0-9]*\)$/\1/p' "$DIR/server-settings.txt" 2>/dev/null
}

# A scheduled refresh while rotating: shows the next tab, or gives the
# flight screen its turn. The file "flights_turn" marks a flight screen that
# is only there for its turn: the screen keeps refreshing, and is replaced
# when the next scheduled refresh is due.
rotate() {
    turn=$(next_turn)
    if in_flights; then
        leave_flights
    fi
    # An empty sky is not worth a turn: go straight on to the first tab.
    if [ "$turn" = flights ] && [ "$(aircraft_in_range)" = 0 ]; then
        log "no aircraft in range: skipping the flight screen"
        turn=${TABS%% *}
    fi
    if [ "$turn" = flights ] || [ "$turn" = bus ] || [ "$turn" = waste ]; then
        case "$turn" in bus|waste) : > "$DIR/$turn" ;; esac
        date +%s > "$DIR/mode"
        : > "$DIR/flights_open"
        : > "$DIR/flights_turn"
        refresh_flights
    else
        echo "$turn" > "$DIR/view"
        refresh loaded
    fi
}

# ==============================================================================
# 6. Main loop
# ==============================================================================

NEXT_REFRESH=$(date +%s)
schedule_next

while true; do
    # Sleep until the next scheduled refresh; a tap (USR1) cuts the wait short.
    if [ "$SWITCH" != 1 ]; then
        pause=$(seconds_left)
        if in_flights; then
            # The flight screen refreshes often. One the user opened stays
            # until it is closed or times out; one that is having its turn
            # in the rotation still gives way when the turn is over.
            interval=$(special_interval)
            if [ ! -f "$DIR/flights_turn" ] || [ "$pause" -gt "$interval" ]; then
                pause=$interval
            fi
        fi
        [ "$pause" -ge 1 ] || pause=1
        sleep "$pause" &
        SLEEP_PID=$!
        wait "$SLEEP_PID"
    fi
    [ -n "$SLEEP_PID" ] && kill "$SLEEP_PID" 2>/dev/null
    SLEEP_PID=""

    [ "$SWITCH" = 1 ] || update_script
    # Only a tap keeps the weather alert screen open; the next scheduled
    # refresh goes back to the weather.
    [ "$SWITCH" = 1 ] || rm -f "$DIR/alert"
    apply_light
    if [ "$SWITCH" = 1 ]; then
        # A tap always gets a fresh picture, also during quiet hours.
        SWITCH=0
        load_view
        refresh quick
    elif in_flights && { is_quiet || { [ ! -f "$DIR/flights_turn" ] && flights_expired; }; }; then
        # Left open: go back to the weather rather than polling all night.
        leave_flights
        if is_quiet; then night; else refresh quick; fi
    elif in_flights && { [ ! -f "$DIR/flights_turn" ] || [ "$(seconds_left)" -gt 0 ]; }; then
        refresh_flights
    elif is_quiet; then
        night
        schedule_next
    else
        # The settings are fetched before deciding, so that switching the
        # rotation on or off on the admin page works from the very next refresh.
        wait_wifi || log "wifi not connected, trying anyway"
        load_server_settings
        if [ "$ROTATE" = 1 ]; then
            rotate
        else
            # Rotation was switched off while the flight screen had its turn.
            [ -f "$DIR/flights_turn" ] && leave_flights
            refresh loaded
        fi
        send_log
        schedule_next
    fi
done

# Keep this as the very last line: update_script uses it to tell a complete file from one cut short.
# END kindle-weather
