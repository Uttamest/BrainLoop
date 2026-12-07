<?php
declare(strict_types=1);
namespace App\Controllers;

use App\Services\LearnSession;
use DomainException;
use InvalidArgumentException;

/** Learn mode: multiple-choice and written questions saved as Learn results; the review schedule is not changed. */
final class LearnController
{
    public static function chooser(): void
    {
        $user = require_user();
        // An optional deck_id in the URL preselects one of the user's own decks
        $rawId = $_GET['deck_id'] ?? '';
        $deck = null;
        if ($rawId !== '' && $rawId !== '0') {
            $id = valid_id($rawId);
            if (!$id) {
                abort_request(404, 'This deck is unavailable.');
            }
            $deck = DeckController::ownedDeck($id);
        }
        // If this user still has an unfinished Learn session, the page offers to resume it
        $activeSession = null;
        if (isset($_SESSION['learn']) && (int) ($_SESSION['learn']['user_id'] ?? 0) === (int) $user['id']) {
            $activeSession = LearnSession::summary($_SESSION['learn'])
                + ['id' => $_SESSION['learn']['id'], 'deck_id' => $_SESSION['learn']['deck_id']];
        }
        render('learn_start', [
            'title' => 'Learn at your pace',
            'decks' => store()->decks((int) $user['id']),
            'stats' => store()->stats((int) $user['id']),
            'deck' => $deck,
            'activeSession' => $activeSession,
            'recentSessions' => store()->recentLearnSessions((int) $user['id'], 5)
        ]);
    }

    public static function start(): void
    {
        $user = require_user();
        $owner = (int) $user['id'];
        $mode = input_text('mode');
        // "learn" repeats a card until it is learned; "quick" asks each card once
        if (!in_array($mode, LearnSession::MODES, true)) {
            abort_request(422, 'Choose Learn or Quick review.');
        }
        // An empty or "0" deck_id means "all decks"; anything else must be a valid id
        $rawId = input_text('deck_id');
        $deckId = $rawId === '' || $rawId === '0' ? null : valid_id($rawId);
        if ($deckId === 0) {
            abort_request(404, 'This deck is unavailable.');
        }
        // Check that the deck belongs to the signed-in user (ownedDeck() stops with a 404 if not)
        if ($deckId) {
            DeckController::ownedDeck($deckId);
        }
        $ids = store()->learnCardIds($owner, $deckId);
        if (!$ids) {
            flash('Add a few flashcards before starting a session.', 'info');
            redirect($deckId ? '/decks/' . $deckId : '/learn');
        }
        // A deliberate new start closes the previous saved session instead of stranding it as active.
        if (isset($_SESSION['learn']) && (int) ($_SESSION['learn']['user_id'] ?? 0) === $owner) {
            // $previous points at $_SESSION['learn'], so persist() updates the session data directly
            $previous = &$_SESSION['learn'];
            $next = LearnSession::finish(self::reconcile($previous), utc_now());
            self::persist($previous, $next);
            $_SESSION['learn_result_id'] = (int) $previous['id'];
            unset($previous);
            unset($_SESSION['learn']);
        }
        // Create the database record first, then keep the working copy in the PHP session
        $startedAt = utc_now();
        $recordId = store()->createLearnSession($owner, $deckId, $mode, $ids, $startedAt);
        $_SESSION['learn'] = LearnSession::create($ids, $mode, $owner, $deckId, $recordId, $startedAt);
        unset($_SESSION['learn_result_id']);
        redirect('/learn/session');
    }

    /** Returns the running Learn session by reference, or sends the user back to /learn. */
    private static function &session(): array
    {
        $user = require_user();
        // The session must exist and belong to the user who is signed in now
        if (!isset($_SESSION['learn']) || (int) ($_SESSION['learn']['user_id'] ?? 0) !== (int) $user['id']) {
            flash(
                'Choose a deck to start a Learn session. Saved results remain available by their result link.',
                'info'
            );
            redirect('/learn');
        }
        return $_SESSION['learn'];
    }

