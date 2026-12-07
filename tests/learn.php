<?php
declare(strict_types=1);

// Learn mode tests. The first part drives LearnSession directly: answer matching, the rule that a card
// is learned only after two correct turns (one of them typed), retries, quick review and the one-time
// nonce on every question. Unless --unit-only is given, the last part saves Learn sessions in MySQL.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
define('BRAINLOOP_CLI', true);
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\LearnSession as Learn;

$passed = 0;
$failed = 0;
/** Run one named check: it fails if it throws an exception or returns false. */
function learnCheck(string $name, callable $test): void
{
    global $passed, $failed;
    try {
        if ($test() === false) { throw new RuntimeException('Assertion returned false.'); }
        $passed++;
        echo "PASS {$name}\n";
    } catch (Throwable $error) {
        $failed++;
        echo "FAIL {$name}: {$error->getMessage()}\n";
    }
}
/** True when the action throws an exception of the given class. */
function learnThrows(callable $action, string $type = Throwable::class): bool
{
    try {
        $action();
    } catch (Throwable $error) {
        return $error instanceof $type;
    }
    return false;
}
/** A new session state for owner 1 (no deck) with a fixed start time. $id is the saved record id. */
function learnState(array $ids = [1, 2], string $mode = 'learn', int $id = 1): array
{
    return Learn::create($ids, $mode, 1, null, $id, '2026-12-03 10:00:00');
}
/** A card row like the one the database returns, with the given id and answer. */
function learnCard(int $id, string $answer = 'Cell'): array
{
    return ['id' => $id, 'question' => 'Question ' . $id, 'answer' => $answer, 'explanation' => 'A helpful explanation.'];
}
/** The option id whose text is the expected answer of the current question. */
function correctChoice(array $state): string
{
    foreach (Learn::choices($state) as $choice) {
        if ($choice['text'] === $state['current']['expected']) { return $choice['id']; }
    }
    throw new RuntimeException('Expected one correct choice.');
}
/** Answer the current question correctly: the expected text, plus the right option for multiple choice. */
function learnCorrect(array $state): array
{
    return Learn::answer(
        $state,
        $state['nonce'],
        $state['current']['expected'],
        $state['current']['type'] === 'choice' ? correctChoice($state) : null
    );
}

learnCheck('Unknown modes, empty selections and duplicate IDs are rejected', fn () =>
    learnThrows(fn () => learnState([1], 'invented'), InvalidArgumentException::class)
    && learnThrows(fn () => learnState([]), InvalidArgumentException::class)
    && learnThrows(fn () => learnState([1, 1]), InvalidArgumentException::class));
learnCheck('The full selected set is retained beyond 200 cards', fn () =>
    count(learnState(range(1, 250))['queue']) === 250);
learnCheck('Unicode whitespace and letter case compare without fuzzy matching', fn () =>
    Learn::equivalent("\u{00A0}ÉCOLE\t  BIOLOGY\n", 'école biology')
    && Learn::equivalent('ΑΘΗΝΑ', 'αθηνα')
    && Learn::equivalent("  안녕\u{3000}하세요  ", '안녕 하세요')
    && !Learn::equivalent('photosynthesis!', 'photosynthesis')
    && !Learn::equivalent('mitosis', 'meiosis'));
learnCheck('Typed bounds reject invalid UTF-8, NUL, whitespace and excess characters', fn () =>
    !Learn::validResponse("\xFF")
    && !Learn::validResponse("x\0y")
    && !Learn::validResponse("\u{3000}\n")
    && Learn::validResponse(str_repeat('가', 5000))
    && !Learn::validResponse(str_repeat('가', 5001)));

// Show card 1 with a pool of possible answers. "  CELL " and "atom" match "Cell" and "Atom"
// (case and spaces are ignored), so only three different options are left.
$first = Learn::prepare(learnState(), learnCard(1), ['Cell', '  CELL ', 'Atom', 'atom', 'Molecule']);
learnCheck('Multiple choice offers distinct answers with opaque option IDs', function () use ($first) {
    $choices = Learn::choices($first);
    return $first['current']['type'] === 'choice'
        && count($choices) === 3
        && count(array_filter(
            $choices,
            fn ($c) => preg_match('/^[a-f0-9]{32}$/D', $c['id']) === 1 && array_keys($c) === ['id', 'text']
        )) === 3;
});
learnCheck('Refreshing an unchanged question preserves its nonce and choices', fn () =>
    Learn::prepare($first, learnCard(1), ['Cell', '  CELL ', 'Atom', 'atom', 'Molecule']) === $first);
