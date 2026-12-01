<?php

declare(strict_types=1);

/*
 * The bus screen: departures from the home stop in both directions, or a
 * list of the buses from one of the two other stops.
 */

const BUS_BUTTONS_TOP = 1196;
const BUS_BUTTON_HEIGHT = 72;
const BUS_NOTICE_TOP = 1118;          // the disruption notice, between the departures and the board buttons
const BUS_NOTICE_SOON = 5400;        // a canceled bus from the home stop is mentioned when it was due within this many seconds
const BUS_LIST_ROWS = 8;
const BUS_BOARD_ROWS = 10;           // the board style has lower rows, so more of them fit
const BUS_ROW_SHADE = 236;           // every other row in the board style
const BUS_LATER_TIMES = 4;           // departures listed after the next one, per direction

/**
 * @param array|null $data  the board's departures (see load_bus_board), null when no stops are set up
 * @param array      $about ['boards' => ..., 'names' => key => stop name]
 * @return array{0: string, 1: array} the PNG, and where each board button was drawn (key => [x, y, width, height])
 */
function render_bus(string $current, ?array $data, array $about, array $request, array $config): array
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    $now = time();
    draw_header($canvas, [$config['place'], $config['area'] ?? ''], date_text($now), $request['batt'], $request['touch']);

    $buttons = [];
    if ($data === null) {
        bus_message($canvas, t('Ingen holdeplasser er valgt'), t('Velg holdeplasser under «Buss» på innstillingssiden.'));
    } else {
        $boards = $about['boards'];
        $names = $about['names'];
        $name = $names[$current] !== '' ? $names[$current] : t('Holdeplass');
        $notices = $data['notices'];
        if ($current === 'home') {
            // A canceled bus is not offered as the next one; it gets a notice instead.
            foreach ($data['departures'] as $departure) {
                if ($departure['cancelled'] && $departure['time'] - $now < BUS_NOTICE_SOON && count($notices) < BUS_NOTICES_MAX) {
                    $notices[] = clock_time($departure['time']) . t(' mot ') . $departure['dest'] . t(' er innstilt');
                }
            }
            $data['departures'] = array_values(array_filter($data['departures'], fn(array $departure) => !$departure['cancelled']));
            draw_bus_home($canvas, $name, $data, $now, $config['bus_style'] === 'board', (int) $config['bus_walk']);
        } else {
            // Every bus from the stop, or only those heading for the other stop.
            $toward = '';
            if ($boards[$current]['via'] !== '') {
                $toward = $boards[$current]['toward'];
                if ($toward === '') {
                    $other = $names[$current === 'a' ? 'b' : 'a'];
                    $toward = $other !== '' ? $other : t('videre');
                }
            }
            if ($config['bus_style'] === 'board') {
                draw_bus_board($canvas, $name, $toward, $data, $now, $notices !== []);
            } else {
                draw_bus_list($canvas, $name, $toward, $data, $now, $notices !== []);
            }
        }
        if ($notices !== []) {
            draw_bus_notice($canvas, $notices);
        }
        if ($request['touch'] && !touch_locked() && count($boards) > 1) {
            $buttons = draw_bus_buttons($canvas, $current, $names);
        }
    }

    $canvas->text(t('Oppdatert ') . clock_time($now), LEFT, 1312, 28, 'Medium', GRAY);
    $canvas->text(t('Data fra Entur'), RIGHT, 1312, 28, 'Medium', GRAY, 'right');
    if ($request['touch'] && !touch_locked()) {
        draw_bar($canvas, 'bus');
    }
    return [$canvas->png(), $buttons];
}

/** A short message in the middle of the screen. */
function bus_message(Canvas $canvas, string $title, string $text): void
{
    $canvas->text($title, SCREEN_CENTER, 640, $canvas->fit($title, 46, 'Bold', CONTENT), 'Bold', INK, 'center');
    $canvas->text($text, SCREEN_CENTER, 700, $canvas->fit($text, 30, 'Medium', CONTENT), 'Medium', GRAY, 'center');
}

