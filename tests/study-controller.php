<?php
declare(strict_types=1);

namespace BrainLoop\StudyTests {
    final class RedirectSignal extends \Exception {}
    final class AbortSignal extends \Exception {}

    final class StudyStore
    {
        public array $candidates = [101, 102];
        public array $requests = [];
        public array $reviews = [];
        public array $cards = [
            101 => ['id' => 101, 'question' => 'Practice question one', 'answer' => 'Practice answer one',
                'explanation' => 'Practice explanation one', 'due_at' => '2026-11-29 00:00:00'],
            102 => ['id' => 102, 'question' => 'Practice question two', 'answer' => 'Practice answer two',
                'explanation' => '', 'due_at' => '2026-11-30 00:00:00'],
            103 => ['id' => 103, 'question' => 'Future practice question', 'answer' => 'Future practice answer',
                'explanation' => '', 'due_at' => '2026-12-01 00:00:00'],
        ];

        public function studyCards(int $owner, ?int $deck, string $mode): array
        {
            $this->requests[] = ['start', $owner, $deck, $mode];
            return $this->candidates;
        }

        public function card(int $card, int $owner): ?array
        {
            $this->requests[] = ['card', $card, $owner];
            return $this->cards[$card] ?? null;
        }

        public function review(int $owner, int $card, string $rating, bool $practice, string $nonce): bool
        {
            $this->reviews[] = [$owner, $card, $rating, $practice, $nonce];
            return true;
        }
    }

    final class Harness
    {
        public static array $user;
        public static StudyStore $store;
        public static array $renders;
        public static array $flashes;

        public static function reset(): void
        {
            self::$user = ['id' => '17'];
            self::$store = new StudyStore();
            self::$renders = self::$flashes = [];
            $_POST = [];
            $_SESSION = ['unrelated' => 'preserve this setting'];
        }
    }
}

namespace App\Controllers {
    use BrainLoop\StudyTests\{AbortSignal, Harness, RedirectSignal, StudyStore};

    function require_user(): array { return Harness::$user; }
    function store(): StudyStore { return Harness::$store; }
    function utc_now(): string { return '2026-11-30 00:00:00'; }
    function redirect(string $path): never { throw new RedirectSignal($path); }
    function abort_request(int $status, string $message): never { throw new AbortSignal($message, $status); }
    function flash(string $message, string $type = 'success'): void { Harness::$flashes[] = [$message, $type]; }
    function render(string $page, array $data): void { Harness::$renders[] = compact('page', 'data'); }
}

namespace {
    use App\Controllers\StudyController;
    use BrainLoop\StudyTests\{AbortSignal, Harness, RedirectSignal};

    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
    require __DIR__ . '/../app/core/helpers.php';
    require __DIR__ . '/../app/controllers/StudyController.php';

    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    function same(mixed $expected, mixed $actual, string $reason): void
    {
        if ($expected !== $actual) { throw new RuntimeException($reason); }
    }

    function moved(Closure $request): string
    {
        try { $request(); }
        catch (RedirectSignal $signal) { return $signal->getMessage(); }
        throw new RuntimeException('Expected a redirect to end the request');
    }

    function begin(string $mode = 'due', array $cards = [101, 102]): void
    {
        Harness::$store->candidates = $cards;
        $_POST = ['mode' => $mode, 'deck_id' => '0'];
        same('/study/session', moved(static fn() => StudyController::start()), 'A nonempty session must open its first card');
    }

    function reveal(): void
    {
        $_POST = ['nonce' => $_SESSION['study']['nonce']];
        same('/study/session', moved(static fn() => StudyController::reveal()), 'Reveal must return to the current card');
    }

    function rate(string $rating): string
    {
        $_POST = ['nonce' => $_SESSION['study']['nonce'], 'rating' => $rating];
        return moved(static fn() => StudyController::rate());
    }

