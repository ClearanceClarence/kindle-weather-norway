<?php

declare(strict_types=1);

/*
 * Pieces shared between screens: header, footer, the bottom bar with the
 * tabs and the icons for the other screens, alert banner, radar strip, and
 * the compact "current conditions" block.
 *
 * All coordinates are screen pixels. Text is positioned by the vertical
 * middle of its capital letters unless a call says 'baseline'.
 */

// Horizontal layout shared by every screen (the screen is 1072 x 1448).
const LEFT = 64;
const RIGHT = 1008;
const CONTENT = 944;                 // RIGHT - LEFT

// Touch layout. The Kindle script (server/kindle/kindle-weather.sh) uses the same
// numbers to decide what a tap means: the close button sits in the top right
// corner, and the rounded bar at the bottom holds the tabs and, at its right
// end, an icon for each of the other screens.
const BAR_TOP = 1342;
const BAR_HEIGHT = 66;
const FLIGHT_BUTTON_WIDTH = 92;    // the first icon's slice of the bar, at its right end
const BIN_BUTTON_SCALE = 0.78;      // the bin glyph in the bar
const BAR_ICON_FROM_RIGHT = 46;     // the first icon's center, in from the bar's rounded end
const BAR_ICON_PILL = 68;           // width of the black pill behind the open screen's icon
const BAR_DIVIDER_INSET = 4;        // the divider sits this far into the icons' slice
const BUS_BUTTON_WIDTH = 80;        // each further icon's slice, left of the first one

// At or below this battery level the display asks to be charged.
const LOW_BATTERY = 15;

const SCREEN_CENTER = 536;
const CLOSE_BUTTON_SIZE = 52;       // the ring around the cross
const CLOSE_BUTTON_GAP = 28;        // between the close button and what stands left of it

const HEADER_NAME_Y = 74;            // the place name's middle
const HEADER_DATE_Y = 124;          // the date's middle, on the line under the name
const HEADER_MARK_Y = 78;           // the middle of the close button and the battery

/**
 * The close button in the top right corner: a cross in a ring, with its
 * middle at height $middle. The area the Kindle script takes as a tap on it
 * (CLOSE_MIN_X and CLOSE_MAX_Y there) is much larger than the mark.
 */
function draw_close_button(Canvas $canvas, float $middle, int $ring = LINE): void
{
    $center = RIGHT - CLOSE_BUTTON_SIZE / 2;
    $canvas->pillOutline(RIGHT - CLOSE_BUTTON_SIZE, $middle - CLOSE_BUTTON_SIZE / 2, CLOSE_BUTTON_SIZE, CLOSE_BUTTON_SIZE, 3, $ring);
    $canvas->stroke([[$center - 9, $middle - 9], [$center + 9, $middle + 9]], 3.5, GRAY);
    $canvas->stroke([[$center + 9, $middle - 9], [$center - 9, $middle + 9]], 3.5, GRAY);
}

/**
 * The top of every screen: the place with the date under it on the left, the
 * battery and the close button on the right, and a warning triangle beside
 * the place while an alert is in force. A place written on two lines gets
 * its second line in front of the date.
 *
 * @param array{0: string, 1: string} $place   the place's first and second line; the second may be empty
 * @param int|null                    $battery the Kindle's battery level, or null to leave it out
 * @param bool                        $touch   draw the close button
 */
function draw_header(Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert = false): void
{
    [$name, $area] = $place;
    $x = RIGHT;
    if ($touch) {
        draw_close_button($canvas, HEADER_MARK_Y);
        $x -= CLOSE_BUTTON_SIZE + CLOSE_BUTTON_GAP;
    }
    if ($battery !== null) {
        $low = $battery <= LOW_BATTERY;
        $weight = $low ? 'Bold' : 'Medium';
        $label = $battery . ' %' . ($low ? t(' · lad') : '');
        $canvas->text($label, $x, HEADER_MARK_Y, 30, $weight, $low ? INK : GRAY, 'right');
        $x -= $canvas->textWidth($label, 30, $weight) + 10 + 53;
        $canvas->battery($x, HEADER_MARK_Y - 15, $battery);
        $x -= 32;
    }

    $size = $canvas->fit($name, 60, 'Bold', $x - LEFT - ($alert ? 66 : 0));
    $canvas->text($name, LEFT, HEADER_NAME_Y, $size, 'Bold');
    if ($alert) {
        // Shown on every design while a weather alert is in force.
        $canvas->warning(LEFT + $canvas->textWidth($name, $size, 'Bold') + 18, HEADER_NAME_Y - 23, 44, INK, PAPER);
    }
    $line = $area === '' ? $date : $area . '  ·  ' . $date;
    $canvas->text($line, LEFT, HEADER_DATE_Y, $canvas->fit($line, 32, 'Medium', CONTENT), 'Medium', GRAY);
}