/** "om 12 min", "nå", or nothing when the bus is an hour or more away. */
function bus_wait_text(int $time, int $now): string
{
    $minutes = (int) floor(($time - $now) / 60);
    if ($minutes < 1) {
        return t('nå');
    }
    return $minutes < 60 ? t('om ') . $minutes . t(' min') : '';
}

/** The line number in a black pill. */
function draw_bus_line(Canvas $canvas, float $x, float $cy, string $line): void
{
    $size = $canvas->fit($line, 34, 'Bold', 72);
    $canvas->pill($x, $cy - 28, 92, 56, INK);
    $canvas->text($line, $x + 46, $cy + 1, $size, 'Bold', PAPER, 'center');
}

/**
 * The home stop: the two directions with most traffic, the next bus in large type.
 * With $board, the wait is written as on the bus company's own boards: see draw_bus_minutes().
 * With $walk, the minutes it takes to walk to the stop, the bus shown is the first one
 * that can still be caught, with a note of when to leave.
 */
function draw_bus_home(Canvas $canvas, string $name, array $data, int $now, bool $board = false, int $walk = 0): void
{
    $canvas->text(t('Buss fra ') . $name, LEFT, 196, $canvas->fit(t('Buss fra ') . $name, 50, 'Bold', CONTENT - 240), 'Bold');
    $canvas->rect(LEFT, 236, CONTENT, 3, INK);
    if ($data['error'] !== '' && $data['departures'] === []) {
        bus_message($canvas, t('Ingen avganger å vise'), $data['error']);
        return;
    }
    // One direction per side of the road (quay), the soonest first.
    $byQuay = [];
    foreach ($data['departures'] as $departure) {
        $byQuay[$departure['quay']][] = $departure;
    }
    $directions = array_slice(array_values($byQuay), 0, 2);
    if ($directions === []) {
        bus_message($canvas, t('Ingen avganger å vise'), t('Ingen busser går herfra de neste timene.'));
        return;
    }
    $canvas->text(count($directions) > 1 ? t('Begge retninger') : '', RIGHT, 198, 28, 'Medium', GRAY, 'right');
    foreach ($directions as $i => $departures) {
        $y = 262 + $i * 454;
        if ($i > 0) {
            $canvas->rect(LEFT, $y - 30, CONTENT, 5, INK);
        }
        // The first bus there is time to walk to; the ones before it are out of reach.
        $missed = 0;
        while ($walk > 0 && isset($departures[$missed + 1]) && $departures[$missed]['time'] - $now < $walk * 60) {
            $missed++;
        }
        $next = $departures[$missed];
        $toward = t('MOT');
        if ($missed > 0) {
            $toward .= '  ·  ' . clock_time($departures[$missed - 1]['time']) . t(' rekker du ikke');
        }
        $canvas->text($toward, LEFT, $y + 24, 26, 'Bold', GRAY);
        draw_bus_line($canvas, RIGHT - 92, $y + 62, $next['line']);
        $canvas->text($next['dest'], LEFT, $y + 74, $canvas->fit($next['dest'], 54, 'Bold', CONTENT - 120), 'Bold');
        [$digits, $suffix] = clock_parts($next['time']);
        $canvas->text($digits, LEFT, $y + 204, 150, 'Bold');
        if ($suffix !== '') {
            $canvas->text($suffix, LEFT + $canvas->textWidth($digits, 150, 'Bold') + 16, $y + 232, 48, 'Bold', GRAY);
        }
        $wait = bus_wait_text($next['time'], $now);
        $leaveIn = (int) floor(($next['time'] - $now) / 60) - $walk;
        $leave = $leaveIn <= 0 ? t('Gå nå') : t('Gå om ') . $leaveIn . t(' min');
        if ($walk > 0) {
            // The wait, and under it when to leave the house. A bus an hour or more away has only the latter.
            if ($wait !== '' && $board) {
                draw_bus_minutes($canvas, $next, $now, RIGHT, $y + 180, 60);
            } elseif ($wait !== '') {
                $canvas->text($wait, RIGHT, $y + 180, $canvas->fit($wait, 56, 'Bold', 420), 'Bold', INK, 'right');
            }
            $canvas->text($leave, RIGHT, $y + ($wait === '' ? 204 : 244), 34, 'Bold', INK, 'right');
        } elseif ($board && $wait !== '') {
            draw_bus_minutes($canvas, $next, $now, RIGHT, $y + 204, 64);
        } else {
            $canvas->text($wait, RIGHT, $y + 186, $canvas->fit($wait, 60, 'Bold', 420), 'Bold', INK, 'right');
            $canvas->text($next['realtime'] ? t('sanntid') : t('rutetid'), RIGHT, $y + ($wait === '' ? 204 : 244), 28, 'Medium', GRAY, 'right');
        }
        $canvas->rect(LEFT, $y + 300, CONTENT, 2, LINE);
        $later = array_slice($departures, $missed + 1, BUS_LATER_TIMES);
        if ($later !== []) {
            $canvas->text(t('Deretter'), LEFT, $y + 346, 28, 'Medium', GRAY);
        }
        foreach ($later as $n => $departure) {
            $x = LEFT + 190 + $n * 196;
            $canvas->text(clock_time($departure['time']), $x, $y + 346, clock_style() === '12' ? 34 : 44, 'Bold');
            if ($departure['line'] !== $next['line']) {
                // Another line than the next bus: say which, in small type.
                $canvas->text($departure['line'], $x, $y + 384, 22, 'Medium', GRAY);
            }
        }
    }
}

