<?php

declare(strict_types=1);

/*
 * The waste pickup screen: the next pickup day with a large tile for each
 * waste type, and the days after it as a list. The data comes from src/waste.php.
 */

const WASTE_TILE_GAP = 28;
const WASTE_TILE_HEIGHT = 300;
const WASTE_TILE_SHADE = 236;
const WASTE_TILE_COLUMNS = 3;          // the tiles are sized for three across; more types make them narrower
const WASTE_SYMBOL_MAX = 180;
const WASTE_NAME_MIN_SIZE = 28;        // a name that would be smaller than this on a tile is broken in two
const WASTE_ROW_HEIGHT = 124;
const WASTE_ROWS_MAX = 4;
const WASTE_ROW_SYMBOL = 76;
const WASTE_ROW_SYMBOL_WIDEST = 160;   // a symbol of two squares side by side, in the list
const WASTE_ROW_LEFT = LEFT + 400;     // where the symbols start in the list
const WASTE_DAYS_AS_WEEKS = 14;        // from here on the wait is given in weeks

/**
 * Draws the waste screen.
 *
 * @param list<array{day: int, types: array<int, string>}>|null $days the coming pickup days; null when the screen is not set up
 */
function render_waste(?array $days, array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    $now = time();
    draw_header($canvas, [$config['place'], $config['area'] ?? ''], date_text($now), $request['batt'], $request['touch']);

    if ($days === null) {
        bus_message($canvas, t('Renovasjon er ikke satt opp'), t('Fyll inn nøkkel og adresse under «Renovasjon» på innstillingssiden.'));
    } elseif ($days === []) {
        bus_message($canvas, t('Ingen hentedager å vise'), t('Fikk ikke svar fra Norkart, eller adressen har ingen hentinger.'));
    } else {
        $today = strtotime('today', $now);
        draw_waste_next($canvas, $config, $days[0], $today);
        draw_waste_later($canvas, $config, array_slice($days, 1, WASTE_ROWS_MAX), $today);
    }

    // When the picture was made, as on the other screens; the pickup days themselves are fetched far less often.
    $canvas->text(t('Oppdatert ') . clock_time($now), LEFT, 1312, 28, 'Medium', GRAY);
    $canvas->text(t('Data fra Norkart'), RIGHT, 1312, 28, 'Medium', GRAY, 'right');
    if ($request['touch'] && !touch_locked()) {
        draw_bar($canvas, 'waste');
    }
    return $canvas->png();
}

/** "i dag", "i morgen", "om 3 dager" or "om 6 uker". */
function waste_wait_text(int $day, int $today): string
{
    // Rounded, so a day of 23 or 25 hours at a clock change still counts as one.
    $count = (int) round(($day - $today) / 86400);
    if ($count <= 0) {
        return t('i dag');
    }
    if ($count === 1) {
        return t('i morgen');
    }
    if ($count < WASTE_DAYS_AS_WEEKS) {
        return t('om ') . $count . t(' dager');
    }
    return t('om ') . (int) round($count / 7) . t(' uker');
}

/**
 * The size a waste type's symbol gets at $height, at most $maxWidth wide. A
 * missing symbol is replaced by a square with a bin.
 *
 * @return array{0: float, 1: float} width and height
 */
function waste_symbol_box(array $config, int $id, float $height, float $maxWidth): array
{
    $file = waste_icon_file($config, $id);
    return $file === null ? [min($height, $maxWidth), min($height, $maxWidth)] : waste_symbol_size($file, $height, $maxWidth);
}

/** A waste type's symbol with its top left corner at ($x, $y), or a bin on a gray square when the symbol is missing. */
function draw_waste_symbol(Canvas $canvas, array $config, int $id, float $x, float $y, float $width, float $height): void
{
    $file = waste_icon_file($config, $id);
    if ($file !== null && $canvas->image($file, $x, $y, $width, $height)) {
        return;
    }
    $canvas->rect($x, $y, $width, $height, WASTE_ICON_GRAY);
    draw_bin_glyph($canvas, $x + $width / 2, $y + $height / 2, PAPER, $height / 76);
}

