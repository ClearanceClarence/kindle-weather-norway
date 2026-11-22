<?php

declare(strict_types=1);

/*
 * Setup notice: shown until a location has been set, on the admin page or
 * in config.php.
 */

function render_setup(array $request, array $config): string
{
    $canvas = new Canvas($config['width'], $config['height'], $config['font_dir']);
    $mid = (LEFT + RIGHT) / 2;
    $canvas->icon('sun', $mid - 130, 360, 260, 1.4);
    $canvas->text(t('Værvarsel'), $mid, 760, 110, 'Bold', INK, 'center');
    $canvas->text(t('Stedet er ikke satt opp ennå.'), $mid, 890, 44, 'Medium', GRAY, 'center');
    $canvas->text(t('Åpne denne adressen i en nettleser:'), $mid, 990, 40, 'Medium', GRAY, 'center');
    // The server's own address when it is known, without "https://" so it fits.
    $site = site_url();
    $address = $site === null ? '/admin.php' : preg_replace('#^https?://#', '', $site) . 'admin.php';
    $size = $canvas->fit($address, 44, 'Bold', CONTENT - 64);
    $width = $canvas->textWidth($address, $size, 'Bold') + 64;
    $canvas->pill($mid - $width / 2, 1034, $width, 84, INK);
    $canvas->text($address, $mid, 1077, $size, 'Bold', PAPER, 'center');
    if ($request['touch']) {
        $canvas->pillOutline(RIGHT - 52, 65, 52, 52, 3, FAINT);
        $canvas->stroke([[RIGHT - 35, 82], [RIGHT - 17, 100]], 3.5, GRAY);
        $canvas->stroke([[RIGHT - 17, 82], [RIGHT - 35, 100]], 3.5, GRAY);
    }
    return $canvas->png();
}
