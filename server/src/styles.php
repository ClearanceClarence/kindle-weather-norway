<?php

declare(strict_types=1);

/*
 * The selectable looks of the header and the tab bar. draw_header() and
 * draw_footer() in layout.php draw the classic ones and hand over to the
 * functions here for the others.
 *
 * Every header stays above y = 147 and keeps the close mark in the top right
 * corner. Every tab bar keeps the tabs equally wide inside the same box, with
 * the plane button at its right end. The Kindle script decides what a tap
 * means from those positions alone, so it works with every style.
 */

const SCREEN_WIDTH = 1072;
const SCREEN_CENTER = 536;
const CLOSE_X = 982;                 // the middle of the close mark

/** The header and tab bar styles in use. Give a value to set them; render_request() does, once per request. */
function screen_style(?array $style = null): array
{
    static $current = ['header' => 'classic', 'nav' => 'pill'];
    if ($style !== null) {
        $current = $style;
    }
    return $current;
}

/** The close mark: a cross, in a ring or alone. */
function draw_close(Canvas $canvas, float $y, bool $ring, int $gray, float $half = 9): void
{
    if ($ring) {
        $canvas->pillOutline(CLOSE_X - 26, $y - 26, 52, 52, 3, LINE);
    }
    $canvas->stroke([[CLOSE_X - $half, $y - $half], [CLOSE_X + $half, $y + $half]], 3.5, $gray);
    $canvas->stroke([[CLOSE_X + $half, $y - $half], [CLOSE_X - $half, $y + $half]], 3.5, $gray);
}

/**
 * Battery icon and percentage, ending at $right. Returns the x where they
 * start, or $right unchanged when the level is not known.
 */
function draw_battery(Canvas $canvas, ?int $battery, float $right, float $y, float $size, bool $labelWhenLowOnly = false): float
{
    if ($battery === null) {
        return $right;
    }
    $low = $battery <= LOW_BATTERY;
    $x = $right;
    if ($low || !$labelWhenLowOnly) {
        $label = $battery . ' %' . ($low && $labelWhenLowOnly ? t(' · lad') : '');
        $weight = $low ? 'Bold' : 'Medium';
        $canvas->text($label, $x, $y, $size, $weight, $low ? INK : GRAY, 'right');
        $x -= $canvas->textWidth($label, $size, $weight) + 10;
    }
    $canvas->battery($x - 53, $y - 15, $battery);
    return $x - 53;
}

/** Draws the header in one of the styles other than the classic one. */
function draw_styled_header(string $style, Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert): void
{
    match ($style) {
        'band'     => header_band($canvas, $place, $date, $battery, $touch, $alert),
        'dateline' => header_dateline($canvas, $place, $date, $battery, $touch, $alert),
        'centered' => header_centered($canvas, $place, $date, $battery, $touch, $alert),
        'tag'      => header_tag($canvas, $place, $date, $battery, $touch, $alert),
        'minimal'  => header_minimal($canvas, $place, $date, $battery, $touch, $alert),
    };
}

/** White text on a black band across the whole screen. */
function header_band(Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert): void
{
    [$name, $area] = $place;
    $canvas->rect(0, 36, SCREEN_WIDTH, 111, INK);
    $x = RIGHT;
    if ($touch) {
        draw_close($canvas, 91, false, 200, 11);
        $x -= 80;
    }
    $dateSize = $canvas->fit($date, 36, 'Medium', ($x - LEFT) * HEADER_DATE_SHARE);
    $canvas->text($date, $x, $battery === null ? 91 : 76, $dateSize, 'Medium', PAPER, 'right');
    if ($battery !== null) {
        $low = $battery <= LOW_BATTERY;
        $label = t('Batteri ') . $battery . ' %' . ($low ? t(' · lad') : '');
        $canvas->text($label, $x, 116, 24, $low ? 'Bold' : 'Medium', $low ? PAPER : 190, 'right');
    }
    $room = $x - $canvas->textWidth($date, $dateSize, 'Medium') - 24 - LEFT - ($alert ? 62 : 0);
    if ($area === '') {
        $size = $canvas->fit($name, 54, 'Bold', $room);
        $canvas->text($name, LEFT, 91, $size, 'Bold', PAPER);
        $markY = 70;
    } else {
        $size = $canvas->fit($name, 44, 'Bold', $room);
        $canvas->text($name, LEFT, 74, $size, 'Bold', PAPER);
        $canvas->text($area, LEFT, 116, $canvas->fit($area, 28, 'Medium', $room), 'Medium', 190);
        $markY = 54;
    }
    if ($alert) {
        $canvas->warning(LEFT + $canvas->textWidth($name, $size, 'Bold') + 18, $markY, 44, PAPER, INK);
    }
}