/**
 * The wait as the bus company's boards write it, ending at $right: "6 min"
 * for a bus reporting live, "ca 6 min" for a timetable time, "nå" when it is
 * due. A bus an hour or more away gets its clock time instead.
 */
function draw_bus_minutes(Canvas $canvas, array $departure, int $now, float $right, float $y, float $size): void
{
    $minutes = (int) floor(($departure['time'] - $now) / 60);
    if ($minutes >= 60) {
        $canvas->text(clock_time($departure['time']), $right, $y, $size, 'Bold', INK, 'right');
        return;
    }
    $text = $minutes < 1 ? t('nå') : $minutes . t(' min');
    $canvas->text($text, $right, $y, $size, 'Bold', INK, 'right');
    if (!$departure['realtime'] && $minutes >= 1) {
        $canvas->text(t('ca'), $right - $canvas->textWidth($text, $size, 'Bold') - $size * 0.26, $y + $size * 0.06, $size * 0.65, 'Medium', GRAY, 'right');
    }
}

/**
 * The list in the board style, modeled on the boards at the stops: the
 * minutes left as the large number, the clock time in the small line, and
 * every other row shaded.
 */
function draw_bus_board(Canvas $canvas, string $name, string $toward, array $data, int $now, bool $notice = false): void
{
    $title = t('Fra ') . $name;
    $canvas->text(clock_time($now), RIGHT, 200, 44, 'Bold', INK, 'right');
    $canvas->text($title, LEFT, 196, $canvas->fit($title, 50, 'Bold', CONTENT - 150), 'Bold');
    $sub = $toward === '' ? t('Alle avganger') : t('Busser mot ') . $toward;
    $canvas->text($sub, LEFT, 244, $canvas->fit($sub, 30, 'Medium', CONTENT), 'Medium', INK);
    $canvas->rect(LEFT, 272, CONTENT, 3, INK);
    // A notice takes the room of the last row.
    $rows = array_slice($data['departures'], 0, BUS_BOARD_ROWS - ($notice ? 1 : 0));
    if ($rows === []) {
        bus_message($canvas, t('Ingen avganger å vise'), $data['error'] !== '' ? $data['error'] : t('Ingen busser går herfra de neste timene.'));
        return;
    }
    $y = 281;
    $rowHeight = 88;
    foreach ($rows as $i => $row) {
        if ($i % 2 === 0) {
            $canvas->rect(LEFT - 20, $y, CONTENT + 40, $rowHeight, BUS_ROW_SHADE);
        }
        $cy = $y + $rowHeight / 2;
        $canvas->pill(LEFT, $cy - 27, 88, 54, INK);
        $canvas->text($row['line'], LEFT + 44, $cy + 1, $canvas->fit($row['line'], 32, 'Bold', 68), 'Bold', PAPER, 'center');
        $destSize = $canvas->fit($row['dest'], 38, 'Bold', 520);
        $canvas->text($row['dest'], LEFT + 112, $cy - 12, $destSize, 'Bold', $row['cancelled'] ? GRAY : INK);
        $small = clock_time($row['time']);
        if ($row['platform'] !== '') {
            $small = t('Plattform ') . $row['platform'] . '  ·  ' . $small;
        }
        $canvas->text($small, LEFT + 112, $cy + 24, 24, 'Medium', GRAY);
        if ($row['cancelled']) {
            bus_strike($canvas, LEFT + 112, $cy - 12, $canvas->textWidth($row['dest'], $destSize, 'Bold'));
            $canvas->text(t('Innstilt'), RIGHT, $cy, 36, 'Bold', INK, 'right');
        } else {
            draw_bus_minutes($canvas, $row, $now, RIGHT, $cy, 46);
        }
        $y += $rowHeight;
    }
}