    $passed = $failed = 0;
    $report = [];
    function check(string $name, Closure $action): void
    {
        global $passed, $failed, $report;
        Harness::reset();
        try { $action(); ++$passed; $report[] = 'PASS ' . $name; }
        catch (Throwable $error) { ++$failed; $report[] = 'FAIL ' . $name . ': ' . $error->getMessage(); }
    }

    check('an all-decks due session reveals, rates and finishes with an accurate summary', static function (): void {
        $_SESSION['study_result'] = ['obsolete' => true];
        begin();
        same([['start', 17, null, 'due']], Harness::$store->requests, 'Start must use the authenticated owner and all-decks selection');
        same([101, 102], $_SESSION['study']['queue'], 'Start must retain the candidate order');
        same(false, isset($_SESSION['study_result']), 'A new session must discard obsolete results');
        $nonce = $_SESSION['study']['nonce'];
        same(1, preg_match('/^[a-f0-9]{48}$/D', $nonce), 'The current card needs a fresh submission token');
        StudyController::show();
        $hidden = Harness::$renders[0]['data'];
        same('All decks', $hidden['deck']['title'], 'The all-decks view must not require another controller');
        same(false, isset($hidden['card']['answer']), 'The answer must stay out of the unrevealed payload');
        same(false, isset($hidden['card']['explanation']), 'The explanation must stay out of the unrevealed payload');
        same('Practice answer one', Harness::$store->cards[101]['answer'], 'Payload redaction must not change the stored card');
        reveal();
        StudyController::show();
        same('Practice answer one', Harness::$renders[1]['data']['card']['answer'], 'Reveal must make the answer available');
        same('/study/session', rate('good'), 'The first rating must advance to the second card');
        same([[17, 101, 'good', false, $nonce]], Harness::$store->reviews, 'A due rating must retain owner/card/mode/token');
        same([102], $_SESSION['study']['queue'], 'The reviewed card must leave the queue');
        same(false, $_SESSION['study']['revealed'], 'The next card must start hidden');
        same(true, $nonce !== $_SESSION['study']['nonce'], 'Advancing must rotate the submission token');
        reveal();
        same('/study/results', rate('easy'), 'The final rating must end the session');
        same(false, isset($_SESSION['study']), 'A completed active session must be cleared');
        $result = $_SESSION['study_result'];
        same(2, $result['total'], 'The summary must retain the eligible card total');
        same(2, $result['completed'], 'The summary must count successful ratings');
        same(['again' => 0, 'hard' => 0, 'good' => 1, 'easy' => 1], $result['ratings'], 'The summary must retain actual recall counts');
        same(false, $result['abandoned'], 'A completed session must not be marked abandoned');
        same('2026-11-30 00:00:00', $result['finished_at'], 'The summary must record the controller clock');
        same([], array_intersect(['queue', 'nonce', 'revealed'], array_keys($result)), 'Results must not retain card submission state');
        StudyController::results();
        same(false, isset(Harness::$renders[2]['data']['result']['user_id']), 'The results payload must omit internal ownership metadata');
        same('preserve this setting', $_SESSION['unrelated'], 'Study changes must preserve unrelated session settings');
    });

    check('practice accepts a future card and passes the practice flag to review', static function (): void {
        begin('practice', [103]);
        StudyController::show();
        same(103, Harness::$renders[0]['data']['card']['id'], 'Intentional practice must include future cards');
        $nonce = $_SESSION['study']['nonce'];
        reveal();
        same('/study/results', rate('hard'), 'A one-card practice must finish');
        same([[17, 103, 'hard', true, $nonce]], Harness::$store->reviews, 'Practice must be identified at the persistence boundary');
    });

