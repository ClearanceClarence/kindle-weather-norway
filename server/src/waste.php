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
// A symbol is only fetched from an address under this domain; the address itself comes with the waste types.
const WASTE_ICON_HOST = '.norkart.no';
const WASTE_ICON_SIZE = 128;               // the symbols are kept at this height, in gray
const WASTE_ICON_WIDEST = 2.5;             // a symbol is kept at most this many times wider than tall
const WASTE_ICON_GRAY = 115;               // the symbol's own color ends up this gray, under a white figure
const WASTE_ICONS_MAX = 3;                 // symbols shown in one notice
const WASTE_CACHE_SECONDS = 30 * 86400;    // the pickup days are fetched once a month, and after each pickup (see waste_calendar())
const WASTE_STALE_SECONDS = 45 * 86400;    // an older calendar than this is not trusted
const WASTE_NAMES_SECONDS = 30 * 86400;    // the waste types' names and symbols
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
 * The pickup calendar as Komtek gives it: for each waste type, its next two
 * dates. It is fetched once a month. Each pickup that passes uses up a date,
 * so once a stored date lies before $today the calendar is fetched again,
 * at most once that day, to keep two dates ahead for every type.
 *
 * @return array<mixed>|null
 */
function waste_calendar(array $config, int $today): ?array
{
    $calendar = waste_fetch($config, 'tommekalender', WASTE_CACHE_SECONDS, WASTE_STALE_SECONDS);
    foreach ($calendar ?? [] as $entry) {
        foreach (is_array($entry) ? (array) ($entry['Tommedatoer'] ?? []) : [] as $date) {
            $day = strtotime(substr((string) $date, 0, 10));
            if ($day !== false && $day < $today) {
                // A copy fetched since midnight is new enough; an older one is replaced.
                return waste_fetch($config, 'tommekalender', max(1, time() - $today), WASTE_STALE_SECONDS);
            }
        }
    }
    return $calendar;
}

/**
 * The waste types of the municipality.
 *
 * @return array<int, array{name: string, icon: string}> by waste type id; icon is the address of its symbol, or ''
 */
function waste_types(array $config): array
{
    $types = [];
    foreach (waste_fetch($config, 'fraksjoner', WASTE_NAMES_SECONDS, 90 * 86400) ?? [] as $type) {
        if (!is_array($type) || !isset($type['Id'], $type['Navn'])) {
            continue;
        }
        // The symbol's number is not the waste type's id: the address of the symbol comes with the type.
        $icon = (string) ($type['NorkartStandardFraksjonIkon'] ?? '');
        $types[(int) $type['Id']] = ['name' => (string) $type['Navn'], 'icon' => $icon !== '' ? $icon : (string) ($type['Ikon'] ?? '')];
    }
    return $types;
}

/**
 * The coming pickups, soonest first.
 *
 * @return list<array{id: int, name: string, day: int}> the waste type's id and name, and the day as a Unix time at midnight
 */