learnCheck('A foreign or fabricated option token cannot count as an answer', fn () =>
    learnThrows(fn () => Learn::answer($first, $first['nonce'], 'Cell', 'not-an-option'), InvalidArgumentException::class));
learnCheck('A stale question nonce cannot count as an answer', fn () =>
    learnThrows(fn () => Learn::answer($first, str_repeat('0', 48), null, correctChoice($first)), DomainException::class));
learnCheck('Continue cannot skip an unanswered question', fn () =>
    learnThrows(fn () => Learn::advance($first, $first['nonce']), DomainException::class));
$afterCorrect = learnCorrect($first);
learnCheck('One correct recognition is not learned and moves behind other cards', fn () =>
    !$afterCorrect['items'][1]['learned']
    && $afterCorrect['items'][1]['correct_count'] === 1
    && $afterCorrect['queue'] === [2, 1]
    && Learn::summary($afterCorrect)['learned_count'] === 0);
learnCheck('Feedback records the actual response and answer only after grading', fn () =>
    $afterCorrect['phase'] === 'feedback'
    && $afterCorrect['feedback']['correct'] === true
    && $afterCorrect['feedback']['expected'] === 'Cell'
    && $afterCorrect['feedback']['response'] === 'Cell'
    && Learn::choices($afterCorrect) === []);
learnCheck('The processed answer cannot be replayed during feedback', fn () =>
    learnThrows(
        fn () => Learn::answer($afterCorrect, $first['nonce'], 'Cell', correctChoice($first)),
        DomainException::class
    )
    && learnThrows(
        fn () => Learn::answer($afterCorrect, $afterCorrect['nonce'], 'Cell', correctChoice($first)),
        DomainException::class
    ));
// Answer card 2 correctly as well, so card 1 comes back for its second turn.
$next = Learn::advance($afterCorrect, $afterCorrect['nonce']);
$next = Learn::prepare($next, learnCard(2, 'Atom'), ['Cell', 'Atom']);
$next = learnCorrect($next);
$next = Learn::advance($next, $next['nonce']);
$written = Learn::prepare($next, learnCard(1), ['Cell', 'Atom']);
learnCheck('The second successful recall requires a written response', fn () =>
    $written['current']['type'] === 'written' && Learn::choices($written) === []);
learnCheck('An empty/array written response does not silently count as an attempt', fn () =>
    learnThrows(fn () => Learn::answer($written, $written['nonce'], '', null), InvalidArgumentException::class)
    && learnThrows(fn () => Learn::answer($written, $written['nonce'], ['Cell'], null), InvalidArgumentException::class)
    && $written['items'][1]['attempts'] === 1);
$learned = Learn::answer($written, $written['nonce'], "  cELL\t", null);
learnCheck('Two distinct turns including writing mark a card learned this session', fn () =>
    $learned['items'][1]['learned']
    && $learned['items'][1]['correct_count'] === 2
    && $learned['items'][1]['written_correct'] === 1
    && $learned['queue'] === [2]);
learnCheck('Extra attempts are counted honestly as retries', fn () =>
    Learn::summary($learned)['retries'] === 1 && Learn::summary($learned)['attempts'] === 3);
// A wrong answer: choose the "Atom" option for card 1.
$wrong = Learn::answer(
    $first,
    $first['nonce'],
    null,
    array_values(array_filter(Learn::choices($first), fn ($c) => $c['text'] === 'Atom'))[0]['id']
);
learnCheck('A miss gives feedback then retries after other queued cards', fn () =>
    !$wrong['feedback']['correct']
    && $wrong['queue'] === [2, 1]
    && $wrong['items'][1]['attempts'] === 1
    && $wrong['items'][1]['correct_count'] === 0
    && !$wrong['items'][1]['learned']);
// Here the pool has only one distinct answer, which is too few for a multiple-choice question.
$single = Learn::prepare(learnState([1]), learnCard(1), ['Cell', " CELL\n"]);
learnCheck('One unique answer falls back to written instead of fake choices', fn () =>
    $single['current']['type'] === 'written' && Learn::choices($single) === []);
$single1 = learnCorrect($single);
$single2 = Learn::prepare(Learn::advance($single1, $single1['nonce']), learnCard(1), ['Cell']);
learnCheck('One-card sessions still require a new feedback-separated turn', fn () =>
    !$single1['items'][1]['learned']
    && $single2['nonce'] !== $single['nonce']
    && $single2['current']['type'] === 'written');
