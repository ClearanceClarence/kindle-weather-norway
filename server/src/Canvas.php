<?php

declare(strict_types=1);

/*
 * Canvas: the drawing surface every screen is painted on.
 *
 * It wraps PHP's GD library with the handful of operations the screens need
 * (rectangles, discs, round strokes, text, weather icons) and writes the
 * result as the exact PNG flavor the Kindle's "eips" tool accepts.
 */

// Gray levels, 0 (black) to 255 (white). The Kindle shows 16 levels, so keep
// to a few clearly different ones.
const INK   = 0;      // text and strong lines
const GRAY  = 74;     // secondary text
const LINE  = 138;    // thin dividers
const FAINT = 176;    // the close button
const PAPER = 255;    // background

// Fills used by the two-tone ("duotone") icon set.
const CLOUD_FILL = 200;
const SUN_FILL = 228;

/**
 * A small drawing surface. All coordinates are in final screen pixels; the
 * image is drawn at 2x and scaled down at the end so shapes come out smooth.
 */
final class Canvas
{
    /**
     * Which icon set icon() draws with. "outline" and "duotone" are drawn
     * by code; any other name is a folder of PNG files in $iconDir.
     * Set once per request, in render_request().
     */
    public static string $iconSet = 'outline';
    /** Typeface for all text: one entry of font_catalog(). Null = Inter from the fonts folder. */
    public static ?array $typeface = null;
    /** The folder the picture icon sets live in, one subfolder per set. */
    public static string $iconDir = '';
    /** A small line printed at the very bottom of the finished picture; empty for none. */
    public static string $stamp = '';

    /** True after invert(): the picture is white on black. */
    // The feathers on a wind arrow, as on a meteorologist's wind barb.
    private const FEATHER_MS = 2.5;        // a short feather; a long one is two of them
    private const FLAG_FEATHERS = 10;      // a filled flag stands for this many short feathers: 25 m/s
    private const FEATHER_LENGTH = 18;     // a long feather, in pixels, on an arrow of the standard length
    private const CALM_MS = 0.5;           // below this the wind rounds to 0 m/s and has no direction worth showing
    private const BARB_LENGTH = 19;        // the standard half length the feathers are measured for

    /** The smallest size fit() hands back, however little room there is. */
    private const MIN_TEXT_SIZE = 8.0;

    private bool $inverted = false;

    private \GdImage $im;
    /** How much larger than the screen the picture is drawn, before png() scales it down. */
    private int $scale = 2;
    /** @var array<int, int> gray level => GD color, allocated on first use */
    private array $colors = [];

    /**
     * @param int    $w       width of the finished picture, in screen pixels
     * @param int    $h       its height
     * @param string $fontDir the folder with the built-in typefaces
     */
    public function __construct(private int $w, private int $h, private string $fontDir)
    {
        $this->im = imagecreatetruecolor($w * $this->scale, $h * $this->scale);
        imagefilledrectangle($this->im, 0, 0, $w * $this->scale, $h * $this->scale, $this->color(PAPER));
    }

    /** The GD color for a gray level, 0 (black) to 255 (white). */
    private function color(int $gray): int
    {
        // On a true-color picture allocating a color cannot fail.
        return $this->colors[$gray] ??= (int) imagecolorallocate($this->im, $gray, $gray, $gray);
    }

    /** The font file for $weight ('Medium' or 'Bold') in the typeface in use. */
    private function font(string $weight): string
    {
        return self::$typeface[$weight] ?? $this->fontDir . '/' . FONTS['inter'][$weight];
    }

    /** A filled rectangle with its top left corner at ($x, $y). */
    public function rect(float $x, float $y, float $w, float $h, int $gray): void
    {
        $scale = $this->scale;
        imagefilledrectangle(
            $this->im,
            (int) round($x * $scale),
            (int) round($y * $scale),
            (int) round(($x + $w) * $scale) - 1,
            (int) round(($y + $h) * $scale) - 1,
            $this->color($gray)
        );
    }

    /** A filled circle of radius $r centered on ($cx, $cy). */
    public function disc(float $cx, float $cy, float $r, int $gray): void
    {
        $scale = $this->scale;
        $d = max(1, (int) round($r * 2 * $scale));
        imagefilledellipse($this->im, (int) round($cx * $scale), (int) round($cy * $scale), $d, $d, $this->color($gray));
    }

    /** Turns everything drawn so far into its negative: black paper, white ink. */
    public function invert(): void
    {
        imagefilter($this->im, IMG_FILTER_NEGATE);
        $this->inverted = !$this->inverted;
    }

    /** A filled bar with fully rounded ends; a circle when it is as wide as it is high. */
    public function pill(float $x, float $y, float $width, float $height, int $gray): void
    {
        $radius = $height / 2;
        $this->disc($x + $radius, $y + $radius, $radius, $gray);
        $this->disc($x + $width - $radius, $y + $radius, $radius, $gray);
        // The middle covers exactly the rows the round ends cover. GD draws a
        // disc one pixel taller than its diameter, and a plain rect() would
        // stop a pixel short of it, leaving a dent along the bottom edge.
        $scale = $this->scale;
        $half = intdiv(max(1, (int) round($height * $scale)), 2);
        $middle = (int) round(($y + $radius) * $scale);
        imagefilledrectangle(
            $this->im,
            (int) round(($x + $radius) * $scale),
            $middle - $half,
            (int) round(($x + $width - $radius) * $scale),
            $middle + $half,
            $this->color($gray)
        );
    }

