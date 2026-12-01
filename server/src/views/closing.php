<?php

declare(strict_types=1);

/*
 * "Closing" screen.
 *
 * Shown from the moment the X is tapped until the Kindle's own interface is
 * back, which takes about half a minute. The goodbye stands in the middle of
 * a ring of weather symbols, drawn with the icon set chosen in the settings,
 * with the place at the bottom.
 *
 * It uses no weather data, so it can be drawn even when MET is unreachable.
 */

const CLOSING_SYMBOLS = ['clearsky_day', 'partlycloudy_day', 'cloudy', 'rain', 'heavyrainandthunder', 'snow', 'sleet', 'clearsky_night'];
const CLOSING_RING_Y = 600;
const CLOSING_RING_RADIUS = 400;

/**
 * Draws the closing screen.
 *
 * @param array<string, mixed> $request from parse_request()
 * @param array<string, mixed> $config
 * @return string the PNG
 */
function render_closing(array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    $mid = $config['width'] / 2;
    $centerY = CLOSING_RING_Y;
    $radius = CLOSING_RING_RADIUS;

    $ring = [];
    for ($angle = 0; $angle <= 360; $angle += 2) {
        $ring[] = [$mid + sin(deg2rad($angle)) * $radius, $centerY - cos(deg2rad($angle)) * $radius];
    }
    $canvas->stroke($ring, 3, LINE);

    foreach (CLOSING_SYMBOLS as $i => $symbol) {
        $angle = deg2rad($i * 360 / count(CLOSING_SYMBOLS));
        $x = $mid + sin($angle) * $radius;
        $y = $centerY - cos($angle) * $radius;
        $canvas->disc($x, $y, 80, PAPER);                 // a gap in the ring
        $canvas->icon(parse_symbol($symbol)['icon'], $x - 60, $y - 60, 120, 1.7);
    }

    // The goodbye on two lines, split at the space that makes them most alike in length.
    $words = explode(' ', t('Takk for nå'));
    $lines = [implode(' ', $words), ''];
    $best = PHP_INT_MAX;
    for ($split = 1; $split < count($words); $split++) {
        $first = implode(' ', array_slice($words, 0, $split));
        $second = implode(' ', array_slice($words, $split));
        $difference = abs(mb_strlen($first) - mb_strlen($second));
        if ($difference < $best) {
            $best = $difference;
            $lines = [$first, $second];
        }
    }
    $room = 2 * ($radius - 110);
    $size = min($canvas->fit($lines[0], 150, 'Bold', $room), $canvas->fit($lines[1], 150, 'Bold', $room));
    $canvas->text($lines[0], $mid, $centerY - $size * 0.42, $size, 'Bold', INK, 'center');
    $canvas->text($lines[1], $mid, $centerY + $size * 0.56, $size, 'Bold', INK, 'center');

    $canvas->text(t('Lukker værvarselet'), $mid, 1180, 46, 'Medium', INK, 'center');
    $canvas->text(t('Kindle starter opp igjen om et halvt minutt'), $mid, 1250, 34, 'Medium', GRAY, 'center');
    $canvas->text($config['place'], $mid, 1380, 28, 'Medium', GRAY, 'center');
    return $canvas->png();
}
