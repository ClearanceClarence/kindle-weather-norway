<?php

declare(strict_types=1);

/*
 * Kindle weather display: the bus screen.
 *
 * Returns the bus departures as a PNG: the home stop in both directions, or
 * one of two other stops with the buses heading a chosen way. The Kindle
 * script requests it while the bus screen is open; the bus button on the
 * weather screens leads here.
 *
 *   /bus.php?batt=84&x=1      with a battery indicator and touch controls
 *   /bus.php?tap=530,1230     the user tapped there: one of the board buttons, perhaps
 *   /bus.php?open=1           just opened: start on the home stop
 *   /bus.php?debug=1          plain text: what Entur answered for each board
 *
 * The data is fetched in src/bus.php, and the drawing is in src/views/bus.php.
 */

if (PHP_VERSION_ID < 80100) {
    header('Content-Type: text/plain; charset=utf-8');
    exit('Værvarsel trenger PHP 8.1 eller nyere. Denne serveren har PHP ' . PHP_VERSION . ".\n");
}

require __DIR__ . '/src/bootstrap.php';

try {
    $config = load_config(__DIR__);
    if (isset($_GET['debug'])) {
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo bus_debug_text($config);
        exit;
    }
    $png = render_bus_request($config, $_GET);
} catch (Throwable $e) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Værvarsel: ' . $e->getMessage() . "\n";
    exit;
}

header('Content-Type: image/png');
header('Content-Length: ' . strlen($png));
header('Cache-Control: no-store');
echo $png;