    /** The outline of a pill, $strokeWidth thick, with $fill inside. */
    public function pillOutline(float $x, float $y, float $width, float $height, float $strokeWidth, int $gray, int $fill = PAPER): void
    {
        $this->pill($x, $y, $width, $height, $gray);
        $this->pill($x + $strokeWidth, $y + $strokeWidth, $width - 2 * $strokeWidth, $height - 2 * $strokeWidth, $fill);
    }

    /**
     * Draws a round-capped stroke through the given points by stamping discs.
     *
     * @param array<int, array{float, float}> $pts the points, each [x, y]
     */
    public function stroke(array $pts, float $strokeWidth, int $gray): void
    {
        $step = max(0.25, $strokeWidth / 6);
        $n = count($pts);
        if ($n === 1) {
            $this->disc($pts[0][0], $pts[0][1], $strokeWidth / 2, $gray);
            return;
        }
        for ($i = 0; $i < $n - 1; $i++) {
            [$x1, $y1] = $pts[$i];
            [$x2, $y2] = $pts[$i + 1];
            $len = hypot($x2 - $x1, $y2 - $y1);
            $count = max(1, (int) ceil($len / $step));
            for ($k = 0; $k <= $count; $k++) {
                $f = $k / $count;
                $this->disc($x1 + ($x2 - $x1) * $f, $y1 + ($y2 - $y1) * $f, $strokeWidth / 2, $gray);
            }
        }
    }

    /** How wide $text is at $size, in screen pixels. */
    public function textWidth(string $text, float $size, string $weight): float
    {
        $text = strtr($text, self::$typeface['replace'] ?? []);
        $b = imagettfbbox($size * $this->scale * 0.75 * (self::$typeface['scale'] ?? 1.0), 0, $this->font($weight), $text);
        return ($b[2] - $b[0]) / $this->scale;
    }

    /** Largest size up to $size at which the text fits in $maxWidth; never smaller than MIN_TEXT_SIZE. */
    public function fit(string $text, float $size, string $weight, float $maxWidth): float
    {
        $w = $this->textWidth($text, $size, $weight);
        // With no room at all the size would turn zero or negative, which FreeType refuses.
        return $w <= $maxWidth ? $size : max(self::MIN_TEXT_SIZE, floor($size * $maxWidth / $w));
    }

    /**
     * Draws text. $y is the vertical middle of capital letters and digits
     * ($valign 'middle') or the baseline ($valign 'baseline').
     *
     * @param float  $size   the text size in screen pixels, before the typeface's own size factor
     * @param string $weight 'Medium' or 'Bold'
     * @param string $align  'left', 'center' or 'right': which part of the text sits at $x
     */
    public function text(
        string $text,
        float $x,
        float $y,
        float $size,
        string $weight,
        int $gray = INK,
        string $align = 'left',
        string $valign = 'middle'
    ): void {
        $scale = $this->scale;
        $text = strtr($text, self::$typeface['replace'] ?? []);
        $pt = $size * $scale * 0.75 * (self::$typeface['scale'] ?? 1.0);
        $font = $this->font($weight);
        $b = imagettfbbox($pt, 0, $font, $text);
        $px = match ($align) {
            'right'  => $x * $scale - $b[2],
            'center' => $x * $scale - ($b[0] + $b[2]) / 2,
            default  => $x * $scale - $b[0],
        };
        $baseline = $valign === 'baseline' ? $y * $scale : ($y + 0.364 * $size) * $scale;
        imagettftext($this->im, $pt, 0, (int) round($px), (int) round($baseline), $this->color($gray), $font, $text);
    }

    // --- icons -------------------------------------------------------------
    // Icons are defined on a 24x24 grid, like the SVG icons in the design.

    /** Cloud outline. ($tx,$ty,$k) place and scale it within the icon grid. */
    private function cloud(float $x, float $y, float $u, float $strokeWidth, float $tx = 0, float $ty = 0, float $k = 1, bool $mask = false): void
    {
        $circles = [[7, 10, 4], [11.6, 8, 5.5], [16.07, 10.6, 3.5]];
        $P = fn(float $ux, float $uy) => [$x + ($tx + $ux * $k) * $u, $y + ($ty + $uy * $k) * $u];
        $half = $strokeWidth / 2;
        $passes = $mask ? [[$half + 0.9 * $u, PAPER]] : [];
        $passes[] = [$half, INK];
        $passes[] = [-$half, self::$iconSet === 'duotone' ? CLOUD_FILL : PAPER];
        foreach ($passes as [$grow, $color]) {
            foreach ($circles as [$cx, $cy, $r]) {
                [$px, $py] = $P($cx, $cy);
                $this->disc($px, $py, $r * $k * $u + $grow, $color);
            }
            [$x1, $y1] = $P(7, 8);
            [$x2, $y2] = $P(16.07, 14);
            $this->rect($x1, $y1, $x2 - $x1, $y2 - $y1 + $grow, $color);
        }
    }

