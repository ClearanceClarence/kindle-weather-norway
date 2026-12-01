<?php

declare(strict_types=1);

/*
 * Language: Norwegian or English.
 *
 * The screens are written in Norwegian in the code. t() hands a text back
 * unchanged for Norwegian and looks it up in lang/en.php for English. Texts
 * that are put together from pieces ("Føles som " . $temp) are translated
 * piece by piece, so the pieces in lang/en.php keep their spaces.
 *
 * The admin page is translated differently: see lang/admin.en.php.
 */

const LANGUAGES = ['no' => 'Norsk', 'en' => 'English'];

/** The language in use: 'no' or 'en'. Give a value to set it. */
function language(?string $set = null): string
{
    static $language = 'no';
    if ($set !== null && isset(LANGUAGES[$set])) {
        $language = $set;
    }
    return $language;
}

// Ready-made date formats offered on the admin page, beside the usual one
// for the language and a field for writing one's own.
const DATE_PRESETS = ['l, M j', 'l j. F Y', 'D d.m.Y', 'D m/d/Y', 'D Y-m-d'];
const DATE_FORMAT_MAX = 40;
// Full month names per language. They are not looked up with t(): several
// Norwegian ones are spelled like the short names, which translate differently.
const MONTHS_FULL = [
    'no' => ['januar', 'februar', 'mars', 'april', 'mai', 'juni', 'juli', 'august', 'september', 'oktober', 'november', 'desember'],
    'en' => ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'],
];

// The clock on the screens: name => label on the admin page.
const CLOCKS = ['24' => '24 timer', '12' => '12 timer (am/pm)'];

/** The clock in use: '24' or '12'. Give a value to set it; load_config() does. */
function clock_style(?string $set = null): string
{
    static $clock = '24';
    if ($set !== null && isset(CLOCKS[$set])) {
        $clock = $set;
    }
    return $clock;
}

/** A time of day: "14:05", or "2:05 pm" with the 12-hour clock. */
function clock_time(int $time): string
{
    return date(clock_style() === '12' ? 'g:i a' : 'H:i', $time);
}

/** The hour alone, for axes and columns: "14", or "2 pm" with the 12-hour clock. */
function clock_hour(int $time): string
{
    return date(clock_style() === '12' ? 'g a' : 'H', $time);
}

/** A time split for large type: ["2:05", "pm"]; the second part is empty with the 24-hour clock. */
function clock_parts(int $time): array
{
    return clock_style() === '12' ? [date('g:i', $time), date('a', $time)] : [date('H:i', $time), ''];
}

/** A time the Kindle sent as "HH:MM", shown in the clock in use. Anything else comes back unchanged. */
function clock_text(string $hoursMinutes): string
{
    if (!preg_match('/^(\d{1,2}):(\d{2})$/', $hoursMinutes, $match) || (int) $match[1] > 23 || (int) $match[2] > 59) {
        return $hoursMinutes;
    }
    return clock_time(mktime((int) $match[1], (int) $match[2], 0));
}

/** A text in the language in use. Texts without an English version stay as they are. */
function t(string $text): string
{
    if (language() === 'no') {
        return $text;
    }
    static $english = null;
    $english ??= require __DIR__ . '/lang/en.php';
    return $english[$text] ?? $text;
}

/**
 * The date at the top of the screens. With no format set it is written the
 * usual way for the language: "Mandag 30. nov." or "Monday 30 Nov". Otherwise
 * $format is a PHP date() format, as in WordPress: "l j. F Y", "D d.m.Y".
 */
function date_text(int $time, ?string $format = null): string
{
    $format ??= date_pattern();
    if ($format !== '') {
        return format_date($format, $time);
    }
    $weekday = t(WEEKDAYS[(int) date('w', $time)]);
    $month = t(MONTHS[(int) date('n', $time) - 1]);
    return $weekday . ' ' . date('j', $time) . (language() === 'no' ? '. ' : ' ') . $month;
}

