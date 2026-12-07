<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

// Require explicit test-server settings instead of accidentally using a local default.
foreach (['HOST', 'PORT', 'USER'] as $setting) {
    if (getenv('BRAINLOOP_TEST_DB_' . $setting) === false || getenv('BRAINLOOP_TEST_DB_' . $setting) === '') {
        fwrite(STDERR, 'Set explicit BRAINLOOP_TEST_DB_HOST, PORT and USER for an isolated test server.' . PHP_EOL);
        exit(1);
    }
}

require __DIR__ . '/DatabaseSandbox.php';
require __DIR__ . '/../app/core/helpers.php';
require __DIR__ . '/../app/core/Database.php';
require __DIR__ . '/../app/services/Scheduler.php';
require __DIR__ . '/../app/models/Store.php';

use App\Core\Database;
use App\Models\Store;

function expect(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

function rejected(callable $action): void
{
    try { $action(); }
    catch (DomainException) { return; }
    throw new RuntimeException('Expected the unavailable or invalid action to be rejected.');
}

$sandbox = new DatabaseSandbox();
$pdo = $sandbox->connection();
$pdo->exec("SET time_zone = '+00:00'");
$pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ENGINE_SUBSTITUTION,ONLY_FULL_GROUP_BY'");
Database::migrate($pdo);
$store = new Store($pdo);
$passed = 0;

function check(string $name, callable $action): void
{
    global $passed;
    $action();
    $passed++;
    echo 'PASS ' . $name . PHP_EOL;
}

function progress(PDO $pdo, int $card): array
{
    $query = $pdo->prepare('SELECT * FROM card_progress WHERE flashcard_id = ?');
    $query->execute([$card]);
    return $query->fetch();
}

function historyCount(PDO $pdo): int
{
    return (int) $pdo->query('SELECT COUNT(*) FROM review_history')->fetchColumn();
}

$owner = $store->createUser('Sample learner', 'learner@example.test', 'synthetic-test-passphrase');
$other = $store->createUser('Other learner', 'other@example.test', 'synthetic-test-passphrase');
$deck = $store->createDeck($owner, ['title' => 'Sample deck', 'description' => 'Disposable test material', 'subject' => 'Science', 'color' => '#6C5CE7']);
$card = $store->createCard($deck, $owner, ['question' => 'What is active recall?', 'answer' => 'Retrieving information from memory.', 'explanation' => 'Synthetic material.']);

check('persisted accounts, deck and card are readable by their owner', static function () use ($store, $owner, $deck, $card): void {
    expect($store->user($owner)['email'] === 'learner@example.test', 'Account was not persisted.');
    expect((int) $store->deck($deck, $owner)['card_count'] === 1, 'Deck aggregate did not include its card.');
    expect($store->card($card, $owner)['question'] === 'What is active recall?', 'Card was not persisted.');
    expect($store->studyCards($owner, $deck, 'due') === [$card], 'A new card should be due.');
});

check('another learner cannot read or add cards to the deck', static function () use ($store, $pdo, $other, $deck, $card): void {
    expect($store->card($card, $other) === null && $store->deck($deck, $other) === null, 'Owned records crossed accounts.');
    expect($store->cards($deck, $other) === [] && $store->studyCards($other, null, 'practice') === [], 'Owned collections crossed accounts.');
    rejected(static fn() => $store->createCard($deck, $other, ['question' => 'Unavailable', 'answer' => 'Unavailable', 'explanation' => '']));
    expect((int) $pdo->query('SELECT COUNT(*) FROM flashcards')->fetchColumn() === 1, 'Rejected creation left a card.');
});

check('due review stores one scheduled result and matching history', static function () use ($store, $pdo, $owner, $card): void {
    expect($store->review($owner, $card, 'good', false, 'scheduled-review') === true, 'Due review was not accepted.');
    $saved = progress($pdo, $card);
    expect($saved['review_state'] === 'review' && (int) $saved['total_reviews'] === 1 && $saved['last_rating'] === 'good', 'Scheduled progress was not saved.');
    expect($saved['due_at'] > utc_now(), 'Successful review did not schedule a future due time.');
    $row = $pdo->query("SELECT * FROM review_history WHERE submission_key = 'scheduled-review'")->fetch();
    expect((int) $row['user_id'] === $owner && (int) $row['flashcard_id'] === $card && (int) $row['is_practice'] === 0, 'Review history identity or mode differs.');
    expect((float) $row['interval_before'] === 0.0 && (float) $row['interval_after'] === (float) $saved['interval_days'], 'History did not preserve its interval transition.');
});

check('a repeated submission gives no second credit or schedule change', static function () use ($store, $pdo, $owner, $card): void {
    $before = progress($pdo, $card);
    expect($store->review($owner, $card, 'good', false, 'scheduled-review') === false, 'Duplicate review should return false.');
    expect(progress($pdo, $card) === $before && historyCount($pdo) === 1, 'Duplicate review changed saved progress or history.');
});

check('a future card rejects a new due review without leaving a transaction', static function () use ($store, $pdo, $owner, $card): void {
    $before = progress($pdo, $card);
    rejected(static fn() => $store->review($owner, $card, 'easy', false, 'not-yet-due'));
    expect(progress($pdo, $card) === $before && historyCount($pdo) === 1 && !$pdo->inTransaction(), 'Rejected review changed data or left a transaction.');
});

check('practice records history while preserving every scheduling field', static function () use ($store, $pdo, $owner, $card): void {
    $before = progress($pdo, $card);
    expect($store->review($owner, $card, 'again', true, 'practice-review') === true, 'Practice review was not accepted.');
    expect(progress($pdo, $card) === $before, 'Practice modified scheduling fields.');
    $row = $pdo->query("SELECT * FROM review_history WHERE submission_key = 'practice-review'")->fetch();
    expect((int) $row['is_practice'] === 1 && $row['rating'] === 'again' && (float) $row['interval_before'] === (float) $row['interval_after'], 'Practice history did not retain mode and unchanged interval.');
});

check('unavailable-owner and invalid-rating reviews leave saved data untouched', static function () use ($store, $pdo, $owner, $other, $card): void {
    $before = progress($pdo, $card);
    $history = historyCount($pdo);
    rejected(static fn() => $store->review($other, $card, 'good', true, 'wrong-owner'));
    rejected(static fn() => $store->review($owner, $card, 'unknown', true, 'invalid-rating'));
    rejected(static fn() => $store->review($owner, $card, 'good', true, ''));
    expect(progress($pdo, $card) === $before && historyCount($pdo) === $history && !$pdo->inTransaction(), 'Invalid review changed data or left a transaction.');
});

check('a history write failure rolls back its preceding progress update', static function () use ($store, $pdo, $owner, $deck): void {
    $card = $store->createCard($deck, $owner, ['question' => 'Rollback sample', 'answer' => 'Atomic review', 'explanation' => '']);
    $before = progress($pdo, $card);
    $history = historyCount($pdo);
    $failed = false;
    try { $store->review($owner, $card, 'good', false, str_repeat('x', 65)); }
    catch (PDOException) { $failed = true; }
    expect($failed, 'The deliberately oversized history key should fail under strict SQL.');
    expect(progress($pdo, $card) === $before && historyCount($pdo) === $history && !$pdo->inTransaction(), 'A partial review escaped rollback.');
});

check('a caller-owned transaction can roll back an accepted practice review', static function () use ($store, $pdo, $owner, $card): void {
    $before = progress($pdo, $card);
    $history = historyCount($pdo);
    $pdo->beginTransaction();
    try {
        expect($store->review($owner, $card, 'hard', true, 'outer-transaction') === true, 'Nested review did not save inside its transaction.');
        expect($pdo->inTransaction() && historyCount($pdo) === $history + 1, 'Store committed a caller-owned transaction.');
    } finally { $pdo->rollBack(); }
    expect(progress($pdo, $card) === $before && historyCount($pdo) === $history, 'Caller rollback failed to restore review data.');
});

check('a current locking read rejects a card rescheduled after an older snapshot', static function () use ($sandbox, $store, $pdo, $owner, $deck): void {
    $card = $store->createCard($deck, $owner, ['question' => 'Snapshot sample', 'answer' => 'Read current progress', 'explanation' => '']);
    $snapshot = $sandbox->connection();
    $snapshot->exec("SET time_zone = '+00:00'");
    $snapshot->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
    $snapshot->beginTransaction();
    try {
        progress($snapshot, $card); // Establish the older consistent-read snapshot.
        expect($store->review($owner, $card, 'good', false, 'snapshot-first') === true, 'First review did not complete.');
        $committedProgress = progress($pdo, $card);
        $history = historyCount($pdo);
        $rejected = false;
        try { (new Store($snapshot))->review($owner, $card, 'easy', false, 'snapshot-stale'); }
        catch (DomainException) { $rejected = true; }
        catch (PDOException $error) {
            // Newer MariaDB may reject the older snapshot at the progress-row lock.
            if (($error->errorInfo[1] ?? null) !== 1020) { throw $error; }
            $rejected = true;
        }
        expect($rejected, 'The stale snapshot should not accept another review.');
    } finally {
        if ($snapshot->inTransaction()) { $snapshot->rollBack(); }
    }
    expect(progress($pdo, $card) === $committedProgress && historyCount($pdo) === $history, 'A stale attempt changed committed progress or history.');
    expect((int) progress($pdo, $card)['total_reviews'] === 1, 'A stale snapshot changed the scheduled review count.');
});

check('restored analytics and literal search report only the saved owner records', static function () use ($store, $pdo, $owner, $other, $card): void {
    $reviews = historyCount($pdo);
    $stats = $store->stats($owner);
    expect($stats['decks'] === 1 && $stats['cards'] === 3 && $stats['reviews'] === $reviews, 'Dashboard aggregates differ from persisted records.');
    expect(array_sum(array_column($store->daily($owner), 'count')) === $reviews && array_sum($store->ratings($owner)) === $reviews, 'Review analytics lost saved events.');
    expect(count($store->activity($owner)) === $reviews, 'Recent activity lost saved events.');
    expect($store->stats($other)['cards'] === 0 && $store->stats($other)['reviews'] === 0 && $store->activity($other) === [], 'Analytics crossed accounts.');
    expect(array_map('intval', array_column($store->searchCards($owner, 'active recall'), 'id')) === [$card], 'Saved card search failed.');
    expect($store->searchCards($other, 'active recall') === [] && $store->searchCards($owner, '%') === [] && $store->searchCards($owner, '_') === [], 'Search ownership or literal wildcard handling changed.');
});

$pdo = null;
$sandbox->cleanup();
echo $passed . ' Store integration checks passed using disposable MySQL/MariaDB records.' . PHP_EOL;
