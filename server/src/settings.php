<?php

declare(strict_types=1);

/*
 * Settings changed on the admin page (admin.php).
 *
 * They are stored in data/store.php as a PHP file that returns an array.
 * A PHP file cannot be read through the web server the way a .json file
 * could, so the address, the email and the password hash stay private on
 * any host, with or without .htaccess support.
 *
 * Where a setting comes from, later ones winning:
 *   1. SETTING_DEFAULTS below
 *   2. config.php, if it exists
 *   3. the admin page
 */

// The icon sets on offer: folder or name => label on the admin page.
const ICON_SETS = [
    'outline'   => 'Strek',
    'duotone'   => 'Strek med gråtone',
    'yr'        => 'Yr (Meteorologisk institutt)',
    'meteocons' => 'Meteocons, to toner',
    'bold'      => 'Kraftig',
];

// When the waste screen takes a turn in the rotation: setting => label on the admin page.
const WASTE_ROTATIONS = [
    'off'    => 'Ikke i runden',
    'pickup' => 'Dagen før og på hentedagen',
    'always' => 'Alltid',
];

// The looks of the bus screen: setting => label on the admin page.
const BUS_STYLES = [
    'classic' => 'Klassisk',
    'board'   => 'Tavle',
];

// The typefaces on offer: name => label on the admin page, the two font
// files (regular and bold weight, in the fonts folder), and a size factor
// that evens out how large each typeface runs so the layouts still fit.
const FONTS = [
    'inter'    => ['label' => 'Inter',                 'Medium' => 'Inter-Medium.otf',                 'Bold' => 'Inter-Bold.otf',                'scale' => 1.0],
    'atkinson' => ['label' => 'Atkinson Hyperlegible', 'Medium' => 'AtkinsonHyperlegible-Regular.ttf', 'Bold' => 'AtkinsonHyperlegible-Bold.ttf', 'scale' => 1.0],
    'poppins'  => ['label' => 'Poppins',               'Medium' => 'Poppins-Medium.ttf',               'Bold' => 'Poppins-Bold.ttf',              'scale' => 0.95],
    'barlow'   => ['label' => 'Barlow Condensed',      'Medium' => 'BarlowCondensed-Medium.ttf',       'Bold' => 'BarlowCondensed-Bold.ttf',      'scale' => 1.06],
    'spectral' => ['label' => 'Spectral',              'Medium' => 'Spectral-Medium.ttf',              'Bold' => 'Spectral-Bold.ttf',             'scale' => 1.0],
    'plexmono' => ['label' => 'IBM Plex Mono',         'Medium' => 'IBMPlexMono-Medium.ttf',           'Bold' => 'IBMPlexMono-Bold.ttf',          'scale' => 0.84],
];

