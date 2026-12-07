<?php
declare(strict_types=1);

// Exercise the real static listing controller with an in-memory store and request responses.
namespace BrainLoop\SubjectFilterTests {
    final class AuthenticationRequired extends \RuntimeException {}

    final class SubjectStore
    {
        public array $calls = [];
        public string $subject;

        public function __construct() { $this->subject = str_repeat('한', 80); }

        public function decks(int $owner, string $query, string $subject): array
        {
            $this->calls[] = ['decks', $owner, $query, $subject];
            return $subject === '' || $subject === $this->subject
                ? [['id' => 7, 'user_id' => $owner, 'subject' => $this->subject]] : [];
        }

        public function subjects(int $owner): array
        {
            $this->calls[] = ['subjects', $owner];
            return [$this->subject];
        }
    }

    final class Harness
    {
        public static SubjectStore $store;
        public static ?array $user;
        public static array $renders;

        public static function reset(): void
        {
            self::$store = new SubjectStore();
            self::$user = ['id' => '17'];
            self::$renders = [];
            $_GET = [];
        }
    }
}

namespace App\Controllers {
    use BrainLoop\SubjectFilterTests\{AuthenticationRequired, Harness, SubjectStore};

    function require_user(): array
    {
        return Harness::$user ?? throw new AuthenticationRequired('Synthetic unauthenticated request');
    }
    function store(): SubjectStore { return Harness::$store; }
    function render(string $page, array $data, int $status = 200): void
    {
        Harness::$renders[] = compact('page', 'data', 'status');
    }
}

namespace {
    use App\Controllers\DeckController;
    use BrainLoop\SubjectFilterTests\{AuthenticationRequired, Harness};

    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
    if (in_array('--without-mbstring', $argv, true) && extension_loaded('mbstring')) {
        fwrite(STDERR, "Use php -n tests/subject-filter.php --without-mbstring\n");
        exit(1);
    }
    require __DIR__ . '/../app/core/helpers.php';
    require __DIR__ . '/../app/controllers/DeckController.php';
    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    function same(mixed $expected, mixed $actual, string $reason): void
    {
        if ($expected !== $actual) { throw new RuntimeException($reason); }
    }

    function listing(string $subject, string $query = '', bool $match = false): void
    {
        DeckController::listing();
        same([['decks', 17, $query, $subject], ['subjects', 17]], Harness::$store->calls,
            'The exact filter and authenticated owner must reach the store');
        same(1, count(Harness::$renders), 'The listing must render once');
        $response = Harness::$renders[0];
        same('decks', $response['page'], 'The ordinary decks view must remain in use');
        same($subject, $response['data']['subject'], 'The displayed filter must match the applied subject');
        same($query, $response['data']['query'], 'The displayed query must match the applied query');
        same(1, preg_match('//u', $response['data']['subject']), 'The displayed subject must remain valid UTF-8');
        if ($match) { same(1, count($response['data']['decks']), 'A selected subject must still match its owned deck'); }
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

    check('ordinary ASCII subjects retain the selected deck and independent trimmed query', static function (): void {
        Harness::$store->subject = 'Science';
        $_GET = ['subject' => 'Science', 'q' => '  recall  '];
        listing('Science', 'recall', true);
    });

    check('a valid 80-character Korean subject retains all 240 bytes and matches its deck', static function (): void {
        $subject = str_repeat('한', 80);
        same(true, valid_text($subject, 0, 80), 'This subject must meet the actual deck-form character limit');
        same(240, strlen($subject), 'The regression fixture must exceed the old byte cap');
        $_GET['subject'] = $subject;
        listing($subject, '', true);
    });

    check('mixed Korean and emoji subjects remain complete without mbstring', static function (): void {
        $subject = str_repeat('한🧠', 40);
        Harness::$store->subject = $subject;
        $_GET['subject'] = $subject;
        listing($subject, '', true);
    });

    check('the existing 100-character filter cap does not split Unicode characters', static function (): void {
        foreach ([[str_repeat('S', 101), str_repeat('S', 100)],
            [str_repeat('한🧠', 50), str_repeat('한🧠', 50)],
            [str_repeat('a', 99) . '🧠끝', str_repeat('a', 99) . '🧠']] as [$input, $expected]) {
            Harness::reset();
            $_GET['subject'] = $input;
            listing($expected);
            same(100, text_length($expected), 'The boundary must count complete Unicode characters');
        }
    });

    check('absent and nonstring subjects retain the unfiltered listing', static function (): void {
        foreach ([null, [], ['Science'], 7, true, new stdClass()] as $subject) {
            Harness::reset();
            if ($subject !== null) { $_GET['subject'] = $subject; }
            listing('', '', true);
        }
    });

    check('blank and ordinary whitespace subject values keep their existing exact-match semantics', static function (): void {
        foreach (['', '  ', "\t"] as $subject) {
            Harness::reset();
            $_GET['subject'] = $subject;
            listing($subject);
        }
    });

    check('invalid text is ignored without altering an independent valid query', static function (): void {
        foreach (["\xC3\x28", "bad\0subject", str_repeat('S', 101) . "\xFF"] as $subject) {
            Harness::reset();
            $_GET = ['subject' => $subject, 'q' => 'recall'];
            listing('', 'recall', true);
        }
    });

    check('the existing query validation and trimming policy is unchanged', static function (): void {
        foreach ([[str_repeat('기', 200), str_repeat('기', 200)], [str_repeat('기', 201), ''],
            [[], ''], ["a\0b", ''], ["\xFF", ''], ["query\0", 'query']] as [$query, $expected]) {
            Harness::reset();
            Harness::$store->subject = 'Science';
            $_GET = ['subject' => 'Science', 'q' => $query];
            listing('Science', $expected, true);
        }
    });

    check('authentication still stops listing before any store access or response', static function (): void {
        Harness::$user = null;
        $_GET['subject'] = str_repeat('한', 80);
        try {
            DeckController::listing();
            throw new RuntimeException('Unauthenticated requests must stop');
        } catch (AuthenticationRequired) {}
        same([], Harness::$store->calls, 'An unauthenticated request must not read decks');
        same([], Harness::$renders, 'An unauthenticated request must not render decks');
    });

    foreach (get_included_files() as $included) {
        if (preg_match('~/(?:app/(?:bootstrap|config(?:\.local)?)\.php|app/(?:models/Store|services/LocalInstaller|core/Database)\.php)$~', str_replace('\\', '/', $included))) {
            ++$failed;
            $report[] = 'FAIL unexpected application dependency included';
        }
    }
    echo implode(PHP_EOL, $report) . PHP_EOL;
    echo $passed . ' passed, ' . $failed . ' failed. mbstring ' . (extension_loaded('mbstring') ? 'enabled' : 'disabled') . '.' . PHP_EOL;
    exit($failed === 0 ? 0 : 1);
}
