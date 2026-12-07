<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

/** One-time provisioning for a local XAMPP installation. */
final class LocalInstaller
{
    // The six original tables. databaseIsReady() checks that all of them exist.
    private const CORE_TABLES = ['users', 'decks', 'flashcards', 'card_progress', 'review_history', 'login_attempts'];

    // Every table BrainLoop may own, with its exact columns. Any other table in the chosen database is refused.
    private const TABLE_COLUMNS = [
        'users' => ['id', 'full_name', 'email', 'password_hash', 'created_at', 'updated_at'],
        'decks' => ['id', 'user_id', 'title', 'description', 'subject', 'color', 'created_at', 'updated_at'],
        'flashcards' => ['id', 'deck_id', 'question', 'answer', 'explanation', 'created_at', 'updated_at'],
        'card_progress' => [
            'id',
            'user_id',
            'flashcard_id',
            'review_state',
            'due_at',
            'interval_days',
            'ease_factor',
            'repetition_count',
            'total_reviews',
            'last_rating',
            'last_reviewed_at'
        ],
        'review_history' => [
            'id',
            'user_id',
            'flashcard_id',
            'rating',
            'interval_before',
            'interval_after',
            'reviewed_at',
            'is_practice',
            'submission_key'
        ],
        'login_attempts' => ['id', 'identifier', 'attempted_at'],
        'learn_sessions' => [
            'id',
            'user_id',
            'deck_id',
            'scope',
            'mode',
            'status',
            'total_cards',
            'learned_count',
            'reviewed_count',
            'attempts',
            'correct_attempts',
            'retries',
            'unavailable_count',
            'revision',
            'started_at',
            'finished_at'
        ],
        'learn_session_items' => [
            'id',
            'session_id',
            'original_card_id',
            'flashcard_id',
            'position',
            'attempts',
            'correct_count',
            'written_correct',
            'retries',
            'learned',
            'unavailable',
            'last_correct'
        ],
    ];

    // Required links: deleting the parent row must also delete these child rows (ON DELETE CASCADE).
    private const FOREIGN_KEYS = [
        'decks' => ['user_id' => 'users'],
        'flashcards' => ['deck_id' => 'decks'],
        'card_progress' => ['user_id' => 'users', 'flashcard_id' => 'flashcards'],
        'review_history' => ['user_id' => 'users', 'flashcard_id' => 'flashcards'],
        'learn_sessions' => ['user_id' => 'users'],
        'learn_session_items' => ['session_id' => 'learn_sessions'],
    ];

    // Optional links: deleting the parent row must set this column to NULL (ON DELETE SET NULL).
    private const NULLABLE_FOREIGN_KEYS = [
        'learn_sessions' => ['deck_id' => 'decks'],
        'learn_session_items' => ['flashcard_id' => 'flashcards'],
    ];

    // The private settings file (app/config.local.php) that setup may create.
    private static function configPath(): string
    {
        return dirname(__DIR__) . '/config.local.php';
    }

    public static function needsSetup(): bool
    {
        // Once a private settings file exists (even as a broken symlink), setup is closed.
        $path = self::configPath();
        if (file_exists($path) || is_link($path)) { return false; }
        // A phpMyAdmin import with the default local connection needs no configuration file.
        return !self::databaseIsReady();
    }

    public static function databaseIsReady(?PDO $pdo = null): bool
    {
        // Any failure here (no MySQL, wrong settings, unrelated tables) simply means "not ready yet".
        try {
            $pdo ??= Database::mysqlConnection();
            $name = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
            self::assertCompatibleDatabase($pdo, $name);
            $tables = $pdo->query("SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME IN ('users','decks','flashcards','card_progress','review_history','login_attempts')");
            // Existing six-table installations upgrade through the front controller's additive migration.
            return (int) $tables->fetchColumn() === count(self::CORE_TABLES);
        } catch (Throwable) {
            return false;
        }
    }

    // Only a visitor on this same computer (IPv4 or IPv6 loopback address) counts as local.
    public static function isLocalRequest(): bool
    {
        $address = $_SERVER['REMOTE_ADDR'] ?? null;
        return is_string($address) && in_array($address, ['127.0.0.1', '::1'], true);
    }

    public static function isAvailable(): bool
    {
        return self::isLocalRequest() && self::needsSetup();
    }