/** The date as the large line, with the place as a small line above it. */
function header_dateline(Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert): void
{
    [$name, $area] = $place;
    $x = RIGHT;
    if ($touch) {
        draw_close($canvas, 91, true, GRAY);
        $x -= 80;
    }
    $x = draw_battery($canvas, $battery, $x, 91, 30);
    $room = $x - 24 - LEFT;
    $over = mb_strtoupper($area === '' ? $name : $name . ' · ' . $area);
    $canvas->text($over, LEFT, 60, $canvas->fit($over, 26, 'Bold', $room), 'Bold', GRAY);
    $size = $canvas->fit($date, 54, 'Bold', $room - ($alert ? 62 : 0));
    $canvas->text($date, LEFT, 106, $size, 'Bold');
    if ($alert) {
        $canvas->warning(LEFT + $canvas->textWidth($date, $size, 'Bold') + 18, 85, 44, INK, PAPER);
    }
    $canvas->rect(LEFT, 143, CONTENT, 3, INK);
}

/** The place in the middle between two rules, with the date under it. */
function header_centered(Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert): void
{
    [$name, $area] = $place;
    if ($touch) {
        draw_close($canvas, 78, true, GRAY);
    }
    $batteryEnd = LEFT;
    if ($battery !== null) {
        $low = $battery <= LOW_BATTERY;
        $canvas->battery(LEFT, 63, $battery);
        $canvas->text($battery . ' %', LEFT + 63, 78, 26, $low ? 'Bold' : 'Medium', $low ? INK : GRAY);
        $batteryEnd = LEFT + 63 + $canvas->textWidth($battery . ' %', 26, $low ? 'Bold' : 'Medium');
    }
    // The same room is kept clear on both sides, so the name stays centered.
    $side = max($batteryEnd - LEFT, $touch ? 52 : 0) + 24;
    $markRoom = $alert ? 62 : 0;
    $size = $canvas->fit($name, 52, 'Bold', CONTENT - 2 * $side - 2 * (88 + $markRoom));
    $half = $canvas->textWidth($name, $size, 'Bold') / 2;
    $canvas->text($name, SCREEN_CENTER, 78, $size, 'Bold', INK, 'center');
    $gap = 28 + $markRoom;
    $canvas->rect(LEFT + $side, 77, SCREEN_CENTER - $half - $gap - LEFT - $side, 3, INK);
    $canvas->rect(SCREEN_CENTER + $half + $gap, 77, RIGHT - $side - SCREEN_CENTER - $half - $gap, 3, INK);
    if ($alert) {
        $canvas->warning(SCREEN_CENTER + $half + 16, 57, 44, INK, PAPER);
    }
    $under = $area === '' ? $date : $area . ' · ' . $date;
    $canvas->text($under, SCREEN_CENTER, 124, $canvas->fit($under, 32, 'Medium', CONTENT), 'Medium', GRAY, 'center');
}

