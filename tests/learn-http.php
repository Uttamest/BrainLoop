<?php
declare(strict_types=1);

// Learn mode over HTTP: starts PHP's built-in server with a sandbox database and plays real Learn and
// quick-review sessions through the forms. It checks CSRF and ownership, that answers and explanations
// stay hidden until an answer is checked, nonce replay protection, the "learned" rule, Unicode answers,
// saved partial results and cards deleted during a session. --subdirectory works as in tests/http.php.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!function_exists('proc_open') || !class_exists(DOMDocument::class)) {
    fwrite(STDERR, "Learn HTTP tests need proc_open and DOM.\n");
    exit(1);
}
require __DIR__ . '/DatabaseSandbox.php';
$root = dirname(__DIR__);
$sandbox = new DatabaseSandbox($argv);
$sandbox->apply();
define('BRAINLOOP_CLI', true);
require $root . '/app/bootstrap.php';
$sandbox->assertConfiguration(config());
$temporary = sys_get_temp_dir() . '/brainloop-learn-http-' . bin2hex(random_bytes(8));
mkdir($temporary, 0700);
$log = $temporary . '/server.log';
// Port 0 lets the system pick a free port. Its number is read, then the socket is closed for the server to use.
$socket = stream_socket_server('tcp://127.0.0.1:0', $code, $message);
if (!$socket) { throw new RuntimeException('Cannot allocate an HTTP test port.'); }
$port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
fclose($socket);
$mount = in_array('--subdirectory', $argv, true) ? '/BrainLoop' : '';
$server = $mount === '' ? ['-t', 'public', 'public/router.php'] : ['-t', '.', 'tests/fixtures/mount-router.php'];
// The server keeps its PHP session files in the temporary folder and gets the sandbox database variables.
$process = proc_open(
    [PHP_BINARY, '-d', 'session.save_path=' . $temporary, '-S', '127.0.0.1:' . $port, ...$server],
    [0 => ['pipe', 'r'], 1 => ['file', $log, 'a'], 2 => ['file', $log, 'a']],
    $pipes,
    $root,
    array_replace(getenv(), $sandbox->environment),
    ['bypass_shell' => true]
);
if (!is_resource($process)) { throw new RuntimeException('Cannot start the isolated Learn server.'); }
fclose($pipes[0]);
$pdo = null;
// When the script ends: stop the server, drop the sandbox database and delete the temporary folder.
register_shutdown_function(static function () use (&$process, &$pdo, $sandbox, $temporary): void {
    if (is_resource($process)) {
        proc_terminate($process);
        proc_close($process);
    }
    $pdo = null;
    $sandbox->cleanup();
    foreach (glob($temporary . '/*') ?: [] as $file) {
        if (is_file($file)) { @unlink($file); }
    }
    @rmdir($temporary);
});