    /** A black ring with $fill inside; $r is the radius to the middle of the stroke. */
    private function ring(float $cx, float $cy, float $r, float $strokeWidth, int $fill = PAPER): void
    {
        $this->disc($cx, $cy, $r + $strokeWidth / 2, INK);
        $this->disc($cx, $cy, $r - $strokeWidth / 2, $fill);
    }

    /** A sun: a ring of radius $r with eight rays running from $rayIn to $rayOut from the center. */
    private function sunAt(float $cx, float $cy, float $r, float $rayIn, float $rayOut, float $strokeWidth): void
    {
        $this->ring($cx, $cy, $r, $strokeWidth, self::$iconSet === 'duotone' ? SUN_FILL : PAPER);
        for ($i = 0; $i < 8; $i++) {
            $a = $i * M_PI / 4;
            $this->stroke([
                [$cx + cos($a) * $rayIn, $cy + sin($a) * $rayIn],
                [$cx + cos($a) * $rayOut, $cy + sin($a) * $rayOut],
            ], $strokeWidth, INK);
        }
    }

    /** A crescent moon of radius $r, with a gray inside in the two-tone icon set. */
    private function moonAt(float $cx, float $cy, float $r): void
    {
        $bx = $cx + $r * 0.45;
        $by = $cy - $r * 0.35;
        $this->crescent($cx, $cy, $r, $bx, $by, $r * 0.88, INK);
        if (self::$iconSet === 'duotone') {
            $t = $r * 0.14;
            $this->crescent($cx, $cy, $r - $t, $bx, $by, $r * 0.88 + $t, CLOUD_FILL);
        }
    }

    /**
     * Fills the part of disc A (center $ax,$ay, radius $ar) that lies outside
     * disc B, one thin row at a time.
     */
    private function crescent(float $ax, float $ay, float $ar, float $bx, float $by, float $br, int $gray): void
    {
        for ($y = $ay - $ar; $y <= $ay + $ar; $y += 0.5) {
            $a = $ar * $ar - ($y - $ay) ** 2;
            if ($a <= 0) {
                continue;
            }
            $a1 = $ax - sqrt($a);
            $a2 = $ax + sqrt($a);
            $b = $br * $br - ($y - $by) ** 2;
            if ($b <= 0) {
                $this->rect($a1, $y, $a2 - $a1, 0.5, $gray);
                continue;
            }
            // B covers the span [$b1, $b2] of this row; draw what is left of A on either side.
            $b1 = $bx - sqrt($b);
            $b2 = $bx + sqrt($b);
            if ($b1 > $a1) {
                $this->rect($a1, $y, min($a2, $b1) - $a1, 0.5, $gray);
            }
            if ($b2 < $a2) {
                $this->rect(max($a1, $b2), $y, $a2 - max($a1, $b2), 0.5, $gray);
            }
        }
    }

    /**
     * Draws an icon from a PNG file of the current icon set. Returns false
     * when the set has no file for it, so the caller can draw it by code.
     */
    private function bitmapIcon(string $kind, string $code, float $x, float $y, float $size): bool
    {
        static $cache = [];
        foreach ([$code, $kind] as $name) {
            if ($name === '' || !preg_match('/^[a-z_]+$/', $name)) {
                continue;
            }
            $file = self::$iconDir . '/' . self::$iconSet . '/' . $name . '.png';
            $cache[$file] ??= is_file($file) ? @imagecreatefrompng($file) : false;
            if ($cache[$file] === false) {
                continue;
            }
            $scale = $this->scale;
            imagealphablending($this->im, true);
            imagecopyresampled(
                $this->im,
                $cache[$file],
                (int) round($x * $scale),
                (int) round($y * $scale),
                0,
                0,
                (int) round($size * $scale),
                (int) round($size * $scale),
                imagesx($cache[$file]),
                imagesy($cache[$file])
            );
            return true;
        }
        return false;
    }

