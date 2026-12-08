<?php

declare(strict_types=1);

/*
 * Small weather helpers: Norwegian names, number formatting, and a few
 * calculations (wind chill, compass direction, moon phase).
 */

const WEEKDAYS = ['Søndag', 'Mandag', 'Tirsdag', 'Onsdag', 'Torsdag', 'Fredag', 'Lørdag'];
const WEEKDAYS_SHORT = ['søn.', 'man.', 'tir.', 'ons.', 'tor.', 'fre.', 'lør.'];
const MONTHS = ['jan.', 'feb.', 'mars', 'april', 'mai', 'juni', 'juli', 'aug.', 'sep.', 'okt.', 'nov.', 'des.'];

/**
 * Maps a MET symbol code (for example "lightrainshowers_day") to an icon
 * and labels in the language in use: ['icon' => ..., 'label' => "Lette regnbyger",
 * 'short' => "Regnbyger"].
 *
 * @return array{icon: string, label: string, short: string}
 */
function parse_symbol(?string $code): array
{
    $code = $code ?: 'cloudy';
    $night = str_ends_with($code, '_night');
    $base = preg_replace('/_(day|night|polartwilight)$/', '', $code);
    $base = str_replace('lightss', 'lights', $base);        // MET has two misspelled codes
    $thunder = str_contains($base, 'andthunder');
    $base = str_replace('andthunder', '', $base);

    static $labels = [
        'clearsky' => 'Klarvær', 'fair' => 'Lettskyet', 'partlycloudy' => 'Delvis skyet',
        'cloudy' => 'Skyet', 'fog' => 'Tåke',
        'lightrain' => 'Lett regn', 'rain' => 'Regn', 'heavyrain' => 'Kraftig regn',
        'lightrainshowers' => 'Lette regnbyger', 'rainshowers' => 'Regnbyger',
        'heavyrainshowers' => 'Kraftige regnbyger',
        'lightsleet' => 'Lett sludd', 'sleet' => 'Sludd', 'heavysleet' => 'Kraftig sludd',
        'lightsleetshowers' => 'Lette sluddbyger', 'sleetshowers' => 'Sluddbyger',
        'heavysleetshowers' => 'Kraftige sluddbyger',
        'lightsnow' => 'Lett snø', 'snow' => 'Snø', 'heavysnow' => 'Kraftig snø',
        'lightsnowshowers' => 'Lette snøbyger', 'snowshowers' => 'Snøbyger',
        'heavysnowshowers' => 'Kraftige snøbyger',
    ];
    $label = $labels[$base] ?? t('Skyet');

    // Short label for the daily rows: drop the intensity word.
    $short = preg_replace('/^(Lette?|Kraftige?) /u', '', $label);
    $short = mb_strtoupper(mb_substr($short, 0, 1)) . mb_substr($short, 1);

    if ($thunder) {
        $icon = 'thunder';
        $label .= ' og torden';
        $short = 'Torden';
    } elseif (str_contains($base, 'sleet')) {
        $icon = 'sleet';
    } elseif (str_contains($base, 'snow')) {
        $icon = 'snow';
    } elseif (str_contains($base, 'rain')) {
        $icon = 'rain';
    } elseif ($base === 'fog') {
        $icon = 'fog';
    } elseif ($base === 'clearsky') {
        $icon = $night ? 'moon' : 'sun';
    } elseif ($base === 'fair' || $base === 'partlycloudy') {
        $icon = $night ? 'partly_night' : 'partly';
    } else {
        $icon = 'cloud';
    }
    // The icon carries both the kind and MET's code; see Canvas::icon().
    // The labels are put together in Norwegian above, then translated as whole phrases.
    $label = $thunder ? t($labels[$base] ?? 'Skyet') . t(' og torden') : t($label);
    return ['icon' => $icon . ':' . $code, 'label' => $label, 'short' => t($short)];
}

// The units on offer: setting => name => label on the admin page. MET's own
// units come first: the data arrives in them and is converted only when written.
const UNITS = [
    'temp_unit' => ['c' => '°C', 'f' => '°F'],
    'wind_unit' => ['ms' => 'm/s', 'kmh' => 'km/t', 'mph' => 'mph', 'kn' => 'knop'],
    'rain_unit' => ['mm' => 'mm', 'in' => 'tommer'],
];
const WIND_FACTORS = ['ms' => 1.0, 'kmh' => 3.6, 'mph' => 2.23694, 'kn' => 1.94384];   // from m/s
const MM_PER_INCH = 25.4;

