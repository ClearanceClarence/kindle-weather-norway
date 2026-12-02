<?php

declare(strict_types=1);

/*
 * Sample weather data for development.
 *
 * Writes made-up MET Norway responses straight into the cache, marked as
 * fresh, so the server renders them without contacting api.met.no. Used by
 * tools/preview.php; handy whenever you work on a screen.
 */

/**
 * Fills $config['cache_dir'] with sample data built around the current time.
 *
 * $alert  true = include an active yellow wind alert
 */
function write_sample_data(array $config, bool $alert = false, bool $aurora = false): void
{
    if (!is_dir($config['cache_dir'])) {
        mkdir($config['cache_dir'], 0775, true);
    }
    $iso = fn(int $t) => gmdate('Y-m-d\TH:i:s\Z', $t);
    $save = function (string $name, array $data) use ($config): void {
        $path = cache_path($config, $name);
        file_put_contents($path . '.json', json_encode($data));
        file_put_contents($path . '.meta.json', json_encode([
            'fetched'   => time() - 60,
            'expires'   => time() + 3600,
            'attempted' => time() - 60,
        ]));
    };

    // --- Forecast: 60 hourly steps, then 6-hourly for a week ---------------
    $symbols = [
        'lightrain', 'lightrain', 'rain', 'cloudy', 'cloudy', 'partlycloudy_night', 'clearsky_night', 'lightsleet',
        'sleet', 'lightsnow', 'snow', 'fog', 'fair_day', 'clearsky_day', 'heavyrainshowersandthunder_day', 'partlycloudy_day',
    ];
    $start = (int) (floor((time() - 1800) / 3600) * 3600);
    $series = [];
    for ($i = 0; $i < 60; $i++) {
        $temp = 3 - $i * 0.15 + 2 * sin($i / 4);
        $symbol = $symbols[intdiv($i, 3) % count($symbols)];
        $wet = (bool) preg_match('/rain|sleet|snow/', $symbol);
        $series[] = ['time' => $iso($start + $i * 3600), 'data' => [
            'instant' => ['details' => [
                'air_temperature'             => round($temp, 1),
                'wind_speed'                  => round(6.2 + 3 * sin($i / 5), 1),
                'wind_from_direction'         => (225 + $i * 9) % 360,
                'wind_speed_of_gust'          => round(11.4 + 5 * sin($i / 5), 1),
                'ultraviolet_index_clear_sky' => 0.3,
                'cloud_area_fraction'         => $wet ? 95.0 : 30.0,
            ]],
            'next_1_hours' => ['summary' => ['symbol_code' => $symbol], 'details' => [
                'precipitation_amount'         => $wet ? round(0.3 + 0.5 * abs(sin($i / 2)), 1) : 0,
                'probability_of_precipitation' => $wet ? 72.3 : 8.1,
            ]],
            'next_6_hours' => ['summary' => ['symbol_code' => $symbol], 'details' => [
                'precipitation_amount' => 1.2,
                'air_temperature_max'  => round($temp + 1.5, 1),
                'air_temperature_min'  => round($temp - 2, 1),
            ]],
        ]];
    }
    $t = $start + 60 * 3600;
    $t += 21600 - $t % 21600;
    $laterSymbols = ['sleet', 'clearsky_day', 'cloudy', 'rain', 'snow', 'partlycloudy_day'];
    for ($i = 0; $i < 28; $i++, $t += 21600) {
        $temp = -2 + 4 * sin($i / 2);
        $series[] = ['time' => $iso($t), 'data' => [
            'instant' => ['details' => ['air_temperature' => round($temp, 1), 'wind_speed' => 4, 'wind_from_direction' => 90]],
            'next_6_hours' => ['summary' => ['symbol_code' => $laterSymbols[$i % 6]], 'details' => [
                'precipitation_amount' => 0.5,
                'air_temperature_max'  => round($temp + 2, 1),
                'air_temperature_min'  => round($temp - 3, 1),
            ]],
        ]];
    }
    $save('forecast', ['type' => 'Feature', 'properties' => ['timeseries' => $series]]);

    // --- Nowcast: dry for 25 minutes, then rain building up ----------------
    $steps = [];
    $t0 = time() - time() % 300;
    for ($i = 0; $i < 24; $i++) {
        $rate = $i < 5 ? 0 : min(4.5, ($i - 4) * 0.35);
        $steps[] = ['time' => $iso($t0 + $i * 300), 'data' => ['instant' => ['details' => ['precipitation_rate' => $rate]]]];
    }
    $save('nowcast', ['type' => 'Feature', 'properties' => ['timeseries' => $steps]]);

    // --- Alerts -------------------------------------------------------------
    // Two alerts, each in Norwegian and English, the way MET sends them with ?lang=.
    $samples = [
        [
            'interval' => [time() - 7200, time() + 20 * 3600],
            'no' => [
                'area'               => 'Telemark, Vestfold og Buskerud',
                'eventAwarenessName' => 'Kraftige vindkast',
                'description'        => 'Lokalt kraftige vindkast fra sørvest, 25–30 m/s. Vinden avtar søndag morgen.',
                'instruction'        => 'Fest løse gjenstander. Vurder behov for forebyggende tiltak. Beregn ekstra tid til transport og kjøring.',
                'consequences'       => 'Løse gjenstander kan blåse bort. Lokale strømbrudd kan forekomme. Bruer kan bli stengt, og ferjer og fly kan bli innstilt.',
            ],
            'en' => [
                'area'               => 'Telemark, Vestfold and Buskerud',
                'eventAwarenessName' => 'Strong wind gusts',
                'description'        => 'Locally strong gusts from the southwest, 25–30 m/s. The wind eases on Sunday morning.',
                'instruction'        => 'Secure loose objects. Consider preventive measures. Allow extra time for transport and driving.',
                'consequences'       => 'Loose objects may blow away. Local power cuts may occur. Bridges may close, and ferries and flights may be cancelled.',
            ],
        ],
        [
            'interval' => [time() + 26 * 3600, time() + 40 * 3600],
            'no' => [
                'area'               => 'Fjellet i Telemark',
                'eventAwarenessName' => 'Snøfokk',
                'description'        => 'Periodevis kraftig snøfokk på grunn av løs snø og sterk vind.',
                'instruction'        => 'Ikke kjør uten vinterdekk. Ta med varme klær, mat og drikke i bilen.',
                'consequences'       => 'Vanskelige kjøreforhold og stengte veier på kort varsel.',
            ],
            'en' => [
                'area'               => 'The mountains in Telemark',
                'eventAwarenessName' => 'Blowing snow',
                'description'        => 'Periods of heavy blowing snow because of loose snow and strong wind.',
                'instruction'        => 'Do not drive without winter tires. Bring warm clothes, food and drink in the car.',
                'consequences'       => 'Difficult driving conditions, and roads closed at short notice.',
            ],
        ],
    ];
    foreach (['no' => 'alerts', 'en' => 'alerts_en'] as $language => $name) {
        $features = [];
        foreach ($alert ? $samples : [] as $sample) {
            $features[] = [
                'type'       => 'Feature',
                'when'       => ['interval' => array_map(fn(int $time) => gmdate('c', $time), $sample['interval'])],
                'properties' => $sample[$language] + ['awareness_level' => '2; yellow; Moderate', 'riskMatrixColor' => 'Yellow'],
            ];
        }
        $save($name, ['type' => 'FeatureCollection', 'features' => $features]);
    }

    // --- Geomagnetic activity (NOAA): quiet, or a storm through the coming night ---
    $kp = [['time_tag', 'kp', 'observed', 'noaa_scale']];
    $step = (int) (floor(time() / 10800) * 10800);
    for ($i = -2; $i < 24; $i++) {
        $value = $aurora ? 6.33 : 2.0;
        $kp[] = [gmdate('Y-m-d H:i:s', $step + $i * 10800), number_format($value, 2), $i < 0 ? 'observed' : 'predicted', $value >= 5 ? 'G' . ((int) $value - 4) : null];
    }
    $save('kp', $kp);
}

