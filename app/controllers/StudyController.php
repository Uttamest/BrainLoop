<?php

declare(strict_types=1);

namespace App\Controllers;

use DomainException;

/**
 * Manages flashcard study sessions, answer reveals, recall ratings, and session summaries.
 */
final class StudyController
{
    private const SESSION_KEY = 'study';
    private const RESULT_KEY  = 'study_result';

    private const MODE_DUE      = 'due';
    private const MODE_PRACTICE = 'practice';

    /** @var list<string> */
    private const VALID_MODES = [
        self::MODE_DUE,
        self::MODE_PRACTICE,
    ];

    /** @var list<string> */
    private const VALID_RATINGS = [
        'again',
        'hard',
        'good',
        'easy',
    ];

    private const ROUTE_STUDY   = '/study';
    private const ROUTE_SESSION = '/study/session';
    private const ROUTE_RESULTS = '/study/results';

    private const HTTP_NOT_FOUND            = 404;
    private const HTTP_METHOD_NOT_ALLOWED   = 405;
    private const HTTP_CONFLICT             = 409;
    private const HTTP_UNPROCESSABLE_ENTITY = 422;

    /**
     * Display the study mode and deck selection screen.
     */
    public static function chooser(): void
    {
        $userId = self::currentUserId();
        $db     = store();

        render('study_start', [
            'title' => 'Time to focus',
            'decks' => $db->decks($userId),
            'stats' => $db->stats($userId),
        ]);
    }

    /**
     * Initialize a new study session for a specific deck or across all decks.
     */
    public static function start(): void
    {
        self::assertPostRequest();

        $userId = self::currentUserId();
        $mode   = input_text('mode');

        if (!in_array($mode, self::VALID_MODES, true)) {
            abort_request(
                self::HTTP_UNPROCESSABLE_ENTITY,
                'Choose due review or intentional practice.'
            );
        }

        $deckId = self::resolveDeckId(input_text('deck_id'));
        if ($deckId !== null) {
            self::requireOwnedDeck($deckId, $userId);
        }

        $cardIds = store()->studyCards($userId, $deckId, $mode);
        if ($cardIds === []) {
            self::handleEmptySession($mode, $deckId);
        }

        $_SESSION[self::SESSION_KEY] = [
            'user_id'    => $userId,
            'deck_id'    => $deckId,
            'mode'       => $mode,
            'queue'      => array_values($cardIds),
            'total'      => count($cardIds),
            'completed'  => 0,
            'ratings'    => array_fill_keys(self::VALID_RATINGS, 0),
            'revealed'   => false,
            'nonce'      => self::generateNonce(),
            'started_at' => utc_now(),
        ];

        unset($_SESSION[self::RESULT_KEY]);

        redirect(self::ROUTE_SESSION);
    }

