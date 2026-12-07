<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Inspect complete class files before loading them; never print dependency bytes.
$modules = [
    'app/models/Store.php' => [App\Models\Store::class, ['user', 'createUser', 'decks', 'deck', 'createDeck', 'cards', 'card', 'createCard', 'studyCards', 'review', 'stats', 'daily', 'ratings', 'activity', 'searchCards']],
    'app/services/LocalInstaller.php' => [App\Services\LocalInstaller::class, ['needsSetup', 'isLocalRequest', 'isAvailable', 'install']],
];

try {
    foreach ($modules as $path => [$class, $methods]) {
        $file = dirname(__DIR__) . '/' . $path;
        $source = file_get_contents($file);
        if ($source === false || !str_starts_with($source, '<?php')) {
            throw new RuntimeException($path . ' must be a complete PHP class file.');
        }
        token_get_all($source, TOKEN_PARSE);
        ob_start();
        try {
            require $file;
            $output = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        if ($output !== '' || !class_exists($class, false)) {
            throw new RuntimeException($path . ' must define its class silently.');
        }
        $definition = new ReflectionClass($class);
        foreach ($methods as $method) {
            if (!$definition->hasMethod($method) || !$definition->getMethod($method)->isPublic()) {
                throw new RuntimeException($class . ' must expose ' . $method . '().');
            }
        }
    }
} catch (Throwable) {
    fwrite(STDERR, 'FAIL core classes must load silently with their public interfaces intact.' . PHP_EOL);
    exit(1);
}

echo 'PASS Store and LocalInstaller load silently; no instance or provisioning is started.' . PHP_EOL;