    check('stale submissions and invalid ratings do not consume the current card', static function (): void {
        begin();
        $before = $_SESSION;
        foreach (['reveal', 'rate'] as $method) {
            $_POST = ['nonce' => 'previous-card-token', 'rating' => 'good'];
            same('/study/session', moved(static fn() => StudyController::$method()), 'A stale submission must return to the current card');
            same($before, $_SESSION, 'A stale submission must not change the queue or counts');
        }
        foreach ([[false, 'good', 409], [true, 'unknown', 422]] as [$revealed, $rating, $status]) {
            $_SESSION['study']['revealed'] = $revealed;
            $before = $_SESSION;
            $_POST = ['nonce' => $_SESSION['study']['nonce'], 'rating' => $rating];
            try { StudyController::rate(); throw new RuntimeException('Expected the rating to be rejected'); }
            catch (AbortSignal $signal) { same($status, $signal->getCode(), 'Invalid ratings must preserve their response policy'); }
            same($before, $_SESSION, 'A rejected rating must not consume the card');
        }
        same([], Harness::$store->reviews, 'Rejected submissions must not call persistence');
    });

    check('due sessions skip removed and future cards without awarding review credit', static function (): void {
        begin('due', [999, 103, 102]);
        StudyController::show();
        same([102], $_SESSION['study']['queue'], 'Unavailable candidates must leave only the current eligible card');
        same(1, $_SESSION['study']['total'], 'Skipped cards must reduce the eligible total');
        same(0, $_SESSION['study']['completed'], 'Skipping must not invent completed reviews');
        same(102, Harness::$renders[0]['data']['card']['id'], 'A card due exactly now must be eligible');
        same([['start', 17, null, 'due'], ['card', 999, 17], ['card', 103, 17], ['card', 102, 17]],
            Harness::$store->requests, 'Candidate lookup must retain the session owner while skipping');
        same([], Harness::$store->reviews, 'Skipping must not save a review');
    });

    check('empty or invalid choices do not create a study session', static function (): void {
        foreach (['due', 'practice'] as $mode) {
            $_POST = ['mode' => $mode, 'deck_id' => '0'];
            Harness::$store->candidates = [];
            same('/study', moved(static fn() => StudyController::start()), 'No candidates must return to the study chooser');
            same(false, isset($_SESSION['study']), 'An empty selection must not create a session');
            same('info', end(Harness::$flashes)[1], 'Empty selections need informational guidance');
        }
        $_POST = ['mode' => 'unknown', 'deck_id' => '0'];
        $before = $_SESSION;
        try { StudyController::start(); throw new RuntimeException('Expected an invalid mode rejection'); }
        catch (AbortSignal $signal) { same(422, $signal->getCode(), 'An invalid mode must be rejected'); }
        same($before, $_SESSION, 'An invalid mode must preserve session state');
    });

    check('leaving early retains progress without crediting the remaining queue', static function (): void {
        begin();
        same('/study/results', moved(static fn() => StudyController::exitSession()), 'Leaving must show the session summary');
        same(true, $_SESSION['study_result']['abandoned'], 'An early exit must be identified');
        same(0, $_SESSION['study_result']['completed'], 'Unreviewed cards must not earn credit');
        same(2, $_SESSION['study_result']['total'], 'The summary must retain the original workload');
        same([], Harness::$store->reviews, 'Leaving must not save a rating');
    });

    check('a different signed-in owner cannot resume the active session or its results', static function (): void {
        begin();
        Harness::$user = ['id' => '29'];
        $requests = Harness::$store->requests;
        same('/study', moved(static fn() => StudyController::show()), 'An owner change must return to the chooser');
        same(false, isset($_SESSION['study']), 'An incompatible active session must be discarded');
        same($requests, Harness::$store->requests, 'An owner mismatch must stop before reading a card');
        $_SESSION['study_result'] = ['user_id' => 17];
        same('/study', moved(static fn() => StudyController::results()), 'An owner change must not show previous results');
        same(false, isset($_SESSION['study_result']), 'Incompatible results must be discarded');
        same([], Harness::$renders, 'Another owner must receive no private study payload');
    });

    echo implode(PHP_EOL, $report) . PHP_EOL . $passed . ' passed, ' . $failed . ' failed.' . PHP_EOL;
    exit($failed === 0 ? 0 : 1);
}