function waste_pickups(array $config, ?int $now = null): array
{
    $today = strtotime('today', $now ?? time());
    $calendar = waste_calendar($config, $today);
    if ($calendar === null) {
        return [];
    }
    $types = waste_types($config);
    $pickups = [];
    foreach ($calendar as $entry) {
        if (!is_array($entry)) {
            continue;
        }
        $id = (int) ($entry['FraksjonId'] ?? 0);
        $name = $types[$id]['name'] ?? t('Avfall');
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

/** Where the symbol at address $url is kept in the cache, without the file ending. */
function waste_icon_cache(array $config, string $url): string
{
    return $config['cache_dir'] . '/wastepic_' . substr(md5($url), 0, 12);
}

/** True for an address a symbol may be fetched from: HTTPS, on Norkart's own domain. */
function waste_icon_url_ok(string $url): bool
{
    $parts = parse_url($url);
    return is_array($parts) && ($parts['scheme'] ?? '') === 'https'
        && str_ends_with('.' . strtolower((string) ($parts['host'] ?? '')), WASTE_ICON_HOST);
}

/**
 * The waste type's symbol as a gray PNG in the cache, or null when it cannot
 * be had. It is downloaded once; a failed attempt is not repeated for a day.
 */
function waste_icon_file(array $config, int $id): ?string
{
    $url = waste_types($config)[$id]['icon'] ?? '';
    if (!waste_icon_url_ok($url)) {
        return null;
    }
    $file = waste_icon_cache($config, $url) . '.png';
    if (is_file($file)) {
        return $file;
    }
    $missed = waste_icon_cache($config, $url) . '.txt';
    if (is_file($missed) && filemtime($missed) > time() - 86400) {
        return null;
    }
    $context = stream_context_create(['http' => ['timeout' => 8, 'header' => "User-Agent: kindle-weather-norway\r\nConnection: close\r\n", 'protocol_version' => 1.1]]);
    $body = @file_get_contents($url, false, $context);
    $image = $body === false ? false : @imagecreatefromstring($body);
    if ($image === false) {
        @file_put_contents($missed, function_exists('http_get_last_response_headers') ? last_http_status() : ($http_response_header[0] ?? 'no answer'));
        return null;
    }
    imagepng(waste_gray_icon($image), $file);
    return $file;
}

/**
 * How wide the symbol in $file is drawn at $height, keeping its shape: most
 * symbols are square, but one for two waste types is two squares side by
 * side. Never wider than $maxWidth; the height shrinks with it then.
 *
 * @return array{0: float, 1: float} width and height
 */
function waste_symbol_size(string $file, float $height, float $maxWidth): array
{
    $pixels = @getimagesize($file);
    $shape = is_array($pixels) && $pixels[1] > 0 ? $pixels[0] / $pixels[1] : 1.0;
    $width = $height * $shape;
    return $width <= $maxWidth ? [$width, $height] : [$maxWidth, $maxWidth / $shape];
}

/**
 * The symbol in gray for e-ink, WASTE_ICON_SIZE tall and in its own shape.
 * The national symbols are a white figure on a square in the waste type's color. The colors would turn
 * into grays that are hard to tell from black or from each other, so the
 * commonest tone, the square, is set to one middle gray and the figure stays white.
 */
function waste_gray_icon(GdImage $source): GdImage
{
    $size = WASTE_ICON_SIZE;
    $shape = min(WASTE_ICON_WIDEST, max(1 / WASTE_ICON_WIDEST, imagesx($source) / max(1, imagesy($source))));
    $width = (int) round($size * $shape);
    $icon = imagecreatetruecolor($width, $size);
    imagealphablending($icon, false);
    imagesavealpha($icon, true);
    imagefill($icon, 0, 0, imagecolorallocatealpha($icon, 0, 0, 0, 127));
    imagecopyresampled($icon, $source, 0, 0, 0, 0, $width, $size, imagesx($source), imagesy($source));

    // First pass: every pixel's brightness, and which dark-or-colored tone is the commonest.
    $brightness = [];
    $counts = array_fill(0, 256, 0);
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $width; $x++) {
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
        for ($x = 0; $x < $width; $x++) {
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
        $text .= sprintf("  %s  %-30s type %d, symbol %s\n", date('D Y-m-d', $pickup['day']), $pickup['name'], $pickup['id'], waste_icon_file($config, $pickup['id']) !== null ? 'ok' : 'missing');
    }
    if ($pickups === []) {
        $text .= "  no coming pickups in the answer\n";
    }
    $notice = build_waste_notice($config);
    $text .= 'Notice right now: ' . ($notice === null ? 'none' : $notice['text'] . ' ' . $notice['when']) . "\n";
    $text .= "Waste types, with the address of each symbol:\n";
    foreach (waste_types($config) as $id => $type) {
        $text .= sprintf("  %d  %-30s %s\n", $id, $type['name'], $type['icon'] !== '' ? $type['icon'] : '(none given)');
    }
    // The field names, in case Norkart calls the symbol something else than this code expects.
    $first = (waste_fetch($config, 'fraksjoner', WASTE_NAMES_SECONDS, 90 * 86400) ?? [])[0] ?? null;
    if (is_array($first)) {
        $text .= '  fields: ' . implode(', ', array_keys($first)) . "\n";
    }
    foreach (glob($config['cache_dir'] . '/waste_*.json.err') ?: [] as $file) {
        $text .= '  last failed request (' . basename($file, '.json.err') . '): ' . read_file($file) . "\n";
    }
    return $text;
}
