<?php

declare(strict_types=1);

/*
 * "Farevarsel": one weather alert in full.
 *
 * The banner on the other screens has room for a line or two. This screen
 * shows everything MET writes about the alert: how serious it is, when and
 * where it applies, what is expected, the advice, and the consequences.
 *
 * It is opened with a tap on the banner or on the warning triangle in the
 * header. ?page=N picks the alert when there are several, the most serious
 * first; a page past the last one starts over.
 */

const ALERT_TEXT_SIZES = [36, 32, 28];      // the body text shrinks until it fits
const ALERT_TEXT_BOTTOM = 1284;

/**
 * Draws the alert screen; $request['page'] says which alert.
 *
 * @param array<string, mixed> $model   from build_model(), with what render_request() adds to it
 * @param array<string, mixed> $request from parse_request()
 * @param array<string, mixed> $config
 * @return string the PNG
 */
function render_alert(array $model, array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    draw_header($canvas, $model['place'], $model['date'], $request['batt'], $request['touch']);

    $alerts = $model['alerts'];
    if ($alerts === []) {
        $mid = (LEFT + RIGHT) / 2;
        $canvas->text(t('Ingen farevarsler nå'), $mid, 640, 64, 'Bold', INK, 'center');
        $canvas->text(t('Det er ikke sendt ut farevarsel for stedet ditt.'), $mid, 730, 36, 'Medium', GRAY, 'center');
    } else {
        $index = $request['page'] % count($alerts);
        draw_alert_details($canvas, $alerts[$index], $index, count($alerts));
    }

    $canvas->text(t('Kilde: Meteorologisk institutt'), LEFT, 1312, 26, 'Medium', GRAY);
    $canvas->text(t('Oppdatert ') . $model['updated'], RIGHT, 1312, 26, 'Medium', GRAY, 'right');
    if ($request['touch'] && !touch_locked()) {
        $canvas->pillOutline(LEFT, BAR_TOP, CONTENT, BAR_HEIGHT, 3, LINE);
        $canvas->text(t('‹  Tilbake til været'), LEFT + CONTENT / 2, BAR_TOP + BAR_HEIGHT / 2 + 1, 34, 'Medium', INK, 'center');
    }
    return $canvas->png();
}

/** One alert: the black block, when and where, and MET's texts. */
function draw_alert_details(Canvas $canvas, array $alert, int $index, int $count): void
{
    // The level, the event, and three boxes that fill up with the level
    // (the screen has no colors to tell yellow, orange and red apart).
    $canvas->rect(LEFT, 166, CONTENT, 250, INK);
    $canvas->warning(LEFT + 36, 200, 92, PAPER, INK);
    $canvas->text($alert['color'] . t(' farevarsel'), LEFT + 160, 222, 38, 'Medium', PAPER);
    $canvas->text($alert['name'], LEFT + 160, 290, $canvas->fit($alert['name'], 72, 'Bold', CONTENT - 200), 'Bold', PAPER);
    foreach ([1, 2, 3] as $step) {
        $x = LEFT + 160 + ($step - 1) * 74;
        $canvas->rect($x, 352, 62, 22, PAPER);
        if ($step > $alert['level']) {
            $canvas->rect($x + 3, 355, 56, 16, INK);
        }
    }
    $canvas->text(t('Nivå ') . $alert['level'] . t(' av ') . '3', LEFT + 160 + 3 * 74 + 10, 363, 28, 'Medium', PAPER);
    if ($count > 1) {
        $canvas->text(($index + 1) . t(' av ') . $count, RIGHT - 28, 222, 30, 'Medium', PAPER, 'right');
        if (!touch_locked()) {
            $canvas->text(t('sveip for neste'), RIGHT - 28, 363, 24, 'Medium', PAPER, 'right');
        }
    }

    // When and where.
    $time = fn(int $at) => $at > 0 ? t(WEEKDAYS_SHORT[(int) date('w', $at)]) . ' ' . clock_time($at) : '';
    $period = trim($time($alert['from']) . ' – ' . $time($alert['to']), ' –');
    foreach ([[t('Gjelder'), $period], [t('Område'), $alert['area']]] as $i => [$label, $value]) {
        $x = LEFT + $i * (CONTENT / 2);
        if ($i > 0) {
            $canvas->rect($x - 20, 440, 2, 96, LINE);
        }
        $canvas->text($label, $x, 456, 28, 'Medium', GRAY);
        $canvas->text($value !== '' ? $value : '–', $x, 504, $canvas->fit($value, 38, 'Bold', CONTENT / 2 - 40), 'Bold');
    }
    $canvas->rect(LEFT, 560, CONTENT, 3, INK);

    $sections = array_filter(
        [[t('Hva skjer'), $alert['detail']], [t('Råd'), $alert['advice']], [t('Konsekvenser'), $alert['effects']]],
        fn(array $section) => $section[1] !== ''
    );
    draw_alert_sections($canvas, $sections, 610);
}

/**
 * MET's texts under their headings, in the largest size that fits above the
 * bottom bar. Text that still does not fit is cut at a line, with "…".
 */
function draw_alert_sections(Canvas $canvas, array $sections, float $top): void
{
    foreach (ALERT_TEXT_SIZES as $size) {
        $lineHeight = $size * 1.4;
        $height = 0;
        foreach ($sections as [, $text]) {
            $height += 50 + count(wrap_text($canvas, $text, $size, 'Medium', CONTENT)) * $lineHeight + 34;
        }
        if ($top + $height - 34 <= ALERT_TEXT_BOTTOM) {
            break;
        }
    }

    $y = $top;
    foreach ($sections as [$heading, $text]) {
        if ($y + 50 + $lineHeight > ALERT_TEXT_BOTTOM) {
            return;
        }
        $canvas->text($heading, LEFT, $y, 30, 'Bold');
        $y += 50;
        $lines = wrap_text($canvas, $text, $size, 'Medium', CONTENT);
        foreach ($lines as $n => $line) {
            $lastThatFits = $y + 2 * $lineHeight > ALERT_TEXT_BOTTOM && $n < count($lines) - 1;
            $canvas->text($line . ($lastThatFits ? ' …' : ''), LEFT, $y, $size, 'Medium');
            $y += $lineHeight;
            if ($lastThatFits) {
                return;
            }
        }
        $y += 34;
    }
}
