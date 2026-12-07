<?php
declare(strict_types=1);

// Command-line setup: checks PHP, creates the BrainLoop tables (and, with --create-database,
// the database itself) and adds the sample decks to the local demo account.

define('BRAINLOOP_CLI', true);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (version_compare(PHP_VERSION, '8.2.0', '<')) {
    fwrite(STDERR, "BrainLoop needs PHP 8.2 or newer.\n");
    exit(1);
}
require dirname(__DIR__) . '/app/bootstrap.php';
// Make sure PDO and the PDO driver for the configured database are enabled.
$driver = App\Core\Database::driver();
foreach (['PDO', 'pdo_' . $driver] as $extension) {
    if (!extension_loaded($extension)) {
        fwrite(STDERR, "Missing PHP extension: {$extension}. Enable it in the CLI php.ini (php --ini).\n");
        exit(1);
    }
}
try {
    if (in_array('--create-database', $argv, true)) {
        if ($driver !== 'mysql') { throw new RuntimeException('--create-database requires the mysql driver.'); }
        // databaseName() allows only letters, numbers and underscores, so the name is safe inside the SQL.
        $name = App\Core\Database::databaseName(config()['database']['name']);
        // Connect without selecting a database, because it may not exist yet.
        App\Core\Database::mysqlConnection(false)
            ->exec('CREATE DATABASE IF NOT EXISTS `' . $name . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    }
    App\Core\Database::migrate();
    $sample = App\Services\DemoSeeder::seed(db());
    echo 'BrainLoop database initialized. PHP ' . PHP_VERSION . "; PDO MySQL ready.\n";
    echo 'Added ' . $sample['decks'] . ' sample decks and ' . $sample['cards']
        . " cards. Existing user data and passwords were kept.\n";
    echo "Local demo login: demo@brainloop.local / BrainLoop123! (an existing password is never reset).\n";
} catch (Throwable $error) {
    fwrite(STDERR, 'Setup failed: ' . $error->getMessage() . "\n");
    exit(1);
}
