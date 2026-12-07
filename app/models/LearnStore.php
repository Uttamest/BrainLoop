<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use DomainException;
use Throwable;

/** Database queries for Learn sessions. Learn results never change the review schedule in card_progress. */
trait LearnStore
{
    // This trait is used inside Store, so it can use $this->pdo and the all(), one() and execute() helpers.
    // Like in Store, every query is limited to the signed-in user's id.

    // Answers of the user's cards (one deck or all decks, at most 200).
    // Learn uses them as the wrong options in multiple-choice questions.
    public function learnAnswerPool(int $userId, ?int $deckId = null): array
    {
        $sql = 'SELECT f.answer FROM flashcards f JOIN decks d ON d.id=f.deck_id WHERE d.user_id=?';
        $params = [$userId];
        if ($deckId !== null) {
            $sql .= ' AND d.id=?';
            $params[] = $deckId;
        }
        return array_column($this->all($sql . ' ORDER BY f.id LIMIT 200', $params), 'answer');
    }

    // Ids of the user's cards (one deck or all decks), sorted by deck and then by card.
    public function learnCardIds(int $userId, ?int $deckId = null): array
    {
        $sql = 'SELECT f.id FROM flashcards f JOIN decks d ON d.id=f.deck_id WHERE d.user_id=?';
        $params = [$userId];
        if ($deckId !== null) {
            $sql .= ' AND d.id=?';
            $params[] = $deckId;
        }
        return array_map('intval', array_column($this->all($sql . ' ORDER BY d.id,f.id', $params), 'id'));
    }

    // Save a new Learn session together with its list of cards, and return the new session id.
    public function createLearnSession(int $userId, ?int $deckId, string $mode, array $cardIds, string $startedAt): int
    {
        // The mode must be "learn" or "quick", at least one card is needed, and the start time must be valid.
        if (!in_array($mode, ['learn', 'quick'], true) || !$cardIds || !self::learnTimestamp($startedAt)) {
            throw new DomainException('Choose valid cards and a Learn session goal.');
        }
        // Every card id must be a positive whole number and may appear only once.
        $ids = [];
        foreach ($cardIds as $id) {
            if (!is_int($id) || $id < 1 || isset($ids[$id])) {
                throw new DomainException('The Learn card selection is invalid.');
            }
            $ids[$id] = true;
        }
        // One transaction: the session and all its items are saved together, or nothing is saved.
        $this->pdo->beginTransaction();
        try {
            // If one deck was chosen, it must belong to this user. FOR SHARE locks the deck row,
            // so it cannot be changed or deleted until this transaction ends.
            if (
                $deckId !== null
                && !$this->one('SELECT id FROM decks WHERE id=? AND user_id=? FOR SHARE', [$deckId, $userId])
            ) {
                throw new DomainException('This deck is unavailable.');
            }
            // Check the cards in groups of 500, so one query never gets too many placeholders.
            // Every id must be a card in this user's decks (and in the chosen deck, if there is one).
            // FOR SHARE also stops these cards from being deleted until the transaction ends.
            foreach (array_chunk($cardIds, 500) as $chunk) {
                // One ? placeholder for each card id in the IN (...) list.
                $sql = 'SELECT f.id FROM flashcards f JOIN decks d ON d.id=f.deck_id WHERE d.user_id=? AND f.id IN ('
                    . implode(',', array_fill(0, count($chunk), '?'))
                    . ')';
                $params = [$userId, ...$chunk];
                if ($deckId !== null) {
                    $sql .= ' AND d.id=?';
                    $params[] = $deckId;
                }
                // Fewer rows than ids means at least one card is missing or not owned by this user.
                if (count($this->all($sql . ' FOR SHARE', $params)) !== count($chunk)) {
                    throw new DomainException('A selected card is unavailable.');
                }
            }
            // Save the session row. The scope is "deck" for one deck and "all" for all decks.
            $this->execute(
                'INSERT INTO learn_sessions(user_id,deck_id,scope,mode,total_cards,started_at) VALUES(?,?,?,?,?,?)',
                [$userId, $deckId, $deckId === null ? 'all' : 'deck', $mode, count($cardIds), $startedAt]
            );
            $sessionId = (int) $this->pdo->lastInsertId();
            // Save the cards in their order, up to 500 rows per INSERT. The "true" keeps the array keys,
            // so $position keeps counting across groups (positions start at 1).
            foreach (array_chunk(array_values($cardIds), 500, true) as $chunk) {
                $params = [];
                // original_card_id always keeps the card id; flashcard_id becomes NULL if the card is deleted later.
                foreach ($chunk as $position => $id) {
                    array_push($params, $sessionId, $id, $id, $position + 1);
                }
                $this->execute(
                    'INSERT INTO learn_session_items(session_id,original_card_id,flashcard_id,position) VALUES '
                        . implode(',', array_fill(0, count($chunk), '(?,?,?,?)')),
                    $params
                );
            }
            $this->pdo->commit();
            return $sessionId;
        } catch (Throwable $error) {
            // Undo the session and its items, then pass the error on.
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $error;
        }
    }

