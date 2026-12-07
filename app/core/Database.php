<?php
declare(strict_types=1);
namespace App\Core;

use PDO;
use RuntimeException;

/** Opens the MySQL connection used by the app and creates the database tables. */
final class Database
{
    // One shared connection per request, opened the first time it is needed.
    private static ?PDO $pdo = null;

    /** BrainLoop supports only MySQL, so any other configured driver is an error. */
    public static function driver(): string
    {
        if ((config()['database']['driver'] ?? 'mysql') !== 'mysql') {
            throw new RuntimeException('BrainLoop requires the MySQL database driver. Update your private database configuration.');
        }
        return 'mysql';
    }

    /** Checks the connection settings and opens a new PDO connection to MySQL. */
    public static function mysqlConnection(bool $withDatabase = true, ?array $settings = null): PDO
    {
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Enable pdo_mysql in your PHP configuration. See README.');
        }
        // Use the settings passed in (for example by the setup page), otherwise the configured ones.
        $settings ??= config()['database'];
        // Check each value before it is put into the connection string,
        // so a value such as "localhost;dbname=other" cannot add extra connection options.
        if (
            !is_string($settings['host'] ?? null)
            || strlen($settings['host']) > 253
            || !preg_match('/^[A-Za-z0-9_.:-]+$/D', $settings['host'])
        ) {
            throw new RuntimeException('Use a valid database hostname without connection-string delimiters.');
        }
        $port = $settings['port'] ?? null;
        if (
            (!is_int($port) && !is_string($port))
            || !preg_match('/^[1-9][0-9]{0,4}$/D', (string) $port)
            || (int) $port > 65535
        ) {
            throw new RuntimeException('Use a database port from 1 to 65535.');
        }
        if (
            !is_string($settings['user'] ?? null)
            || $settings['user'] === ''
            || str_contains($settings['user'], "\0")
            || !is_string($settings['password'] ?? null)
            || str_contains($settings['password'], "\0")
        ) {
            throw new RuntimeException('Use valid private database credentials.');
        }
        if (!is_string($settings['name'] ?? null)) { throw new RuntimeException('Use a valid database name.'); }
        $name = self::databaseName((string) $settings['name']);
        // With $withDatabase = false no database is selected (used during setup, when the database may not exist yet).
        $dsn = 'mysql:host=' . $settings['host']
            . ';port=' . (int) $settings['port']
            . ($withDatabase ? ';dbname=' . $name : '')
            . ';charset=utf8mb4';
        $pdo = new PDO($dsn, (string) $settings['user'], (string) $settings['password'], self::options());
        self::assertMySQLServer($pdo);
        // Work in UTC, and use a strict SQL mode so invalid values cause an error instead of being changed silently.
        $pdo->exec("SET time_zone = '+00:00'");
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,ONLY_FULL_GROUP_BY'");
        return $pdo;
    }

    /** Makes sure the server reports itself as MySQL, version 8.0.16 or newer. */
    public static function assertMySQLServer(PDO $pdo): void
    {
        $server = $pdo->query('SELECT VERSION() AS version, @@version_comment AS product')->fetch();
        $version = (string) ($server['version'] ?? '');
        $product = (string) ($server['product'] ?? '');
        // Stop if another database service (for example MariaDB) is running on the configured port.
        if (stripos($product, 'MySQL') === false) {
            throw new RuntimeException('BrainLoop requires a genuine MySQL server. The selected service is not MySQL. Check the configured database port.');
        }
        // The schema uses CHECK constraints, which MySQL enforces from version 8.0.16.
        if (!preg_match('/^(\d+\.\d+\.\d+)/', $version, $match) || version_compare($match[1], '8.0.16', '<')) {
            throw new RuntimeException('BrainLoop requires MySQL 8.0.16 or newer.');
        }
    }

    /** Allows only simple database names, because the name is placed directly into the connection string. */
    public static function databaseName(string $name): string
    {
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/D', $name)) {
            throw new RuntimeException('Use only letters, numbers, and underscores in the database name (maximum 64 characters).');
        }
        return $name;
    }

    // PDO options: throw an exception on every database error, return rows as associative arrays,
    // use real prepared statements, and never run several SQL statements in one call.
    private static function options(): array
    {
        return [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_MULTI_STATEMENTS => false
        ];
    }

    /** Returns the shared connection and opens it on the first call. */
    public static function connection(): PDO
    {
        if (self::$pdo !== null) { return self::$pdo; }
        self::driver();
        return self::$pdo = self::mysqlConnection();
    }

    /** Creates any missing tables from database/schema.mysql.sql (every table uses CREATE TABLE IF NOT EXISTS). */
    public static function migrate(?PDO $connection = null): void
    {
        $pdo = $connection ?? self::connection();
        if ($pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('BrainLoop schema initialization requires a MySQL connection.');
        }
        self::assertMySQLServer($pdo);
        $file = dirname(__DIR__, 2) . '/database/schema.mysql.sql';
        $schema = file_get_contents($file);
        if ($schema === false) { throw new RuntimeException('The database schema file is missing.'); }
        // The checked-in schema contains CREATE statements without stored routines.
        // That is why the file can simply be split at each ";" and run one statement at a time
        // (so the "--" comments in the schema must never contain a semicolon).
        foreach (explode(';', $schema) as $statement) {
            if (trim($statement) !== '') { $pdo->exec($statement); }
        }
    }
}
