<?php

declare(strict_types=1);

/*
 * Loads the code and the configuration. Used by index.php and by the tools.
 */

// The version of this release: "v" and the release date, vYYYYMMDD. A second
// release on the same day adds ".2". The Kindle script's SCRIPT_VERSION is
// the release it last changed in.
const APP_VERSION = 'v20261211.1';
const VERSION_PATTERN = '/^v\d{8}(\.\d{1,2})?$/';

require_once __DIR__ . '/i18n.php';
require_once __DIR__ . '/settings.php';
require_once __DIR__ . '/fonts.php';
require_once __DIR__ . '/setup.php';
require_once __DIR__ . '/flights.php';
require_once __DIR__ . '/flightmap.php';
require_once __DIR__ . '/bus.php';
require_once __DIR__ . '/waste.php';
require_once __DIR__ . '/met.php';
require_once __DIR__ . '/weather.php';
require_once __DIR__ . '/model.php';
require_once __DIR__ . '/Canvas.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/chart.php';
require_once __DIR__ . '/views.php';
foreach (glob(__DIR__ . '/views/*.php') ?: [] as $view) {
    require_once $view;
}
require_once __DIR__ . '/app.php';

/** The contents of a local file, or '' when it does not exist. */
function read_file(string $file): string
{
    return is_file($file) ? (string) file_get_contents($file) : '';
}

/** Deletes a local file, if it exists. */
function remove_file(string $file): void
{
    if (is_file($file)) {
        unlink($file);
    }
}

/**
 * Puts the configuration together and applies the time zone, language,
 * clock, date format and units. Settings come from, later ones winning:
 * the defaults, config.php, and the admin page.
 *
 * @param string $serverDir the folder index.php is in
 * @return array<string, mixed> the keys of SETTING_DEFAULTS, plus timezone, width, height,
 *         min_refetch, cache_dir, font_dir, icon_dir and fonts (see font_catalog())
 */
function load_config(string $serverDir): array
{
    $file = $serverDir . '/config.php';
    $fromFile = is_file($file) ? (array) (require $file) : [];
    $fromAdmin = load_store($serverDir)['settings'];

    $config = $fromAdmin + $fromFile + SETTING_DEFAULTS + [
        'timezone'    => 'Europe/Oslo',
        'width'       => 1072,
        'height'      => 1448,
        'min_refetch' => 600,
        'cache_dir'   => $serverDir . '/cache',
        'font_dir'    => $serverDir . '/fonts',
        'icon_dir'    => $serverDir . '/icons',
        'fonts'       => font_catalog($serverDir),
    ];
    $config = apply_config($config);

    date_default_timezone_set($config['timezone']);
    ini_set('memory_limit', '256M');     // the canvas is drawn at twice the screen size
    return $config;
}

/**
 * Makes a configuration the one in use: corrects choices that do not exist,
 * and sets the language, clock, date format, units and wind arrows from it.
 * Also used by the admin page to draw a preview of settings not yet saved.
 *
 * @param array<string, mixed> $config see load_config()
 * @return array<string, mixed> the configuration, corrected
 */
function apply_config(array $config): array
{
    // Guard against a hand-edited config.php naming things that do not exist.
    if (!isset($config['fonts'][$config['font']])) {
        $config['font'] = SETTING_DEFAULTS['font'];
    }
    if (!isset(ICON_SETS[$config['icon_set']])) {
        $config['icon_set'] = SETTING_DEFAULTS['icon_set'];
    }
    if (!isset(BUS_STYLES[$config['bus_style']])) {
        $config['bus_style'] = SETTING_DEFAULTS['bus_style'];
    }
    $config['tabs'] = array_values(array_intersect(array_keys(TAB_LABELS), (array) $config['tabs'])) ?: SETTING_DEFAULTS['tabs'];
    if (!in_array($config['default_view'], $config['tabs'], true)) {
        $config['default_view'] = $config['tabs'][0];
    }

    if (!isset(LANGUAGES[$config['language']])) {
        $config['language'] = SETTING_DEFAULTS['language'];
    }
    language($config['language']);
    clock_style((string) $config['clock']);
    // The date styles of an earlier version, as the formats they stood for.
    $earlier = ['month_first' => 'l, M j', 'dmy' => 'D d.m.Y', 'mdy' => 'D m/d/Y', 'ymd' => 'D Y-m-d'];
    if ($config['date_format'] === '' && isset($earlier[$config['date_style'] ?? ''])) {
        $config['date_format'] = $earlier[$config['date_style']];
    }
    date_pattern((string) $config['date_format']);
    units(['temp_unit' => $config['temp_unit'], 'wind_unit' => $config['wind_unit'], 'rain_unit' => $config['rain_unit']]);
    wind_arrows((string) $config['wind_arrows']);
    return $config;
}