/** A list of the next buses from one stop: all of them, or, with $toward, those heading that way. */
function draw_bus_list(Canvas $canvas, string $name, string $toward, array $data, int $now, bool $notice = false): void
{
    $title = t('Fra ') . $name;
    $canvas->text($title, LEFT, 196, $canvas->fit($title, 50, 'Bold', CONTENT), 'Bold');
    $sub = $toward === '' ? t('Alle avganger') : t('Busser mot ') . $toward;
    $canvas->text($sub, LEFT, 244, $canvas->fit($sub, 30, 'Medium', CONTENT), 'Medium', INK);
    $canvas->rect(LEFT, 272, CONTENT, 3, INK);
    $rows = array_slice($data['departures'], 0, BUS_LIST_ROWS);
    if ($rows === []) {
        bus_message($canvas, t('Ingen avganger å vise'), $data['error'] !== '' ? $data['error'] : t('Ingen busser går herfra de neste timene.'));
        return;
    }
    $y = 275;
    $rowHeight = 100;
    $anyLive = false;
    foreach ($rows as $row) {
        $cy = $y + $rowHeight / 2;
        draw_bus_line($canvas, LEFT, $cy, $row['line']);
        $destSize = $canvas->fit($row['dest'], 40, 'Bold', 460);
        $destY = $row['platform'] !== '' ? $cy - 14 : $cy;
        $canvas->text($row['dest'], LEFT + 124, $destY, $destSize, 'Bold', $row['cancelled'] ? GRAY : INK);
        if ($row['platform'] !== '') {
            $canvas->text(t('Plattform ') . $row['platform'], LEFT + 124, $cy + 26, 26, 'Medium', GRAY);
        }
        $time = clock_time($row['time']);
        if ($row['cancelled']) {
            bus_strike($canvas, LEFT + 124, $destY, $canvas->textWidth($row['dest'], $destSize, 'Bold'));
            $canvas->text($time, RIGHT - 190, $cy, 50, 'Bold', GRAY, 'right');
            bus_strike($canvas, RIGHT - 190 - $canvas->textWidth($time, 50, 'Bold'), $cy, $canvas->textWidth($time, 50, 'Bold'));
            $canvas->text(t('Innstilt'), RIGHT, $cy, 34, 'Bold', INK, 'right');
            $y += $rowHeight;
            $canvas->rect(LEFT, $y - 2, CONTENT, 2, LINE);
            continue;
        }
        $canvas->text($time, RIGHT - 190, $cy, 50, 'Bold', INK, 'right');
        if ($row['realtime']) {
            $anyLive = true;
            $canvas->disc(RIGHT - 190 - $canvas->textWidth($time, 50, 'Bold') - 18, $cy, 7, INK);
        }
        $wait = bus_wait_text($row['time'], $now);
        $canvas->text($wait, RIGHT, $cy, 34, 'Medium', $wait === t('nå') ? INK : GRAY, 'right');
        $y += $rowHeight;
        $canvas->rect(LEFT, $y - 2, CONTENT, 2, LINE);
    }
    if ($notice) {
        return;                      // the notice takes the place of the legend
    }
    if ($anyLive) {
        $canvas->disc(LEFT + 8, 1168, 7, INK);
        $canvas->text(t('sanntid · uten prikk: rutetid'), LEFT + 26, 1168, 26, 'Medium', GRAY);
    } else {
        $canvas->text(t('Rutetider, ingen sanntid akkurat nå'), LEFT, 1168, 26, 'Medium', GRAY);
    }
}

