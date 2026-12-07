<?php
declare(strict_types=1);

// Learn persistence tests (MySQL only): saving and reading Learn sessions through the Store class in a
// temporary sandbox database. They check ownership, all-or-nothing saves, the revision check, the rules
// for a "learned" card, deleted cards, and that Learn never changes spaced-review schedules or history.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require __DIR__ . '/DatabaseSandbox.php';

use App\Core\Database;
use App\Models\Store;

$passed = 0;
$failed = 0;

/** Run one named check: it fails if it throws an exception or returns false. */
function learnStoreCheck(string $name, callable $check): void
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

/** Throw an exception with the message when the condition is false. */
function learnStoreExpect(bool $condition, string $message): void
{
    if (!$condition) { throw new RuntimeException($message); }
}

/** False or a deliberate input/constraint exception is a safe rejected write. */
function learnStoreRejected(callable $operation): bool
{
    try {
        return $operation() === false;
    } catch (DomainException | InvalidArgumentException | PDOException) {
        return true;
    }
}

/** All rows of one allowed table, always sorted the same way, so two snapshots can be compared with ===. */
function learnStoreRows(PDO $pdo, string $table): array
{
    if (!in_array($table, ['learn_sessions', 'learn_session_items', 'card_progress', 'review_history'], true)) {
        throw new InvalidArgumentException('Unknown fixture snapshot table.');
    }
    $rows = $pdo->query('SELECT * FROM ' . $table)->fetchAll(PDO::FETCH_ASSOC);
    usort($rows, static fn (array $left, array $right): int => strcmp(serialize($left), serialize($right)));
    return $rows;
}

/** A copy of both Learn tables, used to show that a refused save changed nothing. */
function learnStoreSnapshot(PDO $pdo): array
{
    return [learnStoreRows($pdo, 'learn_sessions'), learnStoreRows($pdo, 'learn_session_items')];
}

/** Only the public summary fields are submitted back to persistence. */
function learnStoreSummary(array $session, array $changes = []): array
{
    $summary = [];
    foreach ([
        'mode',
        'status',
        'total_cards',
        'learned_count',
        'reviewed_count',
        'attempts',
        'correct_attempts',
        'retries',
        'unavailable_count',
        'started_at',
        'finished_at',
        'revision'
    ] as $key) {
        if (!array_key_exists($key, $session)) { throw new RuntimeException('Missing persisted summary field: ' . $key); }
        $summary[$key] = $session[$key];
    }
    // A valid save always carries the stored revision plus one.
    $summary['revision'] = (int) $session['revision'] + 1;
    return array_replace($summary, $changes);
}

/** The saved state of one card in a session: all counters start at zero unless $changes sets them. */
function learnStoreItem(int $cardId, int $position, array $changes = []): array
{
    return array_replace([
        'flashcard_id' => $cardId,
        'position' => $position,
        'attempts' => 0,
        'correct_count' => 0,
        'written_correct' => 0,
        'retries' => 0,
        'learned' => false,
        'unavailable' => false,
        'last_correct' => null,
    ], $changes);
}

/** Read a session as its owner and make sure it comes back with its list of items. */
function learnStoreSession(Store $store, int $owner, int $sessionId): array
{
    $session = $store->learnSession($owner, $sessionId);
    if (!is_array($session) || !isset($session['items']) || !is_array($session['items'])) {
        throw new RuntimeException('Expected an owned persisted summary with an items array.');
    }
    return $session;
}

