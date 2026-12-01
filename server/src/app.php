<?php

declare(strict_types=1);

/*
 * The request flow: read the query string, load the data the chosen screen
 * needs, build the model, and hand it to the screen.
 */

/**
 * Reads and validates the query string.
 *
 * @param array<string, mixed> $query the request's parameters, normally $_GET
 * @return array{view: string, batt: int|null, touch: bool, interval: int, wake: string, page: int, set: string}
 * *
 *   view      which screen (see src/views.php); "closing" needs no forecast,
 *             "icons" draws a sample strip of an icon set,
 *             and "fonts" a sample of a typeface
 *   batt      battery level 0-100, shown in the header
 *   x         1 = draw touch controls (close button and tab bar)
 *   interval  minutes between refreshes, mentioned on the offline screen
 *   wake      "06:00", when quiet hours end, mentioned on the night screen
 *   page      which page of the hour-by-hour tab, or which alert, counted from 0
 *   set       icon set for view=icons, typeface for view=fonts
 *   lang      language of the typeface sample (view=fonts)
 *
 * $default is the screen to show when the request names none.
 */
function parse_request(array $query, string $default): array
{
    $int = fn(string $key) => isset($query[$key]) && ctype_digit((string) $query[$key]) ? (int) $query[$key] : null;

    $view = (string) ($query['view'] ?? $default);
    if ($view === 'forecast') {
        $view = 'now';                   // name used by early versions of the Kindle script
    }
    if (!in_array($view, ['closing', 'icons', 'fonts'], true) && !isset(SCREENS[$view])) {
        $view = $default;
    }

    $battery = $int('batt');
    $wake = (string) ($query['wake'] ?? '');
    return [
        'view'     => $view,
        'batt'     => $battery === null ? null : max(0, min(100, $battery)),
        'touch'    => ($query['x'] ?? '') === '1',
        'interval' => max(1, min(1440, $int('interval') ?? 10)),
        'wake'     => preg_match('/^\d{1,2}:\d{2}$/', $wake) ? $wake : '',
        'page'     => max(0, min(9, $int('page') ?? 0)),
        'set'      => preg_match('/^[a-z0-9-]{1,70}$/', (string) ($query['set'] ?? '')) ? (string) $query['set'] : '',
    ];
}

/** Handles one request and returns the PNG to send back. */
function render_request(array $config, array $query): string
{
    $request = parse_request($query, $config['default_view']);
    active_tabs($config['tabs']);
    flight_button((bool) $config['flights']);
    bus_button(bus_enabled($config));
    waste_button(waste_enabled($config));
    touch_locked((bool) $config['touch_lock']);
    Canvas::$iconSet = $config['icon_set'];
    Canvas::$iconDir = $config['icon_dir'];
    Canvas::$typeface = $config['fonts'][$config['font']] ?? null;
    Canvas::$stamp = in_array($request['view'], ['fonts', 'icons'], true) ? '' : version_stamp($config);

    if ($request['view'] === 'closing') {
        return render_closing($request, $config);
    }
    if ($request['view'] === 'fonts') {
        // The admin page asks for the sample in its own language, also before anything is saved.
        language(is_string($query['lang'] ?? null) ? $query['lang'] : null);
        return render_font_sample($request, $config);
    }
    if ($request['view'] === 'icons') {
        return render_icon_sample($request, $config);
    }
    if ($config['lat'] === null || $config['lon'] === null) {
        return render_setup($request, $config);
    }

    $forecast = load_forecast($config);
    if ($forecast === null) {
        return render_error($request, $config);
    }

    $model = build_model($forecast['data'], $forecast['fetched'], $config);
    if ($model === null) {
        return render_error($request, $config);
    }
    // The offline screen is stored on the Kindle and shown later, so it gets
    // no alert. Only "Nå" shows the radar strip.
    $model['alerts'] = $request['view'] === 'offline' ? [] : build_alerts(load_alerts($config));
    $model['alert'] = $model['alerts'][0] ?? null;
    $model['nowcast'] = $request['view'] === 'now' ? build_nowcast(load_nowcast($config)) : null;
    // The pickup notice: a small request to a slow-changing calendar, kept for hours.
    $model['waste'] = in_array($request['view'], ['now', 'big'], true) ? build_waste_notice($config) : null;
    // The aurora notice is shown on "Nå". It is fetched last: it matters least if it fails.
    $model['aurora'] = ($request['view'] === 'now' && $config['aurora'])
        ? build_aurora(load_kp_forecast($config), $model['byTime'], $config)
        : null;
    unset($model['byTime']);

    return (SCREENS[$request['view']])($model, $request, $config);
}

/**
 * The line at the bottom of every screen: the version of the script the
 * Kindle runs, as it last reported it, or the server's own version when
 * no Kindle has been in touch yet.
 */
function version_stamp(array $config): string
{
    $onKindle = kindle_version($config);
    return $onKindle !== '' ? 'Kindle ' . $onKindle : t('Server ') . APP_VERSION;
}

/**
 * How many weather alerts are in force. The Kindle asks with its settings,
 * so it knows whether a tap on the alert banner has anything to open.
 */
function alert_count(array $config): int
{
    if ($config['lat'] === null || $config['lon'] === null) {
        return 0;
    }
    return min(9, count(build_alerts(load_alerts($config))));
}