/**
 * Writes made-up aircraft (and one route) into the cache, in the shape the
 * ADS-B feeds and the route lookup use. $empty writes an empty sky.
 */
function write_sample_flights(array $config, bool $empty = false): void
{
    if (!is_dir($config['cache_dir'])) {
        mkdir($config['cache_dir'], 0775, true);
    }
    // call sign, registration, type code, category, altitude ft, speed kn, km away, bearing, track, climb ft/min
    $flights = $empty ? [] : [
        ['SAS4035', 'LN-RGI', 'B738', 'A3', 34100, 427, 12, 232, 236, 0],
        ['',        'LN-OOB', 'EC45', 'A7',  1480, 113, 15, 335, 150, 0],
        ['LNDAH',   'LN-DAH', 'C172', 'A1',  2950,  97, 24, 258,  95, 0],
        ['NOZ612',  'LN-FGB', 'B38M', 'A3', 20000, 346, 27,  70, 203, -1800],
        ['WIF2AK',  'LN-WDK', 'DH8D', 'A3', 17100, 302, 36, 165, 301, 1400],
        ['KLM1146', 'PH-EZS', 'E190', 'A3', 37100, 448, 40, 112, 192, 0],
        ['CLX784',  'LX-VCF', 'B748', 'A5', 36000, 492, 46,  64, 186, 0],
        ['NJE414P', 'CS-LTA', 'C68A', 'A2', 27000, 410, 38, 205,  20, 2200],
    ];
    $ac = [];
    foreach ($flights as $i => [$call, $reg, $type, $category, $feet, $knots, $km, $bearing, $track, $rate]) {
        $lat = $config['lat'] + $km * cos(deg2rad($bearing)) / 111.2;
        $lon = $config['lon'] + $km * sin(deg2rad($bearing)) / (111.2 * cos(deg2rad($config['lat'])));
        $ac[] = [
            'hex' => sprintf('4780%02x', $i), 'flight' => str_pad($call, 8), 'r' => $reg, 't' => $type, 'category' => $category,
            'alt_baro' => $feet, 'gs' => $knots, 'track' => $track, 'baro_rate' => $rate, 'lat' => $lat, 'lon' => $lon, 'seen_pos' => 1.2,
        ];
    }
    $name = sprintf('aircraft_%.4F_%.4F_%d', $config['lat'], $config['lon'], $config['flight_radius']);
    file_put_contents($config['cache_dir'] . '/' . $name . '.json', json_encode(['ac' => $ac, 'total' => count($ac)]));
    file_put_contents($config['cache_dir'] . '/route_sas4035.json', json_encode(['response' => ['flightroute' => [
        'callsign'    => 'SAS4035',
        'airline'     => ['name' => 'SAS', 'icao' => 'SAS'],
        'origin'      => ['iata_code' => 'OSL', 'municipality' => 'Oslo', 'name' => 'Oslo Gardermoen', 'latitude' => 60.1939, 'longitude' => 11.1004],
        'destination' => ['iata_code' => 'SVG', 'municipality' => 'Stavanger', 'name' => 'Stavanger Sola', 'latitude' => 58.8767, 'longitude' => 5.6378],
    ]]]));
    file_put_contents($config['cache_dir'] . '/route_klm1146.json', json_encode(['response' => ['flightroute' => [
        'callsign'    => 'KLM1146',
        'airline'     => ['name' => 'KLM', 'icao' => 'KLM'],
        'origin'      => ['iata_code' => 'OSL', 'municipality' => 'Oslo', 'name' => 'Oslo Gardermoen', 'latitude' => 60.1939, 'longitude' => 11.1004],
        'destination' => ['iata_code' => 'AMS', 'municipality' => 'Amsterdam', 'name' => 'Amsterdam Schiphol', 'latitude' => 52.3086, 'longitude' => 4.7639],
    ]]]));
    // The first route source has no answer for these flights; the second one (above) does.
    foreach (['sas4035', 'klm1146', 'noz612', 'wif2ak', 'clx784', 'nje414p'] as $call) {
        file_put_contents($config['cache_dir'] . '/route_lol_' . $call . '.json', '[]');
        file_put_contents($config['cache_dir'] . '/route_vrs_' . $call . '.json', '[]');
    }
    remove_file($config['cache_dir'] . '/flight_state.json');

    // Where the nearest aircraft has been: a gently bending line back toward the northeast.
    $trail = [];
    if (!$empty) {
        for ($i = 9; $i >= 1; $i--) {
            $east = 12 * sin(deg2rad(232)) + $i * 5.5 * sin(deg2rad(56 - $i * 2.2));
            $north = 12 * cos(deg2rad(232)) + $i * 5.5 * cos(deg2rad(56 - $i * 2.2));
            $trail[] = [
                round($config['lat'] + $north / 111.2, 4),
                round($config['lon'] + $east / (111.2 * cos(deg2rad($config['lat']))), 4),
            ];
        }
    }
    file_put_contents($config['cache_dir'] . '/flight_tracks.json', json_encode(['478000' => ['seen' => time(), 'points' => $trail]]));
}

