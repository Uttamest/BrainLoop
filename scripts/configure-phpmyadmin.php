<?php
declare(strict_types=1);

// Command-line helper used by scripts/start-local.ps1: adds a "BrainLoop MySQL" server entry
// to XAMPP's phpMyAdmin settings so phpMyAdmin opens the local BrainLoop database server.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
$configuration = require dirname(__DIR__) . '/app/config.php';
$connection = $configuration['database'];
// Only the default local connection (root with no password on 127.0.0.1:3306) is added automatically.
if (
    $connection['host'] !== '127.0.0.1'
    || (int) $connection['port'] !== 3306
    || $connection['user'] !== 'root'
    || $connection['password'] !== ''
) {
    echo "Custom MySQL settings are in use. Keep your existing phpMyAdmin connection or configure it with the same credentials.\n";
    exit;
}
// Optional arguments: the XAMPP folder and the folder of the local MySQL server (trailing slashes removed).
$xampp = rtrim($argv[1] ?? 'C:/xampp', '/\\');
$mysqlHome = rtrim($argv[2] ?? 'C:/BrainLoop-MySQL', '/\\');
$file = $xampp . '/phpMyAdmin/config.inc.php';
if (!is_file($file)) {
    echo "phpMyAdmin was not found. You can use MySQL Workbench to import database/brainloop.sql.\n";
    exit;
}
$contents = (string) file_get_contents($file);
// The marker text is part of the added entry, so finding it means an earlier run already added it.
$marker = 'Local BrainLoop MySQL connection.';
if (str_contains($contents, $marker)) {
    echo "phpMyAdmin MySQL connection is ready.\n";
    exit;
}
// Before changing anything, keep one copy of the original settings outside htdocs.
// An existing backup is never overwritten, so it always holds the first original file.
$backup = $mysqlHome . '/phpmyadmin-config-before.php';
if (!is_dir($mysqlHome)) { mkdir($mysqlHome, 0700, true); }
if (!is_file($backup) && !copy($file, $backup)) { throw new RuntimeException('Could not preserve phpMyAdmin settings.'); }
// The new server entry as PHP code. A nowdoc (quoted 'PHP') keeps the $ signs as plain text.
// It uses the next free server number and makes this server the default one.
$entry = <<<'PHP'

/* Local BrainLoop MySQL connection. */
$i = max(array_merge([0], array_map('intval', array_keys($cfg['Servers'] ?? [])))) + 1;
$cfg['Servers'][$i] = [
    'verbose' => 'BrainLoop MySQL',
    'auth_type' => 'config',
    'host' => '127.0.0.1',
    'port' => '3306',
    'connect_type' => 'tcp',
    'user' => 'root',
    'password' => '',
    'AllowNoPassword' => true,
];
$cfg['ServerDefault'] = $i;

PHP;
// Remove a PHP closing tag at the very end of the file (if any), so the appended entry is still PHP code.
$contents = preg_replace('/\?>\s*$/', '', $contents) . $entry;
// LOCK_EX stops another process from writing the file at the same moment.
if (file_put_contents($file, $contents, LOCK_EX) === false) {
    throw new RuntimeException('Could not update phpMyAdmin settings.');
}
echo "phpMyAdmin now opens the local MySQL connection. Previous settings were backed up outside htdocs.\n";