    /**
     * Draws a weather icon in the current icon set.
     *
     * $icon is what parse_symbol() returns as 'icon': the kind of weather,
     * optionally followed by ":" and MET's own symbol code, for example
     * "rain:lightrainshowers_day". Sets with an icon per code use the code;
     * the others use the kind. $strokeWidth is the stroke width in icon-grid units
     * and only matters for the sets drawn by code.
     */
    public function icon(string $icon, float $x, float $y, float $size, float $strokeWidth): void
    {
        [$kind, $code] = array_pad(explode(':', $icon, 2), 2, '');
        $drawnByCode = in_array(self::$iconSet, ['outline', 'duotone'], true);
        // "offline" is an interface icon, not weather, so it is always drawn by code.
        if (!$drawnByCode && $kind !== 'offline' && $this->bitmapIcon($kind, $code, $x, $y, $size)) {
            return;
        }
        $u = $size / 24;
        $w = $strokeWidth * $u;
        $P = fn(float $ux, float $uy) => [$x + $ux * $u, $y + $uy * $u];
        $lines = function (array $segments) use ($P, $w): void {
            foreach ($segments as $seg) {
                $this->stroke(array_map(fn($p) => $P($p[0], $p[1]), $seg), $w, INK);
            }
        };
        $dots = function (array $points) use ($P, $w): void {
            foreach ($points as $p) {
                [$px, $py] = $P($p[0], $p[1]);
                $this->disc($px, $py, $w * 0.75, INK);
            }
        };

        switch ($kind) {
            case 'sun':
                [$cx, $cy] = $P(12, 12);
                $this->sunAt($cx, $cy, 4 * $u, 7 * $u, 9 * $u, $w);
                break;
            case 'moon':
                [$cx, $cy] = $P(11.5, 12.5);
                $this->moonAt($cx, $cy, 7.5 * $u);
                break;
            case 'partly':
                [$cx, $cy] = $P(8.5, 8.5);
                $this->sunAt($cx, $cy, 3 * $u, 5.2 * $u, 6.6 * $u, $w);
                $this->cloud($x, $y, $u, $w, 5.7, 8.1, 0.78, true);
                break;
            case 'partly_night':
                [$cx, $cy] = $P(8.5, 8.5);
                $this->moonAt($cx, $cy, 5 * $u);
                $this->cloud($x, $y, $u, $w, 5.7, 8.1, 0.78, true);
                break;
            case 'cloud':
                $this->cloud($x, $y, $u, $w, 0, 3.5);
                break;
            case 'rain':
                $this->cloud($x, $y, $u, $w);
                $lines([[[8, 17], [8, 20]], [[12, 17], [12, 21]], [[16, 17], [16, 20]]]);
                break;
            case 'sleet':
                $this->cloud($x, $y, $u, $w);
                $lines([[[8, 17], [8, 20]], [[16, 17], [16, 20]]]);
                $dots([[12, 19.5]]);
                break;
            case 'snow':
                $this->cloud($x, $y, $u, $w);
                $dots([[8, 18], [12, 20], [16, 18]]);
                break;
            case 'thunder':
                $this->cloud($x, $y, $u, $w);
                $lines([[[13, 16], [10.5, 19.3], [13.2, 19.3], [11, 22.6]]]);
                break;
            case 'fog':
                $lines([[[4, 8], [20, 8]], [[6, 12], [18, 12]], [[4, 16], [20, 16]]]);
                break;
            case 'offline':
                foreach ([13.5, 8.8, 4.2] as $r) {
                    $arc = [];
                    for ($a = -138; $a <= -42; $a += 3) {
                        $arc[] = $P(12 + cos(deg2rad($a)) * $r, 19 + sin(deg2rad($a)) * $r);
                    }
                    $this->stroke($arc, $w, INK);
                }
                $dots([[12, 19.4]]);
                // Slash with a paper-colored halo so it reads against the arcs.
                $slash = [$P(4.5, 3.5), $P(19.5, 20.5)];
                $this->stroke($slash, $w * 2.6, PAPER);
                $this->stroke($slash, $w, INK);
                break;
        }
    }

    /**
     * A filled polygon.
     *
     * @param array<int, array{float, float}> $pts the corners, each [x, y]
     */
    public function polygon(array $pts, int $gray): void
    {
        $flat = [];
        foreach ($pts as [$px, $py]) {
            $flat[] = (int) round($px * $this->scale);
            $flat[] = (int) round($py * $this->scale);
        }
        imagefilledpolygon($this->im, $flat, $this->color($gray));
    }

    /**
     * Draws a picture file (PNG) into the box at ($x,$y), $w wide and $h
     * high. Transparent parts let what is already drawn show through.
     *
     * @return bool false when the file is missing or cannot be read
     */
    public function image(string $file, float $x, float $y, float $w, float $h): bool
    {
        $picture = is_file($file) ? @imagecreatefrompng($file) : false;
        if ($picture === false) {
            return false;
        }
        $scale = $this->scale;
        imagealphablending($this->im, true);
        imagecopyresampled(
            $this->im,
            $picture,
            (int) round($x * $scale),
            (int) round($y * $scale),
            0,
            0,
            (int) round($w * $scale),
            (int) round($h * $scale),
            imagesx($picture),
            imagesy($picture)
        );
        return true;
    }

    /**
     * An aircraft seen from above, pointing the way it flies. $size is half
     * its length, $track the direction (0 = north, clockwise). $kind is one
     * of the keys of AIRCRAFT: families of real aircraft, each in its true
     * proportions (wingspan to length, where the wing sits, where the
     * engines are).
     */
    public function plane(float $cx, float $cy, float $size, float $track, int $gray = INK, string $kind = 'a320'): void
    {
        [$pieces, $blades] = $this->planePieces($cx, $cy, $size, $track, $kind);
        foreach ($pieces as $piece) {
            $this->polygon($piece, $gray);
        }
        foreach ($blades as $blade) {
            $this->stroke($blade, max(3.5, $size * 0.2), $gray);
        }
    }