/** The place in a black tag, the date beside it, and a double rule under. */
function header_tag(Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert): void
{
    [$name, $area] = $place;
    $x = RIGHT;
    if ($touch) {
        draw_close($canvas, 91, false, GRAY, 10);
        $x -= 66;
    }
    $x = draw_battery($canvas, $battery, $x, 91, 28);
    $size = $canvas->fit($name, 40, 'Bold', 290);
    $tagWidth = $canvas->textWidth($name, $size, 'Bold') + 56;
    $canvas->pill(LEFT, 59, $tagWidth, 64, INK);
    $canvas->text($name, LEFT + $tagWidth / 2, 92, $size, 'Bold', PAPER, 'center');
    $dateX = LEFT + $tagWidth + 24;
    $room = $x - 24 - $dateX - ($alert ? 62 : 0);
    if ($area === '') {
        $dateSize = $canvas->fit($date, 42, 'Medium', $room);
        $canvas->text($date, $dateX, 91, $dateSize, 'Medium');
    } else {
        $dateSize = $canvas->fit($date, 36, 'Medium', $room);
        $canvas->text($date, $dateX, 75, $dateSize, 'Medium');
        $canvas->text($area, $dateX, 111, $canvas->fit($area, 26, 'Medium', $room), 'Medium', GRAY);
    }
    if ($alert) {
        $canvas->warning($dateX + $canvas->textWidth($date, $dateSize, 'Medium') + 18, $area === '' ? 70 : 54, 44, INK, PAPER);
    }
    $canvas->rect(LEFT, 134, CONTENT, 5, INK);
    $canvas->rect(LEFT, 144, CONTENT, 2, INK);
}

/** One small line: the lightest header. */
function header_minimal(Canvas $canvas, array $place, string $date, ?int $battery, bool $touch, bool $alert): void
{
    [$name, $area] = $place;
    $y = 104;
    $x = RIGHT;
    if ($touch) {
        draw_close($canvas, $y, false, FAINT);
        $x -= 62;
    }
    $x = draw_battery($canvas, $battery, $x, $y, 26, true);
    $name = mb_strtoupper($name);
    $rest = '·  ' . mb_strtoupper($area === '' ? $date : $area . '  ·  ' . $date);
    $room = $x - 24 - LEFT - ($alert ? 52 : 0);
    // Both parts shrink together when the line is too long for the room.
    $fullWidth = $canvas->textWidth($name, 30, 'Bold') + 14 + $canvas->textWidth($rest, 30, 'Medium');
    $size = 30 * min(1, $room / $fullWidth);
    $nameWidth = $canvas->textWidth($name, $size, 'Bold');
    $canvas->text($name, LEFT, $y, $size, 'Bold');
    $canvas->text($rest, LEFT + $nameWidth + 14, $y, $size, 'Medium', GRAY);
    if ($alert) {
        $canvas->warning(LEFT + $nameWidth + 14 + $canvas->textWidth($rest, $size, 'Medium') + 16, $y - 18, 36, INK, PAPER);
    }
    $canvas->rect(LEFT, 144, CONTENT, 2, LINE);
}

/**
 * Draws the tab bar in one of the styles other than the classic one.
 * $tabs is key => label, $barWidth the width the tabs share.
 */