/**
 * Writes made-up bus departures into the cache, in the shape Entur's Journey
 * Planner answers with: a home stop with a bus an hour each way, and two
 * terminals with three lines between them.
 */
function write_sample_buses(array $config): void
{
    if (!is_dir($config['cache_dir'])) {
        mkdir($config['cache_dir'], 0775, true);
    }
    $quay = fn(string $id, string $stop, string $name) => ['id' => 'NSR:Quay:' . $id, 'name' => $name, 'stopPlace' => ['id' => $stop]];
    $home = $config['bus_stop'];
    $a = $config['bus_stop_a'];
    $b = $config['bus_stop_b'];
    // The journey's stops in order, each way between the two terminals and beyond.
    $northbound = [$quay('1', 'NSR:StopPlace:1', 'Skjelsvik'), $quay('2', $a, 'Kammerherreløkka'), $quay('3', $home, 'Kverndalen'), $quay('4', $b, 'Landmannstorget'), $quay('5', 'NSR:StopPlace:5', 'Falkum')];
    $southbound = [$quay('6', 'NSR:StopPlace:5', 'Falkum'), $quay('7', $b, 'Landmannstorget'), $quay('8', $home, 'Kverndalen'), $quay('9', $a, 'Kammerherreløkka'), $quay('10', 'NSR:StopPlace:1', 'Skjelsvik')];
    $call = fn(int $minutes, string $line, string $dest, array $quays, int $position, string $platform, bool $live, bool $cancelled = false, string $notice = '') => [
        'cancellation'           => $cancelled,
        'situations'             => $notice === '' ? [] : [['summary' => [['value' => $notice, 'language' => 'no']]]],
        'realtime'               => $live,
        'expectedDepartureTime'  => date('c', (int) (floor(time() / 60) * 60) + $minutes * 60),
        'stopPositionInPattern'  => $position,
        'quay'                   => ['id' => $quays[$position]['id'], 'publicCode' => $platform],
        'destinationDisplay'     => ['frontText' => $dest],
        'serviceJourney'         => ['line' => ['publicCode' => $line], 'quays' => $quays],
    ];
    $boards = [
        $home => ['Kverndalen', array_merge(
            array_map(fn(int $i) => $call(51 + $i * 60, 'M2', 'Falkum', $northbound, 2, '', false), range(0, 5)),
            array_map(fn(int $i) => $call(35 + $i * 60, 'M2', 'Skjelsvik via Tollnes', $southbound, 2, '', false), range(0, 5)),
        )],
        $a => ['Kammerherreløkka', [
            $call(3, 'M1', 'Gulset', $northbound, 1, 'B', true),
            $call(6, 'P5', 'Brevik', $southbound, 3, 'D', true),        // heads away from stop B: filtered out
            $call(9, 'M3', 'Skien', $northbound, 1, 'A', true),
            $call(14, 'M2', 'Kammerherreløkka', array_slice($southbound, 0, 4), 3, 'C', true),   // ends here: never shown
            $call(21, 'M2', 'Falkum', $northbound, 1, 'B', false, true),                                // canceled
            $call(33, 'M1', 'Gulset', $northbound, 1, 'B', false),
            $call(39, 'M3', 'Skien', $northbound, 1, 'A', false),
            $call(63, 'M1', 'Gulset', $northbound, 1, 'B', false),
            $call(69, 'M3', 'Skien', $northbound, 1, 'A', false),
            $call(81, 'M2', 'Falkum', $northbound, 1, 'B', false),
            $call(93, 'M1', 'Gulset', $northbound, 1, 'B', false),
        ]],
        $b => ['Landmannstorget', [
            $call(0, 'M3', 'Langesund', $southbound, 1, '2', true),
            $call(7, 'M1', 'Heistad', $southbound, 1, '1', true, false, 'Linje M1 kjører ikke innom Vallermyrene på grunn av veiarbeid'),
            $call(12, 'P4', 'Gulset', $northbound, 3, '3', false),      // heads away from stop A: filtered out
            $call(25, 'M2', 'Skjelsvik via Tollnes', $southbound, 1, '2', false),
            $call(30, 'M3', 'Langesund', $southbound, 1, '2', false),
            $call(37, 'M1', 'Heistad', $southbound, 1, '1', false),
            $call(60, 'M3', 'Langesund', $southbound, 1, '2', false),
            $call(67, 'M1', 'Heistad', $southbound, 1, '1', false),
            $call(85, 'M2', 'Skjelsvik via Tollnes', $southbound, 1, '2', false),
        ]],
    ];
    foreach ($boards as $stop => [$name, $calls]) {
        usort($calls, fn(array $x, array $y) => strcmp($x['expectedDepartureTime'], $y['expectedDepartureTime']));
        $number = preg_replace('/\D/', '', $stop);
        file_put_contents($config['cache_dir'] . '/busx_' . $number . '.json', json_encode(['data' => ['stopPlace' => ['name' => $name, 'estimatedCalls' => $calls]]]));
        file_put_contents($config['cache_dir'] . '/busname_' . $number . '.json', json_encode(['data' => ['stopPlace' => ['name' => $name]]]));
    }
    remove_file($config['cache_dir'] . '/bus_state.json');
}

