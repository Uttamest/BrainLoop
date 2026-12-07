<?php
declare(strict_types=1);

// Sample-content tests: the three sample decks, the demo login and database/brainloop.sql.
// Unless --unit-only is given, it also seeds and imports into temporary MySQL databases to show
// that running the seeder or the SQL file again never overwrites existing passwords, decks or cards.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require dirname(__DIR__) . '/app/bootstrap.php';
require __DIR__ . '/DatabaseSandbox.php';

use App\Core\Database;
use App\Services\DemoSeeder;
use App\Services\LocalInstaller;
use App\Services\SampleContent;

$passed = 0;
$failed = 0;
/** Run one named check: it fails if it throws an exception or returns false. */
function demoCheck(string $name, callable $check): void
{
    global $passed, $failed;
    try {
        if ($check() === false) { throw new RuntimeException('Assertion returned false.'); }
        ++$passed;
        echo 'PASS ' . $name . PHP_EOL;
    } catch (Throwable $error) {
        ++$failed;
        echo 'FAIL ' . $name . ': ' . $error->getMessage() . PHP_EOL;
    }
}
/** Number of rows in a table (the table names are fixed in this test file). */
function demoCount(PDO $pdo, string $table): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM ' . $table)->fetchColumn();
}
/** Run the SQL import file against a sandbox test database, one statement at a time. */
function importFixture(PDO $pdo, string $script, string $database): void
{
    // Only a database created by DatabaseSandbox (brainloop_test_ + 16 hex characters) may be used.
    if (!preg_match('/^brainloop_test_[a-f0-9]{16}$/D', $database)) {
        throw new RuntimeException('Refusing to import outside the owned test database.');
    }
    // Point the script at the test database instead of the real "brainloop" database, and check that it worked.
    $script = str_replace(
        ['CREATE DATABASE IF NOT EXISTS `brainloop`', 'USE `brainloop`'],
        ['CREATE DATABASE IF NOT EXISTS `' . $database . '`', 'USE `' . $database . '`'],
        $script
    );
    if (str_contains($script, 'USE `brainloop`') || str_contains($script, 'CREATE DATABASE IF NOT EXISTS `brainloop`')) {
        throw new RuntimeException('The import fixture was not isolated.');
    }
    // This import has no stored routines; preserve quoted text while splitting its SQL statements.
    $statement = '';
    $quote = null;
    $length = strlen($script);
    try {
        for ($index = 0; $index < $length; ++$index) {
            $character = $script[$index];
            // Outside quotes, "--" followed by whitespace starts a comment: skip to the end of the line.
            if (
                $quote === null
                && $character === '-'
                && ($script[$index + 1] ?? '') === '-'
                && preg_match('/\s/', $script[$index + 2] ?? ' ')
            ) {
                while ($index < $length && $script[$index] !== "\n") {
                    ++$index;
                }
                $statement .= "\n";
                continue;
            }
            // Inside quotes every character is kept. A doubled quote character is an escaped quote,
            // so only a single one ends the quoted text.
            if ($quote !== null) {
                $statement .= $character;
                if ($character === $quote) {
                    if (($script[$index + 1] ?? '') === $quote) {
                        $statement .= $script[++$index];
                    } else {
                        $quote = null;
                    }
                }
                continue;
            }
            if (in_array($character, ["'", '"', '`'], true)) { $quote = $character; }
            // A semicolon outside quotes ends the statement, which is run straight away.
            if ($character === ';') {
                if (trim($statement) !== '') { $pdo->exec($statement); }
                $statement = '';
            } else {
                $statement .= $character;
            }
        }
        if (trim($statement) !== '') { $pdo->exec($statement); }
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $error;
    }
}

// Checks that need no database: the sample data, the SQL file and the installer rules.
$decks = SampleContent::decks();
$schema = (string) file_get_contents(dirname(__DIR__) . '/database/schema.mysql.sql');
$sql = (string) file_get_contents(dirname(__DIR__) . '/database/brainloop.sql');
demoCheck('The three requested sample decks are present', fn () =>
    array_column($decks, 'title') === ['Korean Basics', 'General Knowledge', 'Computer Basics']);