const SETTING_DEFAULTS = [
    // Shown in the header.
    'place'              => '',
    'area'               => '',
    // Location of the forecast. null = not set up yet.
    'lat'                => null,
    'lon'                => null,
    // Sent to MET Norway to identify this client.
    'contact'            => '',
    'date_format'        => '',        // the date at the top, as a PHP date() format; empty = the usual one for the language
    'temp_unit'          => 'c',       // 'c' or 'f'
    'wind_arrows'        => 'plain',   // 'plain', or 'feathers': wind arrows with feathers for the wind's strength
    'wind_unit'          => 'ms',      // 'ms', 'kmh', 'mph' or 'kn'
    'rain_unit'          => 'mm',      // 'mm' or 'in'
    'clock'              => '24',      // '24' or '12': how times are written on the screens
    'language'           => 'no',      // 'no' or 'en': the language on the screens and the admin page
    'icon_set'           => 'outline',
    'font'               => 'inter',
    // Tabs along the bottom, in order, and the one shown first.
    'tabs'               => ['now', 'big', 'graph', 'week', 'hours'],
    'default_view'       => 'now',
    'touch_lock'         => false,   // only the close button reacts to touch; for a display that mostly hangs still
    'log_upload'         => true,    // the Kindle sends its newest log lines here, for the admin page
    'lock_page_dots'     => false,   // with the touch lock on, still show the page dots on the hour-by-hour tab
    'rotate'             => false,   // show the next tab at every refresh
    'rotate_flights'     => false,   // the flight screen takes a turn in the rotation too
    'rotate_minutes'     => 0,       // minutes between tab changes while rotating; 0 = at every refresh
    // Settings the Kindle reads on every refresh (see device_settings_text).
    'interval'           => 10,      // minutes between refreshes
    'quiet_start'        => 0,       // quiet hours, 24-hour clock; equal = off
    'quiet_end'          => 7,
    'full_refresh_every' => 6,       // every Nth refresh flashes the screen
    'flights'            => true,    // show the button for the flight screen
    'flight_radius'      => 50,      // how far the flight screen looks, in km
    'flight_interval'    => 30,      // seconds between refreshes while the flight screen is showing
    'flight_home'        => true,    // mark home on the flight map with a house; false = a small ring
    'flight_airports'    => true,    // show airports on the flight map
    'waste'              => false,   // the waste pickup screen, and a notice on the weather screens before a pickup
    'waste_key'          => '',      // the app key from Norkart (Komtek)
    'waste_municipality' => '',      // the address as Norkart's register has it: municipality number,
    'waste_street'       => '',      // street name,
    'waste_street_code'  => '',      // the street's address code
    'waste_house'        => '',      // and house number
    'waste_from'         => 16,      // the hour the notice appears the day before
    'waste_rotate'       => 'off',   // the waste screen's turn in the rotation: off, pickup (around a pickup) or always
    'bus'                => false,   // show the button for the bus screen
    'bus_stop'           => '',      // the home stop, shown in both directions (an Entur id, NSR:StopPlace:...)
    'bus_name'           => '',      // what to call it on the screen; empty = Entur's name for the stop
    'bus_stop_a'         => '',      // another stop: its buses that go on to stop B
    'bus_name_a'         => '',
    'bus_toward_a'       => '',      // what to call that direction; empty = the name of stop B
    'bus_stop_b'         => '',      // and a third stop: its buses that go on to stop A
    'bus_name_b'         => '',
    'bus_toward_b'       => '',
    'bus_only_between'   => false,   // true = stops A and B list only the buses that go on to the other one
    'bus_style'          => 'classic',
    'bus_hide_lines'     => '',      // line numbers never to show, separated by commas: "P5, 30"
    'bus_walk'           => 0,       // minutes it takes to walk to the home stop; 0 = no hint
    'bus_rotate'         => false,   // the bus screen takes a turn in the rotation
    'bus_rotate_from'    => 0,       // ... between these hours; the same hour twice = all day
    'bus_rotate_to'      => 0,
    'bus_rotate_weekdays' => false,  // ... and only Monday to Friday
    'bus_interval'       => 60,      // seconds between refreshes while the bus screen is showing
    'aurora'             => true,    // show a notice when northern lights are possible
    'aurora_kp'          => 5,       // ... which means a forecast Kp of at least this
    'light_level'        => 0,       // front light 0-24; 0 = always off
    'light_from'         => 16,
    'light_to'           => 24,
    'light_charging'     => 10,      // front light while the Kindle is charging; 0 = no difference
];

/** The file the admin page's settings, password hash and typefaces are kept in. */
function store_file(string $serverDir): string
{
    return $serverDir . '/data/store.php';
}

/**
 * Reads the store.
 *
 * @return array{password_hash: string, settings: array<string, mixed>, google_fonts: array<string, array<string, mixed>>, failures: int, locked_until: int}
 */
function load_store(string $serverDir): array
{
    $file = store_file($serverDir);
    $store = is_file($file) ? (include $file) : [];
    return (is_array($store) ? $store : []) + [
        'password_hash' => '',
        'settings'      => [],
        'google_fonts'  => [],
        'failures'      => 0,
        'locked_until'  => 0,
    ];
}

