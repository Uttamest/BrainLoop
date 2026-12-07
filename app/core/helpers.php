<?php
declare(strict_types=1);

// Small global helper functions used by the controllers and views.

// Return the settings array that bootstrap.php loaded from config.php.
function config(): array
{
    return $GLOBALS['brainloop_config'];
}

// Return the shared database connection.
function db(): PDO
{
    return App\Core\Database::connection();
}

// Return one shared Store object (the model class that runs the SQL queries), created on first use.
function store(): App\Models\Store
{
    static $store;
    return $store ??= new App\Models\Store(db());
}

// Escape a value for safe output in HTML, so user text cannot inject tags or scripts.
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Current date and time in UTC, in the MySQL DATETIME format.
function utc_now(): string
{
    return gmdate('Y-m-d H:i:s');
}

// The value the user sent in the last form, so a form with errors can be filled in again.
function old(string $key, mixed $default = ''): mixed
{
    return $GLOBALS['form_old'][$key] ?? $default;
}

// HTML for the validation error of one form field, or an empty string when there is no error.
function field_error(string $key): string
{
    $error = $GLOBALS['form_errors'][$key] ?? '';
    return $error
        ? '<span class="field-error" id="' . e($key) . '-error" role="alert">' . e($error) . '</span>'
        : '';
}

// CSRF token for this session: created once from random bytes and then kept in the session.
function csrf_token(): string
{
    return $_SESSION['csrf_token'] ??= bin2hex(random_bytes(32));
}

// Hidden form field with the CSRF token; public/index.php checks it on every POST request.
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

// Send the browser to another page of the app (303 See Other) and stop the script.
// If the path is not a valid local path, go to the dashboard instead.
function redirect(string $path): never
{
    try {
        $location = url($path);
    } catch (InvalidArgumentException) {
        $location = url('/dashboard');
    }
    header('Location: ' . $location, true, 303);
    exit;
}

// Save a one-time message in the session; render() shows it on the next page.
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flashes'][] = ['message' => $message, 'type' => $type];
}

// The signed-in user's database row, or null for a guest.
// The result is kept in a static variable, so the user is loaded at most once per request.
function current_user(): ?array
{
    static $loaded = false, $user;
    if (!$loaded) {
        // Someone is signed in when the session holds their user id (and setup is already finished).
        $user = !needs_installation() && isset($_SESSION['user_id'])
            ? store()->user((int) $_SESSION['user_id'])
            : null;
        $loaded = true;
    }
    return $user;
}

// Return the signed-in user, or send a guest to the login page with a message.
function require_user(): array
{
    $user = current_user();
    if (!$user) {
        flash('Log in to continue your learning.', 'info');
        redirect('/login');
    }
    return $user;
}

// Show a page: set the HTTP status, prepare the shared view variables,
// build the page view into $content and then print it inside the main layout.
function render(string $page, array $data = [], int $status = 200): void
{
    http_response_code($status);
    // old() and field_error() read these values while the form is drawn.
    $GLOBALS['form_old'] = $data['old'] ?? [];
    $GLOBALS['form_errors'] = $data['errors'] ?? [];
    $user = array_key_exists('user', $data) ? $data['user'] : current_user();
    $title = $data['title'] ?? 'BrainLoop';
    $path = request_path();
    $errors = $data['errors'] ?? [];
    // Take the flash messages out of the session so each one is shown only once.
    $flashes = $_SESSION['flashes'] ?? [];
    unset($_SESSION['flashes']);
    // Turn the data keys into variables for the view; EXTR_SKIP never overwrites a variable that already exists.
    extract($data, EXTR_SKIP);
    ob_start();
    require dirname(__DIR__) . '/views/pages/' . $page . '.php';
    $content = ob_get_clean();
    require dirname(__DIR__) . '/views/layouts/main.php';
}

// Show the error page with the given status code (404 by default) and stop.
function abort_request(int $status = 404, string $message = 'This page could not be found.'): never
{
    render('error', compact('status', 'message') + ['title' => $status . ' · BrainLoop'], $status);
    exit;
}

// Format a UTC date from the database for display, or return "Not reviewed yet" when there is no date.
function format_date(?string $utc, string $format = 'M j, Y'): string
{
    return $utc ? (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->format($format) : 'Not reviewed yet';
}

// Shorten text to $length characters and add "…" when it was cut.
function excerpt(string $text, int $length = 120): string
{
    // Split into UTF-8 characters, so letters such as "é" or Korean text are never cut in half.
    $chars = preg_split('//u', $text, -1, PREG_SPLIT_NO_EMPTY);
    return $chars === false || count($chars) <= $length
        ? $text
        : implode('', array_slice($chars, 0, $length)) . '…';
}

// Read a text field from the submitted form, trimmed; anything that is not a string becomes "".
function input_text(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Read a password field from the submitted form without trimming, so spaces in a password are kept.
function input_password(string $name): string
{
    $value = $_POST[$name] ?? '';
    return is_string($value) ? $value : '';
}

// Count characters (not bytes) in a UTF-8 string.
function text_length(string $text): int
{
    return preg_match_all('/./us', $text) ?: 0;
}

// Form validation: text must be valid UTF-8, contain no null byte, and be $min to $max characters long.
function valid_text(string $text, int $min, int $max): bool
{
    return preg_match('//u', $text) === 1
        && !str_contains($text, "\0")
        && text_length($text) >= $min
        && text_length($text) <= $max;
}

// Turn a request value into a positive id (1 to 10 digits, no leading zero), or 0 when it is not valid.
function valid_id(mixed $value): int
{
    return is_scalar($value) && preg_match('/^[1-9][0-9]{0,9}$/D', (string) $value) ? (int) $value : 0;
}

// Build a LIKE search pattern. The SQL uses ESCAPE '!', so "!", "%" and "_" typed by the user
// are escaped and matched as normal characters instead of wildcards.
function like_term(string $query): string
{
    return '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $query) . '%';
}