    /** Save the latest Learn progress. Returns false when the saved session has already moved on. */
    public function saveLearnSession(int $userId, int $sessionId, int $expectedRevision, array $summary, array $items): bool
    {
        // All checks and updates run in one transaction, so a save is either complete or not done at all.
        $this->pdo->beginTransaction();
        try {
            // Lock the session row (FOR UPDATE), so two saves of the same session run one after the other.
            // "AND user_id=?" makes sure the session belongs to this user.
            $saved = $this->one(
                'SELECT * FROM learn_sessions WHERE id=? AND user_id=? FOR UPDATE',
                [$sessionId, $userId]
            );
            // Expected revision check: every successful save adds 1 to the revision. If the database
            // no longer has the revision this request started from, another save came first (for example
            // from a second tab). Then nothing is changed and false is returned. Finished sessions stay as they are.
            if (!$saved || $saved['status'] !== 'active' || (int) $saved['revision'] !== $expectedRevision) {
                $this->pdo->commit();
                return false;
            }
            // Load and lock the saved items in their order. available_id is the card id while the card
            // still exists in one of this user's decks, otherwise NULL.
            $fixed = $this->all(
                'SELECT i.*,CASE WHEN d.id IS NOT NULL THEN f.id END available_id FROM learn_session_items i LEFT JOIN flashcards f ON f.id=i.flashcard_id LEFT JOIN decks d ON d.id=f.deck_id AND d.user_id=? WHERE i.session_id=? ORDER BY i.position FOR UPDATE',
                [$userId, $sessionId]
            );
            // The new list must have exactly as many cards as the saved session.
            if (count($items) !== count($fixed) || count($fixed) !== (int) $saved['total_cards']) {
                throw new DomainException('The Learn session selection changed.');
            }
            // The totals are calculated here from the items and later compared with the summary.
            $totals = [
                'attempts' => 0,
                'correct_attempts' => 0,
                'retries' => 0,
                'learned_count' => 0,
                'reviewed_count' => 0,
                'unavailable_count' => 0
            ];
            foreach (array_values($items) as $index => $item) {
                $old = $fixed[$index];
                // Each item must be the same card in the same position as when the session was created.
                if (
                    !is_array($item)
                    || ($item['flashcard_id'] ?? null) !== (int) $old['original_card_id']
                    || ($item['position'] ?? null) !== (int) $old['position']
                ) {
                    throw new DomainException('The Learn session selection changed.');
                }
                // Counters must be valid whole numbers and can never be lower than the saved values.
                foreach (['attempts', 'correct_count', 'written_correct', 'retries'] as $key) {
                    if (!self::learnCounter($item[$key] ?? null) || $item[$key] < (int) $old[$key]) {
                        throw new DomainException('Invalid Learn result counters.');
                    }
                }
                foreach (['learned', 'unavailable'] as $key) {
                    if (!is_bool($item[$key] ?? null)) { throw new DomainException('Invalid Learn result state.'); }
                }
                // last_correct must be present and be true, false or null.
                if (
                    !array_key_exists('last_correct', $item)
                    || ($item['last_correct'] !== null && !is_bool($item['last_correct']))
                ) {
                    throw new DomainException('Invalid Learn answer result.');
                }
                // The counters must fit together: correct answers cannot be more than attempts, written
                // correct answers cannot be more than correct answers, and every attempt after the first is a retry.
                if (
                    $item['correct_count'] > $item['attempts']
                    || $item['written_correct'] > $item['correct_count']
                    || $item['retries'] !== max(0, $item['attempts'] - 1)
                ) {
                    throw new DomainException('Invalid Learn result counters.');
                }
                // Learn rules: in Quick mode a card has at most one attempt and is never marked learned.
                // A card can only be learned after at least 2 correct answers, at least 1 of them written,
                // and only while the card is still available.
                if (
                    ($saved['mode'] === 'quick' && ($item['attempts'] > 1 || $item['learned']))
                    || (
                        $item['learned']
                        && ($item['correct_count'] < 2 || $item['written_correct'] < 1 || $item['unavailable'])
                    )
                ) {
                    throw new DomainException('The Learn completion rule was not met.');
                }
                // The card is gone from the user's decks but the item is not marked unavailable yet.
                // Code 409 lets the controller mark it and try the save one more time.
                if ($old['available_id'] === null && !$item['unavailable']) {
                    throw new DomainException('A Learn card is no longer available.', 409);
                }
                // A card that was never tried cannot have a right or wrong result.
                if ($item['attempts'] === 0 && $item['last_correct'] !== null) {
                    throw new DomainException('A card without an attempt cannot have a result.');
                }
                $totals['attempts'] += $item['attempts'];
                $totals['correct_attempts'] += $item['correct_count'];
                $totals['retries'] += $item['retries'];
                // An unavailable card never counts as learned.
                $totals['learned_count'] += (int) ($item['learned'] && !$item['unavailable']);
                $totals['reviewed_count'] += (int) ($item['attempts'] > 0);
                $totals['unavailable_count'] += (int) $item['unavailable'];
            }
            // The totals in the summary must be exactly the totals calculated from the items.
            foreach ($totals as $key => $value) {
                if (!self::learnCounter($summary[$key] ?? null) || $summary[$key] !== $value) {
                    throw new DomainException('The Learn totals do not match the answers.');
                }
            }
            // The summary must keep the saved mode, card count and start time, carry the next revision
            // number (expected revision + 1) and have a known status.
            if (
                ($summary['mode'] ?? null) !== $saved['mode']
                || ($summary['total_cards'] ?? null) !== (int) $saved['total_cards']
                || ($summary['started_at'] ?? null) !== $saved['started_at']
                || ($summary['revision'] ?? null) !== $expectedRevision + 1
                || !in_array($summary['status'] ?? null, ['active', 'completed', 'partial'], true)
            ) {
                throw new DomainException('Invalid Learn session summary.');
            }
            // An active session has no finish time. A finished session needs a valid finish time that is
            // not before the start time (both use the Y-m-d H:i:s format, so the text compares like a date).
            $finished = $summary['finished_at'] ?? null;
            if (
                ($summary['status'] === 'active' && $finished !== null)
                || (
                    $summary['status'] !== 'active'
                    && (!is_string($finished) || !self::learnTimestamp($finished) || $finished < $saved['started_at'])
                )
            ) {
                throw new DomainException('Invalid Learn session completion time.');
            }
            // "completed" is only allowed when no card is unavailable and every card is done:
            // learned in Learn mode, or answered in Quick mode.
            if (
                $summary['status'] === 'completed'
                && (
                    $totals['unavailable_count'] > 0
                    || ($saved['mode'] === 'learn' ? $totals['learned_count'] : $totals['reviewed_count'])
                        !== (int) $saved['total_cards']
                )
            ) {
                throw new DomainException('The Learn session still has unfinished cards.');
            }
            // Write only the items that really changed. true/false values are saved as 1/0.
            foreach (array_values($items) as $index => $item) {
                $old = $fixed[$index];
                $changed = false;
                foreach (['attempts', 'correct_count', 'written_correct', 'retries', 'learned', 'unavailable'] as $key) {
                    if ((int) $item[$key] !== (int) $old[$key]) { $changed = true; }
                }
                // last_correct can be null, so it is compared on its own.
                $lastCorrect = $item['last_correct'] === null ? null : (int) $item['last_correct'];
                $oldLastCorrect = $old['last_correct'] === null ? null : (int) $old['last_correct'];
                if (!$changed && $lastCorrect === $oldLastCorrect) { continue; }
                $this->execute(
                    'UPDATE learn_session_items SET attempts=?,correct_count=?,written_correct=?,retries=?,learned=?,unavailable=?,last_correct=? WHERE id=? AND session_id=?',
                    [
                        $item['attempts'],
                        $item['correct_count'],
                        $item['written_correct'],
                        $item['retries'],
                        (int) $item['learned'],
                        (int) $item['unavailable'],
                        $item['last_correct'] === null ? null : (int) $item['last_correct'],
                        (int) $fixed[$index]['id'],
                        $sessionId
                    ]
                );
            }
            // Save the new status and totals, and add 1 to the revision so an older save is refused from now on.
            $this->execute(
                'UPDATE learn_sessions SET status=?,learned_count=?,reviewed_count=?,attempts=?,correct_attempts=?,retries=?,unavailable_count=?,revision=revision+1,finished_at=? WHERE id=? AND user_id=?',
                [
                    $summary['status'],
                    $totals['learned_count'],
                    $totals['reviewed_count'],
                    $totals['attempts'],
                    $totals['correct_attempts'],
                    $totals['retries'],
                    $totals['unavailable_count'],
                    $finished,
                    $sessionId,
                    $userId
                ]
            );
            $this->pdo->commit();
            return true;
        } catch (Throwable $error) {
            // A failed check or query undoes the whole save (this also releases the locks).
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $error;
        }
    }

