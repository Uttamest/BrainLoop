<?php
declare(strict_types=1);

// Start-up code shared by every web request and every command-line script.
// All dates are stored and calculated in UTC.
date_default_timezone_set('UTC');
// Load the settings once; config() in helpers.php returns this array.
$GLOBALS['brainloop_config'] = require __DIR__ . '/config.php';

// Class autoloader: App\Controllers\DeckController is loaded from app/controllers/DeckController.php.
// Folder names are lower-case, while the file name keeps the class name.
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) { return; }
    $parts = explode('\\', substr($class, 4));
    $filename = array_pop($parts);
    $path = __DIR__ . '/' . strtolower(implode('/', $parts)) . '/' . $filename . '.php';
    if (is_file($path)) { require $path; }
});
require_once __DIR__ . '/core/urls.php';
require __DIR__ . '/core/helpers.php';
// The icon helpers are loaded only if the file exists.
$iconFile = __DIR__ . '/views/partials/icons.php';
if (is_file($iconFile)) { require $iconFile; }
// Never show PHP error details to visitors; write them to the error log instead.
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Sessions and HTTP headers are only for web requests; command-line scripts define BRAINLOOP_CLI.
if (!defined('BRAINLOOP_CLI')) {
    // Strict mode rejects session IDs the server did not create (protects against session fixation).
    // The session ID is accepted only from the cookie, never from the URL.
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('brainloop_session');
    // Session cookie settings: deleted when the browser closes (lifetime 0), valid only for the app folder,
    // HTTPS-only when HTTPS is switched on, hidden from scripts (httponly),
    // and not sent with cross-site form posts (SameSite=Lax).
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() . '/',
        'secure' => config()['https'],
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
    header('Content-Type: text/html; charset=UTF-8');
    // Security headers.
    // Content-Security-Policy: no JavaScript at all; styles, images and fonts only from this site
    // (plus inline styles and data: images); forms may only be sent to this site; no page may frame BrainLoop.
    header("Content-Security-Policy: default-src 'self'; script-src 'none'; style-src 'self' 'unsafe-inline'; img-src 'self' data:; font-src 'self'; connect-src 'none'; object-src 'none'; base-uri 'none'; form-action 'self'; frame-ancestors 'none'");
    // Do not let the browser guess a different file type than the one we send.
    header('X-Content-Type-Options: nosniff');
    // Older browsers: also block showing the site inside a frame (clickjacking protection).
    header('X-Frame-Options: DENY');
    // Other sites only see our domain, not the full page address, when a user follows a link.
    header('Referrer-Policy: strict-origin-when-cross-origin');
    // BrainLoop never needs the camera, microphone or location.
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    // Pages contain private study data, so the browser must not store them in its cache.
    header('Cache-Control: no-store, private');
    // With HTTPS on, tell the browser to use only HTTPS for this site for one year.
    if (config()['https']) { header('Strict-Transport-Security: max-age=31536000'); }
}