    /** Saves the next state to MySQL and only then copies it into the PHP session ($state). */
    private static function persist(array &$state, array $next): void
    {
        // Mark cards that are gone as unavailable first; a finished session then gets its status worked out again
        $next = self::reconcile($next);
        if (in_array($next['status'], ['completed', 'partial'], true)) {
            $next = LearnSession::finish($next, (string) $next['finished_at']);
        }
        // Revision check: the new state carries the next revision number, and the database only
        // accepts the save if its stored revision still equals ours
        $next['revision'] = $state['revision'] + 1;
        for ($retry = 0; ; $retry++) {
            try {
                $saved = store()->saveLearnSession(
                    (int) $state['user_id'],
                    (int) $state['id'],
                    (int) $state['revision'],
                    LearnSession::summary($next),
                    array_values($next['items'])
                );
                break;
            } catch (DomainException $error) {
                // Code 409 means a card became unavailable before the save; any other error is passed on
                if ($error->getCode() !== 409) {
                    throw $error;
                }
                // Try again only once, after marking the missing cards as unavailable
                if ($retry >= 1) {
                    abort_request(409, 'Selected cards changed again. Reload the Learn page before continuing.');
                }
                $updated = self::reconcile($next);
                if ($updated === $next) {
                    throw $error;
                }
                if ($updated['status'] !== 'active') {
                    $updated = LearnSession::finish($updated, (string) $updated['finished_at']);
                }
                $next = $updated;
            }
        }
        // false means the saved session is no longer active or its revision changed,
        // so this copy is out of date: drop it and show the saved results instead
        if (!$saved) {
            $id = (int) $state['id'];
            unset($_SESSION['learn']);
            flash('This session changed. Your saved results are shown below.', 'info');
            redirect('/learn/results?id=' . $id);
        }
        // Keep the old nonce and counters until the MySQL transaction succeeds.
        $state = $next;
    }

    /** Marks cards that were deleted or are no longer in the user's decks as unavailable. */
    private static function reconcile(array $state): array
    {
        // Every card id the user owns right now, in any deck
        $available = array_fill_keys(store()->learnCardIds((int) $state['user_id'], null), true);
        foreach ($state['items'] as $id => $item) {
            if (!$item['unavailable'] && !isset($available[$id])) {
                $state = LearnSession::unavailable($state, (int) $id);
            }
        }
        return $state;
    }

    /** Resolves ownership again on every display/answer/continue request. */
    private static function currentCard(array &$state): ?array
    {
        while (($id = LearnSession::currentId($state)) !== null) {
            // card() only returns the card when it belongs to this user
            $card = store()->card($id, (int) $state['user_id']);
            if ($card && LearnSession::validResponse((string) $card['answer'])) {
                return $card;
            }
            // The card is gone or has no usable answer: skip it, save that, and try the next card
            self::persist($state, LearnSession::unavailable($state, $id));
            flash(
                $card
                    ? 'A card needs a nonempty answer before it can be studied. It was skipped for this session.'
                    : 'A removed or unavailable card was skipped. It will not count as learned.',
                'info'
            );
        }
        return null;
    }

    public static function show(): void
    {
        // $state is a reference to $_SESSION['learn']
        $state = &self::session();
        $card = self::currentCard($state);
        // No cards left, so finish the session and show the results
        if (!$card) {
            self::finish($state);
        }
        // Build the question for the current card. It is multiple choice until the card has been
        // answered correctly once (if other answers exist to use as wrong choices), then written.
        // If nothing changed, prepare() keeps the same question, so a page reload does not reshuffle it.
        if ($state['phase'] === 'question') {
            $state = LearnSession::prepare(
                $state,
                $card,
                store()->learnAnswerPool((int) $state['user_id'], $state['deck_id'])
            );
        }
        self::renderQuestion($state, $card);
    }

    private static function renderQuestion(
        array $state,
        array $card,
        array $errors = [],
        string $response = '',
        int $status = 200
    ): void {
        // Show the deck title, or "All decks" when there is no deck or it is no longer available
        $deck = $state['deck_id'] ? store()->deck((int) $state['deck_id'], (int) $state['user_id']) : null;
        $deck ??= ['id' => null, 'title' => 'All decks'];
        // During feedback, show the question text that was actually asked
        if ($state['phase'] === 'feedback') {
            $card['question'] = $state['current']['question'];
        }
        // Remove the answer fields from the card; feedback gets the expected answer from $state['feedback']
        unset($card['answer'], $card['explanation']);
        $card['correct_count'] = $state['items'][(int) $card['id']]['correct_count'];
        $card['written_correct'] = $state['items'][(int) $card['id']]['written_correct'];
        $session = LearnSession::summary($state) + ['deck_id' => $state['deck_id'], 'phase' => $state['phase']];
        // While feedback is shown, the page title starts with the result
        $titlePrefix = $state['phase'] === 'feedback'
            ? (!empty($state['feedback']['correct']) ? 'Correct · ' : 'Not quite · ')
            : '';
        render('learn', [
            'title' => $titlePrefix . ($state['mode'] === 'learn' ? 'Learn this session' : 'Quick review'),
            'session' => $session,
            'deck' => $deck,
            'card' => $card,
            'questionType' => $state['current']['type'],
            'choices' => LearnSession::choices($state),
            'feedback' => $state['phase'] === 'feedback' ? $state['feedback'] : null,
            'progress' => LearnSession::progress($state),
            'nonce' => $state['nonce'],
            // While a question is open, count the attempt the user is about to make
            'currentAttempt' => $state['items'][(int) $card['id']]['attempts']
                + ($state['phase'] === 'question' ? 1 : 0),
            'errors' => $errors,
            'old' => ['response' => $response],
            'response' => $response
        ], $status);
    }