/**
 * How many aircraft the flight screen would show right now, or null when
 * the positions could not be fetched. The Kindle asks with its settings
 * while it rotates through the tabs, so it can skip an empty flight screen.
 */
function flight_count(array $config): ?int
{
    if ($config['lat'] === null || $config['lon'] === null) {
        return null;
    }
    $config['flight_radius'] = chosen_radius(flight_state($config), (int) $config['flight_radius']);
    $aircraft = load_aircraft($config);
    return $aircraft === null ? null : count($aircraft);
}

/** Handles one request for the flight screen (flights.php) and returns the PNG. */
function render_flight_request(array $config, array $query): string
{
    $request = parse_request($query, $config['default_view']);
    Canvas::$iconSet = $config['icon_set'];
    Canvas::$iconDir = $config['icon_dir'];
    Canvas::$typeface = $config['fonts'][$config['font']] ?? null;
    Canvas::$stamp = version_stamp($config);
    if ($config['lat'] === null || $config['lon'] === null) {
        return render_setup($request, $config);
    }

    touch_locked((bool) $config['touch_lock']);
    active_tabs($config['tabs']);
    flight_button(true);
    bus_button(bus_enabled($config));
    waste_button(waste_enabled($config));
    $tap = preg_match('/^(\d{1,4}),(\d{1,4})$/', (string) ($query['tap'] ?? ''), $match) ? [(int) $match[1], (int) $match[2]] : null;
    $state = flight_state($config);
    $defaultRadius = (int) $config['flight_radius'];
    $canChoose = $request['touch'] && !touch_locked();
    $newRadius = $canChoose ? tapped_radius($tap, $defaultRadius) : null;
    if ($newRadius !== null) {
        $tap = null;                     // the tap chose a range, not an aircraft
    }
    $config['flight_radius_default'] = $defaultRadius;
    $config['flight_radius'] = $newRadius ?? chosen_radius($state, $defaultRadius);

    $aircraft = load_aircraft($config);
    [$index, $tapped] = $aircraft ? select_aircraft($aircraft, $state, $tap, ($query['open'] ?? '') === '1') : [0, false];
    $route = $aircraft ? load_route($config, $aircraft[$index]) : null;

    $tracks = $aircraft ? record_tracks($config, $aircraft) : [];
    $trail = $aircraft ? ($tracks[$aircraft[$index]['id']] ?? []) : [];

    [$png, $drawn] = render_flights($aircraft, $index, $tapped, $route, $request, $config, $trail);
    flight_state($config, [
        'selected'       => $tapped ? $aircraft[$index]['id'] : '',
        'drawn'          => $drawn,
        'radius'         => $config['flight_radius'],
        'radius_default' => $defaultRadius,
    ]);
    return $png;
}

/**
 * A plain-text health report, shown at /?view=status: how long a picture
 * takes to draw and how the last contact with MET Norway went. It contains
 * no location or contact details, so it is safe to paste when asking for help.
 */
function status_text(array $config): string
{
    $lines = [
        'Versjon ' . APP_VERSION . ', Kindle-skript: ' . (kindle_version($config) ?: 'ukjent'),
        'PHP ' . PHP_VERSION . ', FreeType: ' . (function_exists('imagettftext') ? 'ja' : 'NEI'),
        'Sted satt opp: ' . ($config['lat'] === null ? 'NEI' : 'ja'),
        'Skrift: ' . ($config['fonts'][$config['font']]['google'] ? 'fra Google Fonts' : $config['font']) . ', ikoner: ' . $config['icon_set'],
    ];
    if ($config['lat'] !== null) {
        $started = microtime(true);
        $png = render_request($config, ['view' => $config['default_view']]);
        $seconds = microtime(true) - $started;
        $lines[] = sprintf('Å tegne «%s» tok %.1f s (%d kB), medregnet eventuell kontakt med MET', $config['default_view'], $seconds, strlen($png) / 1000);
        $started = microtime(true);
        render_request($config, ['view' => $config['default_view']]);
        $lines[] = sprintf('Å tegne den en gang til tok %.1f s', microtime(true) - $started);

        $labels = ['forecast' => 'Varsel (MET)', 'nowcast' => 'Nedbørradar (MET)', 'alerts' => 'Farevarsler (MET)', 'kp' => 'Nordlys (NOAA)'];
        foreach (array_keys($labels) as $name) {
            $metaFile = cache_path($config, $name) . '.meta.json';
            $meta = is_file($metaFile) ? (json_decode((string) file_get_contents($metaFile), true) ?: []) : [];
            if ($meta === []) {
                $lines[] = $labels[$name] . ': aldri hentet';
                continue;
            }
            $lines[] = sprintf(
                '%s: siste forsøk for %d s siden, svar %s på %s s, data %s',
                $labels[$name],
                time() - (int) ($meta['attempted'] ?? 0),
                ($meta['status'] ?? null) === 0 ? 'INGEN (ingen kontakt)' : (string) ($meta['status'] ?? 'ukjent'),
                (string) ($meta['seconds'] ?? '?'),
                isset($meta['fetched']) ? round((time() - $meta['fetched']) / 60) . ' min gamle' : 'mangler'
            );
        }
    }
    return implode("\n", $lines) . "\n";
}
