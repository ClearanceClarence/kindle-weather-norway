<?php

declare(strict_types=1);

/*
 * Waste pickup days from Norkart's Komtek, the service behind the app
 * MinRenovasjon. It needs an app key and the address written the way the
 * national address register has it: municipality number, street name,
 * address code and house number. The answer holds the next two pickups of
 * each waste type, not a whole calendar.
 */

// Norkart's API is reached through their own proxy, with the real address as its "server" parameter.
const WASTE_URL = 'https://norkartrenovasjon.azurewebsites.net/proxyserver.ashx?server=https://komteksky.norkart.no/MinRenovasjon.Api/api/';
// The national waste symbols, one PNG per waste type id.
const WASTE_ICON_URL = 'https://kttjeneste.norkart.no/Avfallssymboler/%d.png';
const WASTE_ICON_SIZE = 128;               // the symbols are kept at this size, in gray
const WASTE_ICON_GRAY = 115;               // the symbol's own color ends up this gray, under a white figure
const WASTE_ICONS_MAX = 3;                 // symbols shown in one notice
const WASTE_CACHE_SECONDS = 12 * 3600;     // pickup days change rarely
const WASTE_STALE_SECONDS = 21 * 86400;    // an older calendar than this is not trusted
const WASTE_NAMES_SECONDS = 7 * 86400;
const WASTE_RETRY_SECONDS = 300;           // after a failed request, wait this long before asking again

/** True when the pickup notice is switched on and everything Norkart asks for is filled in. */
function waste_enabled(array $config): bool
{
    return (bool) $config['waste'] && $config['waste_key'] !== '' && $config['waste_municipality'] !== ''
        && $config['waste_street'] !== '' && $config['waste_street_code'] !== '' && $config['waste_house'] !== '';
}

/** The address as the query Komtek takes. */
function waste_address_query(array $config): string
{
    return http_build_query([
        'kommunenr' => $config['waste_municipality'],
        'gatenavn'  => $config['waste_street'],
        'gatekode'  => $config['waste_street_code'],
        'husnr'     => $config['waste_house'],
    ], '', '&', PHP_QUERY_RFC3986);
}

/** The cache name for $what. It follows the address, so a new address never shows the old one's days. */
function waste_cache_name(array $config, string $what): string
{
    return 'waste_' . $what . '_' . substr(md5(waste_address_query($config)), 0, 10);
}

/**
 * Asks Komtek for $what ("tommekalender" or "fraksjoner") and returns the
 * decoded answer, or null. The answer is kept for $ttl seconds and used for
 * up to $maxAge when Komtek does not answer.
 */
function waste_fetch(array $config, string $what, int $ttl, int $maxAge): ?array
{
    $address = waste_address_query($config);
    $name = waste_cache_name($config, $what);
    $headers = 'Kommunenr: ' . $config['waste_municipality'] . "\r\n" . 'RenovasjonAppKey: ' . $config['waste_key'] . "\r\n";
    // The list of waste types belongs to the municipality in the header, and takes no address.
    $url = WASTE_URL . ($what === 'fraksjoner' ? 'fraksjoner/' : $what . '?' . $address);
    return quick_json($config, $name, $url, $ttl, $maxAge, 8, null, $headers, WASTE_RETRY_SECONDS);
}

/**
 * The coming pickups, soonest first.
 *
 * @return list<array{id: int, name: string, day: int}> the waste type's id and name, and the day as a Unix time at midnight
 */
function waste_pickups(array $config, ?int $now = null): array
{
    $calendar = waste_fetch($config, 'tommekalender', WASTE_CACHE_SECONDS, WASTE_STALE_SECONDS);
    if ($calendar === null) {
        return [];
    }
    $names = [];
    foreach (waste_fetch($config, 'fraksjoner', WASTE_NAMES_SECONDS, 60 * 86400) ?? [] as $type) {
        if (is_array($type) && isset($type['Id'], $type['Navn'])) {
            $names[(int) $type['Id']] = (string) $type['Navn'];
        }
    }
    $today = strtotime('today', $now ?? time());
    $pickups = [];
    foreach ($calendar as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $id = (int) ($entry['FraksjonId'] ?? 0);
        $name = $names[$id] ?? t('Avfall');
        foreach ($entry['Tommedatoer'] ?? [] as $date) {
            // The dates come as "2026-12-02T00:00:00": only the day matters.
            $day = strtotime(substr((string) $date, 0, 10));
            if ($day !== false && $day >= $today) {
                $pickups[] = ['id' => $id, 'name' => $name, 'day' => $day];
            }
        }
    }
    usort($pickups, fn(array $first, array $second) => [$first['day'], $first['name']] <=> [$second['day'], $second['name']]);
    return $pickups;
}

