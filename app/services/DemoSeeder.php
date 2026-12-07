<?php
declare(strict_types=1);

namespace App\Services;

use PDO;
use RuntimeException;
use Throwable;

/** Creates the local demo account with the sample decks, and builds the SQL for the phpMyAdmin import. */
final class DemoSeeder
{
    public const EMAIL = 'demo@brainloop.local';
    public const NAME = 'Demo Learner';
    // Public local-demo login: BrainLoop123!. Only the bcrypt hash is stored in the database.
    public const PASSWORD_HASH = '$2y$10$7ersgto0masl0iryU1/VeOhoAwNh5IH8NZVsDK2UG.M.3JoFqO.XO';

    /** Existing accounts, passwords, decks, card edits, and review history are never reset. */
    public static function seed(PDO $pdo, ?string $email = null): array
    {
        // No email means the built-in demo account; otherwise use the given (already registered) account.
        $email = $email === null ? self::EMAIL : strtolower(trim($email));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('Use a valid existing account email or omit it to create the local demo account.');
        }

        // A MySQL named lock stops two runs for the same database and email from adding the decks twice.
        // The name is hashed so it stays short.
        $database = (string) $pdo->query('SELECT DATABASE()')->fetchColumn();
        $lockName = 'brainloop-sample-' . substr(hash('sha256', $database . ':' . $email), 0, 32);
        $lock = $pdo->prepare('SELECT GET_LOCK(?, 5)');
        $lock->execute([$lockName]);
        // GET_LOCK waits up to 5 seconds and returns 1 only when we got the lock.
        if ((int) $lock->fetchColumn() !== 1) {
            throw new RuntimeException('Sample setup is already running. Please try again in a moment.');
        }