/**
 * Footer line, plus the bottom bar when the screen is used with touch.
 *
 * @param string $updated when the picture was made, as it is written ("14:05")
 * @param string $view    the tab that is open; a screen that is no tab gets no bar
 * @param string $stale   when the forecast was fetched, if it is over an hour old; otherwise ''
 */
function draw_footer(Canvas $canvas, string $updated, bool $touch = false, string $view = '', string $stale = ''): void
{
    $tabs = $touch && !touch_locked() && isset(active_tabs()[$view]);
    $y = $tabs ? 1312 : 1387;
    if ($stale !== '') {
        // The forecast itself is more than an hour old: make that hard to miss.
        $canvas->text(t('Oppdatert ') . $updated . t(' (varsel fra ') . $stale . ')', LEFT, $y, 28, 'Bold', INK);
    } else {
        $canvas->text(t('Oppdatert ') . $updated, LEFT, $y, 28, 'Medium', GRAY);
    }
    $canvas->text(t('Data fra Meteorologisk institutt'), RIGHT, $y, 28, 'Medium', GRAY, 'right');
    if (!$tabs) {
        return;
    }
    draw_bar($canvas, $view);
}

/**
 * The other screens in the bottom bar that are switched on, from the right:
 * the plane, the bus and the waste bin. The Kindle script keeps the same
 * order; see button_at() there.
 *
 * @return list<string>
 */
function bar_buttons(): array
{
    return array_keys(array_filter(['flights' => flight_button(), 'bus' => bus_button(), 'waste' => waste_button()]));
}

/**
 * The width the icons take at the right end of the bottom bar. The Kindle
 * script works out the same number; see buttons_width() there.
 */
function bar_buttons_width(): float
{
    $count = count(bar_buttons());
    return $count === 0 ? 0 : FLIGHT_BUTTON_WIDTH + ($count - 1) * BUS_BUTTON_WIDTH;
}

/**
 * The bottom bar of every screen: the weather tabs in words, then a divider
 * and an icon for each of the other screens. $active is the tab or the
 * screen ('flights', 'bus' or 'waste') that is open, shown as a black pill.
 */
function draw_bar(Canvas $canvas, string $active): void
{
    $middle = BAR_TOP + BAR_HEIGHT / 2;
    $canvas->pillOutline(LEFT, BAR_TOP, CONTENT, BAR_HEIGHT, 3, LINE);
    $tabsWidth = CONTENT - bar_buttons_width();
    $tabWidth = $tabsWidth / count(active_tabs());
    $i = 0;
    foreach (active_tabs() as $key => $label) {
        $x = LEFT + $i * $tabWidth;
        $open = $key === $active;
        if ($open) {
            $canvas->pill($x + 6, BAR_TOP + 6, $tabWidth - 12, BAR_HEIGHT - 12, INK);
        }
        $label = t($label);
        $weight = $open ? 'Bold' : 'Medium';
        $canvas->text($label, $x + $tabWidth / 2, $middle + 1, $canvas->fit($label, 34, $weight, $tabWidth - 30), $weight, $open ? PAPER : INK, 'center');
        $i++;
    }
    $buttons = bar_buttons();
    if ($buttons === []) {
        return;
    }
    $canvas->rect(LEFT + $tabsWidth + BAR_DIVIDER_INSET, BAR_TOP + 14, 2, BAR_HEIGHT - 28, LINE);
    foreach ($buttons as $index => $name) {
        $x = RIGHT - BAR_ICON_FROM_RIGHT - $index * BUS_BUTTON_WIDTH;
        $open = $name === $active;
        if ($open) {
            $canvas->pill($x - BAR_ICON_PILL / 2, BAR_TOP + 6, BAR_ICON_PILL, BAR_HEIGHT - 12, INK);
        }
        $color = $open ? PAPER : INK;
        match ($name) {
            'flights' => $canvas->plane($x, $middle, 20, 45, $color),
            'bus'     => draw_bus_glyph($canvas, $x, $middle, $color, $open ? INK : PAPER),
            'waste'   => draw_bin_glyph($canvas, $x, $middle + 1, $color, BIN_BUTTON_SCALE),
        };
    }
}

