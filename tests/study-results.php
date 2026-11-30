<?php
declare(strict_types=1);

// Render real result pages with synthetic summaries, without application bootstrap/storage.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/core/helpers.php';
require __DIR__ . '/../app/core/urls.php';
require __DIR__ . '/../app/views/partials/icons.php';

set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function same(mixed $expected, mixed $actual, string $reason): void
{
    if ($expected !== $actual) { throw new RuntimeException($reason); }
}

function summary(string $mode, int $completed, int $total, bool $abandoned): array
{
    return ['mode' => $mode, 'completed' => $completed, 'total' => $total, 'abandoned' => $abandoned,
        'deck_id' => $abandoned ? 117 : null, 'started_at' => '2026-12-01 00:00:00',
        'finished_at' => '2026-12-01 00:05:00',
        'ratings' => ['again' => 0, 'hard' => 0, 'good' => min(1, $completed), 'easy' => max(0, $completed - 1)]];
}

function page(array $result): array
{
    $_SESSION = [];
    $_SERVER['SCRIPT_NAME'] = '/BrainLoop/index.php';
    $_SERVER['REQUEST_URI'] = '/BrainLoop/study/results';
    ob_start();
    try {
        render('results', ['title' => 'Session complete', 'result' => $result,
            'user' => ['id' => 17, 'full_name' => 'Synthetic Learner']]);
        $html = ob_get_contents();
    } finally { ob_end_clean(); }
    same(200, http_response_code(), 'Results must retain their ordinary response status');
    $document = new DOMDocument();
    same(true, $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING), 'Shared result page must parse');
    $xpath = new DOMXPath($document);
    same(1, $xpath->query('//main[@id="main-content"]//h1')->length, 'Results must keep one primary main heading');
    same(0, $xpath->query('//script')->length, 'Results must remain server rendered without scripts');
    $returnPath = $result['deck_id'] === null ? '/BrainLoop/dashboard' : '/BrainLoop/decks/117';
    same(1, $xpath->query('//main//a[@href="' . $returnPath . '"]')->length, 'The return link must retain the installation path');
    same(1, $xpath->query('//main//a[@href="/BrainLoop/analytics"]')->length, 'The analytics action must remain available');
    return [$html, $xpath];
}

function metricText(DOMXPath $xpath): array
{
    return array_map(static fn(DOMNode $node): string => $node->textContent,
        iterator_to_array($xpath->query('//main//div[@class="result-metrics"]/div/strong')));
}

function ratingText(DOMXPath $xpath): array
{
    return array_map(static fn(DOMNode $node): string => $node->textContent,
        iterator_to_array($xpath->query('//main//div[contains(@class,"rating-summary-item")]/strong')));
}

function zeroReviews(string $mode, int $total, bool $abandoned): void
{
    [$html, $xpath] = page(summary($mode, 0, $total, $abandoned));
    same('No cards reviewed yet.', $xpath->query('//main//h1')->item(0)->textContent, 'Zero reviews must not claim progress or completion');
    same('This session ended before you reviewed a card. You can return when you are ready.',
        $xpath->query('//main//p[@class="results-intro"]')->item(0)->textContent, 'Zero reviews need an accurate explanation');
    same('This session did not save any reviews.', $xpath->query('//main//p[@class="muted"]')->item(0)->textContent,
        'Zero reviews must not claim history or schedule updates');
    same(['0', (string) $total, $mode === 'practice' ? 'Practice' : 'Review'], metricText($xpath), 'Zero-review metrics must retain the actual workload and mode');
    same(['0', '0', '0', '0'], ratingText($xpath), 'Zero reviews must keep zero recall counts');
    foreach (['Your completed reviews are saved.', 'Your next review dates have been updated', 'Your practice ratings are in your review history.'] as $claim) {
        same(false, str_contains($html, $claim), 'The page must not claim a review action this session did not perform');
    }
}

$passed = $failed = 0;
$report = [];
function check(string $name, Closure $action): void
{
    global $passed, $failed, $report;
    try { $action(); ++$passed; $report[] = 'PASS ' . $name; }
    catch (Throwable $error) { ++$failed; $report[] = 'FAIL ' . $name . ': ' . $error->getMessage(); }
}

check('zero eligible cards do not imply that a review or practice session earned progress', static function (): void {
    foreach (['due', 'practice'] as $mode) { zeroReviews($mode, 0, false); }
});

check('leaving before the first review retains the workload without claiming saved activity', static function (): void {
    foreach (['due', 'practice'] as $mode) { zeroReviews($mode, 3, true); }
});

check('completed positive sessions retain their existing copy, counts and mode guidance', static function (): void {
    foreach (['due', 'practice'] as $mode) {
        [, $xpath] = page(summary($mode, 2, 2, false));
        same('A little wiser than before.', $xpath->query('//main//h1')->item(0)->textContent, 'Completed reviews must retain their completion heading');
        same('You showed up, put your memory to work, and made room for progress.',
            $xpath->query('//main//p[@class="results-intro"]')->item(0)->textContent, 'Positive completion guidance must remain unchanged');
        same(['2', '2', $mode === 'practice' ? 'Practice' : 'Review'], metricText($xpath), 'Completed metrics must remain unchanged');
        same(['0', '0', '1', '1'], ratingText($xpath), 'Completed recall counts must remain unchanged');
        same($mode === 'practice'
            ? 'Your practice ratings are in your review history. Your scheduled due dates have not changed.'
            : 'Your next review dates have been updated to reflect your ratings. Cards rated Again become due in 10 minutes.',
            $xpath->query('//main//p[@class="muted"]')->item(0)->textContent, 'Positive history and scheduling guidance must remain mode-specific');
    }
});

check('partially reviewed abandoned sessions retain their saved-progress explanation', static function (): void {
    foreach (['due', 'practice'] as $mode) {
        [, $xpath] = page(summary($mode, 1, 3, true));
        same('Every little bit counts.', $xpath->query('//main//h1')->item(0)->textContent, 'Partial reviews must retain their existing heading');
        same('Your completed reviews are saved. Come back whenever you’re ready for another step.',
            $xpath->query('//main//p[@class="results-intro"]')->item(0)->textContent, 'Actual partial progress must still be acknowledged');
        same(['1', '3', $mode === 'practice' ? 'Practice' : 'Review'], metricText($xpath), 'Partial progress must retain its reviewed and total counts');
        same(['0', '0', '1', '0'], ratingText($xpath), 'Partial recall counts must remain unchanged');
    }
});

// The real renderer sets headers, so print only after all rendering is complete.
echo implode(PHP_EOL, $report) . PHP_EOL . $passed . ' passed, ' . $failed . ' failed.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
