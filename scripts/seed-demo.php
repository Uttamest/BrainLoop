<?php
declare(strict_types=1);

// Command-line script: adds the three sample decks (30 cards) to the local demo account,
// or to an existing account whose email is given as the first argument.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    // Create any missing tables first (the schema only uses CREATE TABLE IF NOT EXISTS).
    App\Core\Database::migrate();
    // No argument means the built-in demo account.
    $email = isset($argv[1]) ? (string) $argv[1] : null;
    $result = App\Services\DemoSeeder::seed(db(), $email);
    echo 'Added ' . $result['decks'] . ' sample decks and ' . $result['cards']
        . " cards. Existing decks, passwords, and review history were kept.\n";
    if ($email === null) {
        echo "Local demo login: demo@brainloop.local / BrainLoop123! (an existing password is not reset).\n";
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Sample setup failed: ' . $error->getMessage() . "\n");
    exit(1);
}