$single2 = learnCorrect($single2);
learnCheck('A completed one-card Learn session contains two written successes', fn () =>
    $single2['items'][1]['learned'] && $single2['items'][1]['written_correct'] === 2 && $single2['queue'] === []);
$finished = Learn::finish(Learn::advance($single2, $single2['nonce']), '2026-12-03 10:01:00');
learnCheck('Completion has real totals and an explicit finish time', fn () =>
    $finished['status'] === 'completed'
    && $finished['finished_at'] === '2026-12-03 10:01:00'
    && Learn::summary($finished)['learned_count'] === 1
    && Learn::summary($finished)['attempts'] === 2);

// Quick review: card 1 is answered wrongly, card 2 correctly, then the session is finished.
$quick = Learn::prepare(learnState([1, 2], 'quick'), learnCard(1), []);
$quick = Learn::answer($quick, $quick['nonce'], 'Incorrect', null);
$quick = Learn::prepare(Learn::advance($quick, $quick['nonce']), learnCard(2, 'Atom'), []);
$quick = learnCorrect($quick);
$quick = Learn::finish(Learn::advance($quick, $quick['nonce']), '2026-12-03 10:02:00');
learnCheck('Quick review visits each card exactly once, including missed cards', fn () =>
    $quick['status'] === 'completed'
    && $quick['queue'] === []
    && Learn::summary($quick)['reviewed_count'] === 2
    && Learn::summary($quick)['attempts'] === 2
    && Learn::summary($quick)['correct_attempts'] === 1);
learnCheck('Quick review never labels a one-pass answer as learned', fn () =>
    Learn::summary($quick)['learned_count'] === 0 && Learn::summary($quick)['retries'] === 0);
// When the card or its answer pool changes, the old nonce and its options must stop working.
$changed = Learn::prepare($first, learnCard(1, 'New answer'), ['New answer', 'Atom']);
learnCheck('An edited card invalidates the old nonce before grading', fn () =>
    !Learn::currentMatches($first, learnCard(1, 'New answer'))
    && $changed['nonce'] !== $first['nonce']
    && learnThrows(fn () => Learn::answer($changed, $first['nonce'], null, correctChoice($first)), DomainException::class));
$poolChanged = Learn::prepare($first, learnCard(1), ['Cell', 'Replacement distractor']);
learnCheck('Removing/changing distractors invalidates old multiple-choice tokens', fn () =>
    $poolChanged['nonce'] !== $first['nonce']
    && learnThrows(
        fn () => Learn::answer($poolChanged, $first['nonce'], null, correctChoice($first)),
        DomainException::class
    ));
$missing = Learn::unavailable($afterCorrect, 1);
learnCheck('Unavailable cards preserve original totals without invented learning credit', fn () =>
    $missing['queue'] === [2]
    && Learn::summary($missing)['total_cards'] === 2
    && Learn::summary($missing)['unavailable_count'] === 1
    && Learn::summary($missing)['attempts'] === 1
    && Learn::summary($missing)['learned_count'] === 0
    && Learn::progress($missing)['remaining'] === 1);
learnCheck('Exiting unfinished work produces a partial summary', fn () =>
    Learn::finish($afterCorrect, '2026-12-03 10:02:00')['status'] === 'partial');
learnCheck('All-unavailable work is partial and cannot be called completed', fn () =>
    Learn::finish(
        Learn::unavailable(Learn::unavailable(learnState(), 1), 2),
        '2026-12-03 10:02:00'
    )['status'] === 'partial');
learnCheck('A full 250-card Learn run completes every selected card on separate turns', function () {
    $state = learnState(range(1, 250));
    // 250 cards need 500 correct turns: two for every card.
    for ($i = 0; $i < 500; $i++) {
        $id = Learn::currentId($state);
        $state = Learn::prepare($state, learnCard($id, 'Answer ' . $id), ['Different answer']);
        $state = learnCorrect($state);
        $state = Learn::advance($state, $state['nonce']);
    }
    $s = Learn::summary(Learn::finish($state, '2026-12-03 10:03:00'));
    return $s['total_cards'] === 250
        && $s['learned_count'] === 250
        && $s['reviewed_count'] === 250
        && $s['attempts'] === 500
        && $s['correct_attempts'] === 500
        && $s['status'] === 'completed';
});

