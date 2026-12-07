<?php
declare(strict_types=1);

// Command-line setup for a local XAMPP install: prepares the BrainLoop MySQL database,
// its tables and the sample decks. MySQL users and passwords are never changed here.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $settings = config()['database'];
    // This script only works with a MySQL server on this computer.
    if (!in_array($settings['host'], ['127.0.0.1', 'localhost'], true)) {
        throw new RuntimeException('Local setup requires a local MySQL host. Use setup.php for other servers.');
    }
    // No setup is needed when private settings exist or the tables are already there:
    // only add missing tables and missing sample decks.
    if (!App\Services\LocalInstaller::needsSetup()) {
        App\Core\Database::migrate();
        App\Services\DemoSeeder::seed(db());
        echo "Existing MySQL connection verified. No server credentials or private settings changed.\n";
    } else {
        // Otherwise run the installer. The admin account comes from the BRAINLOOP_ADMIN_DB_USER and
        // BRAINLOOP_ADMIN_DB_PASSWORD environment variables when they are set, else from the config.
        App\Services\LocalInstaller::installFromCli([
            'host' => $settings['host'],
            'port' => (string) $settings['port'],
            'name' => $settings['name'],
            'admin_user' => getenv('BRAINLOOP_ADMIN_DB_USER') !== false
                ? getenv('BRAINLOOP_ADMIN_DB_USER')
                : $settings['user'],
            'admin_password' => getenv('BRAINLOOP_ADMIN_DB_PASSWORD') !== false
                ? getenv('BRAINLOOP_ADMIN_DB_PASSWORD')
                : $settings['password'],
        ]);
        echo "BrainLoop local MySQL database, tables, and sample decks are ready.\n";
    }
    echo "Local demo login: demo@brainloop.local / BrainLoop123!\n";
    echo "An existing demo password and review history are kept.\n";
    echo "Open http://localhost/BrainLoop/ with Apache and MySQL running.\n";
} catch (Throwable $error) {
    fwrite(
        STDERR,
        'Local setup failed: ' . $error->getMessage()
            . "\nStart genuine MySQL and check the configured port. No MySQL users or passwords are changed by this script.\n"
    );
    exit(1);
}
