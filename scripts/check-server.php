<?php
declare(strict_types=1);

// Command-line helper used by scripts/start-local.ps1: checks that a genuine MySQL server is reachable.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require dirname(__DIR__) . '/app/bootstrap.php';
// With --settings, only print (as JSON) whether the default local connection is configured:
// 127.0.0.1, port 3306, user root and an empty password. start-local.ps1 reads this answer.
if (in_array('--settings', $argv, true)) {
    $settings = config()['database'];
    echo json_encode([
        'defaultLocal' => $settings['host'] === '127.0.0.1'
            && (int) $settings['port'] === 3306
            && $settings['user'] === 'root'
            && $settings['password'] === '',
    ], JSON_THROW_ON_ERROR) . "\n";
    exit;
}
try {
    // Connect to the server only (no database selected yet) and read its version details.
    $connection = App\Core\Database::mysqlConnection(false);
    $version = (string) $connection->query('SELECT VERSION()')->fetchColumn();
    $comment = (string) $connection->query('SELECT @@version_comment')->fetchColumn();
    // The version comment must mention MySQL, so another database server on the same port is refused.
    if (!str_contains($comment, 'MySQL')) { throw new RuntimeException('Use MySQL Community Server 8.0.16 or newer.'); }
    echo 'MySQL ' . $version . " is available.\n";
} catch (Throwable) {
    // Any problem gives one general message and exit code 1, which start-local.ps1 checks.
    fwrite(STDERR, "MySQL is not available with the local connection settings. Check the server and app/config.local.php.\n");
    exit(1);
}