    /** A white edge around where plane() draws, to keep an aircraft clear of the map under it. */
    public function planeEdge(float $cx, float $cy, float $size, float $track, string $kind): void
    {
        [$pieces, $blades] = $this->planePieces($cx, $cy, $size, $track, $kind);
        foreach ($pieces as $piece) {
            $this->stroke(array_merge($piece, [$piece[0]]), 6, PAPER);
        }
        foreach ($blades as $blade) {
            $this->stroke($blade, max(3.5, $size * 0.2) + 5, PAPER);
        }
    }

    /** How far from its center plane() draws for $kind, as a multiple of $size: 1 or more. */
    public static function planeReach(string $kind): float
    {
        $measurements = self::AIRCRAFT[$kind] ?? self::AIRCRAFT['a320'];
        $reach = $measurements['blades'] ?? 1.0;
        foreach (self::aircraftHalf($measurements) as $outline) {
            foreach ($outline as [$x, $y]) {
                $reach = max($reach, hypot($x, $y));
            }
        }
        return $reach;
    }

    // Measurements of each aircraft family. The half length is 1 (nose at
    // y = -1, tail at y = 1) and x is measured from the centerline.
    //   r        half the fuselage width
    //   nose     how long the nose takes to reach full width
    //   wing     [leading edge at the root, half span, leading edge at the tip, chord at the tip, trailing edge at the root]
    //   kink     where the trailing edge bends, on swept wings
    //   tail     the tailplane, as [leading edge at the root, half span, leading edge at the tip, chord at the tip]
    //   taper    how much of its width the fuselage keeps at the tailplane (default 0.72)
    //   engines  pods on the wing, each [center x, front, length, width]; with "prop", half the propeller's width
    //   rear     pods beside the rear fuselage, as [front, length, width]
    //   noseprop half the width of a propeller on the nose
    //   body     an outline given directly, for shapes the measurements cannot describe
    //   blades   the length of a helicopter's four rotor blades
    private const AIRCRAFT = [
        'a320'    => ['r' => 0.105, 'nose' => 0.2, 'wing' => [-0.28, 0.95, 0.2, 0.09, 0.2], 'kink' => [0.36, 0.17], 'tail' => [0.72, 0.36, 0.9, 0.07], 'engines' => [[0.31, -0.37, 0.3, 0.12]]],
        'b737'    => ['r' => 0.095, 'nose' => 0.16, 'wing' => [-0.25, 0.91, 0.25, 0.08, 0.22], 'kink' => [0.33, 0.2], 'tail' => [0.72, 0.37, 0.9, 0.07], 'engines' => [[0.25, -0.4, 0.3, 0.11]]],
        'wide2'   => ['r' => 0.09, 'nose' => 0.15, 'wing' => [-0.3, 0.97, 0.3, 0.05, 0.17], 'kink' => [0.38, 0.14], 'tail' => [0.74, 0.33, 0.92, 0.06], 'engines' => [[0.3, -0.42, 0.32, 0.13]]],
        'wide4'   => ['r' => 0.085, 'nose' => 0.15, 'wing' => [-0.34, 0.9, 0.34, 0.08, 0.2], 'kink' => [0.36, 0.17], 'tail' => [0.74, 0.34, 0.93, 0.06], 'engines' => [[0.3, -0.42, 0.3, 0.1], [0.57, -0.2, 0.3, 0.1]]],
        'ejet'    => ['r' => 0.085, 'nose' => 0.18, 'wing' => [-0.2, 0.8, 0.2, 0.08, 0.18], 'kink' => [0.3, 0.15], 'tail' => [0.72, 0.33, 0.9, 0.07], 'engines' => [[0.26, -0.32, 0.28, 0.11]]],
        'rearjet' => ['r' => 0.075, 'nose' => 0.16, 'wing' => [-0.02, 0.69, 0.3, 0.08, 0.26], 'tail' => [0.82, 0.3, 0.93, 0.06], 'rear' => [0.44, 0.28, 0.12]],
        'bizjet'  => ['r' => 0.09, 'nose' => 0.22, 'wing' => [-0.06, 0.95, 0.2, 0.09, 0.22], 'tail' => [0.8, 0.36, 0.9, 0.08], 'rear' => [0.36, 0.28, 0.13]],
        'atr'     => ['r' => 0.105, 'nose' => 0.18, 'wing' => [-0.2, 1.0, -0.15, 0.08, -0.02], 'tail' => [0.76, 0.27, 0.86, 0.07], 'engines' => [[0.32, -0.38, 0.44, 0.11]], 'prop' => 0.15],
        'dash8'   => ['r' => 0.082, 'nose' => 0.16, 'wing' => [-0.12, 0.87, -0.08, 0.06, 0.02], 'tail' => [0.8, 0.26, 0.88, 0.06], 'engines' => [[0.245, -0.32, 0.56, 0.09]], 'prop' => 0.14],
        'kingair' => ['r' => 0.1, 'nose' => 0.24, 'wing' => [-0.2, 1.2, -0.1, 0.09, 0.08], 'tail' => [0.78, 0.42, 0.88, 0.08], 'engines' => [[0.36, -0.44, 0.5, 0.12]], 'prop' => 0.17],
        'c130'    => ['r' => 0.14, 'nose' => 0.16, 'wing' => [-0.3, 1.36, -0.22, 0.12, -0.02], 'tail' => [0.7, 0.55, 0.8, 0.12], 'engines' => [[0.38, -0.48, 0.44, 0.1], [0.77, -0.44, 0.4, 0.1]], 'prop' => 0.17],
        'cessna'  => ['r' => 0.13, 'nose' => 0.2, 'wing' => [-0.5, 1.33, -0.47, 0.27, -0.17], 'taper' => 0.45, 'tail' => [0.7, 0.45, 0.72, 0.2], 'noseprop' => 0.34],
        'fighter' => ['body' => [[0, -1], [0.04, -0.9], [0.08, -0.6], [0.15, -0.36], [0.17, -0.14], [0.68, 0.3], [0.68, 0.42], [0.2, 0.5], [0.2, 0.6], [0.5, 0.85], [0.5, 0.98], [0.14, 0.9], [0.1, 1], [0, 0.95]]],
        'heli'    => ['body' => [[0, -0.62], [0.16, -0.54], [0.25, -0.34], [0.25, -0.02], [0.16, 0.18], [0.08, 0.28], [0.065, 0.8], [0.28, 0.82], [0.28, 0.95], [0, 1]], 'blades' => 1.05],
    ];