/**
 * The coming pickup days, soonest first, each with its waste types.
 *
 * @return list<array{day: int, types: array<int, string>}> the types as id => name
 */
function waste_days(array $config, ?int $now = null): array
{
    $days = [];
    foreach (waste_pickups($config, $now) as $pickup) {
        $days[$pickup['day']]['day'] = $pickup['day'];
        $days[$pickup['day']]['types'][$pickup['id']] = $pickup['name'];
    }
    return array_values($days);
}

/**
 * True when the waste screen should take a turn in the rotation right now:
 * always, or only on the day before a pickup and on the pickup day itself.
 */
function waste_turn_now(array $config, ?int $now = null): bool
{
    if (!waste_enabled($config) || !$config['rotate'] || $config['waste_rotate'] === 'off') {
        return false;
    }
    if ($config['waste_rotate'] === 'always') {
        return true;
    }
    $now ??= time();
    $next = waste_days($config, $now)[0]['day'] ?? null;
    return $next !== null && $next <= strtotime('tomorrow', $now);
}

/** When the pickup days were last fetched, as a Unix time, or null. */
function waste_updated(array $config): ?int
{
    $file = $config['cache_dir'] . '/' . waste_cache_name($config, 'tommekalender') . '.json';
    return is_file($file) ? (int) filemtime($file) : null;
}

/** The waste pickup screen as a PNG, for a request with the Kindle's usual parameters. */
function render_waste_request(array $config, array $query): string
{
    $request = parse_request($query, $config['default_view']);
    Canvas::$iconSet = $config['icon_set'];
    Canvas::$iconDir = $config['icon_dir'];
    Canvas::$typeface = $config['fonts'][$config['font']] ?? null;
    Canvas::$stamp = version_stamp($config);
    flight_button((bool) $config['flights']);
    bus_button(bus_enabled($config));
    waste_button(true);
    active_tabs($config['tabs']);
    touch_locked((bool) $config['touch_lock']);
    return render_waste(waste_enabled($config) ? waste_days($config) : null, $request, $config);
}

/**
 * The notice for the weather screens, in the shape of the other banners
 * (icon, text, when), with the waste symbols to draw, or null. It shows the day before a pickup from
 * $config['waste_from'] o'clock, and on the day itself until noon.
 */
function build_waste_notice(array $config, ?int $now = null): ?array
{
    if (!waste_enabled($config)) {
        return null;
    }
    $now ??= time();
    $today = strtotime('today', $now);
    $tomorrow = strtotime('tomorrow', $now);
    $hour = (int) date('G', $now);
    $day = null;
    if ($hour < 12) {
        $day = $today;
    } elseif ($hour >= (int) $config['waste_from']) {
        $day = $tomorrow;
    }
    if ($day === null) {
        return null;
    }
    $types = [];
    foreach (waste_pickups($config, $now) as $pickup) {
        if ($pickup['day'] === $day) {
            $types[$pickup['id']] = $pickup['name'];
        }
    }
    if ($types === []) {
        return null;
    }
    $icons = [];
    foreach (array_slice(array_keys($types), 0, WASTE_ICONS_MAX) as $id) {
        $file = waste_icon_file($config, $id);
        if ($file !== null) {
            $icons[] = $file;
        }
    }
    // "Papir og plast", "Rest, mat og glass".
    $names = array_values($types);
    $last = array_pop($names);
    return [
        'icon'  => 'waste',
        'icons' => $icons,
        'text'  => $names === [] ? $last : implode(', ', $names) . ' ' . t('og') . ' ' . $last,
        'when'  => $day === $today ? t('hentes i dag') : t('hentes i morgen'),
    ];
}

/**
 * The waste type's symbol as a gray PNG in the cache, or null when it cannot
 * be had. It is downloaded once; a failed attempt is not repeated for a day.
 */