    /**
     * Display the active flashcard in the current study session.
     */
    public static function show(): void
    {
        $session = &self::session();
        $card    = self::resolveNextEligibleCard($session);

        if ($card === null) {
            self::finish(abandoned: false);
        }

        $deckId = $session['deck_id'] !== null ? (int) $session['deck_id'] : null;
        $deck   = $deckId !== null
            ? self::requireOwnedDeck($deckId, (int) $session['user_id'])
            : ['title' => 'All decks', 'id' => null];

        $revealed = (bool) $session['revealed'];

        // Strip answer payload until the user explicitly flips the card.
        if (!$revealed) {
            unset($card['answer'], $card['explanation']);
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
     * Mark the current flashcard's answer as revealed.
     */
    public static function reveal(): void
    {
        self::assertPostRequest();

        $session = &self::session();

        if (!self::hasValidNonce($session)) {
            flash('That card has already moved on. Here is your current card.', 'info');
            redirect(self::ROUTE_SESSION);
        }

        if ($session['queue'] === []) {
            self::finish(abandoned: false);
        }

        $session['revealed'] = true;

        redirect(self::ROUTE_SESSION);
    }

    /**
     * Record a recall rating for the current card and advance the queue.
     */
    public static function rate(): void
    {
        self::assertPostRequest();

        $session = &self::session();

        if (!self::hasValidNonce($session)) {
            flash('That review was already processed.', 'info');
            redirect(self::ROUTE_SESSION);
        }

        if ($session['queue'] === []) {
            self::finish(abandoned: false);
        }

        if (!$session['revealed']) {
            abort_request(
                self::HTTP_CONFLICT,
                'Reveal the answer before rating your recall.'
            );
        }

        $rating = input_text('rating');
        if (!in_array($rating, self::VALID_RATINGS, true)) {
            abort_request(
                self::HTTP_UNPROCESSABLE_ENTITY,
                'Choose a valid recall rating.'
            );
        }

        $cardId     = (int) $session['queue'][0];
        $userId     = (int) $session['user_id'];
        $isPractice = $session['mode'] === self::MODE_PRACTICE;

        try {
            $saved = store()->review(
                $userId,
                $cardId,
                $rating,
                $isPractice,
                (string) $session['nonce']
            );
        } catch (DomainException $exception) {
            flash($exception->getMessage(), 'info');
            redirect(self::ROUTE_SESSION);
        }

        if ($saved) {
            $session['completed']++;
            $session['ratings'][$rating]++;
        } else {
            self::decrementRemainingTotal($session);
        }

        self::advanceQueue($session);

        if ($session['queue'] === []) {
            self::finish(abandoned: false);
        }

        redirect(self::ROUTE_SESSION);
    }

    /**
     * Terminate the active study session early and show partial results.
     */
    public static function exitSession(): void
    {
        self::assertPostRequest();
        self::finish(abandoned: true);
    }

    /**
     * Display the summary of the most recently completed study session.
     */
    public static function results(): void
    {
        $userId = self::currentUserId();
        $result = $_SESSION[self::RESULT_KEY] ?? null;

        if (!is_array($result) || (int) ($result['user_id'] ?? 0) !== $userId) {
            unset($_SESSION[self::RESULT_KEY]);
            redirect(self::ROUTE_STUDY);
        }

        unset($result['user_id']);

        render('results', [
            'title'  => 'Session complete',
            'result' => $result,
        ]);
    }

    // -------------------------------------------------------------------------
    // Session & Queue Management
    // -------------------------------------------------------------------------

    /**
     * Retrieve a mutable reference to the authenticated user's active study session.
     *
     * @return array<string, mixed>
     */
    private static function &session(): array
    {
        $userId  = self::currentUserId();
        $session = $_SESSION[self::SESSION_KEY] ?? null;

        if (!is_array($session) || (int) ($session['user_id'] ?? 0) !== $userId) {
            unset($_SESSION[self::SESSION_KEY]);
            flash('Choose a deck to start your next session.', 'info');
            redirect(self::ROUTE_STUDY);
        }

        return $_SESSION[self::SESSION_KEY];
    }

    /**
     * Pop and return the next valid, eligible card in the queue, skipping deleted or non-due cards.
     *
     * @param array<string, mixed> $session
     * @return array<string, mixed>|null
     */
    private static function resolveNextEligibleCard(array &$session): ?array
    {
        $userId = (int) $session['user_id'];
        $db     = store();
        $now    = utc_now();

        while ($session['queue'] !== []) {
            $cardId = (int) $session['queue'][0];
            $card   = $db->card($cardId, $userId);

            $isEligible = is_array($card) && (
                $session['mode'] === self::MODE_PRACTICE
                || (string) ($card['due_at'] ?? '') <= $now
            );

            if ($isEligible) {
                return $card;
            }

            self::decrementRemainingTotal($session);
            self::advanceQueue($session);
        }

        return null;
    }

    /**
     * Advance the queue pointer and rotate the single-use submission nonce.
     *
     * @param array<string, mixed> $session
     */
    private static function advanceQueue(array &$session): void
    {
        array_shift($session['queue']);

        $session['revealed'] = false;
        $session['nonce']    = self::generateNonce();
    }

    /**
     * @param array<string, mixed> $session
     */
    private static function decrementRemainingTotal(array &$session): void
    {
        $session['total'] = max(
            (int) $session['completed'],
            (int) $session['total'] - 1
        );
    }

    /**
     * Finalize the study session, persist summary metrics, and redirect to results.
     */
    private static function finish(bool $abandoned): never
    {
        $session = &self::session();

        $result = array_diff_key(
            $session,
            array_flip(['queue', 'nonce', 'revealed'])
        );

        $result['finished_at'] = utc_now();
        $result['abandoned']   = $abandoned;

        $_SESSION[self::RESULT_KEY] = $result;
        unset($_SESSION[self::SESSION_KEY]);

        redirect(self::ROUTE_RESULTS);
    }

    private static function handleEmptySession(string $mode, ?int $deckId): never
    {
        $message = $mode === self::MODE_DUE
            ? 'You’re all caught up. Come back when more cards are due, or choose practice.'
            : 'Add a few flashcards before starting a session.';

        flash($message, 'info');

        redirect($deckId !== null ? '/decks/' . $deckId : self::ROUTE_STUDY);
    }

    // -------------------------------------------------------------------------
    // Authorization, Request & Token Helpers
    // -------------------------------------------------------------------------

    private static function currentUserId(): int
    {
        $user = require_user();

        return (int) $user['id'];
    }

    private static function assertPostRequest(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            abort_request(
                self::HTTP_METHOD_NOT_ALLOWED,
                'This action requires a POST request.'
            );
        }
    }

    private static function resolveDeckId(string $rawId): ?int
    {
        if ($rawId === '' || $rawId === '0') {
            return null;
        }

        $deckId = valid_id($rawId);
        if (!is_int($deckId) || $deckId <= 0) {
            abort_request(self::HTTP_NOT_FOUND, 'This deck is unavailable.');
        }

        return $deckId;
    }

    /**
     * @return array<string, mixed>
     */
    private static function requireOwnedDeck(int $deckId, int $userId): array
    {
        return store()->deck($deckId, $userId)
            ?? abort_request(self::HTTP_NOT_FOUND, 'This deck is unavailable.');
    }

    /**
     * @param array<string, mixed> $session
     */
    private static function hasValidNonce(array $session): bool
    {
        $submitted = input_text('nonce');
        $expected  = $session['nonce'] ?? '';

        return $submitted !== ''
            && is_string($expected)
            && $expected !== ''
            && hash_equals($expected, $submitted);
    }

    private static function generateNonce(): string
    {
        return bin2hex(random_bytes(24));
    }
}
