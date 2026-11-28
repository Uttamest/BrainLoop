<?php
declare(strict_types=1);

namespace BrainLoop\SearchTests {
    final class AuthenticationRequired extends \Exception {}

    final class SearchStore
    {
        public array $calls = [];
        public ?string $failedRead = null;
        public ?\Throwable $failure = null;
        public bool $empty = false;

        public function decks(int $owner, string $query): array
        {
            $this->read('decks', $owner, $query);
            if ($this->empty) { return []; }
            return [['id' => $owner * 10, 'title' => 'Owner ' . $owner . ' <deck>',
                'description' => 'Practice description', 'subject' => 'Practice', 'color' => '#6C5CE7']];
        }

        public function searchCards(int $owner, string $query): array
        {
            $this->read('cards', $owner, $query);
            if ($this->empty) { return []; }
            return [['id' => $owner * 100, 'deck_id' => $owner * 10, 'deck_title' => 'Owner ' . $owner . ' <deck>',
                'question' => 'Owner ' . $owner . ' <question>', 'answer' => 'Practice answer']];
        }

        private function read(string $name, int $owner, string $query): void
        {
            $this->calls[] = [$name, $owner, $query];
            if ($this->failedRead === $name) { throw $this->failure; }
        }
    }

    final class Harness
    {
        public static ?array $user;
        public static SearchStore $store;
        public static array $renders;

        public static function reset(): void
        {
            self::$user = ['id' => '17', 'full_name' => 'Synthetic Learner'];
            self::$store = new SearchStore();
            self::$renders = [];
            $_GET = $_SESSION = [];
            $_SERVER['SCRIPT_NAME'] = '/BrainLoop/index.php';
            $_SERVER['REQUEST_URI'] = '/BrainLoop/search';
        }
    }
}

namespace App\Controllers {
    use BrainLoop\SearchTests\{AuthenticationRequired, Harness};

    function require_user(): array
    {
        if (Harness::$user === null) { throw new AuthenticationRequired('Synthetic unauthenticated request'); }
        return Harness::$user;
    }

    function render(string $page, array $data, int $status = 200): void
    {
        Harness::$renders[] = compact('page', 'data', 'status');
    }
}

namespace {
    use App\Controllers\PageController;
    use BrainLoop\SearchTests\{AuthenticationRequired, Harness};

    if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
    require __DIR__ . '/../app/core/helpers.php';
    require __DIR__ . '/../app/core/urls.php';
    require __DIR__ . '/../app/views/partials/icons.php';
    require __DIR__ . '/../app/controllers/PageController.php';