        // Only open (and later commit or roll back) a transaction if the caller has not already started one.
        $ownsTransaction = !$pdo->inTransaction();
        $createdUser = false;
        $createdDecks = 0;
        $createdCards = 0;
        try {
            if ($ownsTransaction) {
                $pdo->beginTransaction();
            }

            // FOR UPDATE locks the user row until the transaction ends.
            $findUser = $pdo->prepare('SELECT id FROM users WHERE email=? FOR UPDATE');
            $findUser->execute([$email]);
            $userId = $findUser->fetchColumn();
            $now = gmdate('Y-m-d H:i:s');
            if (!$userId) {
                // Only the demo account may be created here; any other email must belong to a registered user.
                if ($email !== self::EMAIL) {
                    throw new RuntimeException('That account does not exist. Register first, or omit the email to create the local demo account.');
                }
                $pdo->prepare('INSERT INTO users(full_name,email,password_hash,created_at,updated_at) VALUES(?,?,?,?,?)')
                    ->execute([self::NAME, self::EMAIL, self::PASSWORD_HASH, $now, $now]);
                $userId = (int) $pdo->lastInsertId();
                $createdUser = true;
            }

            $findDeck = $pdo->prepare('SELECT id FROM decks WHERE user_id=? AND title=? LIMIT 1');
            $addDeck = $pdo->prepare('INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) VALUES(?,?,?,?,?,?,?)');
            $addCard = $pdo->prepare('INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) VALUES(?,?,?,?,?,?)');
            $addProgress = $pdo->prepare('INSERT INTO card_progress(user_id,flashcard_id,due_at) VALUES(?,?,?)');
            foreach (SampleContent::decks() as $deck) {
                // Look for a deck with the same title that this user already owns.
                $findDeck->execute([$userId, $deck['title']]);
                // An existing deck may contain a learner's edits; leave it entirely intact.
                if ($findDeck->fetchColumn()) { continue; }
                $addDeck->execute([
                    $userId,
                    $deck['title'],
                    $deck['description'],
                    $deck['subject'],
                    $deck['color'],
                    $now,
                    $now
                ]);
                $deckId = (int) $pdo->lastInsertId();
                ++$createdDecks;
                foreach ($deck['cards'] as [$front, $back, $explanation]) {
                    $addCard->execute([$deckId, $front, $back, $explanation, $now, $now]);
                    // Each new card also gets a progress row that is due now, so it starts as a new card to study.
                    $addProgress->execute([$userId, (int) $pdo->lastInsertId(), $now]);
                    ++$createdCards;
                }
            }

            if ($ownsTransaction) {
                $pdo->commit();
            }
            return [
                'user_id' => (int) $userId,
                'created_user' => $createdUser,
                'decks' => $createdDecks,
                'cards' => $createdCards
            ];
        } catch (Throwable $error) {
            // Undo the half-finished work, but only when this method started the transaction.
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $error;
        } finally {
            // Always give the named lock back, even after an error.
            $release = $pdo->prepare('SELECT RELEASE_LOCK(?)');
            $release->execute([$lockName]);
        }
    }

    /** Generate the checked-in, self-contained phpMyAdmin import from the same sample source. */
    public static function importSql(string $schema): string
    {
        // scripts/build-import.php writes the returned text to database/brainloop.sql.
        // Wrap a value in single quotes for SQL and double any single quote inside it.
        $quote = static fn (string $value): string => "'" . str_replace("'", "''", $value) . "'";

        // Header, database, schema, then the demo user. The user is inserted only when that email is not taken,
        // so re-importing keeps an existing password. @brainloop_demo_user then holds the user's id either way.
        $sql = "-- BrainLoop local MySQL 8+ installation and sample content.\n"
            . "-- Demo login: demo@brainloop.local / BrainLoop123!\n"
            . "-- Re-importing keeps existing passwords, decks, cards, and review history.\n"
            . "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;\nSET time_zone = '+00:00';\n"
            . "CREATE DATABASE IF NOT EXISTS `brainloop` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;\nUSE `brainloop`;\n\n"
            . trim($schema)
            . "\n\nSTART TRANSACTION;\n"
            . "SET @brainloop_now = UTC_TIMESTAMP();\n"
            . "INSERT INTO users(full_name,email,password_hash,created_at,updated_at)\nSELECT "
            . $quote(self::NAME) . ',' . $quote(self::EMAIL) . ',' . $quote(self::PASSWORD_HASH)
            . ",@brainloop_now,@brainloop_now\nWHERE NOT EXISTS (SELECT 1 FROM users WHERE email="
            . $quote(self::EMAIL) . ");\n"
            . "SET @brainloop_demo_user = (SELECT id FROM users WHERE email=" . $quote(self::EMAIL) . " LIMIT 1);\n";

        foreach (SampleContent::decks() as $index => $deck) {
            // Each deck gets numbered SQL variables: @brainloop_new_N and @brainloop_deck_N.
            $suffix = (string) ($index + 1);
            $new = '@brainloop_new_' . $suffix;
            $id = '@brainloop_deck_' . $suffix;

            // The "new" flag is 1 only when the demo user has no deck with this title yet.
            // The deck and its cards are inserted only in that case, so an existing deck is left alone.
            $sql .= "\nSET {$new} = NOT EXISTS (SELECT 1 FROM decks WHERE user_id=@brainloop_demo_user AND title="
                . $quote($deck['title']) . ");\n"
                . 'INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) SELECT @brainloop_demo_user,'
                . implode(',', array_map($quote, [$deck['title'], $deck['description'], $deck['subject'], $deck['color']]))
                . ",@brainloop_now,@brainloop_now WHERE {$new}=1;\n"
                . "SET {$id} = (SELECT id FROM decks WHERE user_id=@brainloop_demo_user AND title="
                . $quote($deck['title']) . " ORDER BY id LIMIT 1);\n";
            foreach ($deck['cards'] as $card) {
                $sql .= "INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) SELECT {$id},"
                    . implode(',', array_map($quote, $card)) . ",@brainloop_now,@brainloop_now WHERE {$new}=1;\n";
            }
            // New sample cards get a progress row that is due now; cards that already have one are skipped.
            $sql .= "INSERT INTO card_progress(user_id,flashcard_id,due_at) SELECT @brainloop_demo_user,f.id,@brainloop_now FROM flashcards f WHERE f.deck_id={$id} AND {$new}=1 AND NOT EXISTS (SELECT 1 FROM card_progress p WHERE p.flashcard_id=f.id);\n";
        }
        return $sql . "COMMIT;\n-- Sample cards start new and due immediately. Review history is unchanged.\n";
    }
}
