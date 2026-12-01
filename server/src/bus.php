<?php

declare(strict_types=1);

/*
 * Bus departures from Entur's Journey Planner, for the bus screen.
 *
 * There are up to three boards. "home" shows one stop in both directions.
 * "a" and "b" show another stop each: every bus that leaves it, or, when
 * the owner asks for it, only the buses that go on to call at the other one.
 */

const ENTUR_URL = 'https://api.entur.io/journey-planner/v3/graphql';
// Entur asks every client to name itself. This says which program is asking, nothing about who runs it.
const ENTUR_CLIENT = 'kindleweathernorway-busscreen';
const BUS_STOP_PATTERN = '/^NSR:StopPlace:\d{1,9}$/';
const BUS_CACHE_SECONDS = 20;        // several refreshes in a row share one answer
const BUS_STALE_SECONDS = 900;       // an older answer than this is not shown
const BUS_PLAIN_SECONDS = 6 * 3600;  // how long to ask without the extras after Entur refused them
const BUS_NOTICES_MAX = 2;           // disruption notices shown on one board
const BUS_FETCH_COUNT = 40;          // departures asked for; many are filtered away on the A and B boards

/** The boards that are set up: key => ['stop' => id, 'via' => id or '', 'toward' => label or '', 'name' => the owner's name for the stop or '', 'hide' => line numbers to leave out]. */
function bus_boards(array $config): array
{
    $boards = [];
    $hide = array_values(array_filter(array_map(fn(string $line) => mb_strtoupper(trim($line)), explode(',', (string) $config['bus_hide_lines']))));
    if (preg_match(BUS_STOP_PATTERN, (string) $config['bus_stop'])) {
        $boards['home'] = ['stop' => $config['bus_stop'], 'via' => '', 'toward' => '', 'name' => (string) $config['bus_name'], 'hide' => $hide];
    }
    $a = (string) $config['bus_stop_a'];
    $b = (string) $config['bus_stop_b'];
    if (preg_match(BUS_STOP_PATTERN, $a) && preg_match(BUS_STOP_PATTERN, $b)) {
        $only = (bool) $config['bus_only_between'];
        $boards['a'] = ['stop' => $a, 'via' => $only ? $b : '', 'toward' => (string) $config['bus_toward_a'], 'name' => (string) $config['bus_name_a'], 'hide' => $hide];
        $boards['b'] = ['stop' => $b, 'via' => $only ? $a : '', 'toward' => (string) $config['bus_toward_b'], 'name' => (string) $config['bus_name_b'], 'hide' => $hide];
    }
    return $boards;
}

/** True when the bus screen is switched on and at least one board is set up. */
function bus_enabled(array $config): bool
{
    return (bool) $config['bus'] && bus_boards($config) !== [];
}

/**
 * The GraphQL query for one stop's next bus departures. With $extras it also
 * asks whether a departure is canceled and for notices about disruptions.
 */
function bus_query(string $stopId, bool $extras = false): string
{
    return '{ stopPlace(id: "' . $stopId . '") { name estimatedCalls(numberOfDepartures: ' . BUS_FETCH_COUNT
        . ', whiteListedModes: [bus]) { realtime expectedDepartureTime stopPositionInPattern'
        . ($extras ? ' cancellation situations { summary { value language } }' : '')
        . ' quay { id publicCode } destinationDisplay { frontText }'
        . ' serviceJourney { line { publicCode } quays { id name stopPlace { id } } } } } }';
}

/**
 * Asks Entur and returns the decoded answer, or null when there is none.
 *
 * The question with the extras (cancellations and notices) is tried first.
 * Should Entur refuse it, the plain question is used instead for some hours,
 * so a change on their side costs the extras and not the whole screen.
 */
function bus_fetch(array $config, string $stopId): ?array
{
    $number = preg_replace('/\D/', '', $stopId);
    $header = 'ET-Client-Name: ' . ENTUR_CLIENT . "\r\n";
    $refused = $config['cache_dir'] . '/busplain_' . $number . '.txt';
    if (!is_file($refused) || filemtime($refused) < time() - BUS_PLAIN_SECONDS) {
        $data = quick_json($config, 'busx_' . $number, ENTUR_URL, BUS_CACHE_SECONDS, BUS_STALE_SECONDS, 6, ['query' => bus_query($stopId, true)], $header);
        if ($data === null || !isset($data['errors'])) {
            // An answer, or no contact at all: asking again without the extras would only double the wait.
            return $data;
        }
        @file_put_contents($refused, (string) ($data['errors'][0]['message'] ?? ''));
    }
    return quick_json($config, 'bus_' . $number, ENTUR_URL, BUS_CACHE_SECONDS, BUS_STALE_SECONDS, 6, ['query' => bus_query($stopId)], $header);
}

