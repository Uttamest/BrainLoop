<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

foreach (['HOST', 'PORT', 'USER'] as $setting) {
    if (getenv('BRAINLOOP_TEST_DB_' . $setting) === false || getenv('BRAINLOOP_TEST_DB_' . $setting) === '') {
        fwrite(STDERR, 'Set explicit BRAINLOOP_TEST_DB_HOST, PORT and USER for an isolated test server.' . PHP_EOL);
        exit(1);
    }
}

require __DIR__ . '/DatabaseSandbox.php';

use App\Core\Database;
use App\Services\LocalInstaller;

function expect(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

function rejectedWith(int $status, callable $action): void
{
    try { $action(); }
    catch (RuntimeException $error) {
        expect($error->getCode() === $status, 'Installer returned an unexpected rejection status.');
        return;
    }
    throw new RuntimeException('Installer did not reject the request.');
}

$base = realpath(sys_get_temp_dir());
if ($base === false) { throw new RuntimeException('A temporary test directory is required.'); }
$fixture = $base . DIRECTORY_SEPARATOR . 'brainloop-installer-test-' . bin2hex(random_bytes(8));
$files = ['app/services/LocalInstaller.php', 'app/core/Database.php', 'app/core/helpers.php', 'database/schema.mysql.sql'];
$sandbox = null;
$administrator = null;
$application = null;
$generatedSettings = null;
$passed = 0;
$failure = false;

try {
    expect(mkdir($fixture, 0700), 'Could not create the isolated source fixture.');
    expect(dirname(realpath($fixture)) === $base, 'The source fixture must stay inside the temporary directory.');
    foreach (['app', 'app/services', 'app/core', 'database'] as $directory) {
        expect(mkdir($fixture . '/' . $directory, 0700), 'Could not create the isolated source directory.');
    }
    foreach ($files as $file) {
        expect(copy(dirname(__DIR__) . '/' . $file, $fixture . '/' . $file), 'Could not copy a public test dependency.');
    }
    // Only copied public definitions are loaded. No existing local settings are consulted.
    require $fixture . '/app/core/helpers.php';
    require $fixture . '/app/core/Database.php';
    require $fixture . '/app/services/LocalInstaller.php';

    $sandbox = new DatabaseSandbox();
    $host = (string) getenv('BRAINLOOP_TEST_DB_HOST');
    $port = (string) getenv('BRAINLOOP_TEST_DB_PORT');
    $adminUser = (string) getenv('BRAINLOOP_TEST_DB_USER');
    $adminPassword = getenv('BRAINLOOP_TEST_DB_PASSWORD');
    $adminPassword = $adminPassword === false ? '' : $adminPassword;
    $input = ['host' => $host, 'port' => $port, 'name' => $sandbox->environment['BRAINLOOP_DB_NAME'], 'admin_user' => $adminUser, 'admin_password' => $adminPassword];
    $administrator = new PDO('mysql:host=' . $host . ';port=' . $port . ';charset=utf8mb4', $adminUser, $adminPassword, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

    $_SERVER['REMOTE_ADDR'] = '203.0.113.10';
    rejectedWith(403, static fn() => LocalInstaller::install($input));
    expect(!file_exists($fixture . '/app/config.local.php'), 'A nonlocal request created settings.');
    $passed++;
    echo 'PASS nonlocal setup rejects before creating private settings' . PHP_EOL;

    $_SERVER['REMOTE_ADDR'] = '127.0.0.1';
    expect(LocalInstaller::needsSetup() && LocalInstaller::isAvailable(), 'Fresh local setup should be available.');
    LocalInstaller::install($input);
    $configPath = $fixture . '/app/config.local.php';
    $generatedSettings = require $configPath;
    $settings = $generatedSettings['database'];
    expect($settings['name'] === $sandbox->environment['BRAINLOOP_DB_NAME'] && (string) $settings['port'] === $port, 'Setup selected the wrong disposable database.');
    expect(preg_match('/^brainloop_[a-f0-9]{12}$/D', $settings['user']) === 1 && $settings['user'] !== $adminUser, 'Setup did not create a dedicated account.');
    expect(strlen($settings['password']) === 48 && $settings['password'] !== $adminPassword, 'Setup did not generate an application password.');
    expect(!array_key_exists('admin_password', $settings) && !array_key_exists('admin_user', $settings), 'Administrator fields were saved in application settings.');
    $application = Database::mysqlConnection(true, $settings);
    $tables = $application->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY TABLE_NAME")->fetchAll(PDO::FETCH_COLUMN);
    expect($tables === ['card_progress', 'decks', 'flashcards', 'login_attempts', 'review_history', 'users'], 'Provisioning did not create all six application tables.');
    expect((int) $application->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0, 'Provisioning fabricated a learning account.');
    expect(!LocalInstaller::needsSetup() && !LocalInstaller::isAvailable(), 'Completed setup did not close itself.');
    $passed++;
    echo 'PASS real local provisioning creates six tables and working dedicated credentials' . PHP_EOL;

    $before = file_get_contents($configPath);
    rejectedWith(409, static fn() => LocalInstaller::install($input));
    expect(file_get_contents($configPath) === $before, 'Repeated setup changed completed private settings.');
    expect((int) $application->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0, 'Repeated setup changed saved records.');
    $passed++;
    echo 'PASS repeated setup preserves exact generated settings and existing records' . PHP_EOL;
} catch (Throwable) {
    $failure = true;
    fwrite(STDERR, 'FAIL isolated real-installer provisioning check.' . PHP_EOL);
} finally {
    $application = null;
    // Only a random application identity from this run's generated fixture is eligible.
    if ($administrator instanceof PDO && is_array($generatedSettings) && $sandbox instanceof DatabaseSandbox) {
        $settings = $generatedSettings['database'] ?? [];
        if (($settings['name'] ?? null) === $sandbox->environment['BRAINLOOP_DB_NAME']
            && preg_match('/^brainloop_[a-f0-9]{12}$/D', (string) ($settings['user'] ?? '')) === 1
            && in_array($settings['host'] ?? null, ['127.0.0.1', 'localhost'], true)) {
            $administrator->exec('DROP USER IF EXISTS ' . $administrator->quote($settings['user']) . '@' . $administrator->quote($settings['host']));
        }
    }
    $administrator = null;
    if ($sandbox instanceof DatabaseSandbox) { $sandbox->cleanup(); }
    // Explicitly remove only known files and empty directories made in this fixture.
    foreach (array_merge(['app/config.local.php', 'storage/install.lock'], $files) as $file) {
        if (is_file($fixture . '/' . $file)) { unlink($fixture . '/' . $file); }
    }
    foreach (['storage', 'database', 'app/core', 'app/services', 'app', ''] as $directory) {
        $path = $fixture . ($directory === '' ? '' : '/' . $directory);
        if (is_dir($path)) { rmdir($path); }
    }
}

if ($failure) { exit(1); }
echo $passed . ' real installer integration checks passed using a disposable source copy and database.' . PHP_EOL;