// How the wind arrows are drawn on every screen: setting => label on the admin page.
const WIND_ARROWS = ['plain' => 'Enkle piler', 'feathers' => 'Piler med fjær for styrken'];

/** The wind arrows in use: 'plain' or 'feathers'. Give a value to set it; load_config() does. */
function wind_arrows(?string $set = null): string
{
    static $style = 'plain';
    if ($set !== null && isset(WIND_ARROWS[$set])) {
        $style = $set;
    }
    return $style;
}

/** The units in use: ['temp_unit' => 'c', 'wind_unit' => 'ms', 'rain_unit' => 'mm']. Give values to set them; load_config() does. */
function units(?array $set = null): array
{
    static $units = ['temp_unit' => 'c', 'wind_unit' => 'ms', 'rain_unit' => 'mm'];
    foreach ($set ?? [] as $kind => $unit) {
        if (isset(UNITS[$kind][$unit])) {
            $units[$kind] = $unit;
        }
    }
    return $units;
}

/** A temperature (in °C) as whole degrees in the unit in use, with a real minus sign: "−4°". */
function fmt_temp(float $temperature): string
{
    if (units()['temp_unit'] === 'f') {
        $temperature = $temperature * 9 / 5 + 32;
    }
    $r = (int) round($temperature);
    return ($r < 0 ? "\u{2212}" . abs($r) : (string) $r) . '°';
}

/** Precipitation (in mm) as a number in the unit in use: one decimal for mm, two for inches, "0" when next to nothing. */
function rain_number(float $mm): string
{
    if (units()['rain_unit'] === 'in') {
        $inches = $mm / MM_PER_INCH;
        return $inches < 0.005 ? '0' : number_format($inches, 2, decimal_mark(), '');
    }
    return $mm < 0.05 ? '0' : number_format($mm, 1, decimal_mark(), '');
}

/** The precipitation unit as it is written: "mm" or "in". */
function rain_unit(): string
{
    return units()['rain_unit'] === 'in' ? 'in' : 'mm';
}

/** Precipitation with its unit: "3,4 mm", "0.13 in". */
function fmt_mm(float $mm): string
{
    return rain_number($mm) . ' ' . rain_unit();
}

/** A wind speed (in m/s) as a whole number in the unit in use. */
function wind_number(float $metersPerSecond): int
{
    return (int) round($metersPerSecond * WIND_FACTORS[units()['wind_unit']]);
}

/** The wind unit as it is written: "m/s", "km/t", "mph" or "kn". */
function wind_unit(): string
{
    return match (units()['wind_unit']) {
        'kmh'   => t('km/t'),
        'mph'   => 'mph',
        'kn'    => 'kn',
        default => 'm/s',
    };
}

/** A compass bearing in degrees as one of eight directions, in the language in use: "SV" or "SW". */
function compass(float $deg): string
{
    $names = ['N', t('NØ'), t('Ø'), t('SØ'), 'S', t('SV'), t('V'), t('NV')];
    return $names[(int) round($deg / 45) % 8];
}

/** Wind chill (the formula MET Norway and others use), valid for cold, windy weather. */
function feels_like(float $temp, float $windMs): float
{
    if ($temp > 10 || $windMs < 1.34) {
        return $temp;
    }
    $v = pow($windMs * 3.6, 0.16);
    return 13.12 + 0.6215 * $temp - 11.37 * $v + 0.3965 * $temp * $v;
}

/**
 * Moon phase from the date alone.
 *
 * @return array{fraction: float, name: string} fraction is 0 at new moon and 0.5 at full moon
 */
function moon_phase(int $now): array
{
    $synodic = 29.530588853;
    $age = fmod(($now - 947182440) / 86400, $synodic);     // days since the new moon of 6 Jan 2000
    if ($age < 0) {
        $age += $synodic;
    }
    $fraction = $age / $synodic;
    $name = match (true) {
        $fraction < 0.03 || $fraction >= 0.97 => t('Nymåne'),
        $fraction < 0.22 => t('Voksende sigd'),
        $fraction < 0.28 => t('Første kvarter'),
        $fraction < 0.47 => t('Voksende måne'),
        $fraction < 0.53 => t('Fullmåne'),
        $fraction < 0.72 => t('Minkende måne'),
        $fraction < 0.78 => t('Siste kvarter'),
        default   => t('Minkende sigd'),
    };
    return ['fraction' => $fraction, 'name' => $name];
}
