
<?php

declare(strict_types=1);

namespace App\Controllers;

use DomainException;

/**
 * Manages flashcard study sessions, answer reveals,
 * recall ratings, and session results.
 */
final class StudyController
{
    private const SESSION_KEY = 'study';
    private const RESULT_KEY = 'study_result';

    private const VALID_MODES = [
        'due',
        'practice',
    ];

    private const VALID_RATINGS = [
        'again',
        'hard',
        'good',
        'easy',
    ];

    private const SESSION_ROUTE = '/study/session';
    private const STUDY_ROUTE = '/study';
    private const RESULTS_ROUTE = '/study/results';

    /**
     * Display the study session selection page.
     */
    public static function chooser(): void
    {
        $user = require_user();
        $userId = (int) $user['id'];

        render('study_start', [
            'title' => 'Time to focus',
            'decks' => store()->decks($userId),
            'stats' => store()->stats($userId),
        ]);
    }

    /**
     * Initialize a new study session.
     */
    public static function start(): void
    {
        $user = require_user();
        $userId = (int) $user['id'];

        $mode = input_text('mode');

        if (!in_array($mode, self::VALID_MODES, true)) {
            abort_request(
                422,
                'Choose due review or intentional practice.'
            );
            return;
        }

        $deckId = self::resolveDeckId(input_text('deck_id'));

        if ($deckId !== null) {
            DeckController::ownedDeck($deckId);
        }

        $cardIds = store()->studyCards(
            $userId,
            $deckId,
            $mode
        );

        if (empty($cardIds)) {
            self::handleEmptySession($mode, $deckId);
        }

        $_SESSION[self::SESSION_KEY] = [
            'user_id'    => $userId,
            'deck_id'    => $deckId,
            'mode'       => $mode,
            'queue'      => array_values($cardIds),
            'total'      => count($cardIds),
            'completed'  => 0,
            'ratings'    => array_fill_keys(
                self::VALID_RATINGS,
                0
            ),
            'revealed'   => false,
            'nonce'      => self::generateNonce(),
            'started_at' => utc_now(),
        ];

        unset($_SESSION[self::RESULT_KEY]);

        redirect(self::SESSION_ROUTE);
    }

    /**
     * Display the current flashcard.
     */
    public static function show(): void
    {
        $session = &self::session();
        $card = self::getCurrentCard($session);

        if ($card === null) {
            self::finish(false);
        }

        $deck = $session['deck_id'] !== null
            ? DeckController::ownedDeck(
                (int) $session['deck_id']
            )
            : [
                'title' => 'All decks',
                'id'    => null,
            ];

        $revealed = (bool) $session['revealed'];

        // Prevent answer content from reaching the view
        // before the user reveals the flashcard.
        if (!$revealed) {
            unset(
                $card['answer'],
                $card['explanation']
            );
        }

        render('study', [
            'title'    => 'Focus session',
            'session'  => $session,
            'card'     => $card,
            'deck'     => $deck,
            'revealed' => $revealed,
            'position' => $session['completed'] + 1,
            'total'    => $session['total'],
        ]);
    }

    /**
     * Reveal the answer to the current flashcard.
     */
    public static function reveal(): void
    {
        $session = &self::session();

        if (!self::validNonce($session)) {
            flash(
                'That card has already moved on. '
                . 'Here is your current card.',
                'info'
            );

            redirect(self::SESSION_ROUTE);
            return;
        }

        if (empty($session['queue'])) {
            self::finish(false);
        }

        $session['revealed'] = true;

        redirect(self::SESSION_ROUTE);
    }

    /**
     * Save a recall rating and advance the study session.
     */
    public static function rate(): void
    {
        $session = &self::session();

        if (!self::validNonce($session)) {
            flash(
                'That review was already processed.',
                'info'
            );

            redirect(self::SESSION_ROUTE);
            return;
        }

        if (empty($session['queue'])) {
            self::finish(false);
        }

        if (!$session['revealed']) {
            abort_request(
                409,
                'Reveal the answer before rating your recall.'
            );
            return;
        }

        $rating = input_text('rating');

        if (!in_array($rating, self::VALID_RATINGS, true)) {
            abort_request(
                422,
                'Choose a valid recall rating.'
            );
            return;
        }

        $cardId = (int) $session['queue'][0];
        $userId = (int) $session['user_id'];
        $isPractice = $session['mode'] === 'practice';

        try {
            $saved = store()->review(
                $userId,
                $cardId,
                $rating,
                $isPractice,
                $session['nonce']
            );
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'info');

            redirect(self::SESSION_ROUTE);
            return;
        }

