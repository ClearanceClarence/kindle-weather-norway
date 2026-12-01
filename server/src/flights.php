<?php

declare(strict_types=1);

/*
 * Flights overhead: the data behind the flight screen (flights.php).
 *
 *   load_aircraft()   aircraft within range right now, from an open ADS-B feed
 *   load_route()      where a flight is going, from two route databases, checked against its position
 *   flight_state()    which aircraft the user tapped, remembered between refreshes
 *
 * The map under the aircraft is in flightmap.php; the drawing is in
 * views/flights.php.
 *
 * Positions come from volunteer-run networks of ADS-B receivers (adsb.lol,
 * with adsb.fi as a fallback). Coverage depends on receivers nearby, so
 * low-flying aircraft can be missing. Neither service is told who you are:
 * the contact address is for MET Norway only.
 */

// Type codes as the feeds give them => a name worth showing. Unknown codes are shown as they are.
const AIRCRAFT_TYPES = [
    'A20N' => 'Airbus A320neo', 'A21N' => 'Airbus A321neo', 'A319' => 'Airbus A319', 'A320' => 'Airbus A320',
    'A321' => 'Airbus A321', 'A332' => 'Airbus A330-200', 'A333' => 'Airbus A330-300', 'A339' => 'Airbus A330neo',
    'A359' => 'Airbus A350-900', 'A35K' => 'Airbus A350-1000', 'A388' => 'Airbus A380', 'BCS1' => 'Airbus A220-100',
    'BCS3' => 'Airbus A220-300', 'B37M' => 'Boeing 737 MAX 7', 'B38M' => 'Boeing 737 MAX 8', 'B39M' => 'Boeing 737 MAX 9',
    'B737' => 'Boeing 737-700', 'B738' => 'Boeing 737-800', 'B739' => 'Boeing 737-900', 'B744' => 'Boeing 747-400',
    'B748' => 'Boeing 747-8', 'B752' => 'Boeing 757-200', 'B763' => 'Boeing 767-300', 'B772' => 'Boeing 777-200',
    'B77L' => 'Boeing 777-200LR', 'B77W' => 'Boeing 777-300ER', 'B788' => 'Boeing 787-8', 'B789' => 'Boeing 787-9',
    'B78X' => 'Boeing 787-10', 'E170' => 'Embraer 170', 'E75L' => 'Embraer 175', 'E190' => 'Embraer 190',
    'E195' => 'Embraer 195', 'E290' => 'Embraer 190-E2', 'E295' => 'Embraer 195-E2', 'CRJ9' => 'Bombardier CRJ900',
    'DH8A' => 'Dash 8-100', 'DH8B' => 'Dash 8-200', 'DH8C' => 'Dash 8-300', 'DH8D' => 'Dash 8-400',
    'AT72' => 'ATR 72', 'AT75' => 'ATR 72-500', 'AT76' => 'ATR 72-600', 'SF34' => 'Saab 340', 'SB20' => 'Saab 2000',
    'B350' => 'Beechcraft King Air 350', 'BE20' => 'Beechcraft King Air 200', 'PC12' => 'Pilatus PC-12', 'PC24' => 'Pilatus PC-24',
    'C172' => 'Cessna 172', 'C182' => 'Cessna 182', 'C208' => 'Cessna Caravan', 'C25A' => 'Cessna Citation CJ2',
    'C56X' => 'Cessna Citation Excel', 'C68A' => 'Cessna Citation Latitude', 'P28A' => 'Piper Cherokee', 'DA40' => 'Diamond DA40',
    'DA42' => 'Diamond DA42', 'SR22' => 'Cirrus SR22', 'GLF6' => 'Gulfstream G650', 'F900' => 'Dassault Falcon 900',
    'EC35' => 'Airbus H135', 'EC45' => 'Airbus H145', 'H145' => 'Airbus H145', 'EC55' => 'Airbus H155', 'EC75' => 'Airbus H175',
    'AS32' => 'Super Puma', 'AS50' => 'Airbus H125', 'A139' => 'Leonardo AW139', 'A169' => 'Leonardo AW169', 'A189' => 'Leonardo AW189',
    'AW10' => 'Leonardo AW101', 'S92' => 'Sikorsky S-92', 'R44' => 'Robinson R44', 'R66' => 'Robinson R66', 'B412' => 'Bell 412',
    'F16' => 'F-16', 'F35' => 'F-35', 'C130' => 'C-130 Hercules', 'C30J' => 'C-130J Hercules', 'P8' => 'P-8 Poseidon',
];

