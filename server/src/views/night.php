<?php

declare(strict_types=1);

/*
 * Night screen, shown during quiet hours: white on black, so it is calm to
 * look at in a dark room and clearly different from the daytime screens.
 *
 * Top to bottom: the moon as it looks tonight; the coming day in large type;
 * how that day develops, in up to five steps; when it gets light and dark;
 * and when the display wakes up again.
 *
 * The Kindle fetches it once when quiet hours begin and leaves it up until
 * morning, so it holds nothing that goes out of date during the night.
 */

const NIGHT_STEPS = ['06', '09', '12', '15', '18'];      // the hours shown in the day's outline

/**
 * Draws the night screen.
 *
 * @param array<string, mixed> $model   from build_model(), with what render_request() adds to it
 * @param array<string, mixed> $request from parse_request()
 * @param array<string, mixed> $config
 * @return string the PNG
 */
function render_night(array $model, array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    $mid = (LEFT + RIGHT) / 2;
    $now = time();

    // Everything is drawn black on white and turned into its negative at the
    // end. Icon sets that are pictures would come out as negatives too, so
    // this screen always uses the icons drawn in code.
    $iconSet = Canvas::$iconSet;
    if (!in_array($iconSet, ['outline', 'duotone'], true)) {
        Canvas::$iconSet = 'outline';
    }

    $canvas->text($model['place'][0], LEFT, 91, 40, 'Bold');
    $right = RIGHT;
    if ($request['touch']) {
        draw_close_button($canvas, 91);
        $right -= CLOSE_BUTTON_SIZE + CLOSE_BUTTON_GAP;
    }
    $canvas->text($model['date'], $right, 91, 34, 'Medium', GRAY, 'right');

    $canvas->text($model['moon']['name'], $mid, 408, 30, 'Medium', GRAY, 'center');
    if ($model['alert'] !== null) {
        draw_alert($canvas, $model['alert'], 446, 70);
    }

    // Before midnight the coming day is "tomorrow"; after midnight it is today.
    $afterMidnight = (int) date('G', $now) < 12;
    $day = $afterMidnight ? ($model['today'] ?? $model['daily'][0] ?? null) : ($model['daily'][0] ?? null);
    if ($day !== null) {
        $canvas->text($day['dayFull'], $mid, 566, 40, 'Medium', GRAY, 'center');
        $canvas->text($day['temps'], $mid, 690, $canvas->fit($day['temps'], 180, 'Bold', CONTENT), 'Bold', INK, 'center');
        $summary = $day['sym']['short'] . ' · ' . $day['mm'];
        $width = $canvas->textWidth($summary, 46, 'Medium');
        $canvas->icon($day['sym']['icon'], $mid - ($width + 104) / 2, 786, 84, 1.8);
        $canvas->text($summary, $mid - ($width + 104) / 2 + 104, 830, 46, 'Medium');
    }

    // The day in five steps.
    // Only steps from the day in the heading, not the same hours a day later.
    $date = date('Y-m-d', $afterMidnight ? $now : $now + 86400);
    $steps = array_values(array_filter(
        $model['hours'],
        fn(array $hour) => in_array($hour['hour'], NIGHT_STEPS, true) && date('Y-m-d', $hour['t']) === $date
    ));
    if ($steps !== []) {
        $canvas->rect(LEFT, 912, CONTENT, 2, LINE);
        $columnWidth = CONTENT / count($steps);
        foreach ($steps as $i => $hour) {
            $x = LEFT + ($i + 0.5) * $columnWidth;
            $canvas->text($hour['clock'], $x, 954, 32, 'Medium', GRAY, 'center');
            $canvas->icon($hour['sym']['icon'], $x - 38, 980, 76, 1.8);
            $canvas->text($hour['temp'], $x, 1094, 46, 'Bold', INK, 'center');
        }
        $canvas->rect(LEFT, 1144, CONTENT, 2, LINE);
    }

    $sun = date_sun_info($afterMidnight ? $now : $now + 86400, $config['lat'], $config['lon']);
    // The light that day: when it is light enough to see (civil twilight), and the sun's own times.
    $cells = [
        [t('Lyst fra'), $sun['civil_twilight_begin']],
        [t('Sol opp'), $sun['sunrise']],
        [t('Sol ned'), $sun['sunset']],
        [t('Mørkt fra'), $sun['civil_twilight_end']],
    ];
    foreach ($cells as $i => [$label, $time]) {
        $x = LEFT + ($i + 0.5) * CONTENT / 4;
        $canvas->text($label, $x, 1192, 28, 'Medium', GRAY, 'center');
        $canvas->text(is_int($time) ? clock_time($time) : '–', $x, 1244, 46, 'Bold', INK, 'center');
        if ($i > 0) {
            $canvas->rect(LEFT + $i * CONTENT / 4, 1176, 2, 92, LINE);
        }
    }
    $canvas->rect(LEFT, 1298, CONTENT, 2, LINE);
    if ($request['wake'] !== '') {
        $canvas->text(t('Oppdateres igjen kl. ') . clock_text($request['wake']), $mid, 1372, 30, 'Medium', GRAY, 'center');
    }

    $canvas->invert();
    Canvas::$iconSet = $iconSet;
    // The moon goes on after the turn to negative: its lit part white, the rest a dark gray.
    $canvas->moon($mid, 266, 104, $model['moon']['fraction'], PAPER, 62);
    return $canvas->png();
}
