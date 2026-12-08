<?php

declare(strict_types=1);

/*
 * "Graf": the next 24 hours as a meteogram.
 *
 * The chart itself is drawn by draw_chart() in src/chart.php.
 */

/**
 * Draws the "Graf" screen.
 *
 * @param array<string, mixed> $model   from build_model(), with what render_request() adds to it
 * @param array<string, mixed> $request from parse_request()
 * @param array<string, mixed> $config
 * @return string the PNG
 */
function render_graph(array $model, array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    draw_header($canvas, $model['place'], $model['date'], $request['batt'], $request['touch'], $model['alert'] !== null);
    $wind = t('Vind ') . $model['wind'] . ($model['gust'] !== null ? t(', kast ') . $model['gust'] : '');
    draw_current($canvas, $model, 170, 190, [$model['feels'], $wind]);

    $canvas->rect(LEFT, 366, CONTENT, 3, INK);
    $canvas->text(t('Neste 24 timer'), LEFT, 414, 38, 'Bold');
    // The graph's last point is the hour that starts when the 24 hours are over.
    $total = array_sum(array_column(array_slice($model['graph'], 0, -1), 'mm'));
    $canvas->text(t('Nedbør ') . fmt_mm($total), RIGHT, 414, 28, 'Bold', INK, 'right');
    draw_chart($canvas, $model['graph'], 452, $model['graphSun']);

    draw_footer($canvas, $model['updated'], $request['touch'], 'graph', $model['stale']);
    return $canvas->png();
}
