<?php

declare(strict_types=1);

/*
 * "Stor": one huge temperature, readable from across the room.
 *
 * Below the temperature: a one-line hint for the day (or a banner: weather
 * alert, low battery or waste pickup) and tomorrow's weather, then wind,
 * rain and sun times.
 */

/**
 * Draws the "Stor" screen.
 *
 * @param array<string, mixed> $model   from build_model(), with what render_request() adds to it
 * @param array<string, mixed> $request from parse_request()
 * @param array<string, mixed> $config
 * @return string the PNG
 */
function render_big(array $model, array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    draw_header($canvas, $model['place'], $model['date'], $request['batt'], $request['touch'], $model['alert'] !== null);
    $mid = (LEFT + RIGHT) / 2;

    // Icon and description, centered as one group.
    $label = $model['sym']['label'];
    $size = $canvas->fit($label, 92, 'Bold', CONTENT - 170 - 36);
    if ($size < 60) {
        $label = $model['sym']['short'];
        $size = $canvas->fit($label, 92, 'Bold', CONTENT - 170 - 36);
    }
    $groupW = 170 + 36 + $canvas->textWidth($label, $size, 'Bold');
    $x = $mid - $groupW / 2;
    $canvas->icon($model['sym']['icon'], $x, 200, 170, 1.6);
    $canvas->text($label, $x + 206, 285, $size, 'Bold');

    $size = $canvas->fit($model['temp'], 520, 'Bold', CONTENT);
    $canvas->text($model['temp'], $mid, 622, $size, 'Bold', INK, 'center');
    $sub = $model['feels'] . ' · ' . $model['range'];
    $canvas->text($sub, $mid, 896, $canvas->fit($sub, 48, 'Medium', CONTENT), 'Medium', GRAY, 'center');

    // An alert, a low battery or a waste pickup takes the place of today's hint.
    $banner = $model['alert'] ?? low_battery_banner($request['batt']) ?? $model['waste'] ?? null;
    if ($banner !== null) {
        draw_alert($canvas, $banner, 940, 62);
    } elseif ($model['hint'] !== '') {
        $canvas->text($model['hint'], $mid, 972, $canvas->fit($model['hint'], 42, 'Bold', CONTENT), 'Bold', INK, 'center');
    }
    if ($model['tomorrow'] !== '') {
        $canvas->text($model['tomorrow'], $mid, 1038, $canvas->fit($model['tomorrow'], 36, 'Medium', CONTENT), 'Medium', GRAY, 'center');
    }

    $canvas->rect(LEFT, 1098, CONTENT, 3, INK);
    $canvas->rect(LEFT, 1245, CONTENT, 3, INK);
    $colW = CONTENT / 4;
    $cells = [[t('Vind'), $model['wind']], [t('Nedbør i dag'), $model['rain']], [t('Sol opp'), $model['sunrise']], [t('Sol ned'), $model['sunset']]];
    foreach ($cells as $i => [$label, $value]) {
        $x = LEFT + $i * $colW;
        if ($i > 0) {
            $canvas->rect($x, 1123, 2, 100, LINE);
            $x += 28;
        }
        $canvas->text($label, $x, 1141, 30, 'Medium', GRAY);
        $room = LEFT + ($i + 1) * $colW - $x - 14;
        if ($i === 0) {
            // The pointer sits by the label, so the value gets the cell's full width like the others.
            draw_wind_arrow($canvas, $x + $canvas->textWidth($label, 30, 'Medium') + 34, 1141, 20, $model['windDir'], $model['windSpeed']);
        }
        $canvas->text($value, $x, 1194, $canvas->fit($value, 46, 'Bold', $room), 'Bold');
    }

    draw_footer($canvas, $model['updated'], $request['touch'], 'big', $model['stale']);
    return $canvas->png();
}