    public static function answer(): void
    {
        $state = &self::session();
        // The nonce must match the question on screen; otherwise this answer is old or was sent twice
        if (!LearnSession::validNonce($state, input_text('nonce'))) {
            self::stale();
        }
        $card = self::currentCard($state);
        if (!$card) {
            self::finish($state);
        }
        if ($state['phase'] !== 'question') {
            abort_request(409, 'Continue after the feedback before answering another question.');
        }
        // If the card or the possible choices changed, prepare() builds a new question with a new nonce.
        // Then the user gets the updated question instead of answering the old one.
        $prepared = LearnSession::prepare(
            $state,
            $card,
            store()->learnAnswerPool((int) $state['user_id'], $state['deck_id'])
        );
        if ($prepared['nonce'] !== $state['nonce']) {
            $state = $prepared;
            flash('The card or available choices changed. Try the updated question.', 'info');
            redirect('/learn/session');
        }
        try {
            $next = LearnSession::answer(
                $state,
                input_text('nonce'),
                $_POST['response'] ?? null,
                $_POST['choice'] ?? null
            );
        } catch (InvalidArgumentException $error) {
            // The answer itself was not valid (for example empty text or a choice that was not shown):
            // show the same question again with the error, and keep the typed text if it is valid text
            $key = $state['current']['type'] === 'written' ? 'response' : 'choice';
            $rawResponse = $_POST['response'] ?? '';
            $response = is_string($rawResponse) && LearnSession::validResponse($rawResponse, false) ? $rawResponse : '';
            self::renderQuestion($state, $card, [$key => $error->getMessage()], $response, 422);
            return;
        } catch (DomainException) {
            self::stale();
        }
        // Save the answer, then the session page shows the feedback
        self::persist($state, $next);
        redirect('/learn/session');
    }

    public static function continueSession(): void
    {
        $state = &self::session();
        if (!LearnSession::validNonce($state, input_text('nonce'))) {
            self::stale();
        }
        if (!self::currentCard($state)) {
            self::finish($state);
        }
        // Leave the feedback screen and go back to the question phase
        try {
            $next = LearnSession::advance($state, input_text('nonce'));
        } catch (DomainException) {
            self::stale();
        }
        // No cards are left in the queue, so end the session and show the results
        if (!$next['queue']) {
            self::finish($state, $next);
        }
        self::persist($state, $next);
        redirect('/learn/session');
    }

    public static function exitSession(): void
    {
        $state = &self::session();
        if (!LearnSession::validNonce($state, input_text('nonce'))) {
            self::stale();
        }
        // Finish early: cards still waiting in the queue make the result "partial"
        self::finish($state);
    }

    /** Closes the session in the database and sends the user to the results page. */
    private static function finish(array &$state, ?array $next = null): never
    {
        $next = LearnSession::finish(self::reconcile($next ?? $state), utc_now());
        self::persist($state, $next);
        // Remember the result id in the PHP session as a fallback for the results page
        $_SESSION['learn_result_id'] = (int) $state['id'];
        unset($_SESSION['learn']);
        redirect('/learn/results?id=' . $_SESSION['learn_result_id']);
    }

    /** The form was old or sent twice, so show the current question or feedback again. */
    private static function stale(): never
    {
        flash('That action was already processed. Here is your current question or feedback.', 'info');
        redirect('/learn/session');
    }

    public static function results(): void
    {
        $user = require_user();
        // Use the id from the URL, or else the last finished session remembered in the PHP session
        $id = valid_id($_GET['id'] ?? ($_SESSION['learn_result_id'] ?? null));
        if (!$id) {
            redirect('/learn');
        }
        // learnSession() only finds sessions that belong to this user
        $result = store()->learnSession((int) $user['id'], $id);
        if (!$result) {
            abort_request(404, 'This Learn result is unavailable.');
        }
        // Anything that is not completed (finished early, skipped cards, or still active) counts as partial
        $result['partial'] = $result['status'] !== 'completed';
        render('learn_results', ['title' => 'Your session results', 'result' => $result]);
    }
}
