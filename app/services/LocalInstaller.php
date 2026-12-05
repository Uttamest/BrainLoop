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
    private const MIN_PHP_VERSION = 80200;
    private const DEFAULT_PORT = 3306;
    private const LOCAL_ADDRESSES = ['127.0.0.1', '::1'];

    private const TABLE_COLUMNS = [
        'users' => ['id', 'full_name', 'email', 'password_hash', 'created_at', 'updated_at'],
        'decks' => ['id', 'user_id', 'title', 'description', 'subject', 'color', 'created_at', 'updated_at'],
        'flashcards' => ['id', 'deck_id', 'question', 'answer', 'explanation', 'created_at', 'updated_at'],
        'card_progress' => ['id', 'user_id', 'flashcard_id', 'review_state', 'due_at', 'interval_days', 'ease_factor', 'repetition_count', 'total_reviews', 'last_rating', 'last_reviewed_at'],
        'review_history' => ['id', 'user_id', 'flashcard_id', 'rating', 'interval_before', 'interval_after', 'reviewed_at', 'is_practice', 'submission_key'],
        'login_attempts' => ['id', 'identifier', 'attempted_at'],
    ];

    private const FOREIGN_KEYS = [
        'decks' => ['user_id' => 'users'],
        'flashcards' => ['deck_id' => 'decks'],
        'card_progress' => ['user_id' => 'users', 'flashcard_id' => 'flashcards'],
        'review_history' => ['user_id' => 'users', 'flashcard_id' => 'flashcards'],
    ];

    private static function configPath(): string
    {
        return dirname(__DIR__) . '/config.local.php';
    }

    public static function needsSetup(): bool
    {
        $path = self::configPath();
        return !file_exists($path) && !is_link($path);
    }

    public static function isLocalRequest(): bool
    {
        $address = $_SERVER['REMOTE_ADDR'] ?? null;
        return is_string($address) && in_array($address, self::LOCAL_ADDRESSES, true);
    }

    public static function isAvailable(): bool
    {
        return self::needsSetup() && self::isLocalRequest();
    }

    /**
     * The front controller validates the POST method and CSRF token first.
     * All exceptions from this method contain display-safe messages only.
     */
    public static function install(array $input): void
    {
        if (!self::isLocalRequest()) {
            throw new RuntimeException('Local setup is available only from this computer.', 403);
        }
        if (!self::needsSetup()) {
            throw new RuntimeException('Setup is already closed. Existing private settings are never overwritten.', 409);
        }
        if (PHP_VERSION_ID < self::MIN_PHP_VERSION) {
            throw new RuntimeException('Use XAMPP with PHP 8.2 or newer to run BrainLoop.', 503);
        }
        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException('Enable the pdo_mysql extension in XAMPP PHP, then restart Apache and try again.', 503);
        }
        $settings = self::validate($input);
        $project = dirname(__DIR__, 2);
        if (!is_file($project . '/database/schema.mysql.sql')) {
            throw new RuntimeException('The database schema file is missing. Restore the complete BrainLoop folder before setup.', 503);
        }
        if (!is_writable(dirname(self::configPath()))) {
            throw new RuntimeException('Allow Apache to write to the BrainLoop app folder for this one-time setup, then try again.', 503);
        }
        $storage = $project . '/storage';
        if (!is_dir($storage) && !@mkdir($storage, 0700, true) && !is_dir($storage)) {
            throw new RuntimeException('Allow Apache to create the private BrainLoop storage folder, then try again.', 503);
        }
        $lockPath = $storage . '/install.lock';
        if (is_link($storage) || is_link($lockPath)) {
            throw new RuntimeException('Setup storage must not be a symbolic link.', 503);
        }
        $lock = @fopen($lockPath, 'c');
        if ($lock === false) {
            throw new RuntimeException('Allow Apache to write to the private BrainLoop storage folder, then try again.', 503);
        }
        @chmod($storage . '/install.lock', 0600);
        $locked = false;