/** The notice's text in the language in use, or in whatever language it has. */
function bus_notice_text(array $situation): string
{
    $fallback = '';
    foreach ($situation['summary'] ?? [] as $summary) {
        $text = trim((string) ($summary['value'] ?? ''));
        if ($text === '') {
            continue;
        }
        if (str_starts_with((string) ($summary['language'] ?? ''), language() === 'no' ? 'no' : 'en')) {
            return $text;
        }
        $fallback = $fallback === '' ? $text : $fallback;
    }
    return $fallback;
}

/**
 * True when the bus goes on to call at $via after this stop.
 * $call is one of Entur's estimated calls, with the journey's quays in order.
 */
function bus_continues_to(array $call, string $via): bool
{
    $quays = $call['serviceJourney']['quays'] ?? [];
    $position = $call['stopPositionInPattern'] ?? null;
    if (!is_int($position)) {
        // Older answers lack the position: find this stop's quay in the list instead.
        $position = array_search($call['quay']['id'] ?? '', array_column($quays, 'id'), true);
        if ($position === false) {
            return false;
        }
    }
    foreach (array_slice($quays, $position + 1) as $quay) {
        if (($quay['stopPlace']['id'] ?? '') === $via) {
            return true;
        }
    }
    return false;
}

/**
 * True when this stop is the last one on the bus's journey. Entur lists such
 * a bus among the departures, with the stop itself as its destination, but
 * nobody can travel anywhere with it.
 */
function bus_ends_here(array $call): bool
{
    $quays = $call['serviceJourney']['quays'] ?? [];
    $position = $call['stopPositionInPattern'] ?? null;
    return is_int($position) && $quays !== [] && $position >= count($quays) - 1;
}

/**
 * One board's departures.
 *
 * @return array{name: string, departures: array, notices: array, error: string} each departure:
 *         line, dest, time (Unix time), realtime, cancelled, quay, platform. The notices
 *         are texts about disruptions that touch the departures shown.
 */
function load_bus_board(array $config, array $board): array
{
    $data = bus_fetch($config, $board['stop']);
    if ($data === null) {
        return ['name' => '', 'departures' => [], 'notices' => [], 'error' => t('Fikk ikke kontakt med Entur')];
    }
    if (isset($data['errors'][0]['message'])) {
        return ['name' => '', 'departures' => [], 'notices' => [], 'error' => (string) $data['errors'][0]['message']];
    }
    $stop = $data['data']['stopPlace'] ?? null;
    if (!is_array($stop)) {
        return ['name' => '', 'departures' => [], 'notices' => [], 'error' => t('Entur kjenner ikke holdeplassen')];
    }
    $departures = [];
    $notices = [];
    foreach ($stop['estimatedCalls'] ?? [] as $call) {
        $time = strtotime((string) ($call['expectedDepartureTime'] ?? ''));
        if ($time === false || $time < time() - 30) {
            continue;
        }
        if (bus_ends_here($call)) {
            continue;
        }
        if ($board['via'] !== '' && !bus_continues_to($call, $board['via'])) {
            continue;
        }
        $line = (string) ($call['serviceJourney']['line']['publicCode'] ?? '');
        if (in_array(mb_strtoupper($line), $board['hide'], true)) {
            continue;
        }
        foreach ($call['situations'] ?? [] as $situation) {
            $text = bus_notice_text($situation);
            if ($text !== '' && !in_array($text, $notices, true) && count($notices) < BUS_NOTICES_MAX) {
                $notices[] = $text;
            }
        }
        $departures[] = [
            'line'     => $line,
            'dest'     => (string) ($call['destinationDisplay']['frontText'] ?? ''),
            'time'     => $time,
            'realtime' => !empty($call['realtime']),
            'cancelled' => !empty($call['cancellation']),
            'quay'     => (string) ($call['quay']['id'] ?? ''),
            'platform' => (string) ($call['quay']['publicCode'] ?? ''),
        ];
    }
    usort($departures, fn(array $first, array $second) => $first['time'] <=> $second['time']);
    return ['name' => (string) ($stop['name'] ?? ''), 'departures' => $departures, 'notices' => $notices, 'error' => ''];
}

/**
 * True when the bus screen should take a turn in the rotation right now:
 * switched on, and inside the hours (and weekdays) the owner chose.
 */
function bus_turn_now(array $config, ?int $now = null): bool
{
    if (!bus_enabled($config) || !$config['rotate'] || !$config['bus_rotate']) {
        return false;
    }
    $now ??= time();
    if ($config['bus_rotate_weekdays'] && (int) date('N', $now) > 5) {
        return false;
    }
    $from = (int) $config['bus_rotate_from'];
    $to = (int) $config['bus_rotate_to'];
    $hour = (int) date('G', $now);
    if ($from === $to) {
        return true;                 // the same hour twice means all day
    }
    return $from < $to ? ($hour >= $from && $hour < $to) : ($hour >= $from || $hour < $to);
}

