<?php

declare(strict_types=1);

/*
 * Kindle weather display: admin page.
 *
 * A password-protected page for changing the settings: location, language
 * and units, typeface, icon set, tabs, how the Kindle refreshes, and the
 * flight, bus and waste screens. Settings are saved to data/store.php
 * (see src/settings.php) and take effect on the Kindle's next refresh.
 *
 * First visit: you choose a password. After that the page asks for it.
 * Five wrong passwords lock the page for 15 minutes.
 */

// Say so plainly on a PHP that is too old, instead of failing with a blank page.
if (PHP_VERSION_ID < 80100) {
    header('Content-Type: text/plain; charset=utf-8');
    exit('Værvarsel trenger PHP 8.1 eller nyere. Denne serveren har PHP ' . PHP_VERSION . ".\n");
}

require __DIR__ . '/src/bootstrap.php';

const MIN_PASSWORD_LENGTH = 10;
const MAX_FAILURES = 5;
const LOCK_SECONDS = 900;

$config = load_config(__DIR__);
$store = load_store(__DIR__);

session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Strict',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_name('kindle_weather_admin');
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

/** Escapes text for HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Stores a message for the next page view and reloads the page. */
function redirect_with(string $type, string $message): never
{
    $_SESSION['flash'] = [$type, $message];
    header('Location: admin.php');
    exit;
}

$loggedIn = !empty($_SESSION['admin']) && $store['password_hash'] !== '';
$needsPassword = $store['password_hash'] === '';
$errors = [];
// Before the first save, the page follows the browser's language.
if ($store['settings'] === [] && $config['language'] === SETTING_DEFAULTS['language']
    && !preg_match('/^(nb|nn|no|da|sv)\b/i', (string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? 'nb'))) {
    $config['language'] = 'en';
    language('en');
}
$form = $config;                              // what the settings form shows

// The date field asks how a format would read, while it is being typed.
if ($loggedIn && isset($_GET['date_preview']) && is_string($_GET['date_preview'])) {
    header('Content-Type: text/plain; charset=utf-8');
    header('Cache-Control: no-store');
    echo date_text(time(), mb_substr($_GET['date_preview'], 0, DATE_FORMAT_MAX));
    exit;
}

// ---------------------------------------------------------------------------
// Actions
// ---------------------------------------------------------------------------

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'], (string) ($_POST['csrf'] ?? ''))) {
        redirect_with('error', t('Skjemaet var utløpt. Prøv igjen.'));
    }
    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_password' && $needsPassword) {
        $password = (string) ($_POST['password'] ?? '');
        if (mb_strlen($password) < MIN_PASSWORD_LENGTH) {
            $errors[] = t('Passordet må ha minst ') . MIN_PASSWORD_LENGTH . t(' tegn.');
        } elseif ($password !== (string) ($_POST['password_repeat'] ?? '')) {
            $errors[] = t('Passordene er ikke like.');
        } else {
            $store['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
            if (!save_store(__DIR__, $store)) {
                $errors[] = t('Kunne ikke lagre. Serveren må kunne opprette mappen «data» ved siden av admin.php.');
            } else {
                session_regenerate_id(true);
                $_SESSION['admin'] = true;
                redirect_with('ok', t('Passordet er lagret. Fyll inn innstillingene under.'));
            }
        }
    } elseif ($action === 'login' && !$needsPassword) {
        if (time() < $store['locked_until']) {
            $errors[] = t('For mange forsøk. Prøv igjen om ') . (int) ceil(($store['locked_until'] - time()) / 60) . t(' minutter.');
        } elseif (password_verify((string) ($_POST['password'] ?? ''), $store['password_hash'])) {
            $store['failures'] = 0;
            $store['locked_until'] = 0;
            save_store(__DIR__, $store);
            session_regenerate_id(true);
            $_SESSION['admin'] = true;
            redirect_with('ok', t('Du er logget inn.'));
        } else {
            sleep(1);                             // slows down guessing
            $store['failures']++;
            if ($store['failures'] >= MAX_FAILURES) {
                $store['failures'] = 0;
                $store['locked_until'] = time() + LOCK_SECONDS;
            }
            save_store(__DIR__, $store);
            $errors[] = t('Feil passord.');
        }
    } elseif ($action === 'logout') {
        $_SESSION = [];
        session_destroy();
        header('Location: admin.php');
        exit;
    } elseif ($action === 'add_font' && $loggedIn) {
        $error = null;
        $key = google_font_install(__DIR__, (string) ($_POST['google_family'] ?? ''), $store, $error);
        if ($key === null) {
            redirect_with('error', (string) $error);
        }
        // Switch to the new typeface right away once the display is set up.
        if ($store['settings'] !== []) {
            $store['settings']['font'] = $key;
        }
        if (save_store(__DIR__, $store)) {
            redirect_with('ok', t('«') . $store['google_fonts'][$key]['label'] . t('» er lagt til') . ($store['settings'] !== [] ? t(' og valgt.') : '.'));
        }
        redirect_with('error', t('Kunne ikke lagre. Serveren må kunne skrive til mappen «data».'));
    } elseif (str_starts_with($action, 'remove_font:') && $loggedIn) {
        google_font_remove(__DIR__, substr($action, 12), $store);
        save_store(__DIR__, $store);
        redirect_with('ok', t('Skriften er fjernet.'));
    } elseif ($action === 'save' && $loggedIn) {
        $settings = validate_settings($_POST, $errors, $config['fonts']);
        $form = $settings + $config;

        // An optional new password.
        $newPassword = (string) ($_POST['new_password'] ?? '');
        if ($newPassword !== '') {
            if (mb_strlen($newPassword) < MIN_PASSWORD_LENGTH) {
                $errors[] = t('Nytt passord må ha minst ') . MIN_PASSWORD_LENGTH . t(' tegn.');
            } elseif ($newPassword !== (string) ($_POST['new_password_repeat'] ?? '')) {
                $errors[] = t('De nye passordene er ikke like.');
            }
        }

        if ($errors === []) {
            $store['settings'] = $settings;
            if ($newPassword !== '') {
                $store['password_hash'] = password_hash($newPassword, PASSWORD_DEFAULT);
            }
            if (save_store(__DIR__, $store)) {
                redirect_with('ok', t('Lagret. Kindle henter endringene ved neste oppdatering.'));
            }
            $errors[] = t('Kunne ikke lagre. Serveren må kunne skrive til mappen «data».');
        }
    }
}

// The Kindle script with this server's address filled in, as a download.
if (isset($_GET['download']) && $loggedIn) {
    $url = site_url();
    $source = __DIR__ . '/kindle/kindle-weather.sh';
    if (!is_readable($source)) {
        redirect_with('error', t('Finner ikke filen kindle/kindle-weather.sh på serveren. Last opp mappen «kindle» sammen med resten av mappen «server», og prøv igjen.'));
    }
    if ($url === null) {
        redirect_with('error', t('Kunne ikke finne adressen til denne siden. Kopier kindle/kindle-weather.sh selv og skriv inn adressen på linjen SERVER_URL.'));
    }
    $script = kindle_script(__DIR__, $url);
    if ($script === null) {
        redirect_with('error', t('Filen kindle/kindle-weather.sh på serveren mangler linjen SERVER_URL. Last opp mappen «kindle» på nytt.'));
    }
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="kindle-weather.sh"');
    header('Content-Length: ' . strlen($script));
    header('Cache-Control: no-store');
    echo $script;
    exit;
}

$problems = requirement_problems(__DIR__);
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
// Done with the session: release it so other requests from this browser are not kept waiting.
session_write_close();

// ---------------------------------------------------------------------------
// Page
// ---------------------------------------------------------------------------

header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');

$csrf = e($_SESSION['csrf']);
$hours = range(0, 23);