// Type codes => which silhouette to draw (see Canvas::plane). Types not
// listed are guessed from their size class, speed and altitude.
const AIRCRAFT_SHAPES = [
    'a320'    => ['A318', 'A319', 'A320', 'A321', 'A19N', 'A20N', 'A21N'],
    'b737'    => ['B733', 'B734', 'B735', 'B736', 'B737', 'B738', 'B739', 'B37M', 'B38M', 'B39M', 'B3XM', 'B752', 'B753'],
    'wide2'   => ['A306', 'A310', 'A332', 'A333', 'A338', 'A339', 'A359', 'A35K', 'B762', 'B763', 'B764', 'B772', 'B773', 'B77L', 'B77W',
                  'B788', 'B789', 'B78X'],
    'wide4'   => ['A388', 'A342', 'A343', 'A345', 'A346', 'B741', 'B742', 'B744', 'B748', 'IL76', 'C17', 'A124', 'B52', 'E3TF', 'K35R'],
    'ejet'    => ['E170', 'E175', 'E75L', 'E75S', 'E190', 'E195', 'E290', 'E295', 'BCS1', 'BCS3', 'SU95'],
    'rearjet' => ['CRJ2', 'CRJ7', 'CRJ9', 'CRJX', 'E135', 'E145', 'MD82', 'MD83', 'B712', 'F100', 'F70'],
    'bizjet'  => ['E35L', 'E50P', 'E55P', 'C25A', 'C25B', 'C25C', 'C510', 'C525', 'C56X', 'C680', 'C68A', 'C700', 'C750', 'CL30', 'CL35',
                  'CL60', 'GL5T', 'GLEX', 'GLF4', 'GLF5', 'GLF6', 'G280', 'F2TH', 'F900', 'FA7X', 'FA8X', 'LJ35', 'LJ45', 'LJ60', 'PC24', 'H25B'],
    'atr'     => ['AT43', 'AT45', 'AT46', 'AT72', 'AT75', 'AT76', 'SF34', 'SB20', 'F50', 'C295', 'CN35', 'DHC6', 'D228', 'JS41'],
    'dash8'   => ['DH8A', 'DH8B', 'DH8C', 'DH8D'],
    'kingair' => ['B350', 'BE20', 'BE9L', 'JS32', 'DA42', 'P68', 'PA34', 'BE58'],
    'c130'    => ['C130', 'C30J', 'A400', 'P3', 'DHC7'],
    'cessna'  => ['C150', 'C152', 'C172', 'C182', 'C206', 'C208', 'P28A', 'P28B', 'P28R', 'PA18', 'PA28', 'DA20', 'DA40', 'SR20', 'SR22',
                  'PC12', 'TBM7', 'TBM8', 'TBM9', 'M20P', 'AA5', 'DR40', 'RV7', 'RV8', 'GLID', 'ULAC'],
    'fighter' => ['F16', 'F35', 'F18', 'F15', 'EUFI', 'RFAL', 'GRIF', 'SB39', 'HAWK'],
    'heli'    => ['EC20', 'EC30', 'EC35', 'EC45', 'H145', 'EC55', 'EC75', 'EC25', 'AS32', 'AS50', 'AS55', 'AS65', 'A109', 'A139', 'A169',
                  'A189', 'AW10', 'S61', 'S76', 'S92', 'R22', 'R44', 'R66', 'B06', 'B407', 'B412', 'B429', 'NH90', 'H60', 'H47', 'LYNX'],
];

// The ranges offered on the flight screen, and where their buttons sit beside the map.
const FLIGHT_RADIUS_CHOICES = [25, 50, 100, 200];   // km
const RADIUS_BUTTONS_TOP = 258;
const RADIUS_BUTTON_WIDTH = 124;
const RADIUS_BUTTON_HEIGHT = 52;
const RADIUS_BUTTON_GAP = 10;

// Half the length of each silhouette on the map, in pixels: true to the real
// sizes, except that the smallest are kept large enough to see.
const AIRCRAFT_SIZES = [
    'a320' => 22, 'b737' => 22, 'wide2' => 30, 'wide4' => 32, 'ejet' => 20, 'rearjet' => 20, 'bizjet' => 16,
    'atr' => 18, 'dash8' => 20, 'kingair' => 15, 'c130' => 19, 'cessna' => 13, 'fighter' => 16, 'heli' => 15,
];

/**
 * Which silhouette suits an aircraft: from its type code when it is a known
 * one, otherwise from the size class it broadcasts (A1 = light ... A5 =
 * heavy, A7 = helicopter) together with how fast and high it flies.
 */