/** A line through a text $width wide that starts at $x, for a canceled departure. */
function bus_strike(Canvas $canvas, float $x, float $y, float $width): void
{
    $canvas->rect($x - 4, $y - 1, $width + 8, 4, INK);
}

/** A black band with the first disruption notice, and how many more there are. */
function draw_bus_notice(Canvas $canvas, array $notices): void
{
    $canvas->pill(LEFT, BUS_NOTICE_TOP, CONTENT, 52, INK);
    $canvas->warning(LEFT + 20, BUS_NOTICE_TOP + 9, 34, PAPER, INK);
    $more = count($notices) > 1 ? '  +' . (count($notices) - 1) : '';
    $text = $notices[0];
    $room = CONTENT - 96 - $canvas->textWidth($more, 26, 'Bold');
    // A long notice is cut at a word, not shrunk until it cannot be read.
    $words = explode(' ', $text);
    while (count($words) > 1 && $canvas->textWidth(implode(' ', $words) . ' ...', 26, 'Medium') > $room) {
        array_pop($words);
    }
    if (implode(' ', $words) !== $text) {
        $text = implode(' ', $words) . ' ...';
    }
    $canvas->text($text, LEFT + 70, BUS_NOTICE_TOP + 27, $canvas->fit($text, 26, 'Medium', $room), 'Medium', PAPER);
    $canvas->text($more, RIGHT - 24, BUS_NOTICE_TOP + 27, 26, 'Bold', PAPER, 'right');
}

/**
 * One button per board, the one showing in black.
 *
 * @return array key => [x, y, width, height], for finding the button under a tap
 */
function draw_bus_buttons(Canvas $canvas, string $current, array $names): array
{
    $gap = 12;
    $labels = [];
    $natural = 0;
    foreach ($names as $key => $name) {
        $labels[$key] = $name !== '' ? $name : t('Holdeplass');
        $natural += $canvas->textWidth($labels[$key], 32, 'Bold') + 56;
    }
    $room = CONTENT - $gap * (count($labels) - 1);
    $drawn = [];
    $x = LEFT;
    foreach ($labels as $key => $label) {
        // Each button gets room in proportion to its name, and the row always fills the width.
        $width = ($canvas->textWidth($label, 32, 'Bold') + 56) / $natural * $room;
        $active = $key === $current;
        if ($active) {
            $canvas->pill($x, BUS_BUTTONS_TOP, $width, BUS_BUTTON_HEIGHT, INK);
        } else {
            $canvas->pillOutline($x, BUS_BUTTONS_TOP, $width, BUS_BUTTON_HEIGHT, 3, LINE);
        }
        $weight = $active ? 'Bold' : 'Medium';
        $canvas->text($label, $x + $width / 2, BUS_BUTTONS_TOP + BUS_BUTTON_HEIGHT / 2 + 1, $canvas->fit($label, 32, $weight, $width - 36), $weight, $active ? PAPER : INK, 'center');
        $drawn[$key] = [(int) round($x), BUS_BUTTONS_TOP, (int) round($width), BUS_BUTTON_HEIGHT];
        $x += $width + $gap;
    }
    return $drawn;
}
