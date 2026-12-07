<?php
declare(strict_types=1);

// Run each suite in its own process so its synthetic collaborators cannot leak.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (array_diff(array_slice($argv, 1), ['--unit-only']) !== []) {
    fwrite(STDERR, "Usage: php tests/run.php [--unit-only]\n");
    exit(1);
}

$suites = [
    'auth-load.php', 'core-load.php', 'scheduler-load.php', 'scheduler.php',
    'install-controller.php', 'page-controller.php', 'search-controller.php',
    'study-controller.php', 'study-results.php', 'deck-controller.php', 'form-errors.php',
];
if (!in_array('--unit-only', $argv, true)) {
    $suites[] = 'store-integration.php';
    $suites[] = 'installer-integration.php';
}
$failed = 0;
foreach ($suites as $suite) {
    $file = __DIR__ . '/' . $suite;
    if (!is_file($file)) { fwrite(STDERR, "FAIL Missing required suite: {$suite}\n"); ++$failed; continue; }
    $process = proc_open([PHP_BINARY, '-d', 'output_buffering=0', $file], [STDIN, STDOUT, STDERR], $pipes, dirname(__DIR__), null, ['bypass_shell' => true]);
    if (!is_resource($process) || proc_close($process) !== 0) { ++$failed; }
}
echo count($suites) . " suites run; {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