/** A small test browser: it keeps cookies, sends forms and never follows redirects by itself. */
final class LearnHttpClient
{
    private array $cookies = [];
    public array $unsafeRedirects = [];
    public function __construct(private string $base, private string $mount) {}
    public function request(string $method, string $path, array $form = []): array
    {
        $headers = ['Connection: close'];
        if ($this->cookies) {
            $pairs = [];
            foreach ($this->cookies as $name => $value) {
                $pairs[] = $name . '=' . $value;
            }
            $headers[] = 'Cookie: ' . implode('; ', $pairs);
        }
        if ($method === 'POST') { $headers[] = 'Content-Type: application/x-www-form-urlencoded'; }
        $context = stream_context_create(['http' => [
            'method' => $method,
            'header' => implode("\r\n", $headers),
            'content' => $method === 'POST' ? http_build_query($form) : '',
            'ignore_errors' => true,
            'follow_location' => 0,
            'timeout' => 10
        ]]);
        $body = @file_get_contents($this->base . $this->mount . $path, false, $context);
        $responseHeaders = $http_response_header ?? [];
        preg_match('~^HTTP/\S+\s+(\d+)~', $responseHeaders[0] ?? '', $match);
        $location = '';
        foreach ($responseHeaders as $header) {
            if (stripos($header, 'Set-Cookie: ') === 0) {
                [$key, $value] = array_pad(explode('=', explode(';', substr($header, 12), 2)[0], 2), 2, '');
                $this->cookies[$key] = $value;
            }
            if (stripos($header, 'Location: ') === 0) { $location = substr($header, 10); }
        }
        // Remove the mount from redirect targets; a redirect that leaves the mount is remembered as unsafe.
        if ($location !== '' && $this->mount !== '') {
            if (str_starts_with($location, $this->mount . '/')) {
                $location = substr($location, strlen($this->mount));
            } else {
                $this->unsafeRedirects[] = $location;
            }
        }
        return [
            'status' => (int) ($match[1] ?? 0),
            'body' => $body === false ? '' : $body,
            'location' => $location,
            'headers' => $responseHeaders
        ];
    }
    /** Submit a form with a fresh CSRF token taken from $tokenPath. */
    public function post(string $path, array $fields = [], string $tokenPath = '/dashboard'): array
    {
        $page = $this->request('GET', $tokenPath);
        return $this->request('POST', $path, ['csrf_token' => learnHidden($page['body'], 'csrf_token')] + $fields);
    }
}
/** Read the value of a hidden form field from an HTML page. */
function learnHidden(string $html, string $name): string
{
    preg_match('~name="' . preg_quote($name, '~') . '"\s+value="([^"]*)"~', $html, $match);
    return html_entity_decode($match[1] ?? '', ENT_QUOTES, 'UTF-8');
}
/** Parse a page into a DOM. The added xml encoding line makes libxml read the page as UTF-8. */
function learnDocument(string $html): DOMDocument
{
    $doc = new DOMDocument();
    @$doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    return $doc;
}
/** The text of the element with id "learn-question" (empty when it is missing). */
function learnQuestion(string $html): string
{
    $xpath = new DOMXPath(learnDocument($html));
    return trim($xpath->query('//*[@id="learn-question"]')->item(0)?->textContent ?? '');
}
/** The value of the "choice" option whose surrounding label text contains the answer. */
function learnOption(string $html, string $answer): string
{
    $xpath = new DOMXPath(learnDocument($html));
    foreach ($xpath->query('//input[@name="choice"]') as $input) {
        if (str_contains($input->parentNode->textContent, $answer)) { return $input->getAttribute('value'); }
    }
    throw new RuntimeException('The requested option was not rendered.');
}
/** Run a prepared query and return the first column of the first row. */
function learnScalar(PDO $pdo, string $sql, array $parameters = []): mixed
{
    $statement = $pdo->prepare($sql);
    $statement->execute($parameters);
    return $statement->fetchColumn();
}
$passed = 0;
$failed = 0;
/** Print PASS or FAIL for one condition and count the result. */
function learnVerify(string $name, bool $ok): void
{
    global $passed, $failed;
    if ($ok) {
        $passed++;
        echo "PASS {$name}\n";
    } else {
        $failed++;
        echo "FAIL {$name}\n";
    }
}
/** Register a new learner through the real form; this also signs the client in. */
function registerLearnUser(LearnHttpClient $client, string $email): void
{
    $response = $client->post('/register', [
        'full_name' => 'Learn HTTP Student',
        'email' => $email,
        'password' => 'Learn-HTTP-password-2026',
        'password_confirmation' => 'Learn-HTTP-password-2026'
    ], '/register');
    if ($response['location'] !== '/dashboard') { throw new RuntimeException('Cannot register an isolated test learner.'); }
}
$base = 'http://127.0.0.1:' . $port;
$a = new LearnHttpClient($base, $mount);
$b = new LearnHttpClient($base, $mount);
$c = new LearnHttpClient($base, $mount);
$anonymous = new LearnHttpClient($base, $mount);
// Wait up to about 5 seconds for the server to answer.
for ($i = 0; $i < 50; $i++) {
    if ($a->request('GET', '/')['status'] !== 0) { break; }
    usleep(100000);
}

