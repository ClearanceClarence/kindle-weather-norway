<?php

declare(strict_types=1);

/*
 * Helpers that make a new installation easy: a check that the web host has
 * what the display needs, and a Kindle script with this server's address
 * already filled in.
 */

const CACHE_CLEAN_EVERY = 86400;     // seconds between clean-ups of the cache folder
// How long an unused file of each kind stays in the cache folder, in seconds.
// Files that are in use are rewritten long before this.
const CACHE_KEEP = [
    'route_'    => 7 * 86400,
    'aircraft_' => 86400,
    'bus_'      => 86400,
    'waste_'    => 60 * 86400,
    'wasteicon_' => 365 * 86400,
    'busx_'     => 86400,
    'busplain_' => 86400,
    'busname_'  => 60 * 86400,
    'forecast_' => 7 * 86400,
    'nowcast_'  => 7 * 86400,
    'alerts_'   => 7 * 86400,
    'kp_'       => 7 * 86400,
    'map_'      => 30 * 86400,
];

// The Kindle's log as the admin page shows it: how many lines, how long each, and how much one upload may hold.
const KINDLE_LOG_LINES = 200;
const KINDLE_LOG_LINE_LENGTH = 300;
const KINDLE_LOG_MAX_BYTES = 65536;

/**
 * What this web host is missing, as messages for the admin page. Empty
 * when everything is in place.
 */
function requirement_problems(string $serverDir): array
{
    $problems = [];
    if (!extension_loaded('gd') || !function_exists('imagettftext')) {
        $problems[] = t('PHP mangler utvidelsen «gd» med FreeType, som tegner bildene. Be webhotellet slå den på.');
    }
    if (!function_exists('gzcompress')) {
        $problems[] = t('PHP mangler utvidelsen «zlib».');
    }
    if (!extension_loaded('openssl') || !ini_get('allow_url_fopen')) {
        $problems[] = t('PHP får ikke hente data over HTTPS (trenger «openssl» og «allow_url_fopen»). Uten det kommer det ikke noe værvarsel.');
    }
    foreach (['data', 'cache'] as $folder) {
        $path = $serverDir . '/' . $folder;
        if (!(is_dir($path) ? is_writable($path) : is_writable($serverDir))) {
            $problems[] = t('Serveren får ikke skrive til mappen «') . $folder . t('». Gi PHP skrivetilgang til mappen der index.php ligger.');
        }
    }
    return $problems;
}

/**
 * The address of this installation as the Kindle should use it, such as
 * https://example.no/vaer/. Null when it cannot be worked out safely: the
 * result is written into a shell script, so only plain characters pass.
 */