    /**
     * The right half of an aircraft as outlines: the body first, then its
     * engines and propellers. The left half is the mirror image.
     *
     * @param array<string, mixed> $m one entry of AIRCRAFT
     * @return list<list<array{float, float}>>
     */
    private static function aircraftHalf(array $m): array
    {
        if (isset($m['body'])) {
            return [$m['body']];
        }
        $r = $m['r'];
        [$wingFront, $span, $tipFront, $tipChord, $wingBack] = $m['wing'];
        [$tailFront, $tailSpan, $tailTipFront, $tailTipChord] = $m['tail'];
        $body = [[0, -1], [$r * 0.45, -1 + $m['nose'] * 0.12], [$r * 0.82, -1 + $m['nose'] * 0.45], [$r, -1 + $m['nose']], [$r, $wingFront]];
        array_push($body, [$span * 0.985, $tipFront], [$span, $tipFront + 0.025], [$span, $tipFront + $tipChord]);
        if (isset($m['kink'])) {
            $body[] = $m['kink'];
        }
        $tailBack = min(0.975, $tailTipFront + $tailTipChord + 0.01);
        array_push(
            $body,
            [$r, $wingBack],
            [$r, $tailFront - 0.14],
            [$r * ($m['taper'] ?? 0.72), $tailFront],
            [$tailSpan, $tailTipFront],
            [$tailSpan, $tailTipFront + $tailTipChord],
            [$r * 0.6, $tailBack],
            [$r * 0.3, 0.99],
            [0, 1]
        );

        $half = [$body];
        foreach ($m['engines'] ?? [] as [$x, $front, $length, $width]) {
            $half[] = [[$x - $width / 2, $front + 0.04], [$x - $width / 4, $front], [$x + $width / 4, $front], [$x + $width / 2, $front + 0.04], [$x + $width / 2, $front + $length], [$x - $width / 2, $front + $length]];
            if (isset($m['prop'])) {
                $half[] = [[$x - $m['prop'], $front - 0.055], [$x + $m['prop'], $front - 0.055], [$x + $m['prop'], $front - 0.012], [$x - $m['prop'], $front - 0.012]];
            }
        }
        if (isset($m['rear'])) {
            [$front, $length, $width] = $m['rear'];
            $half[] = [[$r, $front + 0.03], [$r + $width / 2, $front], [$r + $width, $front + 0.04], [$r + $width, $front + $length - 0.03], [$r + $width / 2, $front + $length], [$r, $front + $length - 0.02]];
        }
        if (isset($m['noseprop'])) {
            $half[] = [[0, -1.04], [$m['noseprop'], -1.04], [$m['noseprop'], -0.975], [0, -0.975]];
        }
        return $half;
    }