/** Writes the store. Returns false when the data folder is not writable. */
function save_store(string $serverDir, array $store): bool
{
    $dir = $serverDir . '/data';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true)) {
        return false;
    }
    @file_put_contents($dir . '/.htaccess', "Require all denied\n");
    $file = store_file($serverDir);
    $ok = @file_put_contents($file, "<?php\n\n// Written by admin.php. Do not edit by hand.\nreturn " . var_export($store, true) . ";\n", LOCK_EX) !== false;
    if ($ok && function_exists('opcache_invalidate')) {
        opcache_invalidate($file, true);
    }
    return $ok;
}

/**
 * Checks values submitted on the admin page.
 *
 * @param array<string, mixed>                $input  the submitted form, normally $_POST
 * @param list<string>                        $errors filled with one message per problem, in the language in use
 * @param array<string, array<string, mixed>> $fonts  the typefaces that can be chosen; see font_catalog()
 * @return array<string, mixed> the cleaned settings, with the keys of SETTING_DEFAULTS that the form holds
 */
function validate_settings(array $input, array &$errors, array $fonts = FONTS): array
{
    $text = function (string $key, int $max) use ($input): string {
        $value = trim(preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string) ($input[$key] ?? '')) ?? '');
        return mb_substr($value, 0, $max);
    };
    $int = function (string $key, int $min, int $max, string $label) use ($input, &$errors): int {
        $raw = trim((string) ($input[$key] ?? ''));
        if (!preg_match('/^\d{1,4}$/', $raw) || (int) $raw < $min || (int) $raw > $max) {
            $errors[] = sprintf(t('%s må være et tall fra %d til %d.'), t($label), $min, $max);
            return (int) SETTING_DEFAULTS[$key];
        }
        return (int) $raw;
    };
    $coordinate = function (string $key, float $limit, string $label) use ($input, &$errors): ?float {
        $raw = str_replace(',', '.', trim((string) ($input[$key] ?? '')));
        if (!is_numeric($raw) || abs((float) $raw) > $limit) {
            $errors[] = sprintf(t('%s må være et tall mellom -%d og %d.'), t($label), $limit, $limit);
            return null;
        }
        return round((float) $raw, 4);       // MET Norway allows at most four decimals
    };

    $out = [
        'place'   => $text('place', 40),
        'area'    => $text('area', 40),
        'lat'     => $coordinate('lat', 90, 'Breddegrad'),
        'lon'     => $coordinate('lon', 180, 'Lengdegrad'),
        'contact' => $text('contact', 100),
    ];
    if ($out['place'] === '') {
        $errors[] = t('Stedsnavn mangler.');
    }
    if ($out['contact'] === '') {
        $errors[] = t('Kontakt mangler. Meteorologisk institutt krever e-post eller nettsted.');
    }

    $out['icon_set'] = (string) ($input['icon_set'] ?? '');
    if (!isset(ICON_SETS[$out['icon_set']])) {
        $errors[] = t('Ukjent ikonsett.');
        $out['icon_set'] = SETTING_DEFAULTS['icon_set'];
    }

    $out['language'] = isset(LANGUAGES[$input['language'] ?? '']) ? (string) $input['language'] : SETTING_DEFAULTS['language'];
    $out['clock'] = isset(CLOCKS[$input['clock'] ?? '']) ? (string) $input['clock'] : SETTING_DEFAULTS['clock'];
    foreach (UNITS as $kind => $choices) {
        $out[$kind] = isset($choices[$input[$kind] ?? '']) ? (string) $input[$kind] : SETTING_DEFAULTS[$kind];
    }
    $out['wind_arrows'] = isset(WIND_ARROWS[$input['wind_arrows'] ?? '']) ? (string) $input['wind_arrows'] : SETTING_DEFAULTS['wind_arrows'];
    // The form sends a ready-made format, or "custom" and the format the owner wrote.
    $chosen = (string) ($input['date_choice'] ?? '');
    $format = $chosen === 'custom' ? (string) ($input['date_format'] ?? '') : $chosen;
    $format = trim((string) preg_replace('/[\x00-\x1F\x7F]/', '', $format));
    $out['date_format'] = mb_substr($format, 0, DATE_FORMAT_MAX);

    $out['font'] = (string) ($input['font'] ?? '');
    if (!isset($fonts[$out['font']])) {
        $errors[] = t('Ukjent skrift.');
        $out['font'] = SETTING_DEFAULTS['font'];
    }

    // Tabs keep the order of TAB_LABELS; at least one must be on.
    $chosen = array_map('strval', (array) ($input['tabs'] ?? []));
    $out['tabs'] = array_values(array_filter(array_keys(TAB_LABELS), fn($key) => in_array($key, $chosen, true)));
    if ($out['tabs'] === []) {
        $errors[] = t('Velg minst én fane.');
        $out['tabs'] = SETTING_DEFAULTS['tabs'];
    }
    $out['default_view'] = (string) ($input['default_view'] ?? '');
    if (!in_array($out['default_view'], $out['tabs'], true)) {
        $out['default_view'] = $out['tabs'][0];
    }

    $out['interval']           = $int('interval', 5, 120, 'Oppdatering');
    $out['quiet_start']        = $int('quiet_start', 0, 23, 'Stilletid fra');
    $out['quiet_end']          = $int('quiet_end', 0, 23, 'Stilletid til');
    $out['full_refresh_every'] = $int('full_refresh_every', 1, 20, 'Full oppfrisking');
    $out['light_level']        = $int('light_level', 0, 24, 'Lysstyrke');
    $out['flights']            = !empty($input['flights']);
    $out['rotate']             = !empty($input['rotate']);
    $out['touch_lock']         = !empty($input['touch_lock']);
    $out['lock_page_dots']     = !empty($input['lock_page_dots']);
    $out['log_upload']         = !empty($input['log_upload']);
    $out['rotate_flights']     = !empty($input['rotate_flights']);
    $out['rotate_minutes']     = $int('rotate_minutes', 0, 60, 'Minutter mellom fanebytte');
    $out['flight_home']        = !empty($input['flight_home']);
    $out['flight_airports']    = !empty($input['flight_airports']);
    $out['flight_radius']      = $int('flight_radius', 10, 200, 'Rekkevidde for fly');
    $out['flight_interval']    = $int('flight_interval', 30, 600, 'Sekunder mellom flyoppdateringer');
    $out['waste']              = !empty($input['waste']);
    $out['waste_key']          = $text('waste_key', 80);
    $out['waste_street']       = $text('waste_street', 60);
    $out['waste_rotate']       = (string) ($input['waste_rotate'] ?? 'off');
    if (!isset(WASTE_ROTATIONS[$out['waste_rotate']])) {
        $errors[] = t('Ukjent valg for renovasjon i runden.');
        $out['waste_rotate'] = SETTING_DEFAULTS['waste_rotate'];
    }
    $out['waste_from']         = $int('waste_from', 12, 23, 'Varsel om henting fra klokka');
    foreach (['waste_municipality' => 4, 'waste_street_code' => 12, 'waste_house' => 5] as $key => $length) {
        $out[$key] = $text($key, $length);
        if ($out[$key] !== '' && !ctype_digit($out[$key])) {
            $errors[] = t('Kommunenummer, gatekode og husnummer skrives med bare tall.');
            $out[$key] = '';
        }
    }
    if ($out['waste'] && ($out['waste_key'] === '' || $out['waste_municipality'] === '' || $out['waste_street'] === '' || $out['waste_street_code'] === '' || $out['waste_house'] === '')) {
        $errors[] = t('Varsel om henting trenger nøkkel og hele adressen.');
    }
    $out['bus']                = !empty($input['bus']);
    $out['bus_only_between']   = !empty($input['bus_only_between']);
    $out['bus_hide_lines']     = $text('bus_hide_lines', 60);
    $out['bus_walk']           = $int('bus_walk', 0, 60, 'Minutter til holdeplassen');
    $out['bus_rotate']         = !empty($input['bus_rotate']);
    $out['bus_rotate_weekdays'] = !empty($input['bus_rotate_weekdays']);
    $out['bus_rotate_from']    = $int('bus_rotate_from', 0, 23, 'Buss i runden fra');
    $out['bus_rotate_to']      = $int('bus_rotate_to', 0, 23, 'Buss i runden til');
    $out['bus_style']          = (string) ($input['bus_style'] ?? '');
    if (!isset(BUS_STYLES[$out['bus_style']])) {
        $errors[] = t('Ukjent stil.');
        $out['bus_style'] = SETTING_DEFAULTS['bus_style'];
    }
    $out['bus_interval']       = $int('bus_interval', 30, 600, 'Sekunder mellom bussoppdateringer');
    $out['bus_toward_a']       = $text('bus_toward_a', 30);
    $out['bus_toward_b']       = $text('bus_toward_b', 30);
    $out['bus_name']           = $text('bus_name', 30);
    $out['bus_name_a']         = $text('bus_name_a', 30);
    $out['bus_name_b']         = $text('bus_name_b', 30);
    foreach (['bus_stop', 'bus_stop_a', 'bus_stop_b'] as $key) {
        $out[$key] = $text($key, 30);
        // A bare number is enough; Entur's ids all start the same way.
        if (ctype_digit($out[$key])) {
            $out[$key] = 'NSR:StopPlace:' . $out[$key];
        }
        if ($out[$key] !== '' && !preg_match(BUS_STOP_PATTERN, $out[$key])) {
            $errors[] = t('Holdeplasser skrives som NSR:StopPlace: og et tall.');
            $out[$key] = '';
        }
    }
    if (($out['bus_stop_a'] === '') !== ($out['bus_stop_b'] === '')) {
        $errors[] = t('Holdeplass A og B må fylles ut sammen.');
    }
    $out['aurora']             = !empty($input['aurora']);
    $out['aurora_kp']          = $int('aurora_kp', 3, 9, 'Kp-grense');
    $out['light_from']         = $int('light_from', 0, 24, 'Lys fra');
    $out['light_to']           = $int('light_to', 0, 24, 'Lys til');
    $out['light_charging']     = $int('light_charging', 0, 24, 'Lys ved lading');
    return $out;
}