demoCheck('Every sample deck has ten useful nonempty cards', function () use ($decks) {
    foreach ($decks as $deck) {
        if (count($deck['cards']) !== 10) { return false; }
        foreach ($deck['cards'] as [$question, $answer, $explanation]) {
            if (!valid_text($question, 1, 2000) || !valid_text($answer, 1, 5000) || !valid_text($explanation, 1, 5000)) {
                return false;
            }
        }
    }
    return true;
});
demoCheck('Korean sample content preserves UTF-8 text', fn () =>
    str_contains(json_encode($decks, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), '안녕하세요'));
demoCheck('The published demo password verifies against a bcrypt hash', fn () =>
    password_verify('BrainLoop123!', DemoSeeder::PASSWORD_HASH) && str_starts_with(DemoSeeder::PASSWORD_HASH, '$2y$'));
// brainloop.sql must be exactly the text that scripts/build-import.php would generate now.
demoCheck('The SQL import matches the shared PHP source', fn () => $sql === DemoSeeder::importSql($schema));
demoCheck('The import creates and selects brainloop using utf8mb4', fn () =>
    str_contains($sql, 'CREATE DATABASE IF NOT EXISTS `brainloop`')
    && str_contains($sql, 'USE `brainloop`')
    && str_contains($sql, 'SET NAMES utf8mb4'));
demoCheck('The import leaves review history untouched', fn () => !preg_match('/INSERT\s+INTO\s+review_history/i', $sql));
demoCheck('Installer defaults use the existing local root account with no password', function () {
    // validate() is private, so reflection is used to call it with an empty form.
    $validate = new ReflectionMethod(LocalInstaller::class, 'validate');
    $settings = $validate->invoke(null, []);
    return $settings['host'] === '127.0.0.1'
        && $settings['port'] === 3306
        && $settings['user'] === 'root'
        && $settings['password'] === '';
});
demoCheck('Remote setup is rejected before any database changes', function () {
    // Pretend the request comes from another computer, then restore REMOTE_ADDR in "finally".
    $previous = $_SERVER['REMOTE_ADDR'] ?? null;
    try {
        $_SERVER['REMOTE_ADDR'] = '198.51.100.10';
        try {
            LocalInstaller::install([]);
        } catch (RuntimeException $error) {
            return $error->getCode() === 403;
        }
        return false;
    } finally {
        if ($previous === null) {
            unset($_SERVER['REMOTE_ADDR']);
        } else {
            $_SERVER['REMOTE_ADDR'] = $previous;
        }
    }
});

// With --unit-only the suite stops here and never connects to MySQL.
if (in_array('--unit-only', $argv, true)) {
    echo "\n{$passed} demo unit checks passed; {$failed} failed. No database connection requested.\n";
    exit($failed === 0 ? 0 : 1);
}