try {
    // Visitors who are not signed in, wrong HTTP methods and missing CSRF tokens are all refused.
    learnVerify('Learn chooser requires authentication', $anonymous->request('GET', '/learn')['location'] === '/login');
    learnVerify('Learn mutations reject GET',
        count(array_filter(
            ['/learn/start', '/learn/answer', '/learn/continue', '/learn/exit'],
            fn ($path) => $anonymous->request('GET', $path)['status'] === 405
        )) === 4);
    learnVerify('A start without CSRF cannot create a Learn session',
        $anonymous->request('POST', '/learn/start', ['mode' => 'learn'])['status'] === 403);
    // Three learners: A owns a deck with two cards, B owns a private deck whose answer must never be
    // offered to A as a wrong option, and C ("writer") owns a deck with a single card.
    registerLearnUser($a, 'learn-http-a@example.invalid');
    registerLearnUser($b, 'learn-http-b@example.invalid');
    registerLearnUser($c, 'learn-http-c@example.invalid');
    $pdo = $sandbox->connection();
    $repository = new App\Models\Store($pdo);
    $owner = (int) learnScalar($pdo, 'SELECT id FROM users WHERE email=?', ['learn-http-a@example.invalid']);
    $other = (int) learnScalar($pdo, 'SELECT id FROM users WHERE email=?', ['learn-http-b@example.invalid']);
    $writer = (int) learnScalar($pdo, 'SELECT id FROM users WHERE email=?', ['learn-http-c@example.invalid']);
    $fields = ['description' => '', 'subject' => '', 'color' => '#6C5CE7'];
    $deck = $repository->createDeck($owner, ['title' => 'Two Learn cards'] + $fields);
    $foreignDeck = $repository->createDeck($other, ['title' => 'Private distractors'] + $fields);
    $singleDeck = $repository->createDeck($writer, ['title' => 'Written-only fallback'] + $fields);
    $card1 = $repository->createCard($deck, $owner, [
        'question' => 'Alpha question',
        'answer' => 'Alpha answer',
        'explanation' => 'ExplanationOnlyAfterCheckingAlpha'
    ]);
    $card2 = $repository->createCard($deck, $owner, [
        'question' => 'Beta question',
        'answer' => 'Beta answer',
        'explanation' => 'ExplanationOnlyAfterCheckingBeta'
    ]);
    $repository->createCard($foreignDeck, $other, [
        'question' => 'Private foreign question',
        'answer' => 'ForeignSecretDistractor',
        'explanation' => ''
    ]);
    $writtenCard = $repository->createCard($singleDeck, $writer, [
        'question' => 'Written-only question',
        'answer' => 'ÉCOLE biology',
        'explanation' => 'WrittenExplanationSecret'
    ]);
    $baselineProgress = $pdo->query('SELECT * FROM card_progress ORDER BY flashcard_id')->fetchAll();
    learnVerify('The Learn chooser renders owned decks only',
        str_contains($a->request('GET', '/learn')['body'], 'Two Learn cards')
        && !str_contains($a->request('GET', '/learn')['body'], 'Private distractors'));
    learnVerify('A foreign deck cannot start a Learn session',
        $a->post('/learn/start', ['mode' => 'learn', 'deck_id' => $foreignDeck])['status'] === 404);
    learnVerify('Unknown Learn goals are rejected',
        $a->post('/learn/start', ['mode' => 'mastered-forever', 'deck_id' => $deck])['status'] === 422);
    $start = $a->post('/learn/start', ['mode' => 'learn', 'deck_id' => $deck]);
    learnVerify('A real Learn session starts through POST/redirect',
        $start['status'] === 303 && $start['location'] === '/learn/session');
    $record = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    $page = $a->request('GET', '/learn/session');
    learnVerify('Initial multiple-choice HTML omits explanation and foreign answers',
        $page['status'] === 200
        && str_contains($page['body'], 'name="choice"')
        && !str_contains($page['body'], 'ExplanationOnlyAfterChecking')
        && !str_contains($page['body'], 'ForeignSecretDistractor'));
    // Every question page has a one-time nonce. Invented options, old nonces and replayed answers
    // must not record an attempt.
    $nonce = learnHidden($page['body'], 'nonce');
    $forged = $a->post('/learn/answer', ['nonce' => $nonce, 'choice' => 'forged-answer-token']);
    learnVerify('An invented option is rejected without recording an attempt',
        $forged['status'] === 422
        && (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$record]) === 0);
    $stale = $a->post('/learn/answer', [
        'nonce' => str_repeat('0', 48),
        'choice' => learnOption($page['body'], 'Alpha answer')
    ]);
    learnVerify('A stale nonce cannot record an answer',
        $stale['location'] === '/learn/session'
        && (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$record]) === 0);
    $miss = $a->post('/learn/answer', ['nonce' => $nonce, 'choice' => learnOption($page['body'], 'Beta answer')]);
    $feedback = $a->request('GET', '/learn/session');
    learnVerify('A miss persists once and shows accurate answer feedback',
        $miss['location'] === '/learn/session'
        && (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$record]) === 1
        && str_contains($feedback['body'], 'Not quite.')
        && str_contains($feedback['body'], 'ExplanationOnlyAfterCheckingAlpha'));
    learnVerify('The feedback page title announces the checked result',
        str_contains($feedback['body'], '<title>Not quite · Learn this session'));
    $a->post('/learn/answer', ['nonce' => $nonce, 'choice' => learnOption($page['body'], 'Beta answer')]);
    learnVerify('Replaying the previous answer cannot double count',
        (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$record]) === 1);
    $feedbackNonce = learnHidden($feedback['body'], 'nonce');
    learnVerify('A second answer cannot bypass the feedback step',
        $a->post('/learn/answer', ['nonce' => $feedbackNonce, 'response' => 'Alpha answer'])['status'] === 409);
    $a->post('/learn/continue', ['nonce' => $feedbackNonce]);
    $page = $a->request('GET', '/learn/session');
    learnVerify('A missed card waits behind another selected card', learnQuestion($page['body']) === 'Beta question');
    $a->post('/learn/continue', ['nonce' => $feedbackNonce]);
    learnVerify('Replaying Continue cannot skip the next unanswered card',
        learnQuestion($a->request('GET', '/learn/session')['body']) === 'Beta question'
        && (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$record]) === 1);
    // Play the rest of the session with correct answers until the results page (at most 15 turns).
    // Typed answers are sent in capitals with extra spaces. The first typed question is also checked
    // for leaks and for an invalid (array) answer.
    $writtenChecked = false;
    $turns = 1;
    while ($turns < 15) {
        $question = learnQuestion($page['body']);
        if ($question === '') { throw new RuntimeException('The Learn question did not render.'); }
        $answer = $question === 'Alpha question' ? 'Alpha answer' : 'Beta answer';
        $nonce = learnHidden($page['body'], 'nonce');
        $written = str_contains($page['body'], 'name="response"');
        if ($written && !$writtenChecked) {
            learnVerify('Written question HTML contains neither its answer nor explanation',
                !str_contains($page['body'], $answer) && !str_contains($page['body'], 'ExplanationOnlyAfterChecking'));
            $attemptsBefore = (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$record]);
            $invalid = $a->post('/learn/answer', ['nonce' => $nonce, 'response' => ['untrusted-array']]);
            learnVerify('Malformed written input is rejected without answer leakage or credit',
                $invalid['status'] === 422
                && !str_contains($invalid['body'], $answer)
                && (int) learnScalar(
                    $pdo,
                    'SELECT attempts FROM learn_sessions WHERE id=?',
                    [$record]
                ) === $attemptsBefore);
            $writtenChecked = true;
        }
        $fields = ['nonce' => $nonce] + ($written
            ? ['response' => '  ' . strtoupper($answer) . " \n"]
            : ['choice' => learnOption($page['body'], $answer)]);
        $accepted = $a->post('/learn/answer', $fields);
        $turns++;
        if ($accepted['status'] !== 303) { throw new RuntimeException('An expected Learn answer failed.'); }
        $feedback = $a->request('GET', '/learn/session');
        $advance = $a->post('/learn/continue', ['nonce' => learnHidden($feedback['body'], 'nonce')]);
        if (str_starts_with($advance['location'], '/learn/results')) { break; }
        $page = $a->request('GET', '/learn/session');
    }
    // 5 turns in total: the first miss, then two correct turns for each of the two cards.
    $saved = $repository->learnSession($owner, $record);
    learnVerify('Full Learn completes only after two correct recalls including writing',
        $turns === 5
        && $saved['status'] === 'completed'
        && $saved['learned_count'] === 2
        && $saved['attempts'] === 5
        && $saved['correct_attempts'] === 4
        && count(array_filter(
            $saved['items'],
            fn ($item) => $item['written_correct'] >= 1 && $item['correct_count'] >= 2
        )) === 2);
    learnVerify('Saved Learn results are owned and display actual totals',
        $a->request('GET', '/learn/results?id=' . $record)['status'] === 200
        && $b->request('GET', '/learn/results?id=' . $record)['status'] === 404);
    learnVerify('Completed results remain reachable after leaving the active queue',
        str_contains($a->request('GET', '/learn')['body'], '/learn/results?id=' . $record));
    learnVerify('Learn does not change existing schedules or spaced-review history',
        $pdo->query('SELECT * FROM card_progress ORDER BY flashcard_id')->fetchAll() === $baselineProgress
        && (int) learnScalar($pdo, 'SELECT COUNT(*) FROM review_history') === 0);

    // Quick review of C's one-card deck: one wrong typed answer, then the session ends.
    $c->post('/learn/start', ['mode' => 'quick', 'deck_id' => $singleDeck]);
    $quickRecord = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$writer]);
    $writtenPage = $c->request('GET', '/learn/session');
    learnVerify('A single distinct owned answer gracefully uses a written question',
        str_contains($writtenPage['body'], 'name="response"')
        && !str_contains($writtenPage['body'], 'name="choice"')
        && !str_contains($writtenPage['body'], 'ÉCOLE biology'));
    learnVerify('Quick review states one try per card instead of an attempt counter',
        str_contains($writtenPage['body'], 'One try per card') && !str_contains($writtenPage['body'], 'Attempt 1'));
    $writtenNonce = learnHidden($writtenPage['body'], 'nonce');
    $tooLong = $c->post('/learn/answer', ['nonce' => $writtenNonce, 'response' => str_repeat('가', 5001)]);
    learnVerify('Oversized UTF-8 answers reject without counting an attempt',
        $tooLong['status'] === 422
        && (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$quickRecord]) === 0);
    $c->post('/learn/answer', ['nonce' => $writtenNonce, 'response' => '<script>not the answer</script>']);
    $quickFeedback = $c->request('GET', '/learn/session');
    learnVerify('Written feedback escapes submitted HTML and reveals the saved explanation',
        str_contains($quickFeedback['body'], '&lt;script&gt;not the answer&lt;/script&gt;')
        && !str_contains($quickFeedback['body'], '<script>not the answer</script>')
        && str_contains($quickFeedback['body'], 'WrittenExplanationSecret'));
    learnVerify('A missed written answer restates the wording and punctuation rule',
        str_contains($quickFeedback['body'], 'class="learn-feedback-rule"'));
    $quickFinish = $c->post('/learn/continue', ['nonce' => learnHidden($quickFeedback['body'], 'nonce')]);
    $quickSaved = $repository->learnSession($writer, $quickRecord);
    learnVerify('Quick review ends after one pass even after a miss',
        str_starts_with($quickFinish['location'], '/learn/results')
        && $quickSaved['status'] === 'completed'
        && $quickSaved['reviewed_count'] === 1
        && $quickSaved['attempts'] === 1
        && $quickSaved['correct_attempts'] === 0
        && $quickSaved['learned_count'] === 0);

    // Learn mode on the same card: two typed answers that differ from "ÉCOLE biology" only in
    // letter case and spaces must both count as correct.
    $c->post('/learn/start', ['mode' => 'learn', 'deck_id' => $singleDeck]);
    $unicodeRecord = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$writer]);
    for ($i = 0; $i < 2; $i++) {
        $unicodePage = $c->request('GET', '/learn/session');
        $c->post('/learn/answer', [
            'nonce' => learnHidden($unicodePage['body'], 'nonce'),
            'response' => "\u{00A0}école\t BIOLOGY\n"
        ]);
        $unicodeFeedback = $c->request('GET', '/learn/session');
        $c->post('/learn/continue', ['nonce' => learnHidden($unicodeFeedback['body'], 'nonce')]);
    }
    $unicodeSaved = $repository->learnSession($writer, $unicodeRecord);
    learnVerify('Unicode case and whitespace normalize through the real HTTP workflow',
        $unicodeSaved['status'] === 'completed'
        && $unicodeSaved['learned_count'] === 1
        && $unicodeSaved['items'][0]['written_correct'] === 2);

    // Start a session and answer once, then start another one: the first is saved as partial.
    $a->post('/learn/start', ['mode' => 'learn', 'deck_id' => $deck]);
    $partialId =(int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    $partialPage = $a->request('GET', '/learn/session');
    $a->post('/learn/answer', [
        'nonce' => learnHidden($partialPage['body'], 'nonce'),
        'choice' => learnOption($partialPage['body'], 'Alpha answer')
    ]);
    $a->post('/learn/start', ['mode' => 'quick', 'deck_id' => $deck]);
    $replacementId = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    learnVerify('Starting anew saves the prior active session as a genuine partial result',
        $partialId !== $replacementId
        && $repository->learnSession($owner, $partialId)['status'] === 'partial'
        && $repository->learnSession($owner, $partialId)['attempts'] === 1);
    $chooser = $a->request('GET', '/learn');
    learnVerify('Ordinary navigation retains an explicit Resume session link',
        str_contains($chooser['body'], 'Resume session') && str_contains($chooser['body'], '/learn/session'));
    $exitPage = $a->request('GET', '/learn/session');
    $exit = $a->post('/learn/exit', ['nonce' => learnHidden($exitPage['body'], 'nonce')]);
    learnVerify('Finishing early saves an honest zero-attempt partial summary',
        str_starts_with($exit['location'], '/learn/results')
        && $repository->learnSession($owner, $replacementId)['status'] === 'partial'
        && $repository->learnSession($owner, $replacementId)['attempts'] === 0);

    // A deck with two cards. The second card is deleted while the first question is on screen.
    $pendingDeck = $repository->createDeck(
        $owner,
        ['title' => 'Deletion while answering'] + ['description' => '', 'subject' => '', 'color' => '#6C5CE7']
    );
    $repository->createCard($pendingDeck, $owner, [
        'question' => 'Pending primary question',
        'answer' => 'Pending primary answer',
        'explanation' => ''
    ]);
    $pendingSecond = $repository->createCard($pendingDeck, $owner, [
        'question' => 'Pending secondary question',
        'answer' => 'Pending secondary answer',
        'explanation' => ''
    ]);
    $a->post('/learn/start', ['mode' => 'quick', 'deck_id' => $pendingDeck]);
    $pendingId = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    $pendingPage = $a->request('GET', '/learn/session');
    $repository->deleteCard($pendingSecond, $owner);
    $a->post('/learn/answer', [
        'nonce' => learnHidden($pendingPage['body'], 'nonce'),
        'choice' => learnOption($pendingPage['body'], 'Pending primary answer')
    ]);
    $pendingUpdated = $a->request('GET', '/learn/session');
    learnVerify('A changed owned distractor pool invalidates the old displayed choice tokens',
        (int) learnScalar($pdo, 'SELECT attempts FROM learn_sessions WHERE id=?', [$pendingId]) === 0
        && !str_contains($pendingUpdated['body'], 'Pending secondary answer'));
    $pendingFields = str_contains($pendingUpdated['body'], 'name="response"')
        ? ['response' => 'Pending primary answer']
        : ['choice' => learnOption($pendingUpdated['body'], 'Pending primary answer')];
    $pendingAccepted = $a->post(
        '/learn/answer',
        ['nonce' => learnHidden($pendingUpdated['body'], 'nonce')] + $pendingFields
    );
    learnVerify('Deleting a different queued card cannot break saving the current valid answer',
        $pendingAccepted['status'] === 303
        && $repository->learnSession($owner, $pendingId)['attempts'] === 1
        && $repository->learnSession($owner, $pendingId)['unavailable_count'] === 1);
    $pendingFeedback = $a->request('GET', '/learn/session');
    $a->post('/learn/continue', ['nonce' => learnHidden($pendingFeedback['body'], 'nonce')]);
    learnVerify('A session with removed queued cards ends as partial with original selection totals',
        $repository->learnSession($owner, $pendingId)['status'] === 'partial'
        && $repository->learnSession($owner, $pendingId)['total_cards'] === 2
        && $repository->learnSession($owner, $pendingId)['reviewed_count'] === 1);

    // Delete the card that is currently on screen.
    $a->post('/learn/start', ['mode' => 'quick', 'deck_id' => $deck]);
    $deletedId =(int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    $deletePage = $a->request('GET', '/learn/session');
    $repository->deleteCard($card1, $owner);
    $afterDelete = $a->request('GET', '/learn/session');
    learnVerify('Deleting the current card skips it without showing stale content or credit',
        learnQuestion($afterDelete['body']) === 'Beta question'
        && $repository->learnSession($owner, $deletedId)['unavailable_count'] === 1
        && $repository->learnSession($owner, $deletedId)['total_cards'] === 2
        && $repository->learnSession($owner, $deletedId)['attempts'] === 0);
    $a->post('/learn/exit', ['nonce' => learnHidden($afterDelete['body'], 'nonce')]);
    // Add 201 cards in one transaction, so the deck then has 202 cards.
    $pdo->beginTransaction();
    for ($i = 0; $i < 201; $i++) {
        $repository->createCard($deck, $owner, [
            'question' => 'Beyond review cap ' . $i,
            'answer' => 'Answer ' . $i,
            'explanation' => ''
        ]);
    }
    $pdo->commit();
    $a->post('/learn/start', ['mode' => 'quick', 'deck_id' => $deck]);
    $fullId = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    learnVerify('The HTTP start includes the whole selected deck beyond 200 cards',
        $repository->learnSession($owner, $fullId)['total_cards'] === 202);
    $fullPage = $a->request('GET', '/learn/session');
    $a->post('/learn/exit', ['nonce' => learnHidden($fullPage['body'], 'nonce')]);
    // A card whose saved answer is only a full-width space (U+3000) cannot be asked, so it is skipped.
    $invalidDeck = $repository->createDeck(
        $owner,
        ['title' => 'Blank Unicode answer'] + ['description' => '', 'subject' => '', 'color' => '#6C5CE7']
    );
    $repository->createCard($invalidDeck, $owner, [
        'question' => 'Needs an answer',
        'answer' => "\u{3000}",
        'explanation' => ''
    ]);
    $a->post('/learn/start', ['mode' => 'quick', 'deck_id' => $invalidDeck]);
    $invalidRecord = (int) learnScalar($pdo, 'SELECT MAX(id) FROM learn_sessions WHERE user_id=?', [$owner]);
    $invalidPage = $a->request('GET', '/learn/session');
    learnVerify('A whitespace-only saved answer is skipped honestly instead of causing a server error',
        $invalidPage['status'] === 303
        && str_starts_with($invalidPage['location'], '/learn/results')
        && $repository->learnSession($owner, $invalidRecord)['status'] === 'partial'
        && $repository->learnSession($owner, $invalidRecord)['unavailable_count'] === 1
        && $repository->learnSession($owner, $invalidRecord)['attempts'] === 0);
    learnVerify('All mounted redirects stay inside the installation path',
        $a->unsafeRedirects === [] && $b->unsafeRedirects === [] && $c->unsafeRedirects === []);
} catch (Throwable $error) {
    $failed++;
    echo 'FAIL Learn HTTP fixture: ' . $error->getMessage() . "\n";
}
echo "\n{$passed} Learn HTTP checks passed; {$failed} failed.\n";
exit($failed === 0 ? 0 : 1);