/** A stop's name, looked up once a day; an empty string when Entur does not answer. */
function bus_stop_name(array $config, string $stopId): string
{
    $name = 'busname_' . preg_replace('/\D/', '', $stopId);
    $data = quick_json($config, $name, ENTUR_URL, 86400, 30 * 86400, 6, ['query' => '{ stopPlace(id: "' . $stopId . '") { name } }'], 'ET-Client-Name: ' . ENTUR_CLIENT . "\r\n");
    return (string) ($data['data']['stopPlace']['name'] ?? '');
}

/** What the bus screen remembers between requests: the board showing, and where its buttons were drawn. */
function bus_state(array $config, ?array $save = null): array
{
    $file = $config['cache_dir'] . '/bus_state.json';
    if ($save !== null) {
        @file_put_contents($file, json_encode($save), LOCK_EX);
        return $save;
    }
    $state = json_decode(read_file($file), true);
    return is_array($state) ? $state : [];
}

/** The board whose button the tap hit, or null. $buttons is key => [x, y, width, height]. */
function tapped_bus_board(?array $tap, array $buttons): ?string
{
    if ($tap === null) {
        return null;
    }
    foreach ($buttons as $key => [$x, $y, $width, $height]) {
        if ($tap[0] >= $x && $tap[0] <= $x + $width && $tap[1] >= $y - 14 && $tap[1] <= $y + $height + 14) {
            return (string) $key;
        }
    }
    return null;
}

/** Handles one request for the bus screen (bus.php) and returns the PNG. */
function render_bus_request(array $config, array $query): string
{
    $request = parse_request($query, $config['default_view']);
    Canvas::$iconSet = $config['icon_set'];
    Canvas::$iconDir = $config['icon_dir'];
    Canvas::$typeface = $config['fonts'][$config['font']] ?? null;
    Canvas::$stamp = version_stamp($config);
    flight_button((bool) $config['flights']);
    active_tabs($config['tabs']);
    bus_button(true);
    waste_button(waste_enabled($config));
    touch_locked((bool) $config['touch_lock']);

    $boards = bus_boards($config);
    if ($boards === []) {
        [$png] = render_bus('', null, [], $request, $config);
        return $png;
    }
    $state = bus_state($config);
    $tap = preg_match('/^(\d{1,4}),(\d{1,4})$/', (string) ($query['tap'] ?? ''), $match) ? [(int) $match[1], (int) $match[2]] : null;
    $current = (string) ($state['board'] ?? '');
    if (($query['open'] ?? '') === '1' || !isset($boards[$current])) {
        $current = array_key_first($boards);
    }
    if ($request['touch'] && !touch_locked()) {
        $current = tapped_bus_board($tap, $state['buttons'] ?? []) ?? $current;
    }
    if (!isset($boards[$current])) {
        $current = array_key_first($boards);
    }

    $data = load_bus_board($config, $boards[$current]);
    $names = [];
    foreach ($boards as $key => $board) {
        // The owner's own name for the stop wins; Entur's is the fallback.
        if ($board['name'] !== '') {
            $names[$key] = $board['name'];
            continue;
        }
        $names[$key] = $key === $current && $data['name'] !== '' ? $data['name'] : bus_stop_name($config, $board['stop']);
    }
    [$png, $buttons] = render_bus($current, $data, ['boards' => $boards, 'names' => $names], $request, $config);
    bus_state($config, ['board' => $current, 'buttons' => $buttons]);
    return $png;
}

/** A plain-text report for troubleshooting, shown at /bus.php?debug=1: what Entur answered for each board. */
function bus_debug_text(array $config): string
{
    $boards = bus_boards($config);
    if ($boards === []) {
        return "No bus stops are set up.\n";
    }
    $text = '';
    foreach ($boards as $key => $board) {
        $data = load_bus_board($config, $board);
        $text .= sprintf("%s: %s (%s)%s\n", $key, $board['stop'], $data['name'] !== '' ? $data['name'] : 'no name', $board['via'] !== '' ? ', only buses that go on to ' . $board['via'] : '');
        if ($data['error'] !== '') {
            $text .= '  error: ' . $data['error'] . "\n";
        }
        foreach (array_slice($data['departures'], 0, 12) as $departure) {
            $text .= sprintf("  %s  %-5s %s%s\n", date('H:i', $departure['time']), $departure['line'], $departure['dest'], $departure['realtime'] ? '  (live)' : '');
        }
        foreach (['busx_', 'bus_'] as $prefix) {
            $error = read_file($config['cache_dir'] . '/' . $prefix . preg_replace('/\D/', '', $board['stop']) . '.json.err');
            if ($error !== '') {
                $text .= '  last failed request (' . ($prefix === 'busx_' ? 'with' : 'without') . ' the extras): ' . $error . "\n";
            }
        }
    }
    return $text;
}