function waste_icon_file(array $config, int $id): ?string
{
    $file = $config['cache_dir'] . '/wasteicon_' . $id . '.png';
    if (is_file($file)) {
        return $file;
    }
    $missed = $config['cache_dir'] . '/wasteicon_' . $id . '.txt';
    if (is_file($missed) && filemtime($missed) > time() - 86400) {
        return null;
    }
    $context = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: kindle-weather-norway\r\nConnection: close\r\n", 'protocol_version' => 1.1]]);
    $body = @file_get_contents(sprintf(WASTE_ICON_URL, $id), false, $context);
    $image = $body === false ? false : @imagecreatefromstring($body);
    if ($image === false) {
        @file_put_contents($missed, function_exists('http_get_last_response_headers') ? last_http_status() : ($http_response_header[0] ?? 'no answer'));
        return null;
    }
    imagepng(waste_gray_icon($image), $file);
    return $file;
}

/**
 * The symbol in gray for e-ink, at WASTE_ICON_SIZE. The national symbols are
 * a white figure on a square in the waste type's color. The colors would turn
 * into grays that are hard to tell from black or from each other, so the
 * commonest tone, the square, is set to one middle gray and the figure stays white.
 */
function waste_gray_icon(GdImage $source): GdImage
{
    $size = WASTE_ICON_SIZE;
    $icon = imagecreatetruecolor($size, $size);
    imagealphablending($icon, false);
    imagesavealpha($icon, true);
    imagefill($icon, 0, 0, imagecolorallocatealpha($icon, 0, 0, 0, 127));
    imagecopyresampled($icon, $source, 0, 0, 0, 0, $size, $size, imagesx($source), imagesy($source));

    // First pass: every pixel's brightness, and which dark-or-colored tone is the commonest.
    $brightness = [];
    $counts = array_fill(0, 256, 0);
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $color = imagecolorat($icon, $x, $y);
            $alpha = ($color >> 24) & 0x7F;
            $value = (int) round(0.299 * (($color >> 16) & 0xFF) + 0.587 * (($color >> 8) & 0xFF) + 0.114 * ($color & 0xFF));
            $brightness[$y][$x] = [$value, $alpha];
            if ($alpha < 64 && $value < 225) {
                $counts[$value]++;
            }
        }
    }
    $square = max(1, (int) array_search(max($counts), $counts, true));

    // Second pass: the square's tone becomes the middle gray; lighter tones run up to white, darker ones down to black.
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            [$value, $alpha] = $brightness[$y][$x];
            $gray = $value >= $square
                ? WASTE_ICON_GRAY + ($value - $square) / max(1, 255 - $square) * (255 - WASTE_ICON_GRAY)
                : $value / $square * WASTE_ICON_GRAY;
            $gray = (int) round($gray);
            imagesetpixel($icon, $x, $y, imagecolorallocatealpha($icon, $gray, $gray, $gray, $alpha));
        }
    }
    return $icon;
}

/**
 * A plain-text report for troubleshooting, shown at /waste.php?debug=1:
 * the coming pickups, whether each symbol could be had, and the last
 * failed request. It names the municipality but not the address.
 */
function waste_debug_text(array $config): string
{
    if (!waste_enabled($config)) {
        return "The pickup notice is off, or the key or the address is not filled in.\n";
    }
    // Anyone who knows the address of this report can read it, so the home address stays out of it.
    $text = sprintf("Municipality %s; street, street code and house number are filled in.\n", $config['waste_municipality']);
    $pickups = waste_pickups($config);
    foreach (array_slice($pickups, 0, 12) as $pickup) {
        $text .= sprintf("  %s  %-34s symbol %d: %s\n", date('D Y-m-d', $pickup['day']), $pickup['name'], $pickup['id'], waste_icon_file($config, $pickup['id']) !== null ? 'ok' : 'missing');
    }
    if ($pickups === []) {
        $text .= "  no coming pickups in the answer\n";
    }
    $notice = build_waste_notice($config);
    $text .= 'Notice right now: ' . ($notice === null ? 'none' : $notice['text'] . ' ' . $notice['when']) . "\n";
    foreach (glob($config['cache_dir'] . '/waste_*.json.err') ?: [] as $file) {
        $text .= '  last failed request (' . basename($file, '.json.err') . '): ' . read_file($file) . "\n";
    }
    return $text;
}
