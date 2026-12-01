<?php

declare(strict_types=1);

/*
 * Kindle weather display: the waste pickup screen.
 *
 * Returns the coming waste pickup days as a PNG. The Kindle script requests
 * it while the waste screen is open; the bin button on the weather screens
 * leads here.
 *
 *   /waste.php?batt=84&x=1    with a battery indicator and touch controls
 *   /waste.php?debug=1        plain text: what Norkart answered
 *
 * The data is fetched in src/waste.php, and the drawing is in src/views/waste.php.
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
        echo waste_debug_text($config);
        exit;
    }
    $png = render_waste_request($config, $_GET);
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
