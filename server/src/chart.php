<?php

declare(strict_types=1);

/*
 * The 24-hour meteogram used by the "Graf" screen.
 */

// The plot's grays by how far down the sun is: the background, and the
// fill under the curve, which is always a step darker than what is behind it.
const PLOT_SHADE = [CIVIL_TWILIGHT => 244, NAUTICAL_TWILIGHT => 232, NIGHT => 216];
const CURVE_FILL = [SUN_UP => 232, CIVIL_TWILIGHT => 221, NAUTICAL_TWILIGHT => 206, NIGHT => 188];

/**
 * Meteogram for the next 24 hours. From the top: weather icons, temperature
 * and "feels like" every third hour, the temperature curve over a labelled
 * grid, hourly precipitation hanging from the plot with amount and chance
 * where there is any, the hours, and wind.
 * $sun (from graph_sun()) shades the hours when the sun is down, darker the
 * deeper the twilight.
 */
function draw_chart(Canvas $canvas, array $points, float $y0, array $sun = []): void
{
    $count = count($points);
    if ($count < 4) {
        $canvas->text(t('Ingen timevarsel tilgjengelig'), (LEFT + RIGHT) / 2, $y0 + 250, 36, 'Medium', GRAY, 'center');
        return;
    }
    $x0 = LEFT + 66;                      // room for the scale and row labels
    $x1 = RIGHT - 14;
    $step = ($x1 - $x0) / ($count - 1);
    $xAt = fn(int $i) => $x0 + $i * $step;
    $axisLabel = fn(string $text, float $cy) => $canvas->text($text, $x0 - 14, $cy, 24, 'Medium', GRAY, 'right');

    // The columns: every third hour. Text in the outermost columns is nudged
    // inwards so it stays on the screen.
    $cols = [];
    foreach ($points as $i => $point) {
        if ((int) $point['hour'] % 3 === 0) {
            $cols[$i] = max($x0 + 20, min($x1 - 26, $xAt($i)));
        }
    }

    // Rows above the curve: icon, temperature, feels like.
    foreach ($cols as $i => $x) {
        $point = $points[$i];
        $canvas->icon($point['icon'], $x - 28, $y0, 56, 1.9);
        $canvas->text(fmt_temp($point['temp']), $x, $y0 + 84, 36, 'Bold', INK, 'center');
        $canvas->text(fmt_temp($point['feels']), $x, $y0 + 124, 28, 'Medium', GRAY, 'center');
    }
    $axisLabel(t('føles'), $y0 + 124);

    // Temperature scale: round the range outwards to whole grid steps.
    $temps = array_column($points, 'temp');
    $feels = array_column($points, 'feels');
    $lowest = min($temps);
    $highest = max($temps);
    // Draw the "feels like" curve only when it differs enough to matter.
    $showFeels = false;
    foreach ($points as $point) {
        $showFeels = $showFeels || abs($point['temp'] - $point['feels']) >= 1.5;
    }
    $scaleLo = $showFeels ? min($lowest, min($feels)) : $lowest;
    $scaleHi = $showFeels ? max($highest, max($feels)) : $highest;
    $grid = match (true) {
        $scaleHi - $scaleLo <= 4  => 1,
        $scaleHi - $scaleLo <= 10 => 2,
        default                   => 5,
    };
    $axisLo = floor(($scaleLo - 0.3) / $grid) * $grid;
    $axisHi = ceil(($scaleHi + 0.3) / $grid) * $grid;
    $top = $y0 + 172;
    $bottom = $y0 + 560;
    $yAt = fn(float $temperature) => $top + ($axisHi - $temperature) / ($axisHi - $axisLo) * ($bottom - $top);

    // Smooth curve through hourly values (Catmull-Rom spline).
    $spline = function (array $vals) use ($count, $xAt, $yAt, $step, $axisLo, $axisHi): array {
        $out = [];
        for ($i = 0; $i < $count - 1; $i++) {
            $p0 = $vals[max(0, $i - 1)];
            $p1 = $vals[$i];
            $p2 = $vals[$i + 1];
            $p3 = $vals[min($count - 1, $i + 2)];
            for ($part = 0; $part < 8; $part++) {
                $fraction = $part / 8;
                $temperature = 0.5 * ((2 * $p1) + (-$p0 + $p2) * $fraction
                    + (2 * $p0 - 5 * $p1 + 4 * $p2 - $p3) * $fraction * $fraction
                    + (-$p0 + 3 * $p1 - 3 * $p2 + $p3) * $fraction * $fraction * $fraction);
                $out[] = [$xAt($i) + $fraction * $step, $yAt(max($axisLo, min($axisHi, $temperature)))];
            }
        }
        $out[] = [$xAt($count - 1), $yAt($vals[$count - 1])];
        return $out;
    };
    $curve = $spline($temps);

    // The hours when the sun is down, darker in three steps the deeper the
    // twilight. The fill under the curve follows the same steps. The grid
    // goes on top of both.
    $xAtTime = fn(int $time) => $x0 + ($time - $points[0]['t']) / 3600 * $step;
    $shades = $sun['shades'] ?? [];
    foreach ($shades as $shade) {
        $left = $xAtTime($shade['from']);
        $canvas->rect($left, $top, $xAtTime($shade['to']) - $left, $bottom - $top, PLOT_SHADE[$shade['depth']]);
    }
    $canvas->polygon(array_merge($curve, [[$x1, $bottom], [$x0, $bottom]]), CURVE_FILL[SUN_UP]);
    foreach ($shades as $shade) {
        $left = $xAtTime($shade['from']);
        $right = $xAtTime($shade['to']);
        $canvas->polygon(array_merge(curve_between($curve, $left, $right), [[$right, $bottom], [$left, $bottom]]), CURVE_FILL[$shade['depth']]);
    }
    for ($temperature = $axisLo; $temperature <= $axisHi + 0.01; $temperature += $grid) {
        $zero = abs($temperature) < 0.01;
        $canvas->rect($x0, $yAt($temperature) - 1, $x1 - $x0, $zero ? 3 : 2, $zero ? GRAY : 190);
        $canvas->text(fmt_temp($temperature), $x0 - 14, $yAt($temperature), 28, $zero ? 'Bold' : 'Medium', $zero ? INK : GRAY, 'right');
    }

    // Day change.
    foreach ($points as $i => $point) {
        if ($i > 0 && $point['hour'] === '00') {
            for ($y = $top; $y < $bottom; $y += 14) {
                $canvas->rect($xAt($i) - 1, $y, 2, 8, GRAY);
            }
            $canvas->text(t(WEEKDAYS_SHORT[(int) date('w', $point['t'])]), $xAt($i) + 10, $bottom - 18, 26, 'Medium', GRAY);
        }
    }

    // Sunrise and sunset: a thin line, with the time just above the plot.
    // $lines collects every vertical line, so the curve names can avoid them.
    $lines = [];
    foreach ($points as $i => $point) {
        if ($i > 0 && $point['hour'] === '00') {
            $lines[] = $xAt($i);
        }
    }
    $labelEnd = $x0 - 20;
    foreach ($sun['events'] ?? [] as $event) {
        $x = $xAtTime($event['t']);
        $lines[] = $x;
        $canvas->rect($x - 1, $top, 2, $bottom - $top, GRAY);
        $label = t($event['up'] ? 'sol opp ' : 'sol ned ') . clock_time($event['t']);
        $width = $canvas->textWidth($label, 20, 'Medium');
        $left = max($x0, min($x1 - $width, $x - $width / 2));
        if ($left < $labelEnd + 16) {
            continue;                      // too close to the previous one, as in a very short day
        }
        $canvas->text($label, $left, $top - 15, 20, 'Medium', GRAY);
        $labelEnd = $left + $width;
    }

    // "Feels like" as a dashed line, under the temperature curve.
    if ($showFeels) {
        $dashes = $spline($feels);
        for ($i = 0; $i + 3 < count($dashes); $i += 6) {
            $canvas->stroke(array_slice($dashes, $i, 4), 4, GRAY);
        }
    }
    $canvas->stroke($curve, 7, INK);

    // A dot on the curve for every column, larger on the warmest and coldest hour.
    $iMax = array_search($highest, $temps, true);
    $iMin = array_search($lowest, $temps, true);
    foreach (array_keys($cols) as $i) {
        $canvas->disc($xAt($i), $yAt($points[$i]['temp']), 8, INK);
        $canvas->disc($xAt($i), $yAt($points[$i]['temp']), 4, PAPER);
    }
    foreach (array_unique([$iMax, $iMin]) as $i) {
        $canvas->disc($xAt($i), $yAt($points[$i]['temp']), 13, INK);
        $canvas->disc($xAt($i), $yAt($points[$i]['temp']), 7.5, PAPER);
    }

    // Name the two curves on the curves themselves, at the first hour where
    // both names have room and are clear of the marked highest and lowest hour.
    if ($showFeels) {
        for ($i = 3; $i < $count - 3; $i++) {
            $above = min(array_map($yAt, array_slice($temps, $i - 2, 5))) - 24;
            $below = max(array_map($yAt, array_slice($feels, $i - 2, 5))) + 24;
            $clearOfLines = array_filter($lines, fn(float $x) => abs($x - $xAt($i)) < 80) === [];
            if ($clearOfLines && abs($i - $iMax) >= 3 && abs($i - $iMin) >= 3 && $above > $top + 16 && $below < $bottom - 44) {
                $canvas->text(t('temperatur'), $xAt($i), $above, 22, 'Bold', INK, 'center');
                $canvas->text(t('føles som'), $xAt($i), $below, 22, 'Medium', GRAY, 'center');
                break;
            }
        }
    }
    foreach ([[$iMax, t('høyest'), -34], [$iMin, t('lavest'), 34]] as [$i, $label, $offset]) {
        $y = $yAt($temps[$i]) + $offset;
        if ($y < $top + 40 || $y > $bottom - 40) {
            $y = $yAt($temps[$i]) - $offset;
        }
        $canvas->text($label, max($x0 + 40, min($x1 - 40, $xAt($i))), $y, 20, 'Medium', GRAY, 'center');
    }

    // Precipitation per hour hangs from the plot. Under it, for each period
    // with any: the amount and the chance. Dry periods show nothing.
    $canvas->rect($x0, $bottom, $x1 - $x0, 3, INK);
    $mm = array_column($points, 'mm');
    $maxMm = max(1.0, max($mm));
    for ($i = 0; $i < $count - 1; $i++) {
        if ($mm[$i] >= 0.05) {
            $canvas->rect($xAt($i) + 4, $bottom + 3, $step - 8, max(6, $mm[$i] / $maxMm * 48), INK);
        }
    }
    // The periods run between the three-hour columns; the first and the
    // last can be shorter.
    $starts = array_keys($cols);
    if ($starts[0] > 0) {
        array_unshift($starts, 0);
    }
    $wet = false;
    foreach ($starts as $n => $i) {
        $hours = min($starts[$n + 1] ?? $count - 1, $count - 1) - $i;
        $sum = array_sum(array_slice($mm, $i, $hours));
        if ($hours < 1 || $sum < 0.05) {
            continue;
        }
        $wet = true;
        $middle = $xAt($i) + $hours / 2 * $step;
        $canvas->text(rain_number($sum), $middle, $bottom + 76, 28, 'Bold', INK, 'center');
        if ($points[$i]['pop'] !== null) {
            $canvas->text((int) (round((float) $points[$i]['pop'] / 5) * 5) . ' %', $middle, $bottom + 106, 22, 'Medium', GRAY, 'center');
        }
    }
    if ($wet) {
        $axisLabel(rain_unit(), $bottom + 76);
    }

    // Hours, each tied to the plot by a tick.
    // With the 12-hour clock the labels are wider: one that would touch the label before it is left out.
    $labelSize = clock_style() === '12' ? 26 : 30;
    $labelsEnd = 0;
    foreach ($cols as $i => $x) {
        $canvas->rect($xAt($i) - 1.5, $bottom - 12, 3, 12, INK);
        $half = $canvas->textWidth($points[$i]['clock'], $labelSize, 'Medium') / 2;
        if ($x - $half < $labelsEnd + 10) {
            continue;
        }
        $canvas->text($points[$i]['clock'], $x, $bottom + 150, $labelSize, 'Medium', GRAY, 'center');
        $labelsEnd = $x + $half;
    }

    // Wind: direction pointer, speed, and gusts in parentheses.
    $axisLabel(wind_unit(), $bottom + 198);
    foreach ($cols as $i => $x) {
        $point = $points[$i];
        $canvas->pointer($x, $bottom + 198, 18, $point['dir']);
        $speed = (string) wind_number((float) $point['wind']);
        $gust = $point['gust'] === null ? '' : ' (' . wind_number((float) $point['gust']) . ')';
        $w = $canvas->textWidth($speed, 30, 'Bold') + $canvas->textWidth($gust, 24, 'Medium');
        $tx = max($x0 - 4, min($x1 + 10 - $w, $x - $w / 2));
        $canvas->text($speed, $tx, $bottom + 244, 30, 'Bold');
        if ($gust !== '') {
            $canvas->text($gust, $tx + $canvas->textWidth($speed, 30, 'Bold'), $bottom + 244, 24, 'Medium', GRAY);
        }
    }
}

/**
 * The part of a curve (points [x, y] from left to right) between two x
 * positions, with the ends placed exactly on them.
 */
function curve_between(array $curve, float $left, float $right): array
{
    $yAtX = function (float $x) use ($curve): float {
        foreach ($curve as $i => [$px, $py]) {
            if ($px >= $x) {
                if ($i === 0) {
                    return $py;
                }
                [$qx, $qy] = $curve[$i - 1];
                return $qy + ($py - $qy) * ($x - $qx) / max(0.001, $px - $qx);
            }
        }
        return $curve[count($curve) - 1][1];
    };
    $inside = array_values(array_filter($curve, fn(array $point) => $point[0] > $left && $point[0] < $right));
    return array_merge([[$left, $yAtX($left)]], $inside, [[$right, $yAtX($right)]]);
}