/** A small bus seen from the front, centered on ($cx, $cy). */
function draw_bus_glyph(Canvas $canvas, float $cx, float $cy, int $color, int $background): void
{
    $canvas->rect($cx - 15, $cy - 16, 30, 27, $color);
    $canvas->rect($cx - 11, $cy - 12, 22, 11, $background);
    $canvas->disc($cx - 8, $cy + 5, 2.6, $background);
    $canvas->disc($cx + 8, $cy + 5, 2.6, $background);
    $canvas->rect($cx - 12, $cy + 11, 6, 6, $color);
    $canvas->rect($cx + 6, $cy + 11, 6, 6, $color);
}

/** A waste bin centered on ($cx, $cy): a lid with a handle over a tapering body. $scale 1 is 41 px tall. */
function draw_bin_glyph(Canvas $canvas, float $cx, float $cy, int $color, float $scale = 1): void
{
    $s = $scale;
    $canvas->rect($cx - 6 * $s, $cy - 21 * $s, 12 * $s, 5 * $s, $color);
    $canvas->rect($cx - 18 * $s, $cy - 16 * $s, 36 * $s, 6 * $s, $color);
    $canvas->stroke([[$cx - 14 * $s, $cy - 6 * $s], [$cx - 11 * $s, $cy + 20 * $s], [$cx + 11 * $s, $cy + 20 * $s], [$cx + 14 * $s, $cy - 6 * $s]], 4.5 * $s, $color);
    $canvas->rect($cx - 2 * $s, $cy - 2 * $s, 4 * $s, 16 * $s, $color);
}

/**
 * Black banner with the alert in force, or another notice: aurora, low
 * battery, waste pickup.
 *
 * @param array{text: string, when: string, icon?: string, icons?: list<string>, detail?: string} $alert
 *        'icon' is 'aurora' or 'waste' for those notices; 'icons' are the waste symbols' files;
 *        'detail' is shown on a second line when the banner is tall enough
 */
function draw_alert(Canvas $canvas, array $alert, float $y, float $height): void
{
    $canvas->rect(LEFT, $y, CONTENT, $height, INK);
    $cy = $y + $height / 2;
    // A tall banner has room for what the alert says to expect, on a second line.
    $detail = $height >= 96 ? ($alert['detail'] ?? '') : '';
    if ($detail !== '') {
        $cy = $y + 29;
        $lines = wrap_text($canvas, $detail, 26, 'Medium', CONTENT - 90 - 22 - 30);
        $canvas->text($lines[0] . (count($lines) > 1 ? ' …' : ''), LEFT + 90, $y + $height - 25, 26, 'Medium', PAPER);
    }
    $textX = LEFT + 90;
    if (($alert['icon'] ?? '') === 'aurora') {
        $canvas->sparkle(LEFT + 45, $cy, 24, PAPER);
    } elseif (($alert['icon'] ?? '') === 'waste') {
        // The symbols of the waste types being collected, or a bin when there are none to show.
        $iconX = LEFT + 14;
        foreach ($alert['icons'] ?? [] as $file) {
            [$iconWidth, $iconHeight] = waste_symbol_size($file, 46, 110);
            if ($canvas->image($file, $iconX, $cy - $iconHeight / 2, $iconWidth, $iconHeight)) {
                $iconX += $iconWidth + 8;
            }
        }
        if ($iconX <= LEFT + 14) {
            draw_bin_glyph($canvas, LEFT + 45, $cy, PAPER);
        } else {
            $textX = $iconX + 8;
        }
    } else {
        $canvas->warning(LEFT + 22, $cy - 21, 46, PAPER, INK);
    }
    $room = RIGHT - 24 - $textX;
    if ($alert['when'] !== '') {
        $canvas->text($alert['when'], RIGHT - 22, $cy, 30, 'Medium', PAPER, 'right');
        $room -= $canvas->textWidth($alert['when'], 30, 'Medium') + 24;
    }
    $canvas->text($alert['text'], $textX, $cy, $canvas->fit($alert['text'], 36, 'Bold', $room), 'Bold', PAPER);
}

/**
 * Breaks a text into lines no wider than $width.
 *
 * @return list<string>
 */