/**
 * Like PHP's date(), but with the weekday and month names in the language in
 * use (l, D, F and M). A backslash keeps the next character as it is.
 */
function format_date(string $format, int $time): string
{
    $weekday = (int) date('w', $time);
    $month = (int) date('n', $time) - 1;
    $text = '';
    $length = strlen($format);
    for ($i = 0; $i < $length; $i++) {
        $character = $format[$i];
        if ($character === '\\') {
            $i++;
            $text .= $format[$i] ?? '';
            continue;
        }
        $text .= match ($character) {
            'l'     => t(WEEKDAYS[$weekday]),
            'D'     => short_weekday($weekday),
            'F'     => MONTHS_FULL[language()][$month],
            'M'     => t(MONTHS[$month]),
            default => ctype_alpha($character) ? date($character, $time) : $character,
        };
    }
    return $text;
}

/** The short weekday as it reads at the start of a line: "ons." becomes "Ons". */
function short_weekday(int $weekday): string
{
    $short = rtrim(t(WEEKDAYS_SHORT[$weekday]), '.');
    return mb_strtoupper(mb_substr($short, 0, 1)) . mb_substr($short, 1);
}

/** The date format in use; an empty string means the usual one for the language. Give a value to set it; load_config() does. */
function date_pattern(?string $set = null): string
{
    static $format = '';
    if ($set !== null) {
        $format = $set;
    }
    return $format;
}

/**
 * A day's date in few characters, for the rows of the week: "1." by default.
 * With a date format of the owner's own it follows that format's order and
 * separator: "12/1" when the month comes first, "1.12." or "1/12" otherwise.
 */
function short_date(int $time): string
{
    $format = date_pattern();
    $dayAt = strcspn($format, 'jd');
    $monthAt = strcspn($format, 'nmMF');
    if ($format === '' || $dayAt === strlen($format) || $monthAt === strlen($format)) {
        return date('j', $time) . '.';
    }
    if ($monthAt < $dayAt) {
        return date('n/j', $time);
    }
    return str_contains($format, '/') ? date('j/n', $time) : date('j.n.', $time);
}

/** The decimal mark: a comma in Norwegian, a point in English. */
function decimal_mark(): string
{
    return language() === 'no' ? ',' : '.';
}

/** A whole number with thousands separated: "10 400" or "10,400". */
function thousands(int $number): string
{
    return number_format($number, 0, '', language() === 'no' ? ' ' : ',');
}

/**
 * Turns the finished admin page into English, using lang/admin.en.php:
 * whole texts between tags, the texts of a few attributes, and quoted
 * texts in the page's script. Anything not listed there is left as it is.
 */
function translate_admin_page(string $html): string
{
    if (language() === 'no') {
        return $html;
    }
    $english = require __DIR__ . '/lang/admin.en.php';
    $text = $english['text'];

    // The script first: its quoted texts are swapped as they stand.
    $html = preg_replace_callback(
        '~<script\b[^>]*>.*?</script>~s',
        fn(array $match) => strtr($match[0], $english['script']),
        $html
    ) ?? $html;

    // Texts between tags, keeping the spaces around them.
    $html = preg_replace_callback(
        '~>([^<>]+)<~',
        function (array $match) use ($text): string {
            $trimmed = trim($match[1]);
            if ($trimmed === '' || !isset($text[$trimmed])) {
                return $match[0];
            }
            return '>' . str_replace($trimmed, htmlspecialchars($text[$trimmed], ENT_NOQUOTES), $match[1]) . '<';
        },
        $html
    ) ?? $html;

    // Attributes that hold text for the reader.
    return preg_replace_callback(
        '~\b(placeholder|aria-label|alt|title)="([^"]*)"~',
        fn(array $match) => isset($text[$match[2]]) ? $match[1] . '="' . htmlspecialchars($text[$match[2]]) . '"' : $match[0],
        $html
    ) ?? $html;
}