/** The next pickup: the date, how long until then, and a tile for each waste type. */
function draw_waste_next(Canvas $canvas, array $config, array $next, int $today): void
{
    $wait = waste_wait_text($next['day'], $today);
    $pillWidth = $canvas->textWidth($wait, 34, 'Bold') + 52;
    $date = format_date(t('l j. F'), $next['day']);
    $canvas->text(t('Neste henting'), LEFT, 188, 30, 'Medium', GRAY);
    $canvas->text($date, LEFT, 250, $canvas->fit($date, 68, 'Bold', CONTENT - $pillWidth - 24), 'Bold');
    $canvas->pill(RIGHT - $pillWidth, 219, $pillWidth, 62, INK);
    $canvas->text($wait, RIGHT - $pillWidth / 2, 250, 34, 'Bold', PAPER, 'center');

    $columns = max(WASTE_TILE_COLUMNS, count($next['types']));
    $width = (CONTENT - WASTE_TILE_GAP * ($columns - 1)) / $columns;
    $symbol = min(WASTE_SYMBOL_MAX, $width - 48);
    $top = 316;
    $x = LEFT;
    foreach ($next['types'] as $id => $name) {
        $canvas->rect($x, $top, $width, WASTE_TILE_HEIGHT, WASTE_TILE_SHADE);
        // A symbol of two squares gets the tile's whole width, and is then a little lower than the others.
        [$symbolWidth, $symbolHeight] = waste_symbol_box($config, $id, $symbol, $width - 32);
        draw_waste_symbol($canvas, $config, $id, $x + ($width - $symbolWidth) / 2, $top + 28 + (WASTE_SYMBOL_MAX - $symbolHeight) / 2, $symbolWidth, $symbolHeight);
        draw_waste_tile_name($canvas, $name, $x + $width / 2, $top + 252, $width - 24);
        $x += $width + WASTE_TILE_GAP;
    }
    if ($next['day'] > $today) {
        $canvas->text(t('Sett ut dunkene kvelden før'), LEFT, 660, 30, 'Medium', GRAY);
    }
    $canvas->rect(LEFT, 700, CONTENT, 3, INK);
}

/**
 * A waste type's name centered under its symbol. A name too long for one
 * line at a readable size, such as "Glass- og metallemballasje", gets two.
 */
function draw_waste_tile_name(Canvas $canvas, string $name, float $cx, float $middle, float $room): void
{
    $size = $canvas->fit($name, 36, 'Bold', $room);
    if ($size >= WASTE_NAME_MIN_SIZE) {
        $canvas->text($name, $cx, $middle, $size, 'Bold', INK, 'center');
        return;
    }
    $lines = array_slice(wrap_text($canvas, $name, WASTE_NAME_MIN_SIZE, 'Bold', $room), 0, 2);
    foreach ($lines as $i => $line) {
        $y = $middle + ($i - (count($lines) - 1) / 2) * 34;
        $canvas->text($line, $cx, $y, $canvas->fit($line, WASTE_NAME_MIN_SIZE, 'Bold', $room), 'Bold', INK, 'center');
    }
}

/** The pickup days after the next one: date, wait, and small symbols with names. */
function draw_waste_later(Canvas $canvas, array $config, array $days, int $today): void
{
    if ($days === []) {
        return;
    }
    $canvas->text(t('Senere'), LEFT, 742, 30, 'Medium', GRAY);
    $room = RIGHT - WASTE_ROW_LEFT;
    $y = 776;
    foreach ($days as $day) {
        $middle = $y + WASTE_ROW_HEIGHT / 2;
        $date = format_date(t('l j. M'), $day['day']);
        $canvas->text($date, LEFT, $middle - 16, $canvas->fit($date, 40, 'Bold', WASTE_ROW_LEFT - LEFT - 20), 'Bold');
        $canvas->text(waste_wait_text($day['day'], $today), LEFT, $middle + 26, 28, 'Medium', GRAY);

        // The names shrink until the row fits; when nothing fits, the symbols stand alone.
        $size = 0;
        foreach ([32, 27, 23] as $candidate) {
            $needed = -34;
            foreach ($day['types'] as $id => $name) {
                $needed += waste_symbol_box($config, $id, WASTE_ROW_SYMBOL, WASTE_ROW_SYMBOL_WIDEST)[0] + 16 + $canvas->textWidth($name, $candidate, 'Medium') + 34;
            }
            if ($needed <= $room) {
                $size = $candidate;
                break;
            }
        }
        $x = WASTE_ROW_LEFT;
        foreach ($day['types'] as $id => $name) {
            [$symbolWidth, $symbolHeight] = waste_symbol_box($config, $id, WASTE_ROW_SYMBOL, WASTE_ROW_SYMBOL_WIDEST);
            draw_waste_symbol($canvas, $config, $id, $x, $middle - $symbolHeight / 2, $symbolWidth, $symbolHeight);
            $x += $symbolWidth + 16;
            if ($size > 0) {
                $canvas->text($name, $x, $middle, $size, 'Medium');
                $x += $canvas->textWidth($name, $size, 'Medium') + 34 - 16;
            }
            $x += 16;
        }
        $canvas->rect(LEFT, $y + WASTE_ROW_HEIGHT, CONTENT, 2, FAINT);
        $y += WASTE_ROW_HEIGHT;
    }
}
