<?php
declare(strict_types=1);
namespace App\Controllers;

use DomainException;
use App\Services\Scheduler;

/** Spaced repetition study: one card at a time, either due review or free practice. */
final class StudyController
{
    public static function chooser(): void
    {
        $id = (int) require_user()['id'];
        render('study_start', [
            'title' => 'Time to focus',
            'decks' => store()->decks($id),
            'stats' => store()->stats($id)
        ]);
    }

    public static function start(): void
    {
        $user = require_user();
        $mode = input_text('mode');
        // "due" only uses cards whose review time has come; "practice" can use any card without changing the schedule
        if (!in_array($mode, ['due', 'practice'], true)) {
            abort_request(422, 'Choose due review or intentional practice.');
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
        $ids = store()->studyCards((int) $user['id'], $deckId, $mode);
        if (!$ids) {
            flash(
                $mode === 'due'
                    ? 'You’re all caught up. Come back when more cards are due, or choose practice.'
                    : 'Add a few flashcards before starting a session.',
                'info'
            );
            redirect($deckId ? '/decks/' . $deckId : '/study');
        }
        // The running session lives in the PHP session, so it survives between page loads
        $_SESSION['study'] = [
            'user_id' => (int) $user['id'],
            'deck_id' => $deckId,
            'mode' => $mode,
            'queue' => $ids, // card ids still to study; the first one is the current card
            'total' => count($ids),
            'completed' => 0,
            'ratings' => array_fill_keys(Scheduler::RATINGS, 0), // how many times each rating was chosen
            'revealed' => false, // becomes true after "Show answer"
            'nonce' => bin2hex(random_bytes(24)), // one-time key for the forms of the current card
            'started_at' => utc_now()
        ];
        // Forget the results of an older session
        unset($_SESSION['study_result']);
        redirect('/study/session');
    }

    /** Returns the running study session by reference, or sends the user back to /study. */
    private static function &session(): array
    {
        $user = require_user();
        // The session must exist and belong to the user who is signed in now
        if (empty($_SESSION['study']) || (int) $_SESSION['study']['user_id'] !== (int) $user['id']) {
            flash('Choose a deck to start your next session.', 'info');
            redirect('/study');
        }
        return $_SESSION['study'];
    }

    public static function show(): void
    {
        // $session is a reference, so every change below is written straight into $_SESSION['study']
        $session = &self::session();
        // Skip cards that were deleted, or (in due mode) that are no longer due.
        // A skipped card is removed from the total and the next card gets a fresh nonce.
        while ($session['queue']) {
            $card = store()->card((int) $session['queue'][0], (int) $session['user_id']);
            if ($card && ($session['mode'] === 'practice' || $card['due_at'] <= utc_now())) {
                break;
            }
            array_shift($session['queue']);
            $session['total']--;
            $session['revealed'] = false;
            $session['nonce'] = bin2hex(random_bytes(24));
        }
        // No cards left, so end the session and show the results
        if (!$session['queue']) {
            self::finish(false);
        }
        $deck = $session['deck_id']
            ? DeckController::ownedDeck((int) $session['deck_id'])
            : ['title' => 'All decks', 'id' => null];
        $revealed = (bool) $session['revealed'];
        // Keep the answer out of the page until the user presses "Show answer"
        if (!$revealed) {
            unset($card['answer'], $card['explanation']);
        }
        // Preview only: the same pure Scheduler call that Store::review() makes when the rating is saved.
        // Practice ratings do not change the schedule, so practice mode shows no preview.
        $nextReviews = [];
        if ($revealed && $session['mode'] !== 'practice') {
            $scheduler = new Scheduler();
            foreach (Scheduler::RATINGS as $rating) {
                $days = (int) $scheduler->schedule($card, $rating)['interval_days'];
                // "again" brings the card back after 10 minutes; the other ratings are counted in days
                $nextReviews[$rating] = $rating === 'again'
                    ? 'in 10 minutes'
                    : ($days === 1 ? 'in 1 day' : 'in ' . $days . ' days');
            }
        }
        render('study', [
            'title' => 'Focus session',
            'session' => $session,
            'card' => $card,
            'deck' => $deck,
            'revealed' => $revealed,
            'position' => $session['completed'] + 1,
            'total' => $session['total'],
            'nextReviews' => $nextReviews
        ]);
    }

    /** Checks the nonce sent by the form against the nonce of the current card. */
    private static function validNonce(array $session): bool
    {
        $nonce = input_text('nonce');
        return $nonce !== '' && hash_equals($session['nonce'], $nonce);
    }

    public static function reveal(): void
    {
        $session = &self::session();
        // An old nonce means this form belongs to a card that was already rated or skipped
        if (!self::validNonce($session)) {
            flash('That card has already moved on. Here is your current card.', 'info');
            redirect('/study/session');
        }
        $session['revealed'] = true;
        redirect('/study/session');
    }

    public static function rate(): void
    {
        $session = &self::session();
        // An old nonce means this rating was already handled (for example a double click or the back button)
        if (!self::validNonce($session)) {
            flash('That review was already processed.', 'info');
            redirect('/study/session');
        }
        // The user has to see the answer before rating how well they remembered it
        if (!$session['revealed']) {
            abort_request(409, 'Reveal the answer before rating your recall.');
        }
        $rating = input_text('rating');
        if (!in_array($rating, Scheduler::RATINGS, true)) {
            abort_request(422, 'Choose a valid recall rating.');
        }
        $cardId = (int) ($session['queue'][0] ?? 0);
        // Save the review in one database transaction. The nonce is stored as the submission key,
        // so the same review is never saved twice.
        try {
            $saved = store()->review(
                (int) $session['user_id'],
                $cardId,
                $rating,
                $session['mode'] === 'practice',
                $session['nonce']
            );
        } catch (DomainException $e) {
            flash($e->getMessage(), 'info');
            redirect('/study/session');
        }
        // false means this submission key was already saved earlier, so do not count it again
        if ($saved) {
            $session['completed']++;
            $session['ratings'][$rating]++;
        }
        // Move on to the next card: hide its answer and give it a new nonce
        array_shift($session['queue']);
        $session['revealed'] = false;
        $session['nonce'] = bin2hex(random_bytes(24));
        if (!$session['queue']) {
            self::finish(false);
        }
        redirect('/study/session');
    }

    public static function exitSession(): void
    {
        // Make sure a session is running for this user, then end it early
        self::session();
        self::finish(true);
    }

    /** Ends the session and keeps a summary for the results page. */
    private static function finish(bool $abandoned): never
    {
        $session = &self::session();
        // Keep the counters for the results page but drop the internal fields
        $_SESSION['study_result'] = array_diff_key($session, array_flip(['queue', 'nonce', 'revealed', 'user_id']))
            + ['finished_at' => utc_now(), 'abandoned' => $abandoned];
        unset($_SESSION['study']);
        redirect('/study/results');
    }

    public static function results(): void
    {
        require_user();
        // Nothing has been finished yet, so go back to the study start page
        if (!isset($_SESSION['study_result'])) {
            redirect('/study');
        }
        render('results', ['title' => 'Session complete', 'result' => $_SESSION['study_result']]);
    }
}