function aircraft_shape(string $code, string $category, float $kmh, float $meters): string
{
    foreach (AIRCRAFT_SHAPES as $shape => $codes) {
        if (in_array($code, $codes, true)) {
            return $shape;
        }
    }
    return match (true) {
        $category === 'A7'                => 'heli',
        $category === 'A6'                => 'fighter',
        in_array($category, ['A1', 'B1', 'B4'], true) => 'cessna',
        $category === 'A2'                => ($kmh > 550 || $meters > 8500) ? 'bizjet' : 'kingair',
        $category === 'A5'                => 'wide2',
        default                           => 'a320',
    };
}

// The three letters that start an airline's call sign => the airline.
const AIRLINES = [
    'SAS' => 'SAS', 'SZS' => 'SAS', 'NOZ' => 'Norwegian', 'NSZ' => 'Norwegian', 'NAX' => 'Norwegian', 'IBK' => 'Norwegian',
    'WIF' => 'Widerøe', 'NWG' => 'Norse Atlantic', 'DAT' => 'DAT', 'FIN' => 'Finnair', 'ICE' => 'Icelandair',
    'KLM' => 'KLM', 'DLH' => 'Lufthansa', 'EWG' => 'Eurowings', 'BAW' => 'British Airways', 'AFR' => 'Air France',
    'SWR' => 'Swiss', 'AUA' => 'Austrian', 'BEL' => 'Brussels Airlines', 'LOT' => 'LOT', 'BTI' => 'airBaltic',
    'RYR' => 'Ryanair', 'WZZ' => 'Wizz Air', 'WMT' => 'Wizz Air Malta', 'WUK' => 'Wizz Air UK', 'EZY' => 'easyJet', 'EJU' => 'easyJet', 'VLG' => 'Vueling',
    'IBE' => 'Iberia', 'TAP' => 'TAP', 'THY' => 'Turkish Airlines', 'PGT' => 'Pegasus', 'SXS' => 'SunExpress',
    'QTR' => 'Qatar Airways', 'UAE' => 'Emirates', 'ETD' => 'Etihad', 'ETH' => 'Ethiopian', 'UAL' => 'United',
    'DAL' => 'Delta', 'AAL' => 'American', 'ACA' => 'Air Canada', 'TOM' => 'TUI', 'TFL' => 'TUI', 'BLX' => 'TUI',
    'JAF' => 'TUI', 'NVD' => 'Avion Express', 'FDX' => 'FedEx', 'UPS' => 'UPS', 'BCS' => 'DHL', 'DHK' => 'DHL', 'BOX' => 'DHL',
    'SWN' => 'West Air Sweden', 'NPT' => 'West Atlantic', 'TAY' => 'ASL Airlines', 'CLX' => 'Cargolux', 'NOR' => 'Norsk Luftambulanse',
    'DOC' => 'Norsk Luftambulanse', 'HKS' => 'CHC Helikopter', 'BHL' => 'Bristow', 'NOW' => 'Luftforsvaret',
];

/** The status line of the last HTTP answer in this request, such as "HTTP/1.1 404 Not Found", or "no answer". */
function last_http_status(): string
{
    // PHP 8.4 has a function for it; before that the answer's headers land in a variable of the calling scope.
    $headers = function_exists('http_get_last_response_headers') ? http_get_last_response_headers() : null;
    return (string) ($headers[0] ?? 'no answer');
}

/**
 * A small JSON cache for data that changes fast. Returns the decoded
 * document, from disk if it is younger than $ttl seconds; otherwise it is
 * downloaded. Null when there is neither a download nor a copy younger
 * than $maxAge.
 *
 * @param array<string, mixed>      $config
 * @param string                    $name         the cache file's name, without ".json"
 * @param array<string, mixed>|null $post         sent as a JSON POST request when given
 * @param string                    $extraHeaders complete header lines, each ending in "\r\n"
 * @param int                       $retryAfter   after a failed download, seconds to wait before trying
 *                                                again; 0 = try at every call
 * @return array<mixed>|null
 */