        if ($saved) {
            $session['completed']++;
            $session['ratings'][$rating]++;
        } else {
            $session['total'] = max(
                $session['completed'],
                $session['total'] - 1
            );
        }

        self::advanceQueue($session);

        if (empty($session['queue'])) {
            self::finish(false);
        }

        redirect(self::SESSION_ROUTE);
    }

    /**
     * End the current session before completion.
     */
    public static function exitSession(): void
    {
        self::finish(true);
    }

    /**
     * Display the authenticated user's session results.
     */
    public static function results(): void
    {
        $user = require_user();

        $result = $_SESSION[self::RESULT_KEY] ?? null;

        if (
            !is_array($result)
            || (int) ($result['user_id'] ?? 0)
                !== (int) $user['id']
        ) {
            unset($_SESSION[self::RESULT_KEY]);

            redirect(self::STUDY_ROUTE);
            return;
        }

        // Internal ownership information is not
        // required by the results view.
        unset($result['user_id']);

        render('results', [
            'title'  => 'Session complete',
            'result' => $result,
        ]);
    }

    /**
     * Retrieve the authenticated user's active session.
     */
    private static function &session(): array
    {
        $user = require_user();

        $session = $_SESSION[self::SESSION_KEY] ?? null;

        if (
            !is_array($session)
            || (int) ($session['user_id'] ?? 0)
                !== (int) $user['id']
        ) {
            unset($_SESSION[self::SESSION_KEY]);

            flash(
                'Choose a deck to start your next session.',
                'info'
            );

            redirect(self::STUDY_ROUTE);

            exit;
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Resolve the selected deck ID.
     *
     * A null value represents all available decks.
     */
    private static function resolveDeckId(
        string $rawId
    ): ?int {
        if ($rawId === '' || $rawId === '0') {
            return null;
        }

        $deckId = valid_id($rawId);

        if (!is_int($deckId) || $deckId <= 0) {
            abort_request(
                404,
                'This deck is unavailable.'
            );

            exit;
        }

        return $deckId;
    }

    /**
     * Find the next available and eligible flashcard.
     *
     * Removed or no-longer-due cards are skipped.
     */
    private static function getCurrentCard(
        array &$session
    ): ?array {
        $userId = (int) $session['user_id'];

        while (!empty($session['queue'])) {
            $cardId = (int) $session['queue'][0];

            $card = store()->card($cardId, $userId);

            $isEligible = $card && (
                $session['mode'] === 'practice'
                || $card['due_at'] <= utc_now()
            );

            if ($isEligible) {
                return $card;
            }

            $session['total'] = max(
                $session['completed'],
                $session['total'] - 1
            );

            self::advanceQueue($session);
        }

        return null;
    }

    /**
     * Advance the queue and reset card-specific state.
     */
    private static function advanceQueue(
        array &$session
    ): void {
        array_shift($session['queue']);

        $session['revealed'] = false;
        $session['nonce'] = self::generateNonce();
    }

    /**
     * Validate the current card's submission token.
     */
    private static function validNonce(
        array $session
    ): bool {
        $nonce = input_text('nonce');
        $expected = $session['nonce'] ?? '';

        return $nonce !== ''
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $nonce);
    }

    /**
     * Generate a cryptographically secure card token.
     */
    private static function generateNonce(): string
    {
        return bin2hex(random_bytes(24));
    }

    /**
     * Handle a study request containing no eligible cards.
     */
    private static function handleEmptySession(
        string $mode,
        ?int $deckId
    ): never {
        $message = $mode === 'due'
            ? 'You’re all caught up. Come back when more '
                . 'cards are due, or choose practice.'
            : 'Add a few flashcards before starting a session.';

        flash($message, 'info');

        redirect(
            $deckId !== null
                ? '/decks/' . $deckId
                : self::STUDY_ROUTE
        );

        exit;
    }

    /**
     * Finalize the session and store its summary.
     */
    private static function finish(
        bool $abandoned
    ): never {
        $session = &self::session();

        $result = array_diff_key(
            $session,
            array_flip([
                'queue',
                'nonce',
                'revealed',
            ])
        );

        $result['finished_at'] = utc_now();
        $result['abandoned'] = $abandoned;

        $_SESSION[self::RESULT_KEY] = $result;

        unset($_SESSION[self::SESSION_KEY]);

        redirect(self::RESULTS_ROUTE);

        exit;
    }
}