    /**
     * Where plane() draws, in pixels: the filled outlines, and a
     * helicopter's rotor blades as lines.
     *
     * @return array{list<list<array{float, float}>>, list<list<array{float, float}>>}
     */
    private function planePieces(float $cx, float $cy, float $size, float $track, string $kind): array
    {
        $measurements = self::AIRCRAFT[$kind] ?? self::AIRCRAFT['a320'];
        $angle = deg2rad($track);
        $place = function (array $points) use ($cx, $cy, $size, $angle): array {
            $placed = [];
            foreach ($points as [$x, $y]) {
                $placed[] = [$cx + ($x * cos($angle) - $y * sin($angle)) * $size, $cy + ($x * sin($angle) + $y * cos($angle)) * $size];
            }
            return $placed;
        };

        $pieces = [];
        foreach (self::aircraftHalf($measurements) as $n => $outline) {
            if ($n === 0) {
                // The body: both halves as one outline.
                foreach (array_reverse($outline) as [$x, $y]) {
                    if ((float) $x !== 0.0) {
                        $outline[] = [-$x, $y];
                    }
                }
                $pieces[] = $place($outline);
                continue;
            }
            $pieces[] = $place($outline);
            $pieces[] = $place(array_map(fn(array $point) => [-$point[0], $point[1]], $outline));
        }

        $blades = [];
        foreach (isset($measurements['blades']) ? [45, 135, 225, 315] : [] as $degrees) {
            $reach = $measurements['blades'];
            $blades[] = $place([[0, -0.2], [sin(deg2rad($degrees)) * $reach, -0.2 - cos(deg2rad($degrees)) * $reach]]);
        }
        return [$pieces, $blades];
    }

    /** A four-pointed star with a small companion: the mark for the aurora notice. */
    public function sparkle(float $cx, float $cy, float $r, int $gray): void
    {
        foreach ([[$cx - 4, $cy + 2, $r], [$cx + $r * 0.72, $cy - $r * 0.62, $r * 0.42]] as [$x, $y, $size]) {
            $pts = [];
            for ($i = 0; $i < 8; $i++) {
                $d = $i % 2 === 0 ? $size : $size * 0.3;
                $pts[] = [$x + sin($i * M_PI / 4) * $d, $y - cos($i * M_PI / 4) * $d];
            }
            $this->polygon($pts, $gray);
        }
    }

    /**
     * Wind arrow with feathers for the strength, centered on ($cx,$cy) and
     * pointing the way the wind blows. The feathers sit at the tail, as on a
     * wind barb: a short one for every 2.5 m/s, a long one for 5, a filled
     * flag for 25. A light breeze is a bare arrow, and a wind that shows as 0 a small ring.
     *
     * @param float $len     half the arrow's length
     * @param float $fromDeg where the wind comes from
     * @param float $speed   the wind speed in m/s, whatever unit the screens show
     */
    public function barb(float $cx, float $cy, float $len, float $fromDeg, float $speed): void
    {
        $k = $len / self::BARB_LENGTH;                      // every measure below is for the standard length
        $feathers = (int) round($speed / self::FEATHER_MS);
        // A ring only when the wind shows as 0; a light breeze keeps its direction as a bare arrow.
        if ($speed < self::CALM_MS) {
            $this->disc($cx, $cy, 9 * $k, INK);
            $this->disc($cx, $cy, 5 * $k, PAPER);
            return;
        }
        $b = deg2rad($fromDeg + 180);
        $along = [sin($b), -cos($b)];
        $side = [-$along[1], $along[0]];
        $tail = [$cx - $along[0] * $len, $cy - $along[1] * $len];
        $head = [$cx + $along[0] * $len, $cy + $along[1] * $len];
        // A point $forward along the shaft from the tail and $out to the side; a feather leans back a little.
        $at = fn(float $forward, float $out = 0): array => [
            $tail[0] + ($along[0] * ($forward - $out * 0.45) + $side[0] * $out) * $k,
            $tail[1] + ($along[1] * ($forward - $out * 0.45) + $side[1] * $out) * $k,
        ];
        $stroke = max(3.0, 3.3 * $k);
        $this->stroke([$tail, $head], $stroke, INK);
        $this->polygon([
            $head,
            [$head[0] - ($along[0] * 13 - $side[0] * 7) * $k, $head[1] - ($along[1] * 13 - $side[1] * 7) * $k],
            [$head[0] - ($along[0] * 13 + $side[0] * 7) * $k, $head[1] - ($along[1] * 13 + $side[1] * 7) * $k],
        ], INK);
        // The feathers lean back, so the first one starts a little in: its tip then ends level with the tail.
        $first = self::FEATHER_LENGTH * 0.45;
        $position = $first;
        for ($flags = intdiv($feathers, self::FLAG_FEATHERS); $flags > 0; $flags--) {
            $this->polygon([$at($position), $at($position, self::FEATHER_LENGTH), $at($position + 9)], INK);
            $position += 12;
        }
        $feathers %= self::FLAG_FEATHERS;
        for ($long = intdiv($feathers, 2); $long > 0; $long--) {
            $this->stroke([$at($position), $at($position, self::FEATHER_LENGTH)], $stroke, INK);
            $position += 7;
        }
        if ($feathers % 2 === 1) {
            // A lone short feather sits a step in from the end, so it is not mistaken for a long one.
            $position = $position === $first ? $first + 6 : $position;
            $this->stroke([$at($position), $at($position, self::FEATHER_LENGTH / 2)], $stroke, INK);
        }
    }