function quick_json(array $config, string $name, string $url, int $ttl, int $maxAge, int $timeout = 5, ?array $post = null, string $extraHeaders = '', int $retryAfter = 0): ?array
{
    if (!is_dir($config['cache_dir'])) {
        @mkdir($config['cache_dir'], 0775, true);
        @file_put_contents($config['cache_dir'] . '/.htaccess', "Require all denied\n");
    }
    $file = $config['cache_dir'] . '/' . $name . '.json';
    $age = is_file($file) ? time() - filemtime($file) : PHP_INT_MAX;
    $failedAt = $retryAfter > 0 && is_file($file . '.err') ? (int) filemtime($file . '.err') : 0;
    if ($age >= $ttl && time() - $failedAt >= $retryAfter) {
        $http = [
            'timeout'          => $timeout,
            'ignore_errors'    => true,
            // HTTP/1.1 with "Connection: close": some services send an empty
            // answer to the older HTTP/1.0 that PHP speaks by default.
            'protocol_version' => 1.1,
            'header'           => "User-Agent: kindle-weather-norway\r\nAccept: application/json\r\nConnection: close\r\n" . $extraHeaders,
        ];
        if ($post !== null) {
            $http['method'] = 'POST';
            $http['header'] .= "Content-Type: application/json\r\n";
            $http['content'] = json_encode($post);
        }
        $context = stream_context_create(['http' => $http]);
        $body = @file_get_contents($url, false, $context);
        if ($body !== false && is_array(json_decode($body, true))) {
            @file_put_contents($file, $body, LOCK_EX);
            remove_file($file . '.err');
            $age = 0;
        } else {
            // Keep what went wrong, for the troubleshooting report.
            $status = function_exists('http_get_last_response_headers') ? last_http_status() : ($http_response_header[0] ?? 'no answer');
            @file_put_contents($file . '.err', $status . ' | ' . substr((string) $body, 0, 400));
        }
    }
    if ($age > $maxAge) {
        return null;
    }
    $data = json_decode(read_file($file), true);
    return is_array($data) ? $data : null;
}