/** A controlled persistence race exercises the controller's retry boundary without flaky timing. */
function learnControllerRace(string $mode): bool
{
    // The program below runs in its own PHP process (php -r). It defines a fake store whose first save
    // can fail, loads the real LearnSession and LearnController, and calls the private persist() method.
    // race: the first save is refused with code 409 and card 2 is gone afterwards.
    // invalid: the first save is refused with code 0, like a validation error.
    // closed: card 2 is gone while the finished session is being saved.
    // The exit code (0 or 1) tells whether the expected result happened.
    $program = <<<'PHP'
namespace App\Controllers {
    final class ControlledLearnStore {
        public int $calls = 0;
        public array $saved = [];
        public function learnCardIds(int $owner, ?int $deck): array { return __MODE__ === 'closed' ? [1] : ($this->calls === 0 ? [1,2] : [1]); }
        public function saveLearnSession(int $owner, int $id, int $revision, array $summary, array $items): bool {
            $this->calls++;
            if ($this->calls === 1 && __MODE__ !== 'closed') { throw new \DomainException('Controlled persistence rejection.', __MODE__ === 'race' ? 409 : 0); }
            $this->saved = ['summary'=>$summary,'items'=>$items];
            return true;
        }
    }
    function store(): ControlledLearnStore { return $GLOBALS['controlled_learn_store']; }
    function abort_request(int $status, string $message): never { throw new \RuntimeException($message, $status); }
    function flash(string $message, string $type = 'success'): void {}
}
namespace {
    require __ROOT__ . '/app/services/LearnSession.php';
    require __ROOT__ . '/app/controllers/LearnController.php';
    $fake = $GLOBALS['controlled_learn_store'] = new \App\Controllers\ControlledLearnStore();
    $state = \App\Services\LearnSession::create([1,2], 'learn', 1, null, 1, '2026-12-03 10:00:00');
    $state = \App\Services\LearnSession::prepare($state, ['id'=>1,'question'=>'Recall','answer'=>'Cell','explanation'=>''], []);
    $original = $state;
    $next = \App\Services\LearnSession::answer($state, $state['nonce'], 'Cell', null);
    if (__MODE__ === 'closed') {
        $next = $state;
        for ($i = 0; $i < 4; $i++) {
            $id = \App\Services\LearnSession::currentId($next);
            $card = ['id'=>$id,'question'=>$id === 1 ? 'Recall' : 'Other','answer'=>$id === 1 ? 'Cell' : 'Atom','explanation'=>''];
            $next = \App\Services\LearnSession::prepare($next, $card, []);
            $next = \App\Services\LearnSession::answer($next, $next['nonce'], $card['answer'], null);
            $next = \App\Services\LearnSession::advance($next, $next['nonce']);
        }
        $next = \App\Services\LearnSession::finish($next, '2026-12-03 10:01:00');
    }
    $method = new \ReflectionMethod(\App\Controllers\LearnController::class, 'persist');
    try {
        $method->invokeArgs(null, [&$state, $next]);
        $ok = __MODE__ === 'race' && $fake->calls === 2 && $state['revision'] === 1
            && $state['items'][2]['unavailable'] && $state['items'][1]['attempts'] === 1
            && $fake->saved['summary']['unavailable_count'] === 1 && $fake->saved['summary']['correct_attempts'] === 1;
        if (__MODE__ === 'closed') {
            $ok = $fake->calls === 1 && $state['status'] === 'partial' && $state['items'][2]['unavailable']
                && $fake->saved['summary']['learned_count'] === 1 && $fake->saved['summary']['attempts'] === 4;
        }
    } catch (\DomainException $error) {
        $ok = __MODE__ === 'invalid' && $fake->calls === 1 && $error->getCode() === 0 && $state === $original;
    }
    exit(!empty($ok) ? 0 : 1);
}
PHP;
    // Fill in the placeholders with PHP literals: the project folder and the mode.
    $program = str_replace(
        ['__ROOT__', '__MODE__'],
        [var_export(dirname(__DIR__), true), var_export($mode, true)],
        $program
    );
    $process = proc_open(
        [PHP_BINARY, '-r', $program],
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        dirname(__DIR__),
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) { throw new RuntimeException('Cannot start controlled controller check.'); }
    // Wait for the program to finish. On failure, any output it printed is shown in the error message.
    fclose($pipes[0]);
    $output = stream_get_contents($pipes[1]);
    $error = stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $status = proc_close($process);
    if ($status !== 0 && ($error !== '' || $output !== '')) { throw new RuntimeException($output . $error); }
    return $status === 0;
}
learnCheck('A card deleted at the persistence boundary is reconciled and retried once', fn () =>
    learnControllerRace('race'));