    set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
        throw new ErrorException($message, 0, $severity, $file, $line);
    });

    function same(mixed $expected, mixed $actual, string $reason): void
    {
        if ($expected !== $actual) { throw new RuntimeException($reason); }
    }

    function response(): array
    {
        same(1, count(Harness::$renders), 'Exactly one response is expected');
        same('search', Harness::$renders[0]['page'], 'Search must render its own page');
        return Harness::$renders[0];
    }

    function document(): array
    {
        $response = response();
        ob_start();
        try {
            \render('search', $response['data'] + ['user' => Harness::$user], $response['status']);
            $html = ob_get_contents();
        } finally { ob_end_clean(); }
        same($response['status'], http_response_code(), 'The shared renderer must keep the response status');
        $document = new DOMDocument();
        same(true, $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING), 'The shared page must parse');
        $xpath = new DOMXPath($document);
        return [$html, $xpath, $xpath->query('//input[@id="global-query"]')->item(0)];
    }

    function rejected(string $expectedDraft): void
    {
        $response = response();
        same(422, $response['status'], 'Invalid search must return validation feedback');
        same([], Harness::$store->calls, 'Invalid search must not read results');
        [$html, $xpath, $input] = document();
        same($expectedDraft, $input->getAttribute('value'), 'A safe rejected draft must remain available for correction');
        same('true', $input->getAttribute('aria-invalid'), 'The invalid search field must be identified');
        $errorId = $input->getAttribute('aria-describedby');
        same('q-error', $errorId, 'The input must describe its persistent error');
        $error = $xpath->query('//*[@id="q-error"]');
        same(1, $error->length, 'One described error is expected');
        same('Enter a search using up to 200 valid characters.', $error->item(0)->textContent, 'The error must explain how to correct the search');
        same('alert', $error->item(0)->getAttribute('role'), 'The existing field error must be announced');
        same(0, $xpath->query('//main//h2')->length, 'A rejected query must not be described as empty search or no matches');
        same(0, $xpath->query('//script')->length, 'The correction form must remain server rendered');
        same(1, preg_match('//u', $html), 'Malformed input must not make the response invalid UTF-8');
        same(false, str_contains($html, "\0"), 'Malformed input must not emit NUL bytes');
        same(0, preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/', $html), 'Malformed input must not emit unsafe control bytes');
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

    check('absent and whitespace-only searches keep their ordinary empty state', static function (): void {
        foreach ([null, '  ', "\t\n "] as $query) {
            Harness::reset();
            if ($query !== null) { $_GET['q'] = $query; }
            (new PageController(Harness::$store))->search();
            same(200, response()['status'], 'Blank search is not an error');
            same([], Harness::$store->calls, 'Blank search needs no result reads');
            [, $xpath, $input] = document();
            same('', $input->getAttribute('value'), 'Blank search must stay empty');
            same(false, $input->hasAttribute('aria-invalid'), 'Blank search must not show an error');
            same(1, $xpath->query('//main//h2')->length, 'Blank search keeps its existing guidance');
        }
    });

    check('overlong ordinary text is retained with a described error and no results', static function (): void {
        $_GET['q'] = str_repeat('a', 201);
        (new PageController(Harness::$store))->search();
        rejected($_GET['q']);
    });

    check('overlong text containing markup and quotes remains escaped in the input', static function (): void {
        $_GET['q'] = '<concept> " & ' . str_repeat('a', 201);
        (new PageController(Harness::$store))->search();
        rejected($_GET['q']);
        [$html, $xpath] = document();
        same(true, str_contains($html, '&lt;concept&gt; &quot; &amp;'), 'Draft markup and quotes must be escaped');
        same(0, $xpath->query('//concept')->length, 'Draft text must not create elements');
    });

    check('query limits count Unicode characters rather than UTF-8 bytes', static function (): void {
        $_GET['q'] = str_repeat('가', 200);
        (new PageController(Harness::$store))->search();
        same(200, response()['status'], 'Two hundred Unicode characters are accepted');
        same([['decks', 17, $_GET['q']], ['cards', 17, $_GET['q']]], Harness::$store->calls, 'The complete Unicode query must reach both owned reads');
        Harness::reset();
        $_GET['q'] = str_repeat('가', 201);
        (new PageController(Harness::$store))->search();
        rejected($_GET['q']);
    });

    check('malformed values show feedback without echoing invalid or control bytes', static function (): void {
        foreach ([['unexpected'], "bad\xFFquery", "bad\0query", "\0query", "bad\x01query", "bad\x7fquery"] as $query) {
            Harness::reset();
            $_GET['q'] = $query;
            (new PageController(Harness::$store))->search();
            rejected('');
        }
    });

    check('valid queries with no results keep their ordinary no-matches guidance', static function (): void {
        Harness::$store->empty = true;
        $_GET['q'] = 'No matching practice record';
        (new PageController(Harness::$store))->search();
        same(200, response()['status'], 'A valid query without results is not a validation error');
        same([['decks', 17, $_GET['q']], ['cards', 17, $_GET['q']]], Harness::$store->calls, 'A valid query must still read both result sets');
        [, $xpath, $input] = document();
        same($_GET['q'], $input->getAttribute('value'), 'A no-match query must remain visible');
        same('No matches just yet', $xpath->query('//main//h2')->item(0)->textContent, 'No-match guidance must remain available');
        same(0, $xpath->query('//*[@id="q-error"]')->length, 'No-match results must not show a validation error');
    });

    check('valid queries use each signed-in owner and retain native mounted links', static function (): void {
        foreach ([17, 29] as $owner) {
            Harness::reset();
            Harness::$user['id'] = (string) $owner;
            $_GET['q'] = '  Practice & recall  ';
            (new PageController(Harness::$store))->search();
            same(200, response()['status'], 'Valid search must succeed');
            same([['decks', $owner, 'Practice & recall'], ['cards', $owner, 'Practice & recall']], Harness::$store->calls, 'Both reads must use the signed-in owner and trimmed query');
            [$html, $xpath, $input] = document();
            same('Practice & recall', $input->getAttribute('value'), 'Valid query remains visible');
            same(false, $input->hasAttribute('aria-invalid'), 'Valid query must not retain validation feedback');
            same(0, $xpath->query('//*[@id="q-error"]')->length, 'Valid results must not have a stale error');
            same(1, $xpath->query('//form[@method="get" and @action="/BrainLoop/search"]')->length, 'Search must retain its native mounted form');
            same(true, str_contains($html, 'Owner ' . $owner . ' &lt;deck&gt;'), 'Owned results must be escaped');
            same(true, $xpath->query('//main//a[@href="/BrainLoop/decks/' . ($owner * 10) . '"]')->length > 0, 'Owned result links must retain the mount');
        }
    });

    check('correcting a rejected query clears feedback in the next response', static function (): void {
        $controller = new PageController(Harness::$store);
        $_GET['q'] = str_repeat('x', 201);
        $controller->search();
        rejected($_GET['q']);
        Harness::$renders = [];
        $_GET['q'] = 'Corrected concept';
        $controller->search();
        same(200, response()['status'], 'A corrected query must succeed');
        [, $xpath, $input] = document();
        same('Corrected concept', $input->getAttribute('value'), 'The corrected query must replace the draft');
        same(0, $xpath->query('//*[@id="q-error"]')->length, 'The previous error must be cleared');
    });

    check('authentication rejection stops search before any results or response', static function (): void {
        Harness::$user = null;
        $_GET['q'] = 'Practice';
        try { (new PageController(Harness::$store))->search(); throw new RuntimeException('Authentication did not stop search'); }
        catch (AuthenticationRequired) {}
        same([], Harness::$store->calls, 'Authentication must happen before result reads');
        same([], Harness::$renders, 'An unauthenticated request must not render private results');
    });

    check('data failures propagate without displaying a partial successful search', static function (): void {
        foreach (['decks', 'cards'] as $read) {
            Harness::reset();
            $_GET['q'] = 'Practice';
            $failure = new RuntimeException('Synthetic unavailable results');
            Harness::$store->failedRead = $read;
            Harness::$store->failure = $failure;
            try { (new PageController(Harness::$store))->search(); throw new LogicException('Expected original data failure'); }
            catch (RuntimeException $received) { same($failure, $received, 'The original result failure must propagate'); }
            same([], Harness::$renders, 'A partial search must not be rendered as successful');
        }
    });

    echo implode(PHP_EOL, $report) . PHP_EOL . $passed . ' passed, ' . $failed . ' failed.' . PHP_EOL;
    exit($failed === 0 ? 0 : 1);
}
