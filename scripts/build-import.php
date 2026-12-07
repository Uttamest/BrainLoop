<?php
declare(strict_types=1);

// Command-line script: rebuilds database/brainloop.sql (the file imported in phpMyAdmin)
// from database/schema.mysql.sql plus the demo account and the three sample decks.

// This script is for the command line only; a web request just gets "404 Not Found".
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require dirname(__DIR__) . '/app/bootstrap.php';
$schema = file_get_contents(dirname(__DIR__) . '/database/schema.mysql.sql');
if ($schema === false) {
    fwrite(STDERR, "The MySQL schema is missing.\n");
    exit(1);
}
// DemoSeeder builds the SQL text from the same sample decks that the setup scripts insert.
$output = App\Services\DemoSeeder::importSql($schema);
// file_put_contents returns the number of bytes written, so anything less than the full length is an error.
if (file_put_contents(dirname(__DIR__) . '/database/brainloop.sql', $output) !== strlen($output)) {
    fwrite(STDERR, "Could not write the MySQL import file.\n");
    exit(1);
}
echo "database/brainloop.sql generated: schema, local demo account, 3 decks, and 30 cards.\n";