/**
 * Writes made-up waste pickups into the cache, in the shape Norkart's Komtek
 * answers with, and made-up symbols: three waste types in $mixedIn days, and
 * paper and plastic in $paperIn days.
 */
function write_sample_waste(array $config, int $mixedIn = 1, int $paperIn = 0): void
{
    if (!is_dir($config['cache_dir'])) {
        mkdir($config['cache_dir'], 0775, true);
    }
    $day = fn(int $days) => date('Y-m-d', strtotime("today +$days days")) . 'T00:00:00';
    $calendar = [
        ['FraksjonId' => 1, 'Tommedatoer' => [$day($mixedIn), $day($mixedIn + 14)]],
        ['FraksjonId' => 3, 'Tommedatoer' => [$day($mixedIn), $day($mixedIn + 14)]],
        ['FraksjonId' => 4, 'Tommedatoer' => [$day($mixedIn), $day($mixedIn + 84)]],
        ['FraksjonId' => 2, 'Tommedatoer' => [$day($paperIn), $day($paperIn + 28)]],
        ['FraksjonId' => 7, 'Tommedatoer' => [$day($paperIn), $day($paperIn + 28)]],
    ];
    $types = [1 => ['Restavfall', [60, 60, 60]], 2 => ['Papp og papir', [0, 110, 180]], 3 => ['Matavfall', [0, 150, 70]], 4 => ['Glass- og metallemballasje', [0, 160, 170]], 7 => ['Plastemballasje', [130, 50, 140]]];
    $names = [];
    foreach ($types as $id => [$name, $color]) {
        // As at Norkart, the symbol's number differs from the waste type's id.
        $icon = 'https://kttjeneste.norkart.no/Avfallssymboler/' . ($id + 10) . '.png';
        $names[] = ['Id' => $id, 'Navn' => $name, 'Ikon' => $icon];
        // A stand-in for the national symbol: a white figure on a square in the type's color.
        $symbol = imagecreatetruecolor($id === 4 ? 512 : 256, 256);
        imagefill($symbol, 0, 0, imagecolorallocate($symbol, ...$color));
        $white = imagecolorallocate($symbol, 255, 255, 255);
        match ($id) {
            1 => imagefilledellipse($symbol, 128, 150, 140, 140, $white) && imagefilledpolygon($symbol, [112, 92, 144, 92, 166, 44, 90, 44], $white),
            2 => imagefilledrectangle($symbol, 52, 62, 204, 94, $white) && imagefilledrectangle($symbol, 52, 110, 204, 142, $white) && imagefilledrectangle($symbol, 52, 158, 204, 190, $white),
            3 => imagefilledellipse($symbol, 104, 150, 112, 112, $white) && imagefilledellipse($symbol, 152, 150, 112, 112, $white) && imagefilledrectangle($symbol, 122, 50, 134, 100, $white),
            4 => imagefilledrectangle($symbol, 100, 108, 156, 210, $white) && imagefilledrectangle($symbol, 116, 46, 140, 110, $white) && imagefilledrectangle($symbol, 254, 0, 258, 255, $white) && imagefilledrectangle($symbol, 350, 80, 418, 210, $white),
            default => imagefilledrectangle($symbol, 88, 98, 168, 214, $white) && imagefilledrectangle($symbol, 108, 62, 148, 100, $white) && imagefilledrectangle($symbol, 102, 42, 154, 58, $white),
        };
        imagepng(waste_gray_icon($symbol), waste_icon_cache($config, $icon) . '.png');
    }
    file_put_contents($config['cache_dir'] . '/' . waste_cache_name($config, 'tommekalender') . '.json', json_encode($calendar));
    file_put_contents($config['cache_dir'] . '/' . waste_cache_name($config, 'fraksjoner') . '.json', json_encode($names));
}