    /**
     * The front controller validates the POST method and CSRF token first.
     * All exceptions from this method contain display-safe messages only.
     */
    public static function install(array $input): void
    {
        // Refuse other computers before any database work starts.
        if (!self::isLocalRequest()) {
            throw new RuntimeException('Local setup is available only from this computer.', 403);
        }
        self::provision($input);
    }

    // Used by scripts/setup-xampp.php, which runs from the command line instead of the browser.
    public static function installFromCli(array $input): void
    {
        if (PHP_SAPI !== 'cli') {
            throw new RuntimeException('Command-line setup is available only in PHP CLI.', 403);
        }
        self::provision($input);
    }

    private static function provision(array $input): void
    {
        // Setup runs only once: it stops when a settings file exists or the database is already ready.
        if (!self::needsSetup()) {
            throw new RuntimeException('Setup is already closed. Existing private settings are never overwritten.', 409);
        }
        // Check the PHP version and the MySQL driver before touching anything.
        if (PHP_VERSION_ID < 80200) {
            throw new RuntimeException('Use XAMPP with PHP 8.2 or newer to run BrainLoop.', 503);
        }
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Enable the pdo_mysql extension in XAMPP PHP, then restart Apache and try again.', 503);
        }
        $settings = self::validate($input);
        // Database::migrate() below reads this schema file.
        $project = dirname(__DIR__, 2);
        if (!is_file($project . '/database/schema.mysql.sql')) {
            throw new RuntimeException('The database schema file is missing. Restore the complete BrainLoop folder before setup.', 503);
        }
        // Create the private storage folder if needed.
        // The last is_dir() covers another request creating it at the same moment.
        $storage = $project . '/storage';
        if (!is_dir($storage) && !@mkdir($storage, 0700, true) && !is_dir($storage)) {
            throw new RuntimeException('Allow Apache to create the private BrainLoop storage folder, then try again.', 503);
        }
        // Open (or create) a lock file so that only one setup can run at a time.
        $lock = @fopen($storage . '/install.lock', 'c');
        if ($lock === false) {
            throw new RuntimeException('Allow Apache to write to the private BrainLoop storage folder, then try again.', 503);
        }
        @chmod($storage . '/install.lock', 0600);
        // $locked and $createdConfig tell the catch and finally blocks what to clean up.
        $locked = false;
        $admin = null;
        $createdConfig = false;
        try {
            // Take the lock without waiting; if another request already holds it, stop here.
            if (!flock($lock, LOCK_EX | LOCK_NB)) {
                throw new RuntimeException('Another setup is running. Wait a moment and reload this page.', 409);
            }
            $locked = true;
            // Check again while holding the lock, in case another request has just finished setup.
            // clearstatcache() makes PHP look at the disk again instead of a cached file result.
            clearstatcache(true, self::configPath());
            if (!self::needsSetup()) {
                throw new RuntimeException('Setup has already finished in another request. Reload BrainLoop to continue.', 409);
            }

            // Connect to MySQL without selecting a database, because it may not exist yet.
            try {
                $admin = Database::mysqlConnection(false, $settings);
            } catch (Throwable $connectionError) {
                // Messages from our own checks are shown as they are; driver errors get a friendly hint instead.
                if ($connectionError instanceof RuntimeException && !($connectionError instanceof PDOException)) {
                    throw new RuntimeException($connectionError->getMessage(), 422);
                }
                throw new RuntimeException('Could not connect to local MySQL. Start the MySQL server and check the port and database username. Leave the database password empty only when the local account has no password.', 422);
            }
            // It must be genuine MySQL 8.0.16+, and the chosen database must not hold unrelated or different tables.
            self::assertServerVersion($admin);
            self::assertCompatibleDatabase($admin, $settings['name']);
            $databaseName = $settings['name'];
            // The name is safe inside backticks because validate() allows only letters, numbers, and underscores.
            // CREATE ... IF NOT EXISTS and the schema file only add what is missing; existing data stays.
            try {
                $admin->exec('CREATE DATABASE IF NOT EXISTS `' . $databaseName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
                $admin->exec('USE `' . $databaseName . '`');
                Database::migrate($admin);
            } catch (Throwable) {
                throw new RuntimeException('Could not initialize the database. Use a local MySQL account with CREATE permissions. Existing data has been kept.', 422);
            }
            // MySQL on Windows may normalize the database name to lowercase.
            $databaseName = Database::databaseName((string) $admin->query('SELECT DATABASE()')->fetchColumn());
            // Add the demo account and sample decks; existing accounts and decks are left as they are.
            DemoSeeder::seed($admin);

            // Local installation uses the supplied account unchanged; it never changes server users.
            $appSettings = array_replace($settings, ['driver' => 'mysql', 'name' => $databaseName]);
            // A settings file is needed only when the entered values differ from the current configuration.
            $current = config()['database'];
            $saveConfiguration = false;
            foreach (['host', 'port', 'name', 'user', 'password'] as $key) {
                if ((string) $appSettings[$key] !== (string) $current[$key]) { $saveConfiguration = true; }
            }
            if (!$saveConfiguration) { return; }
            if (!is_writable(dirname(self::configPath()))) {
                throw new RuntimeException('Allow Apache to write the private connection settings, or use the default local settings with a phpMyAdmin import.', 503);
            }
            // var_export() turns the settings into PHP array code for the new file.
            $contents = "<?php\ndeclare(strict_types=1);\n\n// Private local credentials. Excluded from Git.\nreturn "
                . var_export(['env' => 'development', 'https' => false, 'database' => $appSettings], true) . ";\n";
            // Mode "x" creates the file only if it does not exist yet, so an existing file is never overwritten.
            $file = @fopen(self::configPath(), 'x');
            if ($file === false) {
                throw new RuntimeException('Could not create private settings. Existing files are never overwritten. Check folder permissions and reload BrainLoop.', 409);
            }
            // From here on, a failure deletes the unfinished file in the catch block below.
            $createdConfig = true;
            @chmod(self::configPath(), 0600);
            try {
                // fwrite() may save only part of the text, so keep writing until all of it is saved.
                $offset = 0;
                while ($offset < strlen($contents)) {
                    $written = fwrite($file, substr($contents, $offset));
                    if ($written === false || $written === 0) {
                        throw new RuntimeException('Could not save the complete private settings file. Check available disk space and folder permissions, then try again.', 503);
                    }
                    $offset += $written;
                }
                if (!fflush($file)) {
                    throw new RuntimeException('Could not save the private settings file. Check available disk space and try again.', 503);
                }
            } finally {
                fclose($file);
            }
            // The file is complete, so it must be kept.
            $createdConfig = false;
        } catch (Throwable $error) {
            // Remove a half-written settings file so that setup can be tried again.
            if ($createdConfig) {
                @unlink(self::configPath());
            }
            // Our own messages are safe to show; anything else (such as a database error) gets a general message.
            if ($error instanceof RuntimeException && !($error instanceof PDOException)) {
                throw $error;
            }
            throw new RuntimeException('Local setup could not finish. Check XAMPP MySQL and folder permissions, then try again. Existing data has been kept.', 503);
        } finally {
            // Always release and close the lock file, whether setup worked or not.
            if ($locked) { flock($lock, LOCK_UN); }
            fclose($lock);
        }
    }