learnCheck('Malformed-counter validation is never hidden by the deletion retry', fn () => learnControllerRace('invalid'));
learnCheck('Deletion during final reconciliation cannot leave a falsely completed summary', fn () =>
    learnControllerRace('closed'));

// MySQL part (skipped with --unit-only): Learn sessions saved through the Store class
// in a temporary sandbox database, with a second owner ($b) to test ownership.
if (!in_array('--unit-only', $argv, true)) {
    require __DIR__ . '/DatabaseSandbox.php';
    try {
        $sandbox = new DatabaseSandbox($argv);
        $sandbox->apply();
        $GLOBALS['brainloop_config'] = require dirname(__DIR__) . '/app/config.php';
        $sandbox->assertConfiguration(config());
        App\Core\Database::migrate();
        $pdo = db();
        $repository = new App\Models\Store($pdo);
        $a = $repository->createUser('Learn owner', 'learn-a@example.invalid', 'Learn-test-password-2026');
        $b = $repository->createUser('Other owner', 'learn-b@example.invalid', 'Learn-test-password-2026');
        $deck = $repository->createDeck($a, [
            'title' => 'Learn test',
            'description' => '',
            'subject' => '',
            'color' => '#6C5CE7'
        ]);
        $otherDeck = $repository->createDeck($b, [
            'title' => 'Private other deck',
            'description' => '',
            'subject' => '',
            'color' => '#6C5CE7'
        ]);
        $card1 = $repository->createCard($deck, $a, [
            'question' => 'Owned one',
            'answer' => 'Owned answer',
            'explanation' => ''
        ]);
        $card2 = $repository->createCard($deck, $a, [
            'question' => 'Owned two',
            'answer' => 'Another answer',
            'explanation' => ''
        ]);
        $foreign = $repository->createCard($otherDeck, $b, [
            'question' => 'Private question',
            'answer' => 'ForeignSecretDistractor',
            'explanation' => ''
        ]);
        $unrelatedDeck = $repository->createDeck($a, [
            'title' => 'Different owned subject',
            'description' => '',
            'subject' => '',
            'color' => '#6C5CE7'
        ]);
        $repository->createCard($unrelatedDeck, $a, [
            'question' => 'A different subject',
            'answer' => 'UnrelatedOwnedDistractor',
            'explanation' => ''
        ]);
        learnCheck('Learn selection and answer pools contain only owned records', fn () =>
            $repository->learnCardIds($a, $deck) === [$card1, $card2]
            && !in_array('ForeignSecretDistractor', $repository->learnAnswerPool($a), true));
        learnCheck('Deck distractors stay in the selected subject while all-deck sessions can combine owned answers', fn () =>
            $repository->learnAnswerPool($a, $deck) === ['Owned answer', 'Another answer']
            && !in_array('UnrelatedOwnedDistractor', $repository->learnAnswerPool($a, $deck), true)
            && in_array('UnrelatedOwnedDistractor', $repository->learnAnswerPool($a, null), true)
            && $repository->learnAnswerPool($a, $otherDeck) === []);
        learnCheck('A foreign deck cannot initialize a saved Learn session', fn () =>
            learnThrows(
                fn () => $repository->createLearnSession($a, $otherDeck, 'learn', [$foreign], utc_now()),
                DomainException::class
            ));
        $beforeCount = (int) $pdo->query('SELECT COUNT(*) FROM learn_sessions')->fetchColumn();
        learnCheck('A mixed-owner selection fails without a partially saved session', fn () =>
            learnThrows(
                fn () => $repository->createLearnSession($a, null, 'learn', [$card1, $foreign], utc_now()),
                DomainException::class
            )
            && (int) $pdo->query('SELECT COUNT(*) FROM learn_sessions')->fetchColumn() === $beforeCount);
        $recordId = $repository->createLearnSession($a, $deck, 'learn', [$card1, $card2], utc_now());
        $state = Learn::create([$card1, $card2], 'learn', $a, $deck, $recordId, utc_now());
        $state = Learn::prepare($state, $repository->card($card1, $a), $repository->learnAnswerPool($a));
        $state = learnCorrect($state);
        $state['revision'] = 1;
        // saveLearnSession(owner, session id, expected revision, summary, items) only saves while the
        // stored revision still equals the expected one, so an old copy cannot be written twice.
        learnCheck('An accepted attempt persists summary and item counters together', fn () =>
            $repository->saveLearnSession($a, $recordId, 0, Learn::summary($state), array_values($state['items']))
            && $repository->learnSession($a, $recordId)['attempts'] === 1
            && $repository->learnSession($a, $recordId)['items'][0]['correct_count'] === 1);
        learnCheck('Optimistic replay cannot write an old snapshot twice', fn () =>
            !$repository->saveLearnSession($a, $recordId, 0, Learn::summary($state), array_values($state['items']))
            && $repository->learnSession($a, $recordId)['attempts'] === 1);
        learnCheck('Saved results cannot be read by another owner', fn () =>
            $repository->learnSession($b, $recordId) === null);
        learnCheck('Another owner cannot update the saved session', function () use ($repository, $b, $recordId, $state) {
            try {
                return !$repository->saveLearnSession(
                    $b,
                    $recordId,
                    0,
                    Learn::summary($state),
                    array_values($state['items'])
                );
            } catch (DomainException) {
                return true;
            }
        });
        // A forged copy that swaps the selected card for another owner's card.
        $forged = $state;
        $forged['items'][$card1]['flashcard_id'] = $foreign;
        $forged['revision'] = 2;
        learnCheck('Changing a fixed selected ID is rejected with no counter changes', fn () =>
            learnThrows(
                fn () => $repository->saveLearnSession(
                    $a,
                    $recordId,
                    1,
                    Learn::summary($forged),
                    array_values($forged['items'])
                ),
                DomainException::class
            )
            && $repository->learnSession($a, $recordId)['revision'] === 1);
        $beforeProgress = $pdo->query('SELECT * FROM card_progress ORDER BY flashcard_id')->fetchAll();
        $beforeHistory = (int) $pdo->query('SELECT COUNT(*) FROM review_history')->fetchColumn();
        $state = Learn::finish($state, utc_now());
        $state['revision'] = 2;
        learnCheck('A partial exit persists its real attempts and unfinished status', fn () =>
            $repository->saveLearnSession($a, $recordId, 1, Learn::summary($state), array_values($state['items']))
            && $repository->learnSession($a, $recordId)['status'] === 'partial'
            && $repository->learnSession($a, $recordId)['learned_count'] === 0);
        learnCheck('Learn counters do not inflate spaced-review schedules or history', fn () =>
            $pdo->query('SELECT * FROM card_progress ORDER BY flashcard_id')->fetchAll() === $beforeProgress
            && (int) $pdo->query('SELECT COUNT(*) FROM review_history')->fetchColumn() === $beforeHistory);
        $deletedRecord = $repository->createLearnSession($a, $deck, 'quick', [$card2], utc_now());
        $deletedState = Learn::create([$card2], 'quick', $a, $deck, $deletedRecord, utc_now());
        $repository->deleteCard($card2, $a);
        $deletedState = Learn::finish(Learn::unavailable($deletedState, $card2), utc_now());
        $deletedState['revision'] = 1;
        learnCheck('Deleted cards retain selected identity and honest unavailable totals', fn () =>
            $repository->saveLearnSession(
                $a,
                $deletedRecord,
                0,
                Learn::summary($deletedState),
                array_values($deletedState['items'])
            )
            && $repository->learnSession($a, $deletedRecord)['total_cards'] === 1
            && $repository->learnSession($a, $deletedRecord)['unavailable_count'] === 1
            && $repository->learnSession($a, $deletedRecord)['items'][0]['flashcard_id'] === $card2);
        // Add 201 cards inside one transaction, so the deck then has 202 cards.
        $pdo->beginTransaction();
        for ($i = 0; $i < 201; $i++) {
            $repository->createCard($deck, $a, [
                'question' => 'Full selection ' . $i,
                'answer' => 'A' . $i,
                'explanation' => ''
            ]);
        }
        $pdo->commit();
        learnCheck('The MySQL Learn selection includes all cards beyond the legacy review cap', fn () =>
            count($repository->learnCardIds($a, $deck)) === 202);
        $pdo = null;
        $sandbox->cleanup();
    } catch (Throwable $error) {
        $failed++;
        echo "FAIL MySQL Learn fixture: {$error->getMessage()}\n";
    }
}
echo "\n{$passed} Learn checks passed; {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