/** Distance in km and compass bearing in degrees from one point to another. */
function distance_bearing(float $lat1, float $lon1, float $lat2, float $lon2): array
{
    $p1 = deg2rad($lat1);
    $p2 = deg2rad($lat2);
    $dl = deg2rad($lon2 - $lon1);
    $haversine = sin(($p2 - $p1) / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;
    $km = 2 * 6371.0 * asin(min(1.0, sqrt($haversine)));
    $bearing = rad2deg(atan2(sin($dl) * cos($p2), cos($p1) * sin($p2) - sin($p1) * cos($p2) * cos($dl)));
    return [$km, fmod($bearing + 360, 360)];
}

/**
 * Aircraft in the air within the configured range, nearest first. Null when
 * no feed answers or no location is set. Each aircraft:
 *
 *   id       the transponder's address, used to remember a selection
 *   call     call sign, or the registration when it sends none
 *   reg      registration ("LN-RGI"), or ''
 *   type     aircraft type in words, or ''
 *   airline  from the call sign, or ''
 *   shape    the silhouette to draw: a key of AIRCRAFT_SHAPES, such as a320, dash8 or heli
 *   alt      altitude in meters; speed in km/h; track in degrees
 *   trend    'up', 'down' or 'level'
 *   lat, lon, km (distance from home), bearing (direction from home)
 */
function load_aircraft(array $config): ?array
{
    // Without a location there is nowhere to look; the screens say so before asking.
    if ($config['lat'] === null || $config['lon'] === null) {
        return null;
    }
    $lat = (float) $config['lat'];
    $lon = (float) $config['lon'];
    $radius = (int) $config['flight_radius'];
    $nm = (int) ceil($radius / 1.852);
    $key = sprintf('aircraft_%.4F_%.4F_%d', $lat, $lon, $radius);

    $data = quick_json($config, $key, sprintf('https://api.adsb.lol/v2/point/%.4F/%.4F/%d', $lat, $lon, $nm), 20, 120)
        ?? quick_json($config, $key, sprintf('https://opendata.adsb.fi/api/v2/lat/%.4F/lon/%.4F/dist/%d', $lat, $lon, $nm), 20, 120);
    if ($data === null) {
        return null;
    }

    $aircraft = [];
    foreach ($data['ac'] ?? $data['aircraft'] ?? [] as $raw) {
        if (!isset($raw['lat'], $raw['lon'], $raw['hex']) || !is_numeric($raw['alt_baro'] ?? $raw['alt_geom'] ?? null)) {
            continue;                    // no position, or on the ground
        }
        if ((float) ($raw['seen_pos'] ?? $raw['seen'] ?? 0) > 60) {
            continue;                    // not heard from for a minute
        }
        [$km, $bearing] = distance_bearing($lat, $lon, (float) $raw['lat'], (float) $raw['lon']);
        if ($km > $radius) {
            continue;
        }
        $call = strtoupper(trim((string) ($raw['flight'] ?? '')));
        $reg = strtoupper(trim((string) ($raw['r'] ?? '')));
        $code = strtoupper(trim((string) ($raw['t'] ?? '')));
        $rate = (float) ($raw['baro_rate'] ?? $raw['geom_rate'] ?? 0);
        $speedKmh = (float) ($raw['gs'] ?? 0) * 1.852;                          // from knots
        $altitudeMeters = (float) ($raw['alt_baro'] ?? $raw['alt_geom']) * 0.3048;   // from feet
        $aircraft[] = [
            'id'      => preg_replace('/[^0-9a-f]/', '', strtolower((string) $raw['hex'])),
            'call'    => $call !== '' ? $call : ($reg !== '' ? $reg : strtoupper((string) $raw['hex'])),
            'reg'     => $reg,
            'type'    => AIRCRAFT_TYPES[$code] ?? (trim((string) ($raw['desc'] ?? '')) ?: $code),
            'airline' => preg_match('/^([A-Z]{3})\d/', $call, $match) ? (AIRLINES[$match[1]] ?? '') : '',
            'shape'   => aircraft_shape($code, (string) ($raw['category'] ?? ''), $speedKmh, $altitudeMeters),
            'alt'     => (int) round($altitudeMeters / 50) * 50,
            'speed'   => (int) round($speedKmh / 10) * 10,
            'track'   => (float) ($raw['track'] ?? $raw['true_heading'] ?? 0),
            'trend'   => $rate > 300 ? 'up' : ($rate < -300 ? 'down' : 'level'),
            'lat'     => (float) $raw['lat'],
            'lon'     => (float) $raw['lon'],
            'km'      => $km,
            'bearing' => $bearing,
        ];
    }
    usort($aircraft, fn($a, $b) => $a['km'] <=> $b['km']);
    return $aircraft;
}

/**
 * Where an aircraft is going: airline, from and to (each with city, code,
 * lat, lon), or null when unknown. Only airline flights have routes.
 *
 * Two open route databases are asked, and the first answer that can be
 * true for where the aircraft is now wins (see fit_route):
 *
 *   1. adsb.lol's route list, one file per call sign
 *   2. adsbdb.com, by call sign alone
 *
 * Airlines reuse call signs, so either can be out of date; an answer that
 * does not fit the aircraft is dropped rather than shown, and one that only
 * fits the other way round is turned around.
 */
function load_route(array $config, array $aircraft): ?array
{
    $call = $aircraft['call'];
    if (!preg_match('/^[A-Z]{3}\d[A-Z0-9]{0,4}$/', $call)) {
        return null;
    }
    foreach (array_merge(routes_from_adsblol($config, $aircraft), routes_from_adsbdb($config, $call)) as $route) {
        $fitted = fit_route($route, $aircraft);
        if ($fitted !== null) {
            return $fitted;
        }
    }
    return null;
}

/** One airport as the screen needs it, from the differently named fields of the two sources. Null if incomplete. */
function route_airport(array $source): ?array
{
    $airport = [
        'city' => (string) ($source['municipality'] ?? $source['location'] ?? $source['name'] ?? ''),
        'code' => (string) ($source['iata_code'] ?? $source['iata'] ?? $source['icao_code'] ?? $source['icao'] ?? ''),
        'lat'  => $source['latitude'] ?? $source['lat'] ?? null,
        'lon'  => $source['longitude'] ?? $source['lon'] ?? null,
    ];
    if ($airport['city'] === '' || !is_numeric($airport['lat']) || !is_numeric($airport['lon'])) {
        return null;
    }
    $airport['lat'] = (float) $airport['lat'];
    $airport['lon'] = (float) $airport['lon'];
    return $airport;
}

/**
 * Routes for a call sign from adsb.lol, which publishes the route list
 * that the "Virtual Radar Server" community keeps up to date, as one small
 * file per call sign. A flight with a stop on the way gives one route per
 * leg. Answers are kept for six hours.
 */
function routes_from_adsblol(array $config, array $aircraft): array
{
    $call = $aircraft['call'];
    $name = strtolower($call);
    $data = quick_json(
        $config,
        'route_vrs_' . $name,
        'https://vrs-standing-data.adsb.lol/routes/' . substr($call, 0, 2) . '/' . $call . '.json',
        6 * 3600,
        2 * 86400,
        4
    );
    return adsblol_routes($data);
}

/** Reads adsb.lol's route answer: one entry, or a list of entries, each with the airports along the way. */
function adsblol_routes(?array $data): array
{
    if ($data === null) {
        return [];
    }
    $routes = [];
    foreach (isset($data['_airports']) ? [$data] : $data as $entry) {
        if (!is_array($entry) || !is_array($entry['_airports'] ?? null)) {
            continue;
        }
        $airports = array_values(array_filter(array_map(
            fn($source) => is_array($source) ? route_airport($source) : null,
            $entry['_airports']
        )));
        $airline = AIRLINES[strtoupper((string) ($entry['airline_code'] ?? ''))] ?? '';
        for ($i = 0; $i + 1 < count($airports); $i++) {
            $routes[] = ['airline' => $airline, 'from' => $airports[$i], 'to' => $airports[$i + 1]];
        }
    }
    return $routes;
}

/** The route for a call sign from adsbdb.com, as a list of none or one. Answers are kept for a day. */
function routes_from_adsbdb(array $config, string $call): array
{
    $data = quick_json($config, 'route_' . strtolower($call), 'https://api.adsbdb.com/v0/callsign/' . $call, 86400, 7 * 86400, 4);
    $route = $data['response']['flightroute'] ?? null;
    if (!is_array($route) || !is_array($route['origin'] ?? null) || !is_array($route['destination'] ?? null)) {
        return [];
    }
    $from = route_airport($route['origin']);
    $to = route_airport($route['destination']);
    if ($from === null || $to === null) {
        return [];
    }
    return [['airline' => (string) ($route['airline']['name'] ?? ''), 'from' => $from, 'to' => $to]];
}

/**
 * The airline operating a flight, in words: from the route database when it
 * names one, otherwise from the first three letters of the call sign,
 * looked up in the short list above and then in map/airlines.json.
 * Empty for aircraft that are not on an airline call sign.
 */
function airline_name(array $config, array $aircraft, ?array $route): string
{
    if (!preg_match('/^([A-Z]{3})\d/', $aircraft['call'], $match)) {
        return '';
    }
    if (isset(AIRLINES[$match[1]])) {
        return AIRLINES[$match[1]];
    }
    if (($route['airline'] ?? '') !== '') {
        return $route['airline'];
    }
    static $names = null;
    $names ??= json_decode(read_file(dirname($config['icon_dir']) . '/map/airlines.json'), true)['airlines'] ?? [];
    return (string) ($names[$match[1]] ?? '');
}

/**
 * Roughly how long a flight has been in the air and how long it has left,
 * as two texts such as "2 t 50 min" and "10 min". Nobody publishes these
 * for free, so they are worked out from the distance flown and the
 * distance left, at the speed that kind of aircraft usually cruises at,
 * plus a few minutes for climbing out and for the approach.
 */
function flight_times(float $flownKm, float $leftKm, string $shape): array
{
    $cruise = match (true) {                                                 // km/h
        in_array($shape, ['atr', 'dash8', 'kingair', 'c130'], true) => 520,
        $shape === 'cessna' => 200,
        default             => 820,
    };
    $words = function (float $km) use ($cruise): string {
        $minutes = $km / $cruise * 60 + 8;
        $minutes = (int) ($minutes > 25 ? round($minutes / 5) * 5 : round($minutes));
        return $minutes >= 60 ? intdiv($minutes, 60) . t(' t ') . ($minutes % 60 ? $minutes % 60 . ' min' : '') : $minutes . ' min';
    };
    return [rtrim($words($flownKm)), rtrim($words($leftKm))];
}

/**
 * Whether a looked-up route can be true for an aircraft where it is now.
 * Airlines reuse call signs, so the route database is sometimes out of
 * date: a flight "from Liverpool to Budapest" seen heading west over Norway
 * is on some other route. Such routes are better left out than shown.
 *
 * A route passes when the aircraft is not far off the straight line between
 * the two airports and, away from both airports, is flying roughly toward
 * the destination.
 */
function route_is_plausible(array $route, array $aircraft): bool
{
    [$total] = distance_bearing($route['from']['lat'], $route['from']['lon'], $route['to']['lat'], $route['to']['lon']);
    [$flown] = distance_bearing($route['from']['lat'], $route['from']['lon'], $aircraft['lat'], $aircraft['lon']);
    [$left, $toward] = distance_bearing($aircraft['lat'], $aircraft['lon'], $route['to']['lat'], $route['to']['lon']);

    // The detour through where the aircraft is: at most a fifth longer, plus room for approach patterns.
    if ($flown + $left > $total * 1.2 + 80) {
        return false;
    }
    // Near either airport an aircraft turns every which way; in between it should point at its destination.
    if ($flown > 60 && $left > 100) {
        if (angle_between($aircraft['track'], $toward) > 100) {
            return false;
        }
    }
    return true;
}

/** The angle between two compass bearings, 0 to 180 degrees. */
function angle_between(float $bearing, float $other): float
{
    return abs(fmod($bearing - $other + 540, 360) - 180);
}

/**
 * Whether the aircraft is flying a route the other way than the database
 * says. The same call sign is often listed for only one of the two legs,
 * so an aircraft taking off from the "destination" is really on its way to
 * the "origin".
 *
 * Near an airport, heading alone says little (aircraft circle to line up),
 * so the test there is climbing away from the destination, or descending
 * toward the origin.
 */
function route_is_backwards(array $route, array $aircraft): bool
{
    [$fromOrigin, $towardOrigin] = distance_bearing($aircraft['lat'], $aircraft['lon'], $route['from']['lat'], $route['from']['lon']);
    [$toDestination, $towardDestination] = distance_bearing($aircraft['lat'], $aircraft['lon'], $route['to']['lat'], $route['to']['lon']);
    $offDestination = angle_between($aircraft['track'], $towardDestination);
    $offOrigin = angle_between($aircraft['track'], $towardOrigin);

    if ($toDestination <= 100 && $toDestination <= $fromOrigin) {
        return $aircraft['trend'] === 'up' && $offDestination > 90;
    }
    if ($fromOrigin <= 60) {
        return $aircraft['trend'] === 'down' && $offOrigin < 90;
    }
    return $offDestination > 100 && $offOrigin < 80;
}

/**
 * The route as it fits the aircraft: as given, turned around when the
 * aircraft is flying it the other way, or null when it fits neither way.
 * A turned route has 'reversed' => true.
 */
function fit_route(array $route, array $aircraft): ?array
{
    $reversed = ['from' => $route['to'], 'to' => $route['from'], 'reversed' => true] + $route;
    if (route_is_backwards($route, $aircraft) && route_is_plausible($reversed, $aircraft)) {
        return $reversed;
    }
    if (route_is_plausible($route, $aircraft)) {
        return $route;
    }
    return route_is_plausible($reversed, $aircraft) ? $reversed : null;
}

const TRACK_POINTS = 120;            // positions kept per aircraft
const TRACK_KEEP_SECONDS = 1800;     // forget an aircraft this long after it was last seen

/**
 * Adds where each aircraft is now to the positions seen earlier, and returns
 * them all: id => [[lat, lon], ...], oldest first. The flight services only
 * tell where an aircraft is, not where it has been, so the trail on the map
 * is what this server has seen itself.
 */
function record_tracks(array $config, array $aircraft): array
{
    $file = $config['cache_dir'] . '/flight_tracks.json';
    $tracks = json_decode(read_file($file), true);
    $tracks = is_array($tracks) ? $tracks : [];
    $now = time();
    foreach ($aircraft as $plane) {
        $points = $tracks[$plane['id']]['points'] ?? [];
        $position = [round($plane['lat'], 4), round($plane['lon'], 4)];
        if ($points === [] || $points[count($points) - 1] !== $position) {
            $points[] = $position;
        }
        $tracks[$plane['id']] = ['seen' => $now, 'points' => array_slice($points, -TRACK_POINTS)];
    }
    $tracks = array_filter($tracks, fn(array $track) => $now - $track['seen'] <= TRACK_KEEP_SECONDS);
    @file_put_contents($file, json_encode($tracks), LOCK_EX);
    return array_map(fn(array $track) => $track['points'], $tracks);
}

/**
 * Reads or writes what the flight screen remembers between requests: the
 * selected aircraft ('selected', an id or '') and where each aircraft was
 * drawn last time ('drawn', id => [x, y]), which is how a tap is matched
 * to an aircraft. One display is assumed.
 */
function flight_state(array $config, ?array $save = null): array
{
    $file = $config['cache_dir'] . '/flight_state.json';
    if ($save !== null) {
        @file_put_contents($file, json_encode($save), LOCK_EX);
        return $save;
    }
    $state = json_decode(read_file($file), true);
    return is_array($state) ? $state + ['selected' => '', 'drawn' => []] : ['selected' => '', 'drawn' => []];
}

/**
 * The ranges offered on the flight screen, in km, smallest first: a fixed
 * set, plus the range from the settings when it is not one of them.
 */
function flight_radius_choices(int $default): array
{
    $choices = array_unique(array_merge(FLIGHT_RADIUS_CHOICES, [$default]));
    sort($choices);
    return $choices;
}

/**
 * Where the range buttons sit, to the right of the map: km => [left, top, width, height].
 */
function flight_radius_buttons(int $default): array
{
    $buttons = [];
    foreach (flight_radius_choices($default) as $i => $km) {
        $buttons[$km] = [RIGHT - RADIUS_BUTTON_WIDTH, RADIUS_BUTTONS_TOP + $i * (RADIUS_BUTTON_HEIGHT + RADIUS_BUTTON_GAP), RADIUS_BUTTON_WIDTH, RADIUS_BUTTON_HEIGHT];
    }
    return $buttons;
}

/** The range button under a tap, as km, or null when the tap is somewhere else. */
function tapped_radius(?array $tap, int $default): ?int
{
    if ($tap === null) {
        return null;
    }
    foreach (flight_radius_buttons($default) as $km => [$left, $top, $width, $height]) {
        $inside = $tap[0] >= $left - RADIUS_BUTTON_GAP && $tap[0] <= $left + $width + RADIUS_BUTTON_GAP
            && $tap[1] >= $top - RADIUS_BUTTON_GAP / 2 && $tap[1] < $top + $height + RADIUS_BUTTON_GAP / 2;
        if ($inside) {
            return $km;
        }
    }
    return null;
}

/**
 * The range the flight screen shows: the one chosen on the screen, until
 * the range in the settings is changed, which starts over from that one.
 */
function chosen_radius(array $state, int $default): int
{
    $chosen = (int) ($state['radius'] ?? 0);
    $stillValid = (int) ($state['radius_default'] ?? 0) === $default && in_array($chosen, flight_radius_choices($default), true);
    return $stillValid ? $chosen : $default;
}

/**
 * Picks the aircraft to show in the card. A tap selects the aircraft drawn
 * nearest to it; the selection stays while that aircraft is in range;
 * otherwise the nearest aircraft is shown. Returns [index, was it chosen by tap?].
 */
function select_aircraft(array $aircraft, array $state, ?array $tap, bool $reset): array
{
    $selected = $reset ? '' : (string) $state['selected'];
    if ($tap !== null) {
        $best = 90.0;                    // a tap counts within this many pixels of an aircraft
        foreach ($state['drawn'] as $id => [$x, $y]) {
            $distance = hypot($x - $tap[0], $y - $tap[1]);
            if ($distance < $best) {
                $best = $distance;
                $selected = (string) $id;
            }
        }
    }
    foreach ($aircraft as $i => $plane) {
        if ($plane['id'] === $selected) {
            return [$i, true];
        }
    }
    return [0, false];
}

/**
 * A plain-text report for troubleshooting routes, shown at
 * /flights.php?debug=1: every aircraft in range, what each route source
 * answered for it, and whether that answer was accepted.
 */
function flight_debug_text(array $config): string
{
    $aircraft = load_aircraft($config);
    if ($aircraft === null) {
        return "Ingen kontakt med flytjenesten.\n";
    }
    $lines = [count($aircraft) . t(' fly innen ') . $config['flight_radius'] . ' km'];
    $map = basemap_file($config, (int) $config['flight_radius'], 1120);
    $lines[] = 'Kart: ' . ($map === null ? 'ingen' : (str_ends_with($map, '_kartverket.png') ? 'silhuett fra Kartverket' : 'grov kystlinje (reserve)'));
    foreach ($aircraft as $plane) {
        $lines[] = '';
        $lines[] = sprintf('%s  %s  %d km unna, kurs %d°, %d m', $plane['call'], $plane['type'], round($plane['km']), round($plane['track']), $plane['alt']);
        if (!preg_match('/^[A-Z]{3}\d[A-Z0-9]{0,4}$/', $plane['call'])) {
            $lines[] = '  ikke et rutefly-kallesignal, ingen rute slås opp';
            continue;
        }
        $sources = ['adsb.lol' => routes_from_adsblol($config, $plane), 'adsbdb' => routes_from_adsbdb($config, $plane['call'])];
        foreach ($sources as $name => $routes) {
            if ($routes === []) {
                $lines[] = "  $name: ingen rute";
            }
            foreach ($routes as $r) {
                $fitted = fit_route($r, $plane);
                $verdict = match (true) {
                    $fitted === null              => 'forkastet, passer ikke med posisjon og kurs',
                    isset($fitted['reversed'])    => 'godtatt, men snudd: flyet går motsatt vei',
                    default                       => 'godtatt',
                };
                $lines[] = sprintf(
                    '  %s: %s (%s) -> %s (%s): %s',
                    $name,
                    $r['from']['city'],
                    $r['from']['code'],
                    $r['to']['city'],
                    $r['to']['code'],
                    $verdict
                );
            }
        }
        // The raw answer from adsb.lol, since its format is not documented.
        foreach (['route_vrs_' => 'adsb.lol'] as $prefix => $label) {
            $file = $config['cache_dir'] . '/' . $prefix . strtolower($plane['call']) . '.json';
            $raw = is_file($file) ? file_get_contents($file) : false;
            $error = is_file($file . '.err') ? file_get_contents($file . '.err') : false;
            if ($raw === false && $error === false) {
                continue;                // not asked
            }
            $lines[] = "  $label svarte: " . substr(preg_replace('/\s+/', ' ', $raw !== false ? $raw : '(ikke brukbart) ' . $error), 0, 500);
        }
    }
    return implode("\n", $lines) . "\n";
}