    private static function validate(array $input): array
    {
        // Each field, if present, must be plain text; the port may also be a whole number.
        foreach (['host', 'port', 'name', 'admin_user', 'admin_password'] as $field) {
            if (isset($input[$field]) && !is_string($input[$field]) && !($field === 'port' && is_int($input[$field]))) {
                throw new RuntimeException('Use ordinary text values in the setup fields.', 422);
            }
        }
        // Missing fields fall back to the usual XAMPP values: 127.0.0.1, port 3306, user root, empty password.
        // Only a MySQL server on this computer is accepted.
        $host = strtolower(trim((string) ($input['host'] ?? '127.0.0.1')));
        if (!in_array($host, ['127.0.0.1', 'localhost'], true)) {
            throw new RuntimeException('For local XAMPP setup, the database host must be 127.0.0.1 or localhost.', 422);
        }
        // 1 to 5 digits without a leading zero, and no higher than 65535.
        $port = trim((string) ($input['port'] ?? '3306'));
        if (!preg_match('/^[1-9][0-9]{0,4}$/D', $port) || (int) $port > 65535) {
            throw new RuntimeException('Enter a MySQL port from 1 to 65535. XAMPP normally uses 3306.', 422);
        }
        // Database::databaseName() throws unless the name is 1 to 64 letters, numbers, or underscores.
        $name = trim((string) ($input['name'] ?? 'brainloop'));
        try {
            Database::databaseName($name);
        } catch (RuntimeException) {
            throw new RuntimeException('Use only letters, numbers, and underscores in the database name, up to 64 characters.', 422);
        }
        // The username must be 1 to 80 characters.
        // The password may be empty, but it must have no null bytes and be at most 4096 bytes.
        $username = trim((string) ($input['admin_user'] ?? 'root'));
        $password = (string) ($input['admin_password'] ?? '');
        if (!valid_text($username, 1, 80) || str_contains($password, "\0") || strlen($password) > 4096) {
            throw new RuntimeException('Enter a valid local MySQL username and password.', 422);
        }
        return [
            'driver' => 'mysql',
            'host' => $host,
            'port' => (int) $port,
            'name' => $name,
            'user' => $username,
            'password' => $password
        ];
    }

