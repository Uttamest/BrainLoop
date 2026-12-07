<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/../app/core/helpers.php';
require __DIR__ . '/../app/core/urls.php';
require __DIR__ . '/../app/views/partials/icons.php';

set_error_handler(static function (int $severity, string $message, string $file, int $line): never {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function same(mixed $expected, mixed $actual, string $message): void
{
    if ($expected !== $actual) { throw new RuntimeException($message); }
}

function view(string $page, array $data, array $errors = [], array $old = []): DOMXPath
{
    $_SESSION = ['csrf_token' => 'synthetic-form-token'];
    $_SERVER['SCRIPT_NAME'] = '/BrainLoop/index.php';
    $_SERVER['REQUEST_URI'] = '/BrainLoop/decks/create';
    ob_start();
    try {
        render($page, $data + ['title' => 'Synthetic form', 'errors' => $errors, 'old' => $old,
            'user' => ['id' => 17, 'full_name' => 'Synthetic Learner']], $errors === [] ? 200 : 422);
        $html = ob_get_contents();
    } finally { ob_end_clean(); }
    same($errors === [] ? 200 : 422, http_response_code(), 'Form status must reflect validation');
    $document = new DOMDocument();
    same(true, $document->loadHTML('<?xml encoding="utf-8"?>' . $html,
        LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING), 'The complete real form must parse');
    $xpath = new DOMXPath($document);
    same(0, $xpath->query('//script')->length, 'Forms must remain server rendered');
    same(1, $xpath->query('//main//form[@method="post"]//input[@name="csrf_token" and @value="synthetic-form-token"]')->length,
        'The native form must retain its CSRF field');
    foreach ($xpath->query('//*[@id]') as $node) {
        same(1, $xpath->query('//*[@id="' . $node->getAttribute('id') . '"]')->length, 'IDs must be unique');
    }
    foreach ($xpath->query('//*[@aria-describedby]') as $node) {
        foreach (explode(' ', $node->getAttribute('aria-describedby')) as $id) {
            $targets = $xpath->query('//*[@id="' . $id . '"]');
            same(1, $targets->length, 'Every description must refer to exactly one element');
            same(false, trim($targets->item(0)->textContent) === '', 'Descriptions must contain readable text');
        }
    }
    return $xpath;
}

function field(DOMXPath $xpath, string $id, string $description, bool $invalid): DOMElement
{
    $control = $xpath->query('//main//*[@id="' . $id . '"]')->item(0);
    same(true, $control instanceof DOMElement, 'Expected form control ' . $id);
    same($description, $control->getAttribute('aria-describedby'), 'Incorrect descriptions for ' . $id);
    same($invalid ? 'true' : '', $control->getAttribute('aria-invalid'), 'Incorrect invalid state for ' . $id);
    same(1, $xpath->query('//main//label[@for="' . $id . '"]')->length, 'Every text field needs its visible label');
    return $control;
}

function cardData(bool $editing): array
{
    return ['deck' => ['id' => 117, 'title' => 'Synthetic <deck>'],
        'card' => $editing ? ['id' => 217, 'question' => 'Saved question', 'answer' => 'Saved answer',
            'explanation' => 'Saved context'] : null];
}

function deckData(bool $editing): array
{
    return ['deck' => $editing ? ['id' => 117, 'title' => 'Saved title', 'subject' => 'Saved subject',
        'description' => 'Saved description', 'color' => '#20A090'] : null,
        'colors' => ['#6C5CE7' => 'Purple', '#20A090' => 'Teal']];
}

$report = [];
$failed = 0;
function check(string $name, Closure $action): void
{
    global $report, $failed;
    try { $action(); $report[] = 'PASS ' . $name; }
    catch (Throwable $error) { ++$failed; $report[] = 'FAIL ' . $name . ': ' . $error->getMessage(); }
}

foreach ([false, true] as $editing) {
    $mode = $editing ? 'edit' : 'create';
    check('clean card ' . $mode . ' form associates all hints without error states', static function () use ($editing): void {
        $xpath = view('card_form', cardData($editing));
        foreach (['question', 'answer', 'explanation'] as $name) {
            $control = field($xpath, $name, $name . '-hint', false);
            same($editing ? 'Saved ' . ($name === 'explanation' ? 'context' : $name) : '', $control->textContent,
                'Initial content must be preserved');
        }
        $action = $editing ? '/BrainLoop/cards/217/edit' : '/BrainLoop/decks/117/cards/create';
        same(1, $xpath->query('//main//form[@action="' . $action . '"]')->length, 'Card form must keep its mounted route');
        same(0, $xpath->query('//main//*[@aria-invalid]')->length, 'Clean fields must not be marked invalid');
    });

    check('invalid card ' . $mode . ' form associates errors and keeps escaped submitted content', static function () use ($editing): void {
        $errors = $old = [];
        foreach (['question', 'answer', 'explanation'] as $name) {
            $errors[$name] = 'Correct <' . $name . '> & try again.';
            $old[$name] = 'Submitted <' . $name . '> & "value"';
        }
        $xpath = view('card_form', cardData($editing), $errors, $old);
        foreach (array_keys($errors) as $name) {
            $control = field($xpath, $name, $name . '-hint ' . $name . '-error', true);
            same($old[$name], $control->textContent, 'Submitted content must remain readable text');
            $error = $xpath->query('//*[@id="' . $name . '-error"]')->item(0);
            same($errors[$name], $error->textContent, 'Errors must render as escaped text');
            same('alert', $error->getAttribute('role'), 'Existing error announcement must remain');
        }
    });

    check('clean deck ' . $mode . ' form preserves labels, subject hint and selected color', static function () use ($editing): void {
        $xpath = view('deck_form', deckData($editing));
        field($xpath, 'title', '', false);
        field($xpath, 'subject', 'subject-hint', false);
        field($xpath, 'description', '', false);
        same(1, $xpath->query('//main//fieldset/legend[normalize-space(.)="Deck color"]')->length,
            'Color choices must retain a native named fieldset');
        same(0, $xpath->query('//main//*[@aria-invalid]')->length, 'Clean deck must not be marked invalid');
        $selected = $editing ? '#20A090' : '#6C5CE7';
        same(1, $xpath->query('//main//input[@type="radio" and @value="' . $selected . '" and @checked]')->length,
            'Default or saved color selection must be preserved');
        $action = $editing ? '/BrainLoop/decks/117/edit' : '/BrainLoop/decks/create';
        same(1, $xpath->query('//main//form[@action="' . $action . '"]')->length, 'Deck form must keep its mounted route');
    });

    check('invalid deck ' . $mode . ' form exposes field and color-group errors', static function () use ($editing): void {
        $errors = ['title' => 'Correct title', 'subject' => 'Correct subject',
            'description' => 'Correct description', 'color' => 'Choose an available color'];
        $old = ['title' => '<Submitted title>', 'subject' => '<Submitted subject>',
            'description' => '<Submitted description>', 'color' => 'unavailable'];
        $xpath = view('deck_form', deckData($editing), $errors, $old);
        same($old['title'], field($xpath, 'title', 'title-error', true)->getAttribute('value'), 'Title must be retained safely');
        same($old['subject'], field($xpath, 'subject', 'subject-hint subject-error', true)->getAttribute('value'), 'Subject must be retained safely');
        same($old['description'], field($xpath, 'description', 'description-error', true)->textContent, 'Description must be retained safely');
        same(1, $xpath->query('//main//fieldset[@aria-invalid="true" and @aria-describedby="color-error"]')->length,
            'The color group must reference its validation error');
        same(2, $xpath->query('//main//input[@name="color" and @aria-invalid="true" and @aria-describedby="color-error"]')->length,
            'Each native color choice must expose the shared group error');
        same(0, $xpath->query('//main//input[@name="color" and @checked]')->length, 'An invalid submitted color must not look selected');
    });
}

check('corrected next responses clear errors without losing field hints', static function (): void {
    $card = view('card_form', cardData(false), ['answer' => 'Answer required']);
    field($card, 'question', 'question-hint', false);
    field($card, 'answer', 'answer-hint answer-error', true);
    $card = view('card_form', cardData(false));
    field($card, 'answer', 'answer-hint', false);
    same(0, $card->query('//*[@id="answer-error"]')->length, 'Corrected card response must not retain stale errors');
    view('deck_form', deckData(false), ['color' => 'Choose an available color']);
    $deck = view('deck_form', deckData(false));
    same(0, $deck->query('//main//*[@aria-invalid or @aria-describedby="color-error"]')->length,
        'Corrected deck response must clear color error states');
    field($deck, 'subject', 'subject-hint', false);
});

foreach (get_included_files() as $included) {
    $path = str_replace('\\', '/', $included);
    if (preg_match('~/app/(models/Store\.php|services/LocalInstaller\.php|bootstrap\.php|config(?:\.local)?\.php)$~', $path)) {
        ++$failed;
        $report[] = 'FAIL unexpected application dependency was loaded';
    }
}
restore_error_handler();
echo implode(PHP_EOL, $report) . PHP_EOL;
echo (count($report) - $failed) . ' passed, ' . $failed . ' failed.' . PHP_EOL;
exit($failed === 0 ? 0 : 1);