function wrap_text(Canvas $canvas, string $text, float $size, string $weight, float $width): array
{
    $lines = [];
    $line = '';
    foreach (explode(' ', $text) as $word) {
        $longer = $line === '' ? $word : $line . ' ' . $word;
        if ($line !== '' && $canvas->textWidth($longer, $size, $weight) > $width) {
            $lines[] = $line;
            $line = $word;
        } else {
            $line = $longer;
        }
    }
    $lines[] = $line;
    return $lines;
}

/**
 * A wind arrow centered on ($cx, $cy), pointing the way the wind blows: the
 * plain pointer, or the arrow with feathers for the strength when that is
 * chosen in the settings.
 *
 * @param float $len     half the arrow's length
 * @param float $fromDeg where the wind comes from
 * @param float $speed   the wind speed in m/s
 */
function draw_wind_arrow(Canvas $canvas, float $cx, float $cy, float $len, float $fromDeg, float $speed): void
{
    if (wind_arrows() === 'feathers') {
        $canvas->barb($cx, $cy, $len, $fromDeg, $speed);
    } else {
        $canvas->pointer($cx, $cy, $len, $fromDeg);
    }
}

/**
 * The notice that the Kindle needs charging, in the shape of the other
 * banners, or null while the battery is above LOW_BATTERY or unknown.
 *
 * @return array{text: string, when: string}|null
 */
function low_battery_banner(?int $battery): ?array
{
    return ($battery !== null && $battery <= LOW_BATTERY)
        ? ['text' => t('Lavt batteri: sett Kindle til lading'), 'when' => $battery . ' %']
        : null;
}

/**
 * Radar strip: will it rain in the next 90 minutes?
 *
 * @param array{rates: list<float>, text: string}|null $nowcast from build_nowcast(); null when there is no radar data
 */
function draw_nowcast(Canvas $canvas, ?array $nowcast, float $y): void
{
    $canvas->text(t('Neste 90 minutter'), LEFT, $y + 28, 26, 'Medium', GRAY);
    if ($nowcast === null) {
        $canvas->text(t('Ingen radardata'), LEFT, $y + 68, 34, 'Bold');
        return;
    }
    $canvas->text($nowcast['text'], LEFT, $y + 68, $canvas->fit($nowcast['text'], 34, 'Bold', 390), 'Bold');

    $x0 = 480;
    $base = $y + 82;
    $pitch = (RIGHT - $x0) / count($nowcast['rates']);
    foreach ($nowcast['rates'] as $i => $rate) {
        $x = $x0 + $i * $pitch;
        if ($rate < 0.1) {
            $canvas->rect($x, $base - 3, $pitch - 8, 3, LINE);
        } else {
            // Square-root scale, so light rain is still visible next to heavy rain.
            $height = max(8, 44 * sqrt(min($rate, 6) / 6));
            $canvas->rect($x, $base - $height, $pitch - 8, $height, INK);
        }
    }
    $canvas->text(t('nå'), $x0, $y + 20, 22, 'Medium', GRAY);
    $canvas->text('90 min', RIGHT - 8, $y + 20, 22, 'Medium', GRAY, 'right');
}

/**
 * Compact current conditions: icon and temperature left, the weather in
 * words and the given lines right.
 *
 * @param array<string, mixed> $model
 * @param float                $icon     the icon's size
 * @param float                $tempSize the temperature's text size, at most
 * @param list<string>         $lines    gray lines under the weather in words
 */
function draw_current(Canvas $canvas, array $model, float $icon, float $tempSize, array $lines): void
{
    $canvas->icon($model['sym']['icon'], LEFT, 170, $icon, 1.5);
    $tempSize = $canvas->fit($model['temp'], $tempSize, 'Bold', 330);
    $tempX = LEFT + $icon + 28;
    $cy = 170 + $icon / 2;
    $canvas->text($model['temp'], $tempX, $cy, $tempSize, 'Bold');
    $room = RIGHT - $tempX - $canvas->textWidth($model['temp'], $tempSize, 'Bold') - 24;
    $label = $model['sym']['label'];
    $size = $canvas->fit($label, 64, 'Bold', $room);
    if ($size < 44) {
        $label = $model['sym']['short'];
        $size = $canvas->fit($label, 64, 'Bold', $room);
    }
    $canvas->text($label, RIGHT, $cy - 60, $size, 'Bold', INK, 'right');
    foreach ($lines as $i => $line) {
        $canvas->text($line, RIGHT, $cy + 8 + $i * 52, $canvas->fit($line, 38, 'Medium', $room), 'Medium', GRAY, 'right');
    }
}