$sandbox = null;
try {
    $sandbox = new DatabaseSandbox($argv);
    $sandbox->apply();
    require dirname(__DIR__) . '/app/bootstrap.php';
    $sandbox->assertConfiguration(config());
    $pdo = db();
    Database::migrate($pdo);
    $store = new Store($pdo);

    // Test data: the owner has a deck with two cards and a second deck with 205 imported cards.
    // The other account has one private deck with one card.
    $owner = $store->createUser('Learn Owner', 'learn-owner@example.test', 'Only-a-fixture-password');
    $other = $store->createUser('Other Learner', 'learn-other@example.test', 'Another-fixture-password');
    $deckData = [
        'title' => 'Learn fixture',
        'description' => 'Disposable integration data',
        'subject' => 'Language',
        'color' => '#6C5CE7'
    ];
    $deck = $store->createDeck($owner, $deckData);
    $secondDeck = $store->createDeck($owner, array_replace($deckData, ['title' => 'More than 200 cards']));
    $foreignDeck = $store->createDeck($other, array_replace($deckData, ['title' => 'Private to another account']));
    $firstCard = $store->createCard($deck, $owner, [
        'question' => '안녕하세요 means?',
        'answer' => 'Hello',
        'explanation' => 'A polite Korean greeting.'
    ]);
    $secondCard = $store->createCard($deck, $owner, [
        'question' => 'What is a byte?',
        'answer' => 'Eight bits',
        'explanation' => 'A group of eight binary digits.'
    ]);
    $foreignCard = $store->createCard($foreignDeck, $other, [
        'question' => 'Private question',
        'answer' => 'Private answer',
        'explanation' => 'Do not cross account boundaries.'
    ]);
    $bulk = [];
    for ($index = 1; $index <= 205; ++$index) {
        $bulk[] = [
            'question' => 'Whole-queue question ' . $index,
            'answer' => 'Answer ' . $index,
            'explanation' => 'Temporary card ' . $index
        ];
    }
    $store->importCards($secondDeck, $owner, $bulk);
    // An existing scheduled review makes accidental Learn writes to either table observable.
    $store->review($owner, $firstCard, 'good', false, 'learn-store-existing-review');
    $schedulesBefore = learnStoreRows($pdo, 'card_progress');
    $historyBefore = learnStoreRows($pdo, 'review_history');
    $started = '2026-12-03 09:00:00';
    $finished = '2026-12-03 09:05:00';

    learnStoreCheck('The isolated persistence fixture is genuine MySQL with native prepares', function () use ($pdo): bool {
        Database::assertMySQLServer($pdo);
        return $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' && !$pdo->getAttribute(PDO::ATTR_EMULATE_PREPARES);
    });
    // Choosing cards for a session: whole decks (even over 200 cards), and only the owner's own cards.
    learnStoreCheck('A deck queue includes every card beyond the old 200-card limit', fn (): bool =>
        count($store->learnCardIds($owner, $secondDeck)) === 205);
    learnStoreCheck(
        'The all-deck queue contains only the owner cards, including scheduled cards',
        function () use ($store, $owner, $firstCard, $secondCard, $foreignCard): bool {
            // 207 = the 2 cards of the first deck + the 205 imported cards (the other account's card is not counted).
            $ids = array_map('intval', $store->learnCardIds($owner, null));
            return count($ids) === 207
                && count(array_unique($ids)) === 207
                && in_array($firstCard, $ids, true)
                && in_array($secondCard, $ids, true)
                && !in_array($foreignCard, $ids, true);
        }
    );
    learnStoreCheck('Another account cannot select a private deck queue', fn (): bool =>
        $store->learnCardIds($other, $deck) === [] && $store->learnCardIds($owner, $foreignDeck) === []);
    learnStoreCheck(
        'A whole-deck session persists all 205 selected cards and their positions',
        function () use ($store, $owner, $secondDeck, $started): bool {
            $ids = $store->learnCardIds($owner, $secondDeck);
            $id = $store->createLearnSession($owner, $secondDeck, 'quick', $ids, $started);
            $saved = learnStoreSession($store, $owner, $id);
            return (int) $saved['total_cards'] === 205
                && count($saved['items']) === 205
                && array_map('intval', array_column($saved['items'], 'flashcard_id')) === $ids
                && array_map('intval', array_column($saved['items'], 'position')) === range(1, 205);
        }
    );

    // A Learn session for the first deck. The cards keep the given order: the second card comes first.
    $sessionId = $store->createLearnSession($owner, $deck, 'learn', [$secondCard, $firstCard], $started);
    $initial = learnStoreSession($store, $owner, $sessionId);
    $revision = (int) $initial['revision'];
    learnStoreCheck(
        'Creating a Learn session persists an active UTC summary and stable card order',
        function () use ($initial, $started, $firstCard, $secondCard): bool {
            return $initial['mode'] === 'learn'
                && $initial['status'] === 'active'
                && (int) $initial['total_cards'] === 2
                && $initial['started_at'] === $started
                && $initial['finished_at'] === null
                && array_map('intval', array_column($initial['items'], 'flashcard_id')) === [$secondCard, $firstCard]
                && array_map('intval', array_column($initial['items'], 'position')) === [1, 2];
        }
    );
    learnStoreCheck('Initial counters and per-card correctness start empty', function () use ($initial): bool {
        foreach ([
            'learned_count',
            'reviewed_count',
            'attempts',
            'correct_attempts',
            'retries',
            'unavailable_count'
        ] as $key) {
            if ((int) $initial[$key] !== 0) { return false; }
        }
        foreach ($initial['items'] as $item) {
            if (
                (int) $item['attempts'] !== 0
                || (int) $item['correct_count'] !== 0
                || $item['last_correct'] !== null
                || (bool) $item['learned']
                || (bool) $item['unavailable']
            ) {
                return false;
            }
        }
        return true;
    });
    learnStoreCheck('Session reads hide both foreign and nonexistent identifiers', fn (): bool =>
        $store->learnSession($other, $sessionId) === null && $store->learnSession($owner, PHP_INT_MAX) === null);
    // Creating a session is all-or-nothing: a foreign card, a foreign deck or a missing card id
    // must leave both Learn tables exactly as they were.
    learnStoreCheck(
        'A new session rejects another account card without inserting partial rows',
        function () use ($store, $pdo, $owner, $deck, $firstCard, $foreignCard, $started): bool {
            $before = learnStoreSnapshot($pdo);
            return learnStoreRejected(fn () =>
                $store->createLearnSession($owner, $deck, 'learn', [$firstCard, $foreignCard], $started))
                && learnStoreSnapshot($pdo) === $before
                && !$pdo->inTransaction();
        }
    );
    learnStoreCheck(
        'A new session rejects a foreign deck even when given owned cards',
        function () use ($store, $pdo, $owner, $foreignDeck, $firstCard, $started): bool {
            $before = learnStoreSnapshot($pdo);
            return learnStoreRejected(fn () =>
                $store->createLearnSession($owner, $foreignDeck, 'learn', [$firstCard], $started))
                && learnStoreSnapshot($pdo) === $before;
        }
    );
    learnStoreCheck(
        'A new session rejects missing fixed card identifiers atomically',
        function () use ($store, $pdo, $owner, $deck, $firstCard, $started): bool {
            $before = learnStoreSnapshot($pdo);
            return learnStoreRejected(fn () =>
                $store->createLearnSession($owner, $deck, 'learn', [$firstCard, PHP_INT_MAX], $started))
                && learnStoreSnapshot($pdo) === $before;
        }
    );

    // One correct answer for the first card in the queue. Only the owner may save it, only once
    // for this revision, and one correct answer is not enough to count as learned.
    $items = [
        learnStoreItem($secondCard, 1, ['attempts' => 1, 'correct_count' => 1, 'last_correct' => true]),
        learnStoreItem($firstCard, 2)
    ];
    $next = learnStoreSummary($initial, ['reviewed_count' => 1, 'attempts' => 1, 'correct_attempts' => 1]);
    learnStoreCheck(
        'Another account cannot save an owned session',
        function () use ($store, $pdo, $other, $sessionId, $revision, $next, $items): bool {
            $before = learnStoreSnapshot($pdo);
            return learnStoreRejected(fn () => $store->saveLearnSession($other, $sessionId, $revision, $next, $items))
                && learnStoreSnapshot($pdo) === $before;
        }
    );
    learnStoreCheck(
        'The first successful recall persists once without marking the card learned',
        function () use ($store, $owner, $sessionId, $revision, $next, $items): bool {
            if (!$store->saveLearnSession($owner, $sessionId, $revision, $next, $items)) { return false; }
            $saved = learnStoreSession($store, $owner, $sessionId);
            return (int) $saved['revision'] === $revision + 1
                && (int) $saved['attempts'] === 1
                && (int) $saved['learned_count'] === 0
                && !(bool) $saved['items'][0]['learned'];
        }
    );
    learnStoreCheck(
        'Replaying a stale revision neither increments counters nor rewrites items',
        function () use ($store, $pdo, $owner, $sessionId, $revision, $next, $items): bool {
            $before = learnStoreSnapshot($pdo);
            return $store->saveLearnSession($owner, $sessionId, $revision, $next, $items) === false
                && learnStoreSnapshot($pdo) === $before
                && !$pdo->inTransaction();
        }
    );

    // Saves with wrong data must be refused as a whole: nothing in either Learn table may change.
    $current = learnStoreSession($store, $owner, $sessionId);
    learnStoreCheck(
        'An invalid item counter rolls back the summary, revision and every item',
        function () use ($store, $pdo, $owner, $sessionId, $current, $firstCard, $secondCard): bool {
            $before = learnStoreSnapshot($pdo);
            $invalidItems = [
                learnStoreItem($secondCard, 1, [
                    'attempts' => 2,
                    'correct_count' => 2,
                    'written_correct' => 1,
                    'retries' => 1,
                    'learned' => true,
                    'last_correct' => true
                ]),
                learnStoreItem($firstCard, 2, ['attempts' => -1])
            ];
            $invalidSummary = learnStoreSummary($current, ['attempts' => 2, 'correct_attempts' => 2, 'learned_count' => 1]);
            return learnStoreRejected(fn () =>
                $store->saveLearnSession($owner, $sessionId, (int) $current['revision'], $invalidSummary, $invalidItems))
                && learnStoreSnapshot($pdo) === $before
                && !$pdo->inTransaction();
        }
    );
    learnStoreCheck(
        'Changing the fixed queue to another owned card is rejected without a write',
        function () use ($store, $pdo, $owner, $sessionId, $current, $items, $secondDeck): bool {
            $before = learnStoreSnapshot($pdo);
            $changed = $items;
            $changed[0]['flashcard_id'] = $store->learnCardIds($owner, $secondDeck)[0];
            return learnStoreRejected(fn () =>
                $store->saveLearnSession(
                    $owner,
                    $sessionId,
                    (int) $current['revision'],
                    learnStoreSummary($current),
                    $changed
                ))
                && learnStoreSnapshot($pdo) === $before;
        }
    );
    learnStoreCheck(
        'Two correct attempts without a written recall cannot claim a learned card',
        function () use ($store, $pdo, $owner, $sessionId, $current, $firstCard, $secondCard): bool {
            $before = learnStoreSnapshot($pdo);
            $items = [
                learnStoreItem($secondCard, 1, [
                    'attempts' => 2,
                    'correct_count' => 2,
                    'retries' => 1,
                    'learned' => true,
                    'last_correct' => true
                ]),
                learnStoreItem($firstCard, 2)
            ];
            $summary = learnStoreSummary($current, [
                'attempts' => 2,
                'correct_attempts' => 2,
                'retries' => 1,
                'learned_count' => 1
            ]);
            return learnStoreRejected(fn () =>
                $store->saveLearnSession($owner, $sessionId, (int) $current['revision'], $summary, $items))
                && learnStoreSnapshot($pdo) === $before;
        }
    );
    learnStoreCheck(
        'Summary totals cannot claim attempts absent from the saved card results',
        function () use ($store, $pdo, $owner, $sessionId, $current, $items): bool {
            $before = learnStoreSnapshot($pdo);
            $summary = learnStoreSummary($current, ['attempts' => 2]);
            return learnStoreRejected(fn () =>
                $store->saveLearnSession($owner, $sessionId, (int) $current['revision'], $summary, $items))
                && learnStoreSnapshot($pdo) === $before;
        }
    );

    // A valid early finish: the first card was learned (two correct answers, one typed),
    // the second card was answered once and wrongly.
    $partialItems = [
        learnStoreItem($secondCard, 1, [
            'attempts' => 2,
            'correct_count' => 2,
            'written_correct' => 1,
            'retries' => 1,
            'learned' => true,
            'last_correct' => true
        ]),
        learnStoreItem($firstCard, 2, ['attempts' => 1, 'last_correct' => false])
    ];
    $partial = learnStoreSummary($current, [
        'status' => 'partial',
        'learned_count' => 1,
        'reviewed_count' => 2,
        'attempts' => 3,
        'correct_attempts' => 2,
        'retries' => 1,
        'finished_at' => $finished
    ]);
    learnStoreCheck(
        'A genuine partial session retains learned cards, mistakes, retries and finish time',
        function () use ($store, $owner, $sessionId, $current, $partial, $partialItems, $finished): bool {
            if (!$store->saveLearnSession($owner, $sessionId, (int) $current['revision'], $partial, $partialItems)) {
                return false;
            }
            $saved = learnStoreSession($store, $owner, $sessionId);
            return $saved['status'] === 'partial'
                && $saved['finished_at'] === $finished
                && (int) $saved['attempts'] === 3
                && (int) $saved['correct_attempts'] === 2
                && (int) $saved['learned_count'] === 1
                && (int) $saved['retries'] === 1
                && (bool) $saved['items'][0]['written_correct']
                && (bool) $saved['items'][0]['learned']
                && !(bool) $saved['items'][1]['last_correct'];
        }
    );
    learnStoreCheck(
        'A new Store and connection read the persisted partial session',
        function () use ($sandbox, $owner, $sessionId, $finished): bool {
            $reopened = new Store($sandbox->connection());
            $saved = learnStoreSession($reopened, $owner, $sessionId);
            return $saved['status'] === 'partial'
                && $saved['finished_at'] === $finished
                && (int) $saved['attempts'] === 3
                && count($saved['items']) === 2;
        }
    );
    learnStoreCheck(
        'Session text joins the current owned UTF-8 card rather than stale content',
        function () use ($store, $owner, $firstCard, $sessionId): bool {
            $store->updateCard($firstCard, $owner, [
                'question' => '수정된 질문',
                'answer' => 'Updated answer',
                'explanation' => 'Current owned explanation'
            ]);
            $saved = learnStoreSession($store, $owner, $sessionId);
            $item = $saved['items'][1];
            return $item['question'] === '수정된 질문'
                && $item['answer'] === 'Updated answer'
                && $item['explanation'] === 'Current owned explanation';
        }
    );

    // Separate one-card sessions: a completed Learn session and a completed quick review.
    $completedId = $store->createLearnSession($owner, $deck, 'learn', [$secondCard], $started);
    $completedInitial = learnStoreSession($store, $owner, $completedId);
    learnStoreCheck(
        'Two successful recalls including written recall persist a completed learned card',
        function () use ($store, $owner, $completedId, $completedInitial, $secondCard, $finished): bool {
            $summary = learnStoreSummary($completedInitial, [
                'status' => 'completed',
                'learned_count' => 1,
                'reviewed_count' => 1,
                'attempts' => 2,
                'correct_attempts' => 2,
                'retries' => 1,
                'finished_at' => $finished
            ]);
            $items = [learnStoreItem($secondCard, 1, [
                'attempts' => 2,
                'correct_count' => 2,
                'written_correct' => 1,
                'retries' => 1,
                'learned' => true,
                'last_correct' => true
            ])];
            if (!$store->saveLearnSession($owner, $completedId, (int) $completedInitial['revision'], $summary, $items)) {
                return false;
            }
            $saved = learnStoreSession($store, $owner, $completedId);
            return $saved['status'] === 'completed'
                && (int) $saved['learned_count'] === 1
                && (bool) $saved['items'][0]['learned']
                && (bool) $saved['items'][0]['written_correct'];
        }
    );

    $quickId = $store->createLearnSession($owner, $deck, 'quick', [$firstCard], $started);
    $quickInitial = learnStoreSession($store, $owner, $quickId);
    learnStoreCheck(
        'Quick revision saves honest attempts without marking a card learned',
        function () use ($store, $owner, $quickId, $quickInitial, $firstCard, $finished): bool {
            $summary = learnStoreSummary($quickInitial, [
                'status' => 'completed',
                'reviewed_count' => 1,
                'attempts' => 1,
                'correct_attempts' => 1,
                'finished_at' => $finished
            ]);
            $items = [learnStoreItem($firstCard, 1, ['attempts' => 1, 'correct_count' => 1, 'last_correct' => true])];
            if (!$store->saveLearnSession($owner, $quickId, (int) $quickInitial['revision'], $summary, $items)) {
                return false;
            }
            $saved = learnStoreSession($store, $owner, $quickId);
            return $saved['mode'] === 'quick'
                && $saved['status'] === 'completed'
                && (int) $saved['reviewed_count'] === 1
                && (int) $saved['learned_count'] === 0
                && !(bool) $saved['items'][0]['learned'];
        }
    );
    learnStoreCheck('Learning and quick revision leave every schedule and review-history row untouched', fn (): bool =>
        learnStoreRows($pdo, 'card_progress') === $schedulesBefore
        && learnStoreRows($pdo, 'review_history') === $historyBefore);

    // Delete a card after it was selected: its place in the queue stays, but its text is gone.
    $deleteId = $store->createLearnSession($owner, $deck, 'learn', [$firstCard, $secondCard], $started);
    $store->deleteCard($firstCard, $owner);
    $deleted = learnStoreSession($store, $owner, $deleteId);
    learnStoreCheck(
        'Deleting a card preserves the original queue position without leaking card text',
        function () use ($deleted): bool {
            return count($deleted['items']) === 2
                && (int) $deleted['total_cards'] === 2
                && (int) $deleted['items'][0]['position'] === 1
                && empty($deleted['items'][0]['question'])
                && empty($deleted['items'][0]['answer']);
        }
    );
    learnStoreCheck(
        'A removed card can be saved as unavailable without credit for an answer',
        function () use ($store, $owner, $deleteId, $deleted, $firstCard, $secondCard, $finished): bool {
            $summary = learnStoreSummary($deleted, [
                'status' => 'partial',
                'unavailable_count' => 1,
                'finished_at' => $finished
            ]);
            $items = [learnStoreItem($firstCard, 1, ['unavailable' => true]), learnStoreItem($secondCard, 2)];
            if (!$store->saveLearnSession($owner, $deleteId, (int) $deleted['revision'], $summary, $items)) {
                return false;
            }
            $saved = learnStoreSession($store, $owner, $deleteId);
            return (int) $saved['unavailable_count'] === 1
                && (int) $saved['attempts'] === 0
                && (int) $saved['learned_count'] === 0
                && (bool) $saved['items'][0]['unavailable'];
        }
    );

    learnStoreCheck(
        'Deleting a card later preserves finished earned totals and reports current unavailability separately',
        function () use ($store, $owner, $completedId, $secondCard): bool {
            $before = learnStoreSession($store, $owner, $completedId);
            $store->deleteCard($secondCard, $owner);
            $after = learnStoreSession($store, $owner, $completedId);
            return $before['status'] === 'completed'
                && $after['status'] === 'completed'
                && $after['learned_count'] === 1
                && $after['learned_count'] === $before['learned_count']
                && $after['attempts'] === $before['attempts']
                && $after['correct_attempts'] === $before['correct_attempts']
                && $after['unavailable_count'] === 0
                && $after['unavailable_now'] === 1
                && $after['items'][0]['learned']
                && $after['items'][0]['unavailable']
                && $after['items'][0]['question'] === null
                && $after['items'][0]['answer'] === null;
        }
    );

    // Deleting the owner's account removes their Learn sessions through the foreign keys (ON DELETE CASCADE).
    $otherSession = $store->createLearnSession($other, $foreignDeck, 'quick', [$foreignCard], $started);
    learnStoreCheck(
        'Deleting an account cascades its Learn records and preserves another account session',
        function () use ($pdo, $store, $owner, $other, $otherSession): bool {
            $pdo->prepare('DELETE FROM users WHERE id=?')->execute([$owner]);
            $query = $pdo->prepare('SELECT COUNT(*) FROM learn_sessions WHERE user_id=?');
            $query->execute([$owner]);
            return (int) $query->fetchColumn() === 0
                && count(learnStoreRows($pdo, 'learn_session_items')) === 1
                && $store->learnSession($other, $otherSession) !== null;
        }
    );
} catch (Throwable $error) {
    ++$failed;
    fwrite(STDERR, 'FAIL Learn MySQL integration could not finish: ' . $error->getMessage() . PHP_EOL);
} finally {
    if ($sandbox !== null) { $sandbox->cleanup(); }
}

echo PHP_EOL . $passed . ' Learn persistence checks passed; ' . $failed
    . ' failed. All data used an owned temporary MySQL schema.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