// The page below is written in Norwegian; English is swapped in on the way out.
ob_start('translate_admin_page');
?>
<!doctype html>
<html lang="<?= language() === 'en' ? 'en' : 'nb' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Værvarsel: innstillinger</title>
<style>
  /* The typefaces are the ones bundled for the Kindle screens, so the page asks no other site for anything. */
  @font-face { font-family: "Barlow Condensed"; src: url("fonts/BarlowCondensed-Bold.ttf"); font-weight: 700; font-display: swap; }
  @font-face { font-family: "Barlow Condensed"; src: url("fonts/BarlowCondensed-Medium.ttf"); font-weight: 500; font-display: swap; }
  @font-face { font-family: "Atkinson"; src: url("fonts/AtkinsonHyperlegible-Regular.ttf"); font-weight: 400; font-display: swap; }
  @font-face { font-family: "Atkinson"; src: url("fonts/AtkinsonHyperlegible-Bold.ttf"); font-weight: 700; font-display: swap; }
  @font-face { font-family: "Plex Mono"; src: url("fonts/IBMPlexMono-Medium.ttf"); font-weight: 500; font-display: swap; }

  :root {
    --night: #0f100c; --night-2: #1a1c15; --night-line: #2f3227; --on-night: #ecebdf; --dim: #9a9b8c;
    --ink: #14150f; --soft: #5d5e52; --line: #d6d4c8; --card: #fbfaf5; --ground: #e9e8df; --field: #ffffff;
    --signal: #c9f23d; --signal-ink: #1c2203; --ok: #2c6a3a; --bad: #b3261e;
    --display: "Barlow Condensed", "Arial Narrow", sans-serif; --body: "Atkinson", "Segoe UI", system-ui, sans-serif; --mono: "Plex Mono", ui-monospace, Consolas, monospace;
  }
  * { box-sizing: border-box; }
  [hidden] { display: none !important; }
  html { scroll-padding-top: 24px; }
  body { margin: 0; background: var(--ground); color: var(--ink); font: 16px/1.5 var(--body); }
  a { color: inherit; }
  h1, h2, h3 { font-family: var(--display); font-weight: 700; text-transform: uppercase; letter-spacing: 0.02em; margin: 0; line-height: 1; }
  .index, .meta { font-family: var(--mono); font-size: 12px; letter-spacing: 0.06em; color: var(--soft); }
  input:focus-visible, select:focus-visible, button:focus-visible, a:focus-visible { outline: 3px solid var(--ink); outline-offset: 2px; box-shadow: 0 0 0 6px var(--signal); }

  /* Fields and buttons */
  label { display: flex; flex-direction: column; gap: 6px; font-size: 14px; font-weight: 700; }
  label small { font-weight: 400; color: var(--soft); }
  input[type=text], input[type=search], input[type=password], input[type=number], select {
    width: 100%; min-height: 46px; padding: 10px 12px; border: 1.5px solid #9d9c8e; border-radius: 6px; font: 400 16px var(--body); background: var(--field); color: var(--ink);
  }
  input[type=number] { font-family: var(--mono); }
  input:hover, select:hover { border-color: var(--ink); }
  button, .button {
    min-height: 46px; padding: 10px 20px; border: 1.5px solid var(--ink); border-radius: 6px; background: transparent; color: var(--ink);
    font: 700 17px var(--display); text-transform: uppercase; letter-spacing: 0.06em; cursor: pointer; text-decoration: none;
    display: inline-flex; align-items: center; justify-content: center; gap: 8px; transition: background-color .12s, color .12s, transform .08s;
  }
  button:hover, .button:hover { background: var(--ink); color: var(--card); }
  button:active, .button:active { transform: translateY(1px); }
  button.primary { background: var(--signal); border-color: var(--ink); color: var(--signal-ink); }
  button.primary:hover { background: var(--ink); color: var(--signal); }
  button.link { min-height: 0; padding: 0; border: 0; background: none; font: 400 13px var(--body); text-transform: none; letter-spacing: 0; color: var(--soft); text-decoration: underline; }
  button.link:hover { background: none; color: var(--bad); }
  .actions { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; }
  .hint { margin: 0; color: var(--soft); font-size: 14px; max-width: 64ch; }
  .row { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }

  /* Switches for the yes/no settings */
  input[type=checkbox] {
    appearance: none; flex: none; width: 46px; height: 26px; margin: 0; border-radius: 4px; background: #b4b3a5; position: relative; cursor: pointer; transition: background-color .12s;
  }
  input[type=checkbox]::after { content: ""; position: absolute; left: 3px; top: 3px; width: 20px; height: 20px; border-radius: 2px; background: #fff; transition: transform .12s; }
  input[type=checkbox]:checked { background: var(--ink); }
  input[type=checkbox]:checked::after { transform: translateX(20px); background: var(--signal); }
  input[type=radio] { flex: none; width: 20px; height: 20px; margin: 0; accent-color: var(--ink); }
  label.check, .checks label { flex-direction: row; align-items: center; gap: 12px; min-height: 46px; font-weight: 400; font-size: 15px; cursor: pointer; }
  label.check { align-self: end; }
  section > label.check { align-self: flex-start; }
  .checks { display: flex; flex-wrap: wrap; gap: 4px 26px; }

  /* Choices with a sample picture (typefaces, icon sets, language) */
  #date-choices { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  #date-choices .choice small { margin-left: auto; white-space: nowrap; }
  .row.units { grid-template-columns: repeat(4, minmax(0, 1fr)); }
  .example { display: block; padding: 12px 14px; border: 1.5px dashed var(--line); border-radius: 6px; font-weight: 600; min-height: 1.5em; }
  .choice small code, .hint code { font: 500 .92em var(--mono, ui-monospace, monospace); }
  .choice { display: flex; flex-direction: row; align-items: center; gap: 14px; padding: 12px 14px; border: 1.5px solid var(--line); border-radius: 6px; cursor: pointer; background: var(--field); transition: border-color .12s; }
  .choice:hover { border-color: var(--soft); }
  .choice:has(input:checked) { border-color: var(--ink); box-shadow: inset 5px 0 0 var(--signal), inset 0 0 0 1.5px var(--ink); }
  .choice img { height: 56px; max-width: 100%; margin-left: auto; }
  h3 { margin: 14px 0 -4px; font-size: 20px; }

  /* Messages */
  .message { padding: 13px 18px; border-radius: 6px; margin: 0 0 18px; font-weight: 700; background: var(--card); border: 1.5px solid var(--ok); border-left-width: 8px; color: var(--ok); }
  .message.error { border-color: var(--bad); color: var(--bad); }
  .message ul { margin: 0; padding-left: 20px; }

  /* Logged in: a dark rail with the sections, the chosen section, and the Kindle beside it */
  .app { min-height: 100vh; display: grid; grid-template-columns: 236px minmax(0, 1fr) 356px; }
  .rail { background: var(--night); color: var(--on-night); padding: 26px 16px 20px; display: flex; flex-direction: column; gap: 22px; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
  .brand { padding: 0 10px; }
  .brand h1 { font-size: 34px; color: var(--on-night); }
  .brand h1::after { content: ""; display: block; width: 44px; height: 6px; margin-top: 10px; background: var(--signal); }
  .tabs { display: flex; flex-direction: column; gap: 2px; }
  .tabs a { display: flex; align-items: baseline; gap: 12px; padding: 8px 10px; border-radius: 4px; text-decoration: none; font: 500 19px var(--display); letter-spacing: 0.03em; text-transform: uppercase; color: var(--on-night); }
  .tabs a .index { color: var(--dim); }
  .tabs a:hover { background: var(--night-2); }
  .tabs a.on { background: var(--signal); color: var(--signal-ink); font-weight: 700; }
  .tabs a.on .index { color: var(--signal-ink); }
  .rail-foot { margin-top: auto; display: flex; flex-direction: column; gap: 10px; padding: 0 10px; }
  .rail-foot button { width: 100%; border-color: var(--night-line); color: var(--on-night); min-height: 42px; }
  .rail-foot button:hover { background: var(--on-night); color: var(--night); }
  .rail-foot .meta { color: var(--dim); }

  .stage { min-width: 0; padding: 26px 30px 40px; }
  .status { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 1px; background: var(--line); border: 1px solid var(--line); border-radius: 8px; overflow: hidden; margin-bottom: 22px; }
  .status div { background: var(--card); padding: 12px 16px 14px; display: flex; flex-direction: column; gap: 4px; }
  .status b { font: 700 28px/1 var(--display); letter-spacing: 0.02em; }
  .status .warn { background: var(--ink); color: var(--signal); }
  .status .warn .meta { color: var(--signal); }
  .settings { display: flex; flex-direction: column; gap: 18px; }
  section { background: var(--card); border: 1px solid var(--line); border-radius: 8px; padding: 26px 28px 30px; display: flex; flex-direction: column; gap: 16px; animation: rise .25s both; }
  @keyframes rise { from { opacity: 0; transform: translateY(6px); } }
  .section-head { display: flex; align-items: baseline; gap: 14px; padding-bottom: 14px; border-bottom: 3px solid var(--ink); }
  .section-head h2 { font-size: 40px; }
  section ol { margin: 0; padding-left: 22px; }
  section li { margin: 5px 0; }
  .results { display: flex; flex-direction: column; gap: 6px; }
  .results:empty { display: none; }
  .results button { justify-content: flex-start; text-align: left; font: 400 15px var(--body); text-transform: none; letter-spacing: 0; border-color: var(--line); background: var(--field); }
  .results small { color: inherit; opacity: .7; margin-left: 8px; }
  .log { margin: 0; max-height: 460px; overflow: auto; padding: 14px 16px; border-radius: 6px; background: var(--night); color: var(--on-night); font: 500 12.5px/1.6 var(--mono); }
  .savebar { position: sticky; bottom: 16px; z-index: 4; align-self: flex-end; display: flex; align-items: center; gap: 18px; padding: 8px; background: var(--night); border-radius: 8px; box-shadow: 0 10px 28px rgba(15, 16, 12, .28); }
  .savebar .state { margin-left: 12px; font-family: var(--mono); font-size: 13px; color: var(--signal); }
  .savebar button.primary { border-color: var(--signal); }
  .savebar button.primary:hover { background: var(--on-night); color: var(--night); border-color: var(--on-night); }

  .preview { background: var(--night-2); color: var(--on-night); padding: 26px 26px 30px; display: flex; flex-direction: column; gap: 16px; position: sticky; top: 0; height: 100vh; overflow-y: auto; }
  .preview h2 { font-size: 22px; color: var(--on-night); }
  .preview .hint { color: var(--dim); }
  .device { background: #050505; border-radius: 18px; padding: 14px 14px 40px; position: relative; box-shadow: 0 0 0 1px var(--night-line), 0 18px 40px rgba(0, 0, 0, .45); }
  .device::after { content: "kindle"; position: absolute; left: 0; right: 0; bottom: 12px; text-align: center; font: 500 11px var(--mono); letter-spacing: .24em; color: #6c6d60; }
  .device img { display: block; width: 100%; border-radius: 2px; background: #fff; }
  .preview nav { display: flex; flex-wrap: wrap; gap: 6px; }
  .preview nav button { min-height: 34px; padding: 4px 12px; font-size: 15px; border-color: var(--night-line); color: var(--on-night); }
  .preview nav button:hover { background: var(--signal); color: var(--signal-ink); border-color: var(--signal); }

  /* Logged out */
  .gate { min-height: 100vh; background: var(--night); color: var(--on-night); display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 520px) minmax(0, 1fr); align-items: center; padding: 40px 24px; position: relative; overflow: hidden; }
  .gate::before { content: ""; position: absolute; inset: 0; background: repeating-linear-gradient(90deg, transparent 0 119px, var(--night-line) 119px 120px), repeating-linear-gradient(0deg, transparent 0 119px, var(--night-line) 119px 120px); opacity: .5; }
  .gate .device { position: absolute; right: -60px; bottom: -120px; width: 380px; transform: rotate(-8deg); opacity: .9; animation: settle .6s cubic-bezier(.2, .8, .2, 1) both; }
  @keyframes settle { from { opacity: 0; transform: rotate(-14deg) translateY(40px); } }
  .entry { grid-column: 2; position: relative; background: var(--card); color: var(--ink); border-radius: 10px; padding: 40px 40px 34px; box-shadow: 0 30px 80px rgba(0, 0, 0, .5); animation: rise .35s both; }
  .entry::before { content: ""; position: absolute; left: 0; top: 0; width: 100%; height: 8px; border-radius: 10px 10px 0 0; background: var(--signal); }
  .entry form { display: flex; flex-direction: column; gap: 18px; }
  .entry h1 { font-size: 22px; letter-spacing: 0.12em; color: var(--soft); }
  .entry h2 { font-size: 56px; }
  .entry .tagline { margin: -8px 0 0; color: var(--soft); font-size: 15px; }
  .reveal { position: relative; display: block; }
  .reveal input { padding-right: 84px; }
  .reveal button { position: absolute; right: 6px; top: 6px; min-height: 34px; padding: 2px 12px; font-size: 14px; border-color: var(--line); }
  .entry button.primary { min-height: 54px; font-size: 20px; }
  .gate > .meta { position: absolute; left: 24px; bottom: 20px; color: var(--dim); }

  @media (max-width: 1240px) {
    .app { grid-template-columns: 220px minmax(0, 1fr); }
    .preview { grid-column: 2; position: static; height: auto; flex-direction: row; flex-wrap: wrap; align-items: flex-start; }
    .preview .device { width: 260px; }
  }
  @media (max-width: 800px) {
    .app { grid-template-columns: minmax(0, 1fr); }
    .rail { position: static; height: auto; padding: 16px; gap: 12px; }
    .tabs { flex-direction: row; overflow-x: auto; padding-bottom: 6px; }
    .tabs a { white-space: nowrap; }
    .rail-foot { flex-direction: row; align-items: center; margin-top: 0; }
    .rail-foot button { width: auto; }
    .stage { padding: 16px; }
    .status { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .preview { grid-column: 1; }
    .section-head h2 { font-size: 32px; }
    .gate .device { display: none; }
    .entry { padding: 30px 24px 26px; }
  }
  @media (prefers-reduced-motion: reduce) { * { animation: none !important; transition: none !important; } }
</style>
</head>
<body>
<?php
$messages = function () use ($flash, $errors, $problems): void {
    if ($flash) {
        echo '<div class="message ' . ($flash[0] === 'error' ? 'error' : '') . '" role="status">' . e($flash[1]) . '</div>';
    }
    if ($errors) {
        echo '<div class="message error" role="alert"><ul>';
        foreach ($errors as $error) {
            echo '<li>' . e($error) . '</li>';
        }
        echo '</ul></div>';
    }
    if ($problems) {
        echo '<div class="message error" role="alert"><strong>' . e(t('Webhotellet mangler noe:')) . '</strong><ul>';
        foreach ($problems as $problem) {
            echo '<li>' . e($problem) . '</li>';
        }
        echo '</ul></div>';
    }
};
?>
<?php if (!$loggedIn): ?>

<div class="gate">
  <div class="device"><img src="index.php?view=<?= e($config['default_view']) ?>&amp;batt=84&amp;t=<?= time() ?>" alt="Slik ser skjermen ut nå"></div>
  <main class="entry">
    <form method="post">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <h1>Værvarsel</h1>
      <?php if ($needsPassword): ?>
      <h2>Velg et passord</h2>
      <p class="hint"><?= e(sprintf(t('Dette er første gang siden åpnes. Passordet beskytter innstillingene, og må ha minst %d tegn.'), MIN_PASSWORD_LENGTH)) ?></p>
      <?php $messages(); ?>
      <label>Passord <span class="reveal"><input type="password" name="password" autocomplete="new-password" required minlength="<?= MIN_PASSWORD_LENGTH ?>" autofocus><button type="button" data-reveal>Vis</button></span></label>
      <label>Gjenta passordet <input type="password" name="password_repeat" autocomplete="new-password" required minlength="<?= MIN_PASSWORD_LENGTH ?>"></label>
      <button class="primary" name="action" value="create_password">Lagre passord</button>
      <?php else: ?>
      <h2>Logg inn</h2>
      <p class="tagline">Værskjerm for Kindle, med data fra Meteorologisk institutt.</p>
      <?php $messages(); ?>
      <label>Passord <span class="reveal"><input type="password" name="password" autocomplete="current-password" required autofocus><button type="button" data-reveal>Vis</button></span></label>
      <button class="primary" name="action" value="login">Logg inn</button>
      <p class="hint">Fem feil passord låser siden i 15 minutter.</p>
      <?php endif; ?>
    </form>
  </main>
  <span class="meta"><?= e(APP_VERSION) ?></span>
</div>
<script>
  // Show or hide what is typed in the password field.
  document.querySelectorAll('[data-reveal]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = button.parentNode.querySelector('input');
      var hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      button.textContent = hidden ? 'Skjul' : 'Vis';
    });
  });
</script>

<?php else: ?>

<?php
$onKindle = kindle_version($config);
$offered = script_version(__DIR__);
$outdated = $onKindle !== '' && $offered !== '' && $onKindle !== $offered;
// What the Kindle last told us: when its log arrived, and the battery level in it.
$lastLog = $config['log_upload'] ? kindle_log($config) : null;
$battery = $lastLog !== null && preg_match_all('/battery (\d{1,3})%/', $lastLog['text'], $levels) > 0 ? end($levels[1]) . ' %' : '–';
?>
<div class="app">
  <aside class="rail">
    <div class="brand"><h1>Værvarsel</h1></div>
    <nav class="tabs" aria-label="Innhold">
      <a href="#language" data-panel="language"><span class="index">01</span>Språk</a>
      <a href="#place" data-panel="place"><span class="index">02</span>Sted</a>
      <a href="#contact" data-panel="contact"><span class="index">03</span>Kontakt</a>
      <a href="#font" data-panel="font"><span class="index">04</span>Skrift</a>
      <a href="#icons" data-panel="icons"><span class="index">05</span>Ikoner</a>
      <a href="#tabs" data-panel="tabs"><span class="index">06</span>Faner</a>
      <a href="#refresh" data-panel="refresh"><span class="index">07</span>Oppdatering</a>
      <a href="#flights" data-panel="flights"><span class="index">08</span>Fly</a>
      <a href="#bus" data-panel="bus"><span class="index">09</span>Buss</a>
      <a href="#waste" data-panel="waste"><span class="index">10</span>Renovasjon</a>
      <a href="#aurora" data-panel="aurora"><span class="index">11</span>Nordlys</a>
      <a href="#light" data-panel="light"><span class="index">12</span>Lys</a>
      <a href="#password" data-panel="password"><span class="index">13</span>Bytt passord</a>
      <a href="#log" data-panel="log"><span class="index">14</span>Kindle-logg</a>
      <a href="#device" data-panel="device"><span class="index">15</span>Få det på Kindle</a>
    </nav>
    <div class="rail-foot">
      <form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><button name="action" value="logout">Logg ut</button></form>
    </div>
  </aside>

  <main class="stage">
  <div class="status">
    <div class="<?= $outdated ? 'warn' : '' ?>"><span class="meta">Kindle-versjon</span><b><?= e($onKindle !== '' ? $onKindle : t('ukjent')) ?></b></div>
    <div><span class="meta">Server-versjon</span><b><?= e(APP_VERSION) ?></b></div>
    <div><span class="meta">Sist hørt fra Kindle</span><b><?= e($lastLog !== null ? date('H:i', $lastLog['received']) : '–') ?></b></div>
    <div><span class="meta">Batteri</span><b><?= e($battery) ?></b></div>
  </div>
  <?php if ($outdated): ?>
  <div class="message error" role="status"><?= e(t('Kindle kjører ikke samme versjon som filen her. Last ned filen på nytt, kopier den til Kindle, og start skjermen på nytt.')) ?></div>
  <?php endif; ?>
  <?php $messages(); ?>
  <form method="post" class="settings" id="settings">
    <input type="hidden" name="csrf" value="<?= $csrf ?>">
    <!-- First button in the form, so pressing Enter in a field saves. -->
    <button name="action" value="save" hidden></button>

    <section id="language">
      <header class="section-head"><span class="index">01</span><h2>Språk</h2></header>
      <p class="hint">Språket på Kindle-skjermene og på denne siden.</p>
      <div class="row">
        <?php foreach (LANGUAGES as $key => $label): ?>
        <label class="choice"><input type="radio" name="language" value="<?= e($key) ?>" <?= $form['language'] === $key ? 'checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach; ?>
      </div>
      <h3>Dato</h3>
      <p class="hint">Hvordan datoen øverst på Kindle-skjermene skrives. Velg et ferdig format, eller skriv ditt eget med de samme tegnene som PHPs <code>date()</code>, slik WordPress gjør: <code>l</code> ukedag, <code>D</code> kort ukedag, <code>j</code> dag, <code>d</code> dag med null foran, <code>F</code> måned, <code>M</code> kort måned, <code>m</code> måned som tall, <code>Y</code> år. En omvendt skråstrek foran et tegn skriver tegnet som det er.</p>
      <?php $dateIsPreset = $form['date_format'] === '' || in_array($form['date_format'], DATE_PRESETS, true); ?>
      <div class="row" id="date-choices">
        <label class="choice"><input type="radio" name="date_choice" value="" <?= $form['date_format'] === '' ? 'checked' : '' ?>> <?= e(date_text(time(), '')) ?> <small>vanlig for språket</small></label>
        <?php foreach (DATE_PRESETS as $preset): ?>
        <label class="choice"><input type="radio" name="date_choice" value="<?= e($preset) ?>" <?= $form['date_format'] === $preset ? 'checked' : '' ?>> <?= e(date_text(time(), $preset)) ?> <small><code><?= e($preset) ?></code></small></label>
        <?php endforeach; ?>
        <label class="choice"><input type="radio" name="date_choice" value="custom" <?= $dateIsPreset ? '' : 'checked' ?>> Eget format</label>
      </div>
      <div class="row">
        <label>Eget format <small>PHP date()</small><input type="text" name="date_format" id="date-format" maxlength="<?= DATE_FORMAT_MAX ?>" spellcheck="false" autocomplete="off" value="<?= e($form['date_format']) ?>"></label>
        <label>Slik blir det<output id="date-example" class="example"><?= e(date_text(time(), (string) $form['date_format'])) ?></output></label>
      </div>
      <h3>Klokke</h3>
      <p class="hint">Hvordan klokkeslett skrives på Kindle-skjermene. Denne siden bruker alltid 24 timer.</p>
      <div class="row">
        <?php foreach (CLOCKS as $key => $label): ?>
        <label class="choice"><input type="radio" name="clock" value="<?= e($key) ?>" <?= (string) $form['clock'] === (string) $key ? 'checked' : '' ?>> <?= e(t($label)) ?></label>
        <?php endforeach; ?>
      </div>
      <h3>Enheter</h3>
      <p class="hint">Temperatur, vind og nedbør på Kindle-skjermene. Farevarslene fra Meteorologisk institutt vises som de er skrevet.</p>
      <?php foreach (UNITS as $kind => $choices): ?>
      <div class="row units">
        <?php foreach ($choices as $key => $label): ?>
        <label class="choice"><input type="radio" name="<?= e($kind) ?>" value="<?= e($key) ?>" <?= $form[$kind] === $key ? 'checked' : '' ?>> <?= e(t($label)) ?></label>
        <?php endforeach; ?>
      </div>
      <?php endforeach; ?>
      <h3>Vindpiler</h3>
      <p class="hint">Vindpilene på alle skjermene. Med fjær viser pila også styrken, slik meteorologer tegner vind: en kort fjær for 2,5 m/s, en lang for 5 m/s og et flagg for 25 m/s.</p>
      <div class="row">
        <?php foreach (WIND_ARROWS as $key => $label): ?>
        <label class="choice"><input type="radio" name="wind_arrows" value="<?= e($key) ?>" <?= $form['wind_arrows'] === $key ? 'checked' : '' ?>> <?= e(t($label)) ?></label>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="place">
      <header class="section-head"><span class="index">02</span><h2>Sted</h2></header>
      <p class="hint">Navnet vises øverst på skjermen. Koordinatene bestemmer hvor varselet gjelder for.</p>
      <div class="actions">
        <input type="search" id="place-query" placeholder="Søk etter adresse eller sted, for eksempel Storgata 1 Skien" autocomplete="off" style="flex: 1 1 260px; width: auto" aria-label="Søk etter adresse eller sted">
        <button type="button" id="place-search">Søk</button>
      </div>
      <div class="results" id="place-results" role="status"></div>
      <p class="hint" style="margin-top: 10px">Søket bruker Kartverket. Du kan også fylle inn feltene selv.</p>
      <div class="row">
        <label>Stedsnavn <small>første linje</small><input type="text" name="place" maxlength="40" required value="<?= e($form['place']) ?>"></label>
        <label>Område <small>andre linje, kan stå tom</small><input type="text" name="area" maxlength="40" value="<?= e($form['area']) ?>"></label>
      </div>
      <div class="row" style="margin-top: 14px">
        <label>Breddegrad <small>for eksempel 59.2096</small><input type="text" inputmode="decimal" name="lat" id="lat" required value="<?= e($form['lat'] ?? '') ?>"></label>
        <label>Lengdegrad <small>for eksempel 9.6090</small><input type="text" inputmode="decimal" name="lon" id="lon" required value="<?= e($form['lon'] ?? '') ?>"></label>
      </div>
      <div class="actions" style="margin-top: 14px">
        <button type="button" id="locate">Bruk posisjonen min</button>
        <span class="hint" id="locate-status" style="margin: 0" role="status"></span>
      </div>
    </section>

    <section id="contact">
      <header class="section-head"><span class="index">03</span><h2>Kontakt</h2></header>
      <p class="hint">Meteorologisk institutt krever at alle som henter data oppgir e-post eller nettsted. Den sendes bare til dem.</p>
      <label>E-post eller nettsted <input type="text" name="contact" maxlength="100" required value="<?= e($form['contact']) ?>"></label>
    </section>

    <section id="font">
      <header class="section-head"><span class="index">04</span><h2>Skrift</h2></header>
      <p class="hint">Velg skrifttypen på skjermen.</p>
      <?php foreach ($config['fonts'] as $key => $font): ?>
      <label class="choice">
        <input type="radio" name="font" value="<?= e($key) ?>" <?= $form['font'] === $key ? 'checked' : '' ?>>
        <span><?= e($font['label']) ?><?php if ($font['google']): ?><br><button class="link" name="action" value="remove_font:<?= e($key) ?>" formnovalidate>Fjern</button><?php endif; ?></span>
        <img src="index.php?view=fonts&amp;set=<?= e($key) ?>&amp;lang=<?= language() ?>" alt="" loading="lazy">
      </label>
      <?php endforeach; ?>

      <h3>Legg til fra Google Fonts</h3>
      <p class="hint">Skriv navnet på en skrift fra <a href="https://fonts.google.com/" target="_blank" rel="noopener">fonts.google.com</a>. Den lastes ned til tjeneren én gang. Kindle har aldri kontakt med Google.</p>
      <div class="actions">
        <input type="text" name="google_family" list="google-fonts" maxlength="60" placeholder="for eksempel Lora" autocomplete="off" style="flex: 1 1 220px; width: auto" aria-label="Navn på skrift fra Google Fonts">
        <datalist id="google-fonts"><?php foreach (GOOGLE_FONT_SUGGESTIONS as $name): ?><option value="<?= e($name) ?>"><?php endforeach; ?></datalist>
        <button name="action" value="add_font" formnovalidate>Legg til</button>
      </div>
    </section>

    <section id="icons">
      <header class="section-head"><span class="index">05</span><h2>Ikoner</h2></header>
      <p class="hint">Velg stilen på værsymbolene.</p>
      <?php foreach (ICON_SETS as $key => $label): ?>
      <label class="choice">
        <input type="radio" name="icon_set" value="<?= e($key) ?>" <?= $form['icon_set'] === $key ? 'checked' : '' ?>>
        <?= e(t($label)) ?>
        <img src="index.php?view=icons&amp;set=<?= e($key) ?>" alt="" loading="lazy">
      </label>
      <?php endforeach; ?>
    </section>

    <section id="tabs">
      <header class="section-head"><span class="index">06</span><h2>Faner</h2></header>
      <p class="hint">Fanene nederst på skjermen, og hvilken som vises først. Skjermen kan også gå gjennom fanene av seg selv, én for hver oppdatering.</p>
      <div class="checks">
        <?php foreach (TAB_LABELS as $key => $label): ?>
        <label><input type="checkbox" name="tabs[]" value="<?= e($key) ?>" <?= in_array($key, $form['tabs'], true) ? 'checked' : '' ?>> <?= e(t($label)) ?></label>
        <?php endforeach; ?>
      </div>
      <div class="row" style="margin-top: 10px">
        <label>Startfane
          <select name="default_view">
            <?php foreach (TAB_LABELS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $form['default_view'] === $key ? 'selected' : '' ?>><?= e(t($label)) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
      </div>
      <div class="row" style="margin-top: 10px">
        <label class="check"><input type="checkbox" name="rotate" value="1" <?= $form['rotate'] ? 'checked' : '' ?>> Bytt til neste fane ved hver oppdatering</label>
        <label class="check"><input type="checkbox" name="rotate_flights" value="1" <?= $form['rotate_flights'] ? 'checked' : '' ?>> Ta med flyskjermen i runden</label>
        <label>Bytt hvert <small>minutt, 0 = ved hver oppdatering</small><input type="number" name="rotate_minutes" min="0" max="60" required value="<?= e($form['rotate_minutes']) ?>"></label>
      </div>
      <div class="row" style="margin-top: 10px">
        <label class="check"><input type="checkbox" name="touch_lock" value="1" <?= $form['touch_lock'] ? 'checked' : '' ?>> Lås berøring: bare lukkeknappen virker</label>
        <label class="check"><input type="checkbox" name="lock_page_dots" value="1" <?= $form['lock_page_dots'] ? 'checked' : '' ?>> Vis sideprikkene på Timer også når berøring er låst</label>
      </div>
      <p class="hint" style="margin-top: 6px">Passer for en skjerm som henger i ro. Linjen nederst tegnes da ikke, og skjermen reagerer ikke på trykk og sveip. Sammen med fanebyttet over går den gjennom skjermene av seg selv.</p>
    </section>

    <section id="refresh">
      <header class="section-head"><span class="index">07</span><h2>Oppdatering</h2></header>
      <p class="hint">Sjeldnere oppdatering og lengre stilletid sparer batteri. I stilletiden viser Kindle en nattskjerm og henter ikke nye varsler.</p>
      <div class="row">
        <label>Oppdater hvert <small>minutter, 5–120</small><input type="number" name="interval" min="5" max="120" required value="<?= e($form['interval']) ?>"></label>
        <label>Stilletid fra <small>klokkeslett</small>
          <select name="quiet_start"><?php foreach ($hours as $h): ?><option value="<?= $h ?>" <?= (int) $form['quiet_start'] === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option><?php endforeach; ?></select>
        </label>
        <label>Stilletid til <small>lik «fra» = av</small>
          <select name="quiet_end"><?php foreach ($hours as $h): ?><option value="<?= $h ?>" <?= (int) $form['quiet_end'] === $h ? 'selected' : '' ?>><?= sprintf('%02d:00', $h) ?></option><?php endforeach; ?></select>
        </label>
        <label>Full oppfrisking <small>hver n-te gang, 1–20</small><input type="number" name="full_refresh_every" min="1" max="20" required value="<?= e($form['full_refresh_every']) ?>"></label>
      </div>
    </section>

    <section id="flights">
      <header class="section-head"><span class="index">08</span><h2>Fly</h2></header>
      <p class="hint">En flyknapp nederst til høyre på værskjermene åpner «Fly over oss»: et kart med flyene i nærheten. Trykk på et fly for å se hvor det skal.</p>
      <div class="row">
        <label class="check"><input type="checkbox" name="flights" value="1" <?= $form['flights'] ? 'checked' : '' ?>> Vis flyknappen</label>
        <label>Rekkevidde <small>km, 10–200; kan også byttes på flyskjermen</small><input type="number" name="flight_radius" min="10" max="200" required value="<?= e($form['flight_radius']) ?>"></label>
      </div>
      <div class="row">
        <label>Oppdater flyskjermen hvert <small>sekund, 30–600</small><input type="number" name="flight_interval" min="30" max="600" required value="<?= e($form['flight_interval']) ?>"></label>
        <span></span>
      </div>
      <p class="hint">Flyskjermen oppdateres uten at hele skjermen blinker; den blinker bare hvert tiende minutt for å fjerne skygger. Ofte oppdatering bruker mer batteri mens flyskjermen er åpen.</p>
      <div class="row" style="margin-top: 10px">
        <label class="check"><input type="checkbox" name="flight_home" value="1" <?= $form['flight_home'] ? 'checked' : '' ?>> Vis hus midt på kartet</label>
        <label class="check"><input type="checkbox" name="flight_airports" value="1" <?= $form['flight_airports'] ? 'checked' : '' ?>> Vis flyplasser</label>
      </div>
    </section>

    <section id="bus">
      <header class="section-head"><span class="index">09</span><h2>Buss</h2></header>
      <p class="hint">En bussknapp nederst på værskjermene åpner avgangene fra holdeplassene dine. Tidene kommer fra Entur. Holdeplassene skrives som Entur-nummer, for eksempel NSR:StopPlace:337; du finner dem ved å søke på stoppested.entur.org.</p>
      <div class="row">
        <label class="check"><input type="checkbox" name="bus" value="1" <?= $form['bus'] ? 'checked' : '' ?>> Vis bussknappen</label>
        <label>Oppdater busskjermen hvert <small>sekund, 30–600</small><input type="number" name="bus_interval" min="30" max="600" required value="<?= e($form['bus_interval']) ?>"></label>
      </div>
      <h3>Utseende</h3>
      <p class="hint">«Tavle» følger tavlene på holdeplassene: minuttene som står igjen er det store tallet, og «ca» foran betyr rutetid uten sanntid.</p>
      <?php foreach (BUS_STYLES as $key => $label): ?>
      <label class="choice">
        <input type="radio" name="bus_style" value="<?= e($key) ?>" <?= $form['bus_style'] === $key ? 'checked' : '' ?>>
        <?= e(t($label)) ?>
      </label>
      <?php endforeach; ?>
      <h3>I runden</h3>
      <p class="hint">Med rundgang på (under «Faner») kan busskjermen ta en tur i runden, for eksempel bare om morgenen på hverdager. Samme time to ganger (0 og 0) betyr hele døgnet. Utenfor tidsrommet hopper runden over busskjermen.</p>
      <div class="row">
        <label class="check"><input type="checkbox" name="bus_rotate" value="1" <?= $form['bus_rotate'] ? 'checked' : '' ?>> Ta med busskjermen i runden</label>
        <label class="check"><input type="checkbox" name="bus_rotate_weekdays" value="1" <?= $form['bus_rotate_weekdays'] ? 'checked' : '' ?>> Bare mandag til fredag</label>
        <label>Fra klokka <small>time, 0–23</small><input type="number" name="bus_rotate_from" min="0" max="23" required value="<?= e($form['bus_rotate_from']) ?>"></label>
        <label>Til klokka <small>time, 0–23</small><input type="number" name="bus_rotate_to" min="0" max="23" required value="<?= e($form['bus_rotate_to']) ?>"></label>
      </div>
      <h3>Linjer</h3>
      <div class="row">
        <label>Skjul disse linjene <small>valgfritt, med komma mellom: P5, 30</small><input type="text" name="bus_hide_lines" maxlength="60" value="<?= e($form['bus_hide_lines']) ?>"></label>
        <label>Gangtid til hjemmeholdeplassen <small>minutter; 0 = ikke vis når du må gå</small><input type="number" name="bus_walk" min="0" max="60" required value="<?= e($form['bus_walk']) ?>"></label>
      </div>
      <p class="hint">Med gangtid viser hjemmeholdeplassen den første bussen du rekker, og når du må gå hjemmefra. Avlysninger og meldinger om avvik fra Entur vises av seg selv.</p>
      <h3>Hjemmeholdeplass</h3>
      <p class="hint">Vises først, med neste buss i begge retninger.</p>
      <div class="row">
        <label>Holdeplass <small>Entur-nummer</small><input type="text" name="bus_stop" maxlength="30" placeholder="NSR:StopPlace:337" value="<?= e($form['bus_stop']) ?>"></label>
        <label>Navn på skjermen <small>valgfritt; tomt = navnet fra Entur</small><input type="text" name="bus_name" maxlength="30" value="<?= e($form['bus_name']) ?>"></label>
      </div>
      <h3>To holdeplasser til</h3>
      <p class="hint">Hver får sin egen knapp på busskjermen, med navnet du velger, og viser alle bussene som går derfra. Fyll ut begge, eller la begge stå tomme.</p>
      <div class="row">
        <label class="check"><input type="checkbox" name="bus_only_between" value="1" <?= $form['bus_only_between'] ? 'checked' : '' ?>> Vis bare bussene mellom de to</label>
        <span></span>
      </div>
      <p class="hint">Med bryteren på vises fra A bare bussene som kjører videre til B, og fra B bare de som kjører videre til A. «Retningen kalles» brukes da i linjen under overskriften.</p>
      <div class="row">
        <label>Holdeplass A <small>Entur-nummer</small><input type="text" name="bus_stop_a" maxlength="30" value="<?= e($form['bus_stop_a']) ?>"></label>
        <label>Navn på skjermen <small>valgfritt</small><input type="text" name="bus_name_a" maxlength="30" value="<?= e($form['bus_name_a']) ?>"></label>
        <label>Retningen kalles <small>valgfritt, for eksempel Skien</small><input type="text" name="bus_toward_a" maxlength="30" value="<?= e($form['bus_toward_a']) ?>"></label>
      </div>
      <div class="row">
        <label>Holdeplass B <small>Entur-nummer</small><input type="text" name="bus_stop_b" maxlength="30" value="<?= e($form['bus_stop_b']) ?>"></label>
        <label>Navn på skjermen <small>valgfritt</small><input type="text" name="bus_name_b" maxlength="30" value="<?= e($form['bus_name_b']) ?>"></label>
        <label>Retningen kalles <small>valgfritt, for eksempel Porsgrunn</small><input type="text" name="bus_toward_b" maxlength="30" value="<?= e($form['bus_toward_b']) ?>"></label>
      </div>
    </section>

    <section id="waste">
      <header class="section-head"><span class="index">10</span><h2>Renovasjon</h2></header>
      <p class="hint">En egen skjerm med de neste hentedagene, åpnet med søppeldunken nederst på skjermen, og et varsel på «Nå» og «Stor» kvelden før og morgenen når avfallet hentes. Hentedagene kommer fra Norkart (Komtek), som står bak appen MinRenovasjon, og finnes for kommunene som bruker den. Adressen sendes til Norkart.</p>
      <div class="row">
        <label class="check"><input type="checkbox" name="waste" value="1" <?= $form['waste'] ? 'checked' : '' ?>> Vis renovasjon</label>
        <label>Vis varselet dagen før fra klokka <small>time, 12–23</small><input type="number" name="waste_from" min="12" max="23" required value="<?= e($form['waste_from']) ?>"></label>
      </div>
      <div class="row">
        <label>I runden <small>med rundgang på, under «Faner»</small>
          <select name="waste_rotate">
            <?php foreach (WASTE_ROTATIONS as $key => $label): ?>
            <option value="<?= e($key) ?>" <?= $form['waste_rotate'] === $key ? 'selected' : '' ?>><?= e(t($label)) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <span></span>
      </div>
      <div class="row">
        <label>Nøkkel <small>RenovasjonAppKey fra Norkart</small><input type="text" name="waste_key" maxlength="80" autocomplete="off" spellcheck="false" value="<?= e($form['waste_key']) ?>"></label>
        <span></span>
      </div>
      <h3>Adressen</h3>
      <p class="hint">Søk opp adressen, så fylles feltene ut slik adresseregisteret har dem. Søket bruker Kartverket.</p>
      <div class="actions">
        <input type="search" id="waste-query" placeholder="For eksempel Storgata 1 Skien" autocomplete="off" style="flex: 1 1 260px; width: auto" aria-label="Søk etter adressen avfallet hentes fra">
        <button type="button" id="waste-search">Søk</button>
      </div>
      <div class="results" id="waste-results" role="status"></div>
      <div class="row" style="margin-top: 14px">
        <label>Kommunenummer <small>fire sifre</small><input type="text" inputmode="numeric" name="waste_municipality" maxlength="4" value="<?= e($form['waste_municipality']) ?>"></label>
        <label>Gatenavn<input type="text" name="waste_street" maxlength="60" value="<?= e($form['waste_street']) ?>"></label>
        <label>Gatekode <small>adressekode</small><input type="text" inputmode="numeric" name="waste_street_code" maxlength="12" value="<?= e($form['waste_street_code']) ?>"></label>
        <label>Husnummer <small>uten bokstav</small><input type="text" inputmode="numeric" name="waste_house" maxlength="5" value="<?= e($form['waste_house']) ?>"></label>
      </div>
      <p class="hint">Rapporten <a href="waste.php?debug=1" target="_blank" rel="noopener">waste.php?debug=1</a> viser hva Norkart svarte, etter at du har lagret.</p>
    </section>

    <section id="aurora">
      <header class="section-head"><span class="index">11</span><h2>Nordlys</h2></header>
      <p class="hint">Viser et varsel på Nå-skjermen når det er mørkt og nordlysaktiviteten (Kp, fra NOAA) er ventet å nå grensen. 5 passer for Sør-Norge. Lavere gir flere varsler, men oftere bare et svakt lys lavt i nord.</p>
      <div class="row">
        <label class="check"><input type="checkbox" name="aurora" value="1" <?= $form['aurora'] ? 'checked' : '' ?>> Vis nordlysvarsel</label>
        <label>Kp-grense <small>3–9</small><input type="number" name="aurora_kp" min="3" max="9" required value="<?= e($form['aurora_kp']) ?>"></label>
      </div>
    </section>

    <section id="light">
      <header class="section-head"><span class="index">12</span><h2>Lys</h2></header>
      <p class="hint">Frontlyset bruker batteri. Styrke 0 holder det av hele døgnet. Når Kindle står til lading, kan lyset være sterkere: da er det på hele dagen, unntatt i stilletiden.</p>
      <div class="row">
        <label>Lysstyrke <small>0–24, 0 = av</small><input type="number" name="light_level" min="0" max="24" required value="<?= e($form['light_level']) ?>"></label>
        <label>På fra <small>time, 0–24</small><input type="number" name="light_from" min="0" max="24" required value="<?= e($form['light_from']) ?>"></label>
        <label>På til <small>time, 0–24</small><input type="number" name="light_to" min="0" max="24" required value="<?= e($form['light_to']) ?>"></label>
        <label>Ved lading <small>0–24, 0 = ingen forskjell</small><input type="number" name="light_charging" min="0" max="24" required value="<?= e($form['light_charging']) ?>"></label>
      </div>
    </section>

    <section id="password">
      <header class="section-head"><span class="index">13</span><h2>Bytt passord</h2></header>
      <p class="hint">La feltene stå tomme for å beholde passordet.</p>
      <div class="row">
        <label>Nytt passord <input type="password" name="new_password" autocomplete="new-password" minlength="<?= MIN_PASSWORD_LENGTH ?>"></label>
        <label>Gjenta nytt passord <input type="password" name="new_password_repeat" autocomplete="new-password" minlength="<?= MIN_PASSWORD_LENGTH ?>"></label>
      </div>
    </section>

    <section id="log">
      <header class="section-head"><span class="index">14</span><h2>Kindle-logg</h2></header>
      <p class="hint">Kindle sender de nyeste linjene i loggen sin hit ved hver oppdatering, så du kan se hva den gjør uten USB-kabel.</p>
      <label class="check"><input type="checkbox" name="log_upload" value="1" <?= $form['log_upload'] ? 'checked' : '' ?>> Send loggen fra Kindle hit</label>
      <?php $kindleLog = $config['log_upload'] ? kindle_log($config) : null; ?>
      <?php if ($kindleLog !== null): ?>
      <span class="meta"><?= e(sprintf(t('Mottatt %s'), date('Y-m-d H:i', $kindleLog['received']))) ?></span>
      <pre class="log" id="kindle-log" tabindex="0"><?= e($kindleLog['text']) ?></pre>
      <?php elseif ($config['log_upload']): ?>
      <p class="hint">Ingen logg er mottatt ennå. Den kommer etter neste oppdatering på Kindle.</p>
      <?php endif; ?>
    </section>

    <section id="device">
      <header class="section-head"><span class="index">15</span><h2>Få det på Kindle</h2></header>
      <ol>
        <li>Kindle må være jailbreaket. <a href="https://kindlemodding.org/jailbreaking/" target="_blank" rel="noopener">Slik gjør du det</a>.</li>
        <li>Last ned filen under. Adressen til denne siden er allerede skrevet inn.</li>
        <li>Koble Kindle til PC-en med USB og kopier filen til mappen <b>documents</b>.</li>
        <li>Løs ut Kindle, slå på Wi-Fi og trykk på <b>Værvarsel</b> i biblioteket.</li>
      </ol>
      <div class="actions"><a class="button" href="admin.php?download=script">Last ned kindle-weather.sh</a></div>
      <p class="hint">Filen bruker adressen <b><?= e(site_url() ?? 'ukjent') ?></b></p>
      <p class="hint">Trykk på det svake krysset øverst til høyre på Kindle for å lukke.</p>
    </section>

    <div class="savebar">
      <span class="state" id="unsaved" hidden>Ulagrede endringer</span>
      <button class="primary" name="action" value="save">Lagre innstillinger</button>
    </div>
  </form>
  </main>

  <aside class="preview" aria-label="Forhåndsvisning">
    <h2>Forhåndsvisning</h2>
    <div class="device"><img id="preview" src="index.php?view=<?= e($config['default_view']) ?>&amp;x=1&amp;batt=84&amp;t=<?= time() ?>" alt="Slik ser skjermen ut nå"></div>
    <nav aria-label="Vis fane">
      <?php foreach (active_tabs($config['tabs']) as $key => $label): ?>
      <button type="button" data-view="<?= e($key) ?>"><?= e(t($label)) ?></button>
      <?php endforeach; ?>
    </nav>
    <p class="hint">Forhåndsvisningen viser lagrede innstillinger.</p>
  </aside>
</div>

  <script>
    // One section at a time: the links in the rail choose which. Without
    // scripts every section is simply shown, one after the other.
    var panels = document.querySelectorAll('#settings > section');
    var panelLinks = document.querySelectorAll('.tabs a');
    function showPanel(id) {
      if (!document.getElementById(id)) {
        id = panels[0].id;
      }
      panels.forEach(function (panel) { panel.hidden = panel.id !== id; });
      panelLinks.forEach(function (link) {
        link.classList.toggle('on', link.dataset.panel === id);
        if (link.dataset.panel === id) {
          link.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        }
      });
      try { sessionStorage.setItem('panel', id); } catch (error) { /* private browsing: start on the first section next time */ }
    }
    var remembered = null;
    try { remembered = sessionStorage.getItem('panel'); } catch (error) { remembered = null; }
    showPanel(location.hash.slice(1) || remembered || panels[0].id);
    panelLinks.forEach(function (link) {
      link.addEventListener('click', function (event) {
        event.preventDefault();
        showPanel(link.dataset.panel);
        window.scrollTo(0, 0);
      });
    });
    window.addEventListener('hashchange', function () {
      showPanel(location.hash.slice(1));
    });
    // The date format: a ready-made choice fills the field, typing selects "own format",
    // and the example beside the field follows what is written.
    var dateField = document.getElementById('date-format');
    var dateExample = document.getElementById('date-example');
    var dateTimer = null;
    function showDateExample() {
      fetch('admin.php?date_preview=' + encodeURIComponent(dateField.value))
        .then(function (response) { return response.ok ? response.text() : ''; })
        .then(function (text) { dateExample.textContent = text; })
        .catch(function () {});
    }
    if (dateField) {
      document.querySelectorAll('input[name=date_choice]').forEach(function (choice) {
        choice.addEventListener('change', function () {
          if (choice.value !== 'custom') {
            dateField.value = choice.value;
            showDateExample();
          }
        });
      });
      dateField.addEventListener('input', function () {
        document.querySelector('input[name=date_choice][value=custom]').checked = true;
        clearTimeout(dateTimer);
        dateTimer = setTimeout(showDateExample, 250);
      });
    }

    // A field the browser will not accept may sit in a hidden section: bring it forward.
    document.getElementById('settings').addEventListener('invalid', function (event) {
      showPanel(event.target.closest('section').id);
    }, true);

    // Say so when something has been changed and not yet saved.
    document.getElementById('settings').addEventListener('input', function () {
      document.getElementById('unsaved').hidden = false;
    });

    // Open the log at its newest lines.
    var kindleLog = document.getElementById('kindle-log');
    if (kindleLog) {
      kindleLog.scrollTop = kindleLog.scrollHeight;
    }

    // Enter in the "add a typeface" field adds it instead of saving.
    document.querySelector('[name=google_family]').addEventListener('keydown', function (event) {
      if (event.key === 'Enter') {
        event.preventDefault();
        document.querySelector('button[value=add_font]').click();
      }
    });

    // Preview: switch between the tabs.
    document.querySelectorAll('[data-view]').forEach(function (button) {
      button.addEventListener('click', function () {
        document.getElementById('preview').src = 'index.php?view=' + encodeURIComponent(button.dataset.view) + '&x=1&batt=84&t=' + Date.now();
      });
    });
    // Place search: look the text up in Kartverket's open address and
    // place-name registers, and fill in the form from the result picked.
    (function () {
      var query = document.getElementById('place-query');
      var results = document.getElementById('place-results');

      function titleCase(text) {
        return (text || '').toLowerCase().replace(/(^|[\s-])(\S)/g, function (m, a, b) { return a + b.toUpperCase(); });
      }
      function getJson(url) {
        return fetch(url).then(function (response) { return response.ok ? response.json() : {}; }).catch(function () { return {}; });
      }
      function show(hits) {
        results.textContent = '';
        if (!hits.length) { results.textContent = 'Fant ingenting. Prøv et annet navn, eller fyll inn feltene selv.'; return; }
        hits.forEach(function (hit) {
          var button = document.createElement('button');
          button.type = 'button';
          button.textContent = hit.place;
          var detail = document.createElement('small');
          detail.textContent = hit.detail;
          button.appendChild(detail);
          button.addEventListener('click', function () {
            document.querySelector('[name=place]').value = hit.place;
            document.querySelector('[name=area]').value = hit.area;
            document.getElementById('lat').value = hit.lat.toFixed(4);
            document.getElementById('lon').value = hit.lon.toFixed(4);
            results.textContent = 'Fylt inn: ' + hit.place + '. Husk å lagre.';
          });
          results.appendChild(button);
        });
      }
      function search() {
        var text = query.value.trim();
        if (text.length < 2) { return; }
        results.textContent = 'Søker …';
        var q = encodeURIComponent(text);
        Promise.all([
          getJson('https://ws.geonorge.no/adresser/v1/sok?treffPerSide=5&utkoordsys=4258&sok=' + q),
          getJson('https://ws.geonorge.no/stedsnavn/v1/sted?treffPerSide=5&utkoordsys=4258&fuzzy=true&sok=' + q)
        ]).then(function (answers) {
          var hits = [];
          (answers[0].adresser || []).forEach(function (a) {
            var point = a.representasjonspunkt || {};
            if (typeof point.lat !== 'number' || typeof point.lon !== 'number') { return; }
            var area = titleCase(a.poststed || a.kommunenavn);
            hits.push({ place: a.adressetekst, area: area, detail: [a.postnummer, area].filter(Boolean).join(' '), lat: point.lat, lon: point.lon });
          });
          (answers[1].navn || []).forEach(function (n) {
            var point = n.representasjonspunkt || {};
            var lat = typeof point.nord === 'number' ? point.nord : point.lat;
            var lon = typeof point['øst'] === 'number' ? point['øst'] : point.lon;
            var name = ((n.stedsnavn || [])[0] || {})['skrivemåte'];
            if (typeof lat !== 'number' || typeof lon !== 'number' || !name) { return; }
            var kommune = titleCase(((n.kommuner || [])[0] || {}).kommunenavn);
            hits.push({ place: name, area: kommune === name ? '' : kommune, detail: [n.navneobjekttype, kommune].filter(Boolean).join(', '), lat: lat, lon: lon });
          });
          show(hits.slice(0, 8));
        });
      }
      document.getElementById('place-search').addEventListener('click', search);
      query.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); search(); }
      });
    })();

    // The waste pickup address: look it up at Kartverket and fill in the four fields Norkart asks for.
    (function () {
      var query = document.getElementById('waste-query');
      var results = document.getElementById('waste-results');
      if (!query) { return; }
      function search() {
        var text = query.value.trim();
        if (text.length < 2) { return; }
        results.textContent = 'Søker …';
        fetch('https://ws.geonorge.no/adresser/v1/sok?treffPerSide=6&sok=' + encodeURIComponent(text))
          .then(function (response) { return response.ok ? response.json() : {}; })
          .catch(function () { return {}; })
          .then(function (answer) {
            var hits = (answer.adresser || []).filter(function (a) { return a.kommunenummer && a.adressenavn && a.adressekode && a.nummer; });
            results.textContent = '';
            if (!hits.length) { results.textContent = 'Fant ingen adresser. Prøv med gate, nummer og sted.'; return; }
            hits.forEach(function (a) {
              var button = document.createElement('button');
              button.type = 'button';
              button.textContent = a.adressetekst;
              var detail = document.createElement('small');
              detail.textContent = [a.postnummer, a.poststed].filter(Boolean).join(' ');
              button.appendChild(detail);
              button.addEventListener('click', function () {
                document.querySelector('[name=waste_municipality]').value = a.kommunenummer;
                document.querySelector('[name=waste_street]').value = a.adressenavn;
                document.querySelector('[name=waste_street_code]').value = a.adressekode;
                document.querySelector('[name=waste_house]').value = a.nummer;
                results.textContent = 'Fylt inn: ' + a.adressetekst + '. Husk å lagre.';
              });
              results.appendChild(button);
            });
          });
      }
      document.getElementById('waste-search').addEventListener('click', search);
      query.addEventListener('keydown', function (event) {
        if (event.key === 'Enter') { event.preventDefault(); search(); }
      });
    })();

    // Fill in the coordinates from the browser's location.
    document.getElementById('locate').addEventListener('click', function () {
      var status = document.getElementById('locate-status');
      if (!navigator.geolocation) { status.textContent = 'Nettleseren støtter ikke posisjon.'; return; }
      status.textContent = 'Henter posisjon …';
      navigator.geolocation.getCurrentPosition(function (position) {
        document.getElementById('lat').value = position.coords.latitude.toFixed(4);
        document.getElementById('lon').value = position.coords.longitude.toFixed(4);
        status.textContent = 'Koordinatene er fylt inn. Husk å lagre.';
      }, function () {
        status.textContent = 'Fikk ikke tilgang til posisjonen.';
      });
    });
  </script>

<?php endif; ?>
</body>
</html>