    /**
     * Wind pointer: a solid dart that points the way the wind is blowing.
     * $len is half its length; $fromDeg is where the wind comes from (0 = north).
     */
    public function pointer(float $cx, float $cy, float $len, float $fromDeg, int $gray = INK): void
    {
        $b = deg2rad($fromDeg + 180);
        $dx = sin($b);
        $dy = -cos($b);
        $w = $len * 0.6;                       // half the width at the tail
        $tail = [$cx - $dx * $len, $cy - $dy * $len];
        $this->polygon([
            [$cx + $dx * $len, $cy + $dy * $len],
            [$tail[0] - $dy * $w, $tail[1] + $dx * $w],
            [$cx - $dx * $len * 0.38, $cy - $dy * $len * 0.38],      // the notch in the tail
            [$tail[0] + $dy * $w, $tail[1] - $dx * $w],
        ], $gray);
    }

    /**
     * Wind arrow centered on ($cx,$cy), pointing the way the wind blows.
     * $len is half its length; $fromDeg is where the wind comes from.
     */
    public function arrow(float $cx, float $cy, float $len, float $fromDeg, float $strokeWidth): void
    {
        $b = deg2rad($fromDeg + 180);
        $dx = sin($b);
        $dy = -cos($b);
        $head = $len * 0.68;
        $tip = [$cx + $dx * $len, $cy + $dy * $len];
        $base = [$cx + $dx * ($len - $head), $cy + $dy * ($len - $head)];
        $this->stroke([[$cx - $dx * $len, $cy - $dy * $len], $base], $strokeWidth, INK);
        $half = $head * 0.62;
        $this->polygon([
            $tip,
            [$base[0] - $dy * $half, $base[1] + $dx * $half],
            [$base[0] + $dy * $half, $base[1] - $dx * $half],
        ], INK);
    }

    /**
     * Moon phase as a flat drawing: $lit is the part the sun shines on, $dark
     * the rest of the disc. $f is 0 at new moon and 0.5 at full moon.
     */
    public function moon(float $cx, float $cy, float $r, float $f, int $lit = PAPER, int $dark = INK): void
    {
        $this->disc($cx, $cy, $r, $dark);
        $inner = $r - 2.5;
        $waxing = $f < 0.5;
        $k = cos(2 * M_PI * ($waxing ? $f : 1 - $f));     // 1 = none lit, -1 = all lit
        for ($y = -$inner; $y <= $inner; $y += 0.5) {
            $w = sqrt(max(0, $inner * $inner - $y * $y));
            $edge = $w * $k;
            // Waxing moons are lit on the right, waning moons on the left.
            [$x1, $x2] = $waxing ? [$edge, $w] : [-$w, -$edge];
            if ($x2 - $x1 > 0.3) {
                $this->rect($cx + $x1, $cy + $y, $x2 - $x1, 0.5, $lit);
            }
        }
    }

    /** Warning triangle with an exclamation mark. */
    public function warning(float $x, float $y, float $size, int $fg, int $bg): void
    {
        $h = $size * 0.88;
        $this->polygon([[$x + $size / 2, $y], [$x + $size, $y + $h], [$x, $y + $h]], $fg);
        $this->stroke([[$x + $size / 2, $y + $h * 0.38], [$x + $size / 2, $y + $h * 0.62]], $size * 0.11, $bg);
        $this->disc($x + $size / 2, $y + $h * 0.80, $size * 0.065, $bg);
    }

    /** Battery icon, 53x30 px, $level 0-100. */
    public function battery(float $x, float $y, int $level): void
    {
        $k = 53 / 28;
        $this->rect($x, $y, 24 * $k, 16 * $k, GRAY);
        $this->rect($x + 2 * $k, $y + 2 * $k, 20 * $k, 12 * $k, PAPER);
        $this->rect($x + 25 * $k, $y + 5 * $k, 2 * $k, 6 * $k, GRAY);
        $fill = 16 * $k * max(0, min(100, $level)) / 100;
        $this->rect($x + 4 * $k, $y + 4 * $k, $fill, 8 * $k, GRAY);
    }

    /** Scales down and encodes as an 8-bit grayscale PNG (no alpha), as eips expects. */
    public function png(): string
    {
        if (self::$stamp !== '') {
            $this->text(self::$stamp, $this->w / 2, $this->h - 19, 20, 'Medium', $this->inverted ? 150 : GRAY, 'center');
        }
        $out = imagecreatetruecolor($this->w, $this->h);
        imagecopyresampled($out, $this->im, 0, 0, 0, 0, $this->w, $this->h, $this->w * $this->scale, $this->h * $this->scale);
        $raw = '';
        for ($y = 0; $y < $this->h; $y++) {
            $row = "\0";
            for ($x = 0; $x < $this->w; $x++) {
                $row .= chr((imagecolorat($out, $x, $y) >> 8) & 0xFF);
            }
            $raw .= $row;
        }
        $chunk = fn(string $type, string $data) => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
        return "\x89PNG\r\n\x1a\n"
            . $chunk('IHDR', pack('NNCCCCC', $this->w, $this->h, 8, 0, 0, 0, 0))
            . $chunk('IDAT', gzcompress($raw, 6))
            . $chunk('IEND', '');
    }
}