function site_url(): ?string
{
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    $path = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/') . '/';
    if (!preg_match('/^[A-Za-z0-9.-]{1,200}(:\d{1,5})?$/', $host) || !preg_match('#^/[A-Za-z0-9/_.~-]*$#', $path)) {
        return null;
    }
    // Behind a proxy or CDN, PHP itself may be reached over plain HTTP, so
    // every common sign of an HTTPS visit is checked.
    $https = (($_SERVER['HTTPS'] ?? '') !== '' && $_SERVER['HTTPS'] !== 'off')
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
        || ($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on'
        || ($_SERVER['REQUEST_SCHEME'] ?? '') === 'https'
        || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
        || str_contains((string) ($_SERVER['HTTP_CF_VISITOR'] ?? ''), 'https');
    return ($https ? 'https' : 'http') . '://' . $host . $path;
}

/** The version of the Kindle script that this server hands out, or '' when the file is missing. */
function script_version(string $serverDir): string
{
    preg_match('/^SCRIPT_VERSION=(\S+)/m', read_file($serverDir . '/kindle/kindle-weather.sh'), $match);
    return preg_match(VERSION_PATTERN, $match[1] ?? '') === 1 ? $match[1] : '';
}

/**
 * The version of the script the Kindle runs: it says so each time it asks
 * for its settings. Give $reported to store it; returns the last one stored,
 * or '' when the Kindle has not said (a script from before v20261116).
 */
function kindle_version(array $config, ?string $reported = null): string
{
    $file = $config['cache_dir'] . '/kindle_version.txt';
    if ($reported !== null && preg_match(VERSION_PATTERN, $reported) === 1 && is_dir($config['cache_dir'])) {
        @file_put_contents($file, $reported, LOCK_EX);
    }
    $stored = trim(read_file($file));
    return preg_match(VERSION_PATTERN, $stored) === 1 ? $stored : '';
}

/**
 * Removes cache files nobody has used for a while, at most once a day. The
 * folder otherwise grows without end: every flight seen leaves route files,
 * and every place and range that has been tried leaves forecasts and maps.
 * Maps of the current place are kept, since they never change.
 *
 * @return int how many files were removed
 */
function clean_cache(array $config): int
{
    $dir = $config['cache_dir'];
    $marker = $dir . '/cleaned.txt';
    $now = time();
    if (!is_dir($dir) || (is_file($marker) && $now - filemtime($marker) < CACHE_CLEAN_EVERY)) {
        return 0;
    }
    touch($marker);

    $here = $config['lat'] === null ? null : sprintf('_%.4F_%.4F_', $config['lat'], $config['lon']);
    $removed = 0;
    foreach (scandir($dir) ?: [] as $name) {
        $file = $dir . '/' . $name;
        foreach (CACHE_KEEP as $prefix => $keep) {
            if (!str_starts_with($name, $prefix) || !is_file($file)) {
                continue;
            }
            $currentMap = $prefix === 'map_' && $here !== null && str_contains($name, $here);
            if (!$currentMap && $now - filemtime($file) > $keep) {
                remove_file($file);
                $removed++;
            }
        }
    }
    return $removed;
}

/**
 * Keeps the log lines the Kindle sent, so the admin page can show them.
 * Anyone who knows the address can send text here, so it is cut to size
 * and stripped of control characters, and the admin page escapes it.
 */
function store_kindle_log(array $config, string $text): void
{
    if (!$config['log_upload'] || !is_dir($config['cache_dir'])) {
        return;
    }
    $lines = [];
    foreach (explode("\n", $text) as $line) {
        $line = trim(preg_replace('/[\x00-\x1F\x7F]/', '', $line));
        if ($line !== '' && mb_check_encoding($line, 'UTF-8')) {
            $lines[] = mb_substr($line, 0, KINDLE_LOG_LINE_LENGTH);
        }
    }
    if ($lines === []) {
        return;
    }
    $newest = array_slice($lines, -KINDLE_LOG_LINES);
    file_put_contents(kindle_log_file($config), implode("\n", $newest) . "\n", LOCK_EX);
}

/**
 * The log last received from the Kindle and when it arrived, or null.
 *
 * @return array{text: string, received: int}|null
 */
function kindle_log(array $config): ?array
{
    $file = kindle_log_file($config);
    $text = read_file($file);
    if ($text === '') {
        return null;
    }
    return ['text' => $text, 'received' => (int) filemtime($file)];
}

/** The file the Kindle's newest log lines are kept in. */
function kindle_log_file(array $config): string
{
    return $config['cache_dir'] . '/kindle_log.txt';
}

/**
 * The Kindle script with SERVER_URL set to $url, ready to copy to the
 * Kindle. Null if the script is missing or has no SERVER_URL line.
 */
function kindle_script(string $serverDir, string $url): ?string
{
    $script = read_file($serverDir . '/kindle/kindle-weather.sh');
    if ($script === '') {
        return null;
    }
    $script = preg_replace('/^SERVER_URL=.*$/m', 'SERVER_URL="' . $url . '"', $script, 1, $count);
    // The language of the script's own messages, and its name in the Kindle library.
    if (language() === 'en') {
        $script = preg_replace('/^LANGUAGE=.*$/m', 'LANGUAGE=en', $script, 1);
        $script = preg_replace('/^# Name: .*$/m', '# Name: Weather', $script, 1);
    }
    // The Kindle only runs scripts with Unix line endings.
    return $count === 1 ? str_replace("\r\n", "\n", $script) : null;
}