function draw_styled_tabs(string $style, Canvas $canvas, array $tabs, string $view, float $barWidth, bool $plane): void
{
    $tabWidth = $barWidth / count($tabs);
    $middle = BAR_TOP + BAR_HEIGHT / 2 + 1;

    if ($style === 'blocks') {
        $canvas->rect(LEFT, BAR_TOP, CONTENT, BAR_HEIGHT, INK);
        $canvas->rect(LEFT + 3, BAR_TOP + 3, CONTENT - 6, BAR_HEIGHT - 6, PAPER);
    } elseif ($style === 'dock') {
        $canvas->pill(LEFT, BAR_TOP, CONTENT, BAR_HEIGHT, INK);
    } elseif ($style === 'underline') {
        $canvas->rect(LEFT, BAR_TOP, CONTENT, 2, LINE);
    }

    $i = 0;
    foreach ($tabs as $key => $label) {
        $x = LEFT + $i * $tabWidth;
        $center = $x + $tabWidth / 2;
        $active = $key === $view;
        $label = t($label);
        $weight = $active ? 'Bold' : 'Medium';
        switch ($style) {
            case 'underline':
                $canvas->text($label, $center, $middle, 36, $weight, $active ? INK : GRAY, 'center');
                if ($active) {
                    $lineWidth = $canvas->textWidth($label, 36, 'Bold') + 36;
                    $canvas->rect($center - $lineWidth / 2, BAR_TOP + BAR_HEIGHT - 7, $lineWidth, 7, INK);
                }
                break;
            case 'blocks':
                if ($active) {
                    $canvas->rect($x, BAR_TOP, $tabWidth, BAR_HEIGHT, INK);
                } elseif ($i > 0) {
                    $canvas->rect($x, BAR_TOP, 3, BAR_HEIGHT, INK);
                }
                $label = mb_strtoupper($label);
                $canvas->text($label, $center, $middle, $canvas->fit($label, 28, 'Bold', $tabWidth - 20), 'Bold', $active ? PAPER : INK, 'center');
                break;
            case 'dot':
                $canvas->text($label, $center, $middle + 6, 36, $weight, $active ? INK : GRAY, 'center');
                if ($active) {
                    $canvas->disc($center, BAR_TOP + 8, 6, INK);
                }
                break;
            case 'dock':
                if ($active) {
                    $canvas->pill($x + 6, BAR_TOP + 6, $tabWidth - 12, BAR_HEIGHT - 12, PAPER);
                }
                $canvas->text($label, $center, $middle, 34, $weight, $active ? INK : PAPER, 'center');
                break;
            case 'chips':
                if ($active) {
                    $canvas->pill($x + 5, BAR_TOP, $tabWidth - 10, BAR_HEIGHT, INK);
                } else {
                    $canvas->pillOutline($x + 5, BAR_TOP, $tabWidth - 10, BAR_HEIGHT, 3, LINE);
                }
                $canvas->text($label, $center, $middle, $canvas->fit($label, 34, $weight, $tabWidth - 44), $weight, $active ? PAPER : INK, 'center');
                break;
        }
        $i++;
    }

    $iconY = BAR_TOP + BAR_HEIGHT / 2 + ($style === 'dot' ? 5 : 0);
    $buttons = bar_buttons();
    foreach ($buttons as $index => $name) {
        if ($style === 'chips') {
            match ($name) {
                'flights' => draw_flight_button($canvas, false),
                'bus'     => draw_bus_button($canvas, false),
                'waste'   => draw_waste_button($canvas, false),
            };
            continue;
        }
        $x = bar_button_x($name) + BAR_HEIGHT / 2;
        $color = GRAY;
        $background = PAPER;
        if ($style === 'blocks') {
            // The buttons are cells of the bar. The leftmost cell runs from the tabs' end.
            $cellRight = RIGHT - $index * BUS_BUTTON_WIDTH;
            $cellLeft = $index === count($buttons) - 1 ? LEFT + $barWidth : $cellRight - BUS_BUTTON_WIDTH;
            $canvas->rect($cellLeft, BAR_TOP, 3, BAR_HEIGHT, INK);
            $x = ($cellLeft + $cellRight) / 2;
            $color = INK;
        } elseif ($style === 'dock') {
            $x -= 6;
            $color = PAPER;
            $background = INK;
        }
        match ($name) {
            'flights' => $canvas->plane($x, $iconY, $color === GRAY ? 22 : 20, 45, $color),
            'bus'     => draw_bus_glyph($canvas, $x, $iconY, $color, $background),
            'waste'   => draw_bin_glyph($canvas, $x, $iconY + 1, $color, BIN_BUTTON_SCALE),
        };
    }
}
