<?php
declare(strict_types=1);

// Front controller: every page request comes through this file.
// It checks the request first and then calls the controller method that matches the URL path.
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Controllers\AuthController;
use App\Controllers\DeckController;
use App\Controllers\PageController;
use App\Controllers\StudyController;
use App\Controllers\InstallController;
use App\Controllers\LearnController;

try {
    $method = $_SERVER['REQUEST_METHOD'];
    // Only GET, POST and HEAD are supported; any other method gets "405 Method Not Allowed".
    if (!in_array($method, ['GET', 'POST', 'HEAD'], true)) {
        header('Allow: GET, POST, HEAD');
        abort_request(405, 'This request method is not supported.');
    }
    // CSRF check: every POST must send back the token stored in this user's session.
    // hash_equals() compares in constant time, so the check does not leak the token through timing.
    if (
        $method === 'POST'
        && (!is_string($_POST['csrf_token'] ?? null) || !hash_equals(csrf_token(), $_POST['csrf_token']))
    ) {
        abort_request(403, 'Your form expired or could not be verified. Reload the page and try again.');
    }
    $path = request_path();
    // Before first-time setup is finished, only the setup page works, and only from this computer.
    if (needs_installation()) {
        if (!App\Services\LocalInstaller::isLocalRequest()) {
            abort_request(403, 'First-time setup is available only from this computer.');
        }
        if ($path !== '/setup') { redirect('/setup'); }
        InstallController::show();
        exit;
    }
    // After setup the setup page is no longer available.
    if ($path === '/setup') {
        abort_request(404, 'Setup is already complete or managed through your environment configuration.');
    }
    // Create any missing tables (the schema only uses CREATE TABLE IF NOT EXISTS, so this is safe on every request).
    App\Core\Database::migrate();
    // Remove a trailing slash (for example /decks/ goes to /decks) and keep the query string.
    if ($path !== '/' && str_ends_with($path, '/')) {
        redirect(rtrim($path, '/') . (!empty($_SERVER['QUERY_STRING']) ? '?' . $_SERVER['QUERY_STRING'] : ''));
    }
    // Public information pages: URL path => [view file name, page title].
    $public = [
        '/' => ['home', 'Learn smarter. Remember longer.'],
        '/features' => ['features', 'Designed for the way you learn'],
        '/how-it-works' => ['how', 'A small loop. A lasting habit.'],
        '/about' => ['about', 'About BrainLoop'],
        '/privacy' => ['privacy', 'Privacy policy'],
        '/terms' => ['terms', 'Terms of use']
    ];
    // Routing: find the handler for the path. self_get() marks pages that may only be read (GET or HEAD).
    // Routes with an id use a regular expression; $m[1] is then the id (1 to 10 digits, no leading zero).
    if (isset($public[$path])) {
        if ($method === 'POST') { abort_request(405, 'This page accepts read requests only.'); }
        render($public[$path][0], ['title' => $public[$path][1]]);
    } elseif ($path === '/register') {
        AuthController::register();
    } elseif ($path === '/login') {
        AuthController::login();
    } elseif ($path === '/logout') {
        // Only a signed-in user can log out. A POST logs out; a GET only shows the confirmation page.
        require_user();
        if ($method === 'POST') { AuthController::logout(); }
        render('confirm', [
            'title' => 'Log out',
            'heading' => 'See you next study session.',
            'message' => 'Your decks and learning progress will be here when you return.',
            'action' => '/logout',
            'cancel' => '/dashboard'
        ]);
    } elseif ($path === '/settings') {
        AuthController::settings();
    } elseif ($path === '/dashboard') {
        self_get($method);
        PageController::overview();
    } elseif ($path === '/analytics') {
        // The analytics page uses the same overview method with the analytics view switched on.
        self_get($method);
        PageController::overview(true);
    } elseif ($path === '/search') {
        self_get($method);
        PageController::search();
    } elseif ($path === '/decks') {
        self_get($method);
        DeckController::listing();
    } elseif ($path === '/decks/create') {
        DeckController::deckForm();
    } elseif (preg_match('~^/decks/([1-9][0-9]{0,9})$~D', $path, $m)) {
        self_get($method);
        DeckController::detail((int) $m[1]);
    } elseif (preg_match('~^/decks/([1-9][0-9]{0,9})/(edit|delete|export|import)$~D', $path, $m)) {
        // $m[2] is the action name from the URL.
        match ($m[2]) {
            'edit' => DeckController::deckForm((int) $m[1]),
            'delete' => DeckController::deleteDeck((int) $m[1]),
            'export' => export_deck($method, (int) $m[1]),
            'import' => DeckController::import((int) $m[1])
        };
    } elseif (preg_match('~^/decks/([1-9][0-9]{0,9})/cards/create$~D', $path, $m)) {
        DeckController::cardForm((int) $m[1]);
    } elseif (preg_match('~^/cards/([1-9][0-9]{0,9})/(edit|delete)$~D', $path, $m)) {
        $m[2] === 'edit'
            ? DeckController::cardForm((int) $m[1], true)
            : DeckController::deleteCard((int) $m[1]);
    } elseif ($path === '/study') {
        self_get($method);
        StudyController::chooser();
    } elseif ($path === '/learn') {
        self_get($method);
        LearnController::chooser();
    } elseif ($path === '/learn/session') {
        self_get($method);
        LearnController::show();
    } elseif ($path === '/learn/results') {
        self_get($method);
        LearnController::results();
    } elseif (in_array($path, ['/learn/start', '/learn/answer', '/learn/continue', '/learn/exit'], true)) {
        // These Learn actions change data, so they accept only POST (with the CSRF token checked above).
        if ($method !== 'POST') {
            header('Allow: POST');
            abort_request(405, 'Use the Learn controls to perform this action.');
        }
        match ($path) {
            '/learn/start' => LearnController::start(),
            '/learn/answer' => LearnController::answer(),
            '/learn/continue' => LearnController::continueSession(),
            '/learn/exit' => LearnController::exitSession()
        };
    } elseif ($path === '/study/session') {
        self_get($method);
        StudyController::show();
    } elseif ($path === '/study/results') {
        self_get($method);
        StudyController::results();
    } elseif (in_array($path, ['/study/start', '/study/reveal', '/study/rate', '/study/exit'], true)) {
        // These study actions change data, so they accept only POST (with the CSRF token checked above).
        if ($method !== 'POST') {
            header('Allow: POST');
            abort_request(405, 'Use the study controls to perform this action.');
        }
        match ($path) {
            '/study/start' => StudyController::start(),
            '/study/reveal' => StudyController::reveal(),
            '/study/rate' => StudyController::rate(),
            '/study/exit' => StudyController::exitSession()
        };
    } else {
        // No route matched: show the 404 page.
        abort_request();
    }
} catch (Throwable $error) {
    // Unexpected error: write the details to the server log and show a general 500 page instead.
    error_log('BrainLoop: ' . $error);
    // Throw away any half-finished page output first.
    if (ob_get_level()) { ob_end_clean(); }
    // 'user' => null stops render() from loading the user again, because the database may be the problem.
    render('error', [
        'title' => 'Something needs attention',
        'status' => 500,
        'user' => null,
        'message' => 'BrainLoop could not complete this request. Check that your local MySQL server is running, then try again. See README.md for connection settings and local setup.'
    ], 500);
}

// Stop with 405 when a read-only page receives a POST request.
function self_get(string $method): void
{
    if ($method === 'POST') {
        header('Allow: GET, HEAD');
        abort_request(405, 'This page accepts read requests only.');
    }
}

// Deck export only reads data (it downloads a CSV file), so a POST is refused as well.
function export_deck(string $method, int $id): never
{
    self_get($method);
    DeckController::export($id);
}