    // One saved Learn session with its items, for the results page.
    // Returns null when the session does not exist or belongs to another user.
    public function learnSession(int $userId, int $sessionId): ?array
    {
        // The deck title is only joined when the deck still exists and belongs to the same user.
        $session = $this->one(
            'SELECT s.*,d.title deck_title FROM learn_sessions s LEFT JOIN decks d ON d.id=s.deck_id AND d.user_id=s.user_id WHERE s.id=? AND s.user_id=?',
            [$sessionId, $userId]
        );
        if (!$session) { return null; }
        // Make sure the number fields are PHP integers.
        foreach ([
            'id',
            'user_id',
            'total_cards',
            'learned_count',
            'reviewed_count',
            'attempts',
            'correct_attempts',
            'retries',
            'unavailable_count',
            'revision'
        ] as $key) {
            $session[$key] = (int) $session[$key];
        }
        // deck_id is null for an "all decks" session or when the deck was deleted.
        $session['deck_id'] = $session['deck_id'] === null ? null : (int) $session['deck_id'];
        // Items in their saved order. LEFT JOIN keeps items whose card or deck is gone (their text is then NULL).
        $items = $this->all(
            'SELECT i.*,f.question,f.answer,f.explanation,d.title deck_title FROM learn_session_items i LEFT JOIN flashcards f ON f.id=i.flashcard_id LEFT JOIN decks d ON d.id=f.deck_id AND d.user_id=? WHERE i.session_id=? ORDER BY i.position',
            [$userId, $sessionId]
        );
        // &$item changes each item directly inside $items.
        foreach ($items as &$item) {
            // Use the original card id, which is kept even after the card is deleted.
            $item['flashcard_id'] = (int) $item['original_card_id'];
            foreach (['id', 'session_id', 'position', 'attempts', 'correct_count', 'written_correct', 'retries'] as $key) {
                $item[$key] = (int) $item[$key];
            }
            // A card is unavailable if it was saved that way, or if the card or its deck is gone now.
            $item['unavailable'] = (bool) $item['unavailable']
                || $item['question'] === null
                || $item['deck_title'] === null;
            $item['learned'] = (bool) $item['learned'];
            $item['last_correct'] = $item['last_correct'] === null ? null : (bool) $item['last_correct'];
            // Do not show the text of an unavailable card.
            if ($item['unavailable']) {
                $item['question'] = null;
                $item['answer'] = null;
                $item['explanation'] = null;
            }
        }
        // Remove the reference, so later code cannot change the last item by mistake.
        unset($item);
        $session['items'] = $items;
        // How many cards are unavailable right now.
        $session['unavailable_now'] = count(array_filter($items, static fn($item) => $item['unavailable']));
        return $session;
    }

    // The user's latest Learn sessions, newest first.
    public function recentLearnSessions(int $userId, int $limit = 5): array
    {
        // $limit is forced to a whole number from 1 to 20, so it is safe to add it directly to the SQL text.
        $limit = max(1, min(20, $limit));
        return $this->all(
            'SELECT s.*,d.title deck_title FROM learn_sessions s LEFT JOIN decks d ON d.id=s.deck_id AND d.user_id=s.user_id WHERE s.user_id=? ORDER BY s.started_at DESC,s.id DESC LIMIT ' . $limit,
            [$userId]
        );
    }

    // A valid counter is a whole number from 0 to 4294967295 (the largest MySQL INT UNSIGNED value).
    private static function learnCounter(mixed $value): bool
    {
        return is_int($value) && $value >= 0 && $value <= 4294967295;
    }

    // True only for an exact, real "Y-m-d H:i:s" date and time. Formatting the parsed date again and
    // comparing it rejects dates that PHP would quietly move, such as 2026-02-30.
    private static function learnTimestamp(string $value): bool
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value);
        return $date !== false && $date->format('Y-m-d H:i:s') === $value;
    }
}