    // BrainLoop needs a genuine MySQL server, version 8.0.16 or newer.
    private static function assertServerVersion(PDO $pdo): void
    {
        Database::assertMySQLServer($pdo);
    }

    /** Refuse unrelated or incompatible tables before executing any CREATE statements. */
    private static function assertCompatibleDatabase(PDO $pdo, string $name): void
    {
        $tables = $pdo->prepare('SELECT TABLE_NAME, TABLE_TYPE, ENGINE, TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
        $tables->execute([$name]);
        foreach ($tables->fetchAll() as $table) {
            $tableName = (string) $table['TABLE_NAME'];
            // Each table must be a known BrainLoop table, a normal InnoDB table (not a view),
            // and use a utf8mb4 collation.
            if (
                !isset(self::TABLE_COLUMNS[$tableName])
                || $table['TABLE_TYPE'] !== 'BASE TABLE'
                || strcasecmp((string) $table['ENGINE'], 'InnoDB') !== 0
                || !str_starts_with((string) $table['TABLE_COLLATION'], 'utf8mb4_')
            ) {
                self::incompatibleDatabase();
            }

            // Every column must have a usable type, and the table must have exactly the expected columns.
            $columns = $pdo->prepare('SELECT COLUMN_NAME, DATA_TYPE, COLUMN_TYPE, COLUMN_KEY, EXTRA, CHARACTER_MAXIMUM_LENGTH FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ?');
            $columns->execute([$name, $tableName]);
            $found = [];
            foreach ($columns->fetchAll() as $column) {
                $columnName = (string) $column['COLUMN_NAME'];
                $found[] = $columnName;
                if (!self::compatibleColumn($columnName, $column)) { self::incompatibleDatabase(); }
            }
            $expected = self::TABLE_COLUMNS[$tableName];
            // Sort both lists so the column order does not matter.
            sort($found);
            sort($expected);
            if ($found !== $expected) { self::incompatibleDatabase(); }

            // Collect the unique indexes (the primary key included) as lists of column names.
            $indexes = $pdo->prepare('SELECT INDEX_NAME, COLUMN_NAME FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND NON_UNIQUE = 0 ORDER BY INDEX_NAME, SEQ_IN_INDEX');
            $indexes->execute([$name, $tableName]);
            $unique = [];
            foreach ($indexes->fetchAll() as $index) {
                $unique[$index['INDEX_NAME']][] = $index['COLUMN_NAME'];
            }
            // One account per email, one progress row per card, and one saved review per submission key.
            $required = match ($tableName) {
                'users' => 'email',
                'card_progress' => 'flashcard_id',
                'review_history' => 'submission_key',
                default => null
            };
            if ($required !== null && !in_array([$required], $unique, true)) { self::incompatibleDatabase(); }
            // A Learn session may hold each original card once, and each position once.
            if ($tableName === 'learn_session_items' && (
                !in_array(['session_id', 'original_card_id'], $unique, true)
                || !in_array(['session_id', 'position'], $unique, true)
            )) {
                self::incompatibleDatabase();
            }

            // Read the foreign keys that point to an id column, together with their ON DELETE rule.
            $foreign = $pdo->prepare('SELECT k.COLUMN_NAME,k.REFERENCED_TABLE_NAME,k.REFERENCED_COLUMN_NAME,r.DELETE_RULE FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON k.CONSTRAINT_SCHEMA=r.CONSTRAINT_SCHEMA AND k.TABLE_NAME=r.TABLE_NAME AND k.CONSTRAINT_NAME=r.CONSTRAINT_NAME WHERE k.TABLE_SCHEMA=? AND k.TABLE_NAME=? AND k.REFERENCED_TABLE_NAME IS NOT NULL');
            $foreign->execute([$name, $tableName]);
            $references = [];
            foreach ($foreign->fetchAll() as $key) {
                if ($key['REFERENCED_COLUMN_NAME'] === 'id') {
                    $references[$key['COLUMN_NAME']] = [$key['REFERENCED_TABLE_NAME'], $key['DELETE_RULE']];
                }
            }
            // Each expected link must exist, point to the right table, and use the right ON DELETE rule.
            foreach (self::FOREIGN_KEYS[$tableName] ?? [] as $column => $target) {
                if (($references[$column] ?? null) !== [$target, 'CASCADE']) { self::incompatibleDatabase(); }
            }
            foreach (self::NULLABLE_FOREIGN_KEYS[$tableName] ?? [] as $column => $target) {
                if (($references[$column] ?? null) !== [$target, 'SET NULL']) { self::incompatibleDatabase(); }
            }
        }
    }

    /** Checks that one column has a type BrainLoop can use. Unknown column names are never compatible. */
    private static function compatibleColumn(string $name, array $column): bool
    {
        $type = strtolower((string) $column['DATA_TYPE']);
        // Every id is an unsigned BIGINT primary key with AUTO_INCREMENT.
        if ($name === 'id') {
            return $type === 'bigint' && str_contains((string) $column['COLUMN_TYPE'], 'unsigned')
                && $column['COLUMN_KEY'] === 'PRI' && str_contains((string) $column['EXTRA'], 'auto_increment');
        }
        // Columns that hold another row's id, plus total_reviews and attempted_at, must be unsigned BIGINT.
        if (in_array($name, ['user_id', 'deck_id', 'flashcard_id', 'total_reviews', 'attempted_at', 'session_id', 'original_card_id'], true)) {
            return $type === 'bigint' && str_contains((string) $column['COLUMN_TYPE'], 'unsigned');
        }
        if (in_array($name, ['created_at', 'updated_at', 'due_at', 'last_reviewed_at', 'reviewed_at', 'started_at', 'finished_at'], true)) {
            return $type === 'datetime';
        }
        if (in_array($name, ['description', 'question', 'answer', 'explanation'], true)) {
            return in_array($type, ['text', 'mediumtext', 'longtext'], true);
        }
        // Scheduling intervals and the ease factor may be stored as decimal or floating-point numbers.
        if (in_array($name, ['interval_days', 'interval_before', 'interval_after'], true)) {
            return in_array($type, ['double', 'float', 'decimal'], true);
        }
        if ($name === 'ease_factor') {
            return in_array($type, ['decimal', 'double', 'float'], true);
        }
        // Counters and positions are unsigned INT.
        if (in_array($name, [
            'repetition_count',
            'position',
            'total_cards',
            'learned_count',
            'reviewed_count',
            'attempts',
            'correct_attempts',
            'retries',
            'unavailable_count',
            'revision',
            'correct_count',
            'written_correct'
        ], true)) {
            return $type === 'int' && str_contains((string) $column['COLUMN_TYPE'], 'unsigned');
        }
        // Yes/no flags are TINYINT.
        if (in_array($name, ['is_practice', 'learned', 'unavailable', 'last_correct'], true)) {
            return $type === 'tinyint';
        }
        // Short text columns must be CHAR or VARCHAR and at least this many characters long.
        $minimum = [
            'full_name' => 80,
            'email' => 254,
            'password_hash' => 255,
            'title' => 120,
            'subject' => 80,
            'color' => 7,
            'review_state' => 16,
            'last_rating' => 8,
            'rating' => 8,
            'submission_key' => 64,
            'identifier' => 64,
            'scope' => 4,
            'mode' => 8,
            'status' => 12
        ];
        return isset($minimum[$name]) && in_array($type, ['char', 'varchar'], true) && (int) $column['CHARACTER_MAXIMUM_LENGTH'] >= $minimum[$name];
    }

    // One shared message for every schema problem found above.
    private static function incompatibleDatabase(): never
    {
        throw new RuntimeException('This database contains unrelated tables or an incompatible BrainLoop schema. Choose a new database name. Existing tables have not been changed.', 422);
    }
}