/**
 * The settings the Kindle script reads, as KEY=value lines. Values hold only
 * lowercase letters, digits and spaces; the script refuses anything else.
 */
function device_settings_text(array $config): string
{
    $lines = [
        'TABS'               => implode(' ', $config['tabs']),
        'DEFAULT_VIEW'       => $config['default_view'],
        'INTERVAL_MIN'       => $config['interval'],
        'QUIET_START'        => $config['quiet_start'],
        'QUIET_END'          => $config['quiet_end'],
        'FULL_REFRESH_EVERY' => $config['full_refresh_every'],
        'LIGHT_LEVEL'        => $config['light_level'],
        'LIGHT_FROM'         => $config['light_from'],
        'LIGHT_TO'           => $config['light_to'],
        'LIGHT_CHARGING'     => $config['light_charging'],
        'FLIGHTS'            => $config['flights'] ? 1 : 0,
        'ROTATE'             => $config['rotate'] ? 1 : 0,
        'TOUCH_LOCK'         => $config['touch_lock'] ? 1 : 0,
        'ROTATE_FLIGHTS'     => $config['rotate_flights'] ? 1 : 0,
        'ROTATE_MIN'         => $config['rotate_minutes'],
        'LOG_UPLOAD'         => $config['log_upload'] ? 1 : 0,
        'FLIGHT_INTERVAL_SEC' => $config['flight_interval'],
        'BUS'                => bus_enabled($config) ? 1 : 0,
        'WASTE'              => waste_enabled($config) ? 1 : 0,
        'ROTATE_WASTE'       => waste_turn_now($config) ? 1 : 0,
        'BUS_INTERVAL_SEC'   => $config['bus_interval'],
        'ROTATE_BUS'         => bus_turn_now($config) ? 1 : 0,
        'LANGUAGE'           => $config['language'],
    ];
    $text = '';
    foreach ($lines as $key => $value) {
        $text .= $key . '=' . $value . "\n";
    }
    return $text;
}
