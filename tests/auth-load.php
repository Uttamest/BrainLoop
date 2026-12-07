<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

$before = get_included_files();
ob_start();
try {
    require __DIR__ . '/../app/controllers/AuthController.php';
    $output = ob_get_contents();
} finally {
    ob_end_clean();
}

if ($output !== '' || !class_exists(App\Controllers\AuthController::class, false)) {
    fwrite(STDERR, 'AuthController must define its class without producing output.' . PHP_EOL);
    exit(1);
}

$definition = new ReflectionClass(App\Controllers\AuthController::class);
foreach (['register', 'login', 'logout', 'settings'] as $action) {
    if (!$definition->hasMethod($action)
        || !$definition->getMethod($action)->isPublic()
        || !$definition->getMethod($action)->isStatic()) {
        fwrite(STDERR, 'AuthController must expose its public static route actions.' . PHP_EOL);
        exit(1);
    }
}

$loaded = array_values(array_diff(get_included_files(), $before));
if ($loaded !== [realpath(__DIR__ . '/../app/controllers/AuthController.php')]) {
    fwrite(STDERR, 'Loading AuthController must not include other application dependencies.' . PHP_EOL);
    exit(1);
}

echo 'PASS AuthController loads silently with its route interface; no action is invoked.' . PHP_EOL;