// Database checks in temporary sandbox databases.
try {
    $sandbox = new DatabaseSandbox($argv);
    $sandbox->apply();
    $GLOBALS['brainloop_config'] = require dirname(__DIR__) . '/app/config.php';
    $sandbox->assertConfiguration(config());
    $pdo = db();
    Database::migrate($pdo);
    demoCheck('The fixture is a genuine MySQL server', function () use ($pdo) {
        Database::assertMySQLServer($pdo);
        return stripos((string) $pdo->query('SELECT @@version_comment')->fetchColumn(), 'MySQL') !== false;
    });
    $first = DemoSeeder::seed($pdo);
    demoCheck('Fresh setup creates one demo account, three decks, and thirty cards', fn () =>
        $first['created_user']
        && $first['decks'] === 3
        && $first['cards'] === 30
        && demoCount($pdo, 'users') === 1
        && demoCount($pdo, 'flashcards') === 30);
    demoCheck('Demo login works and no plaintext password is stored', function () use ($pdo) {
        $hash = $pdo->query("SELECT password_hash FROM users WHERE email='demo@brainloop.local'")->fetchColumn();
        return password_verify('BrainLoop123!', $hash) && $hash !== 'BrainLoop123!';
    });
    demoCheck('All sample cards begin due immediately with untouched scheduling state', fn () =>
        (int) $pdo->query("SELECT COUNT(*) FROM card_progress WHERE due_at<=UTC_TIMESTAMP() AND review_state='new' AND total_reviews=0 AND repetition_count=0 AND interval_days=0")->fetchColumn() === 30);
    demoCheck('Sample setup leaves genuine analytics history empty', fn () => demoCount($pdo, 'review_history') === 0);
    $again = DemoSeeder::seed($pdo);
    demoCheck('Repeated PHP seeding is idempotent', fn () =>
        !$again['created_user']
        && $again['decks'] === 0
        && $again['cards'] === 0
        && demoCount($pdo, 'decks') === 3
        && demoCount($pdo, 'flashcards') === 30);
    // Change the demo password and one card answer, then seed again: neither change may be undone.
    $customHash = password_hash('Learner-changed-demo-password', PASSWORD_BCRYPT);
    $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([$customHash, $first['user_id']]);
    $cardId = (int) $pdo->query('SELECT MIN(id) FROM flashcards')->fetchColumn();
    $pdo->prepare('UPDATE flashcards SET answer=? WHERE id=?')->execute(['My own revised answer', $cardId]);
    DemoSeeder::seed($pdo);
    demoCheck('Existing demo passwords and edited cards are not reset', fn () =>
        $pdo->query("SELECT password_hash FROM users WHERE email='demo@brainloop.local'")->fetchColumn() === $customHash
        && $pdo->query('SELECT answer FROM flashcards WHERE id=' . $cardId)->fetchColumn() === 'My own revised answer');
    demoCheck('An unknown requested account is not created implicitly', function () use ($pdo) {
        try {
            DemoSeeder::seed($pdo, 'missing@example.test');
        } catch (RuntimeException) {
            return demoCount($pdo, 'users') === 1;
        }
        return false;
    });
    // A second account that already owns its own deck called "Korean Basics".
    // Seeding this account must keep that deck and add only the two other sample decks.
    $stamp = gmdate('Y-m-d H:i:s');
    $pdo->prepare('INSERT INTO users(full_name,email,password_hash,created_at,updated_at) VALUES(?,?,?,?,?)')->execute([
        'Other Learner',
        'other@example.test',
        password_hash('Different-password', PASSWORD_BCRYPT),
        $stamp,
        $stamp
    ]);
    $otherId = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) VALUES(?,?,?,?,?,?,?)')
        ->execute([$otherId, 'Korean Basics', 'My existing personal deck', 'Personal', '#6C5CE7', $stamp, $stamp]);
    $personalDeck = (int) $pdo->lastInsertId();
    $pdo->prepare('INSERT INTO flashcards(deck_id,question,answer,created_at,updated_at) VALUES(?,?,?,?,?)')
        ->execute([$personalDeck, 'Personal question', 'Personal answer', $stamp, $stamp]);
    $target = DemoSeeder::seed($pdo, 'other@example.test');
    demoCheck('Seeding another account preserves its existing same-title deck', fn () =>
        $target['decks'] === 2
        && $target['cards'] === 20
        && $pdo->query('SELECT description FROM decks WHERE id=' . $personalDeck)
            ->fetchColumn() === 'My existing personal deck'
        && (int) $pdo->query('SELECT COUNT(*) FROM flashcards WHERE deck_id=' . $personalDeck)->fetchColumn() === 1);
    demoCheck('Sample decks remain isolated by account ownership', fn () =>
        (int) $pdo->query('SELECT COUNT(*) FROM decks WHERE user_id=' . $first['user_id'])->fetchColumn() === 3
        && (int) $pdo->query('SELECT COUNT(*) FROM decks WHERE user_id=' . $otherId)->fetchColumn() === 3);
    // Import brainloop.sql into this same database: the changed password and card must survive.
    importFixture($pdo, $sql, $sandbox->environment['BRAINLOOP_DB_NAME']);
    demoCheck('SQL re-import preserves an existing demo password and edits', fn () =>
        $pdo->query("SELECT password_hash FROM users WHERE email='demo@brainloop.local'")->fetchColumn() === $customHash
        && $pdo->query('SELECT answer FROM flashcards WHERE id=' . $cardId)->fetchColumn() === 'My own revised answer');
    // A second, empty sandbox database that is filled only by the SQL file (imported twice).
    $sqlSandbox = new DatabaseSandbox($argv);
    $sqlPdo = $sqlSandbox->connection();
    importFixture($sqlPdo, $sql, $sqlSandbox->environment['BRAINLOOP_DB_NAME']);
    demoCheck('The standalone SQL file installs thirty cards into an empty database', fn () =>
        demoCount($sqlPdo, 'users') === 1
        && demoCount($sqlPdo, 'decks') === 3
        && demoCount($sqlPdo, 'flashcards') === 30
        && demoCount($sqlPdo, 'card_progress') === 30);
    demoCheck('SQL-imported Korean text and demo login work', fn () =>
        str_contains((string) $sqlPdo->query('SELECT question FROM flashcards ORDER BY id LIMIT 1')->fetchColumn(), '안녕하세요')
        && password_verify('BrainLoop123!', $sqlPdo->query('SELECT password_hash FROM users LIMIT 1')->fetchColumn()));
    importFixture($sqlPdo, $sql, $sqlSandbox->environment['BRAINLOOP_DB_NAME']);
    demoCheck('The standalone SQL file is idempotent with empty initial review history', fn () =>
        demoCount($sqlPdo, 'users') === 1
        && demoCount($sqlPdo, 'decks') === 3
        && demoCount($sqlPdo, 'flashcards') === 30
        && demoCount($sqlPdo, 'review_history') === 0);
    demoCheck('An imported complete schema is recognized as ready without a config write', fn () =>
        LocalInstaller::databaseIsReady($sqlPdo));
    demoCheck(
        'An existing six-table installation gains Learn without resetting its data or reopening setup',
        function () use ($sqlPdo): bool {
            $baseline = [];
            foreach (['users', 'decks', 'flashcards', 'card_progress', 'review_history', 'login_attempts'] as $table) {
                $baseline[$table] = $sqlPdo->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAll();
            }
            // Simulate an older install that only has the six original tables.
            $sqlPdo->exec('DROP TABLE learn_session_items');
            $sqlPdo->exec('DROP TABLE learn_sessions');
            if (!LocalInstaller::databaseIsReady($sqlPdo)) { return false; }
            // migrate() must add the two Learn tables back without changing any existing row.
            Database::migrate($sqlPdo);
            foreach ($baseline as $table => $rows) {
                if ($sqlPdo->query('SELECT * FROM ' . $table . ' ORDER BY id')->fetchAll() !== $rows) { return false; }
            }
            return LocalInstaller::databaseIsReady($sqlPdo)
                && (int) $sqlPdo->query('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()')
                    ->fetchColumn() === 8;
        }
    );
    demoCheck(
        'Readiness rejects a Learn table missing its queue-position uniqueness constraint',
        function () use ($sqlPdo): bool {
            // Without this unique index the database must not count as ready. The index is added back afterwards.
            $sqlPdo->exec('ALTER TABLE learn_session_items DROP INDEX uq_learn_item_position');
            $rejected = !LocalInstaller::databaseIsReady($sqlPdo);
            $sqlPdo->exec('ALTER TABLE learn_session_items ADD UNIQUE KEY uq_learn_item_position (session_id,position)');
            return $rejected && LocalInstaller::databaseIsReady($sqlPdo);
        }
    );
} catch (Throwable $error) {
    ++$failed;
    echo 'FAIL MySQL demo integration could not finish: ' . $error->getMessage() . PHP_EOL;
}

echo "\n{$passed} demo checks passed; {$failed} failed. All integration data used owned temporary MySQL databases.\n";
exit($failed === 0 ? 0 : 1);
