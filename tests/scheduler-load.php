<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Keep unexpected dependency output out of the check report.
ob_start();
try {
    require __DIR__ . '/../app/services/Scheduler.php';
    $output = ob_get_contents();
} finally {
    ob_end_clean();
}

if ($output !== '' || !class_exists(App\Services\Scheduler::class, false)) {
    fwrite(STDERR, 'Scheduler must define its class without producing output.' . PHP_EOL);
    exit(1);
}

$definition = new ReflectionClass(App\Services\Scheduler::class);
if (!$definition->isInstantiable() || !$definition->hasMethod('schedule') || !$definition->getMethod('schedule')->isPublic()) {
    fwrite(STDERR, 'Scheduler must expose its public scheduling interface.' . PHP_EOL);
    exit(1);
}

echo 'PASS Scheduler loads silently; no instance or schedule is created.' . PHP_EOL;
