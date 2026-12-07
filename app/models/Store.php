<?php
declare(strict_types=1);
namespace App\Models;

use App\Services\Scheduler;
use DateInterval;
use DateTimeImmutable;
use DomainException;
use PDO;
use Throwable;

/** Database queries for accounts, login limits, decks, flashcards, reviews and statistics. */
final class Store
{
    // The Learn session queries come from the LearnStore trait (LearnStore.php).
    use LearnStore;

    // Methods that work with decks, cards, reviews or Learn sessions always receive the signed-in
    // user's id and check it in SQL (user_id=?). So even if someone changes an id in a URL or form,
    // they cannot see or change another user's data.

    public function __construct(private PDO $pdo) {}

    // Small helpers. Every query is a prepared statement: values are sent separately as ? parameters,
    // so user input is never pasted into the SQL text (protection against SQL injection).
    private function all(string $sql, array $params = []): array
    {
        $s = $this->pdo->prepare($sql);
        $s->execute($params);
        return $s->fetchAll();
    }

    // First row of the result, or null when nothing was found.
    private function one(string $sql, array $params = []): ?array
    {
        return $this->all($sql, $params)[0] ?? null;
    }

    private function execute(string $sql, array $params = []): void
    {
        $s = $this->pdo->prepare($sql);
        $s->execute($params);
    }

    public function user(int $id): ?array
    {
        return $this->one('SELECT * FROM users WHERE id=?', [$id]);
    }

    // Emails are compared without caring about upper or lower case.
    public function userByEmail(string $email): ?array
    {
        return $this->one('SELECT * FROM users WHERE LOWER(email)=LOWER(?)', [$email]);
    }

    public function createUser(string $name, string $email, string $password): int
    {
        // Only a secure hash of the password is stored, never the password itself.
        $this->execute(
            'INSERT INTO users(full_name,email,password_hash,created_at,updated_at) VALUES(?,?,?,?,?)',
            [$name, $email, password_hash($password, PASSWORD_DEFAULT), utc_now(), utc_now()]
        );
        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(int $id, string $name, string $email): void
    {
        $this->execute(
            'UPDATE users SET full_name=?,email=?,updated_at=? WHERE id=?',
            [$name, $email, utc_now(), $id]
        );
    }

    public function updatePassword(int $id, string $password): void
    {
        $this->execute(
            'UPDATE users SET password_hash=?,updated_at=? WHERE id=?',
            [password_hash($password, PASSWORD_DEFAULT), utc_now(), $id]
        );
    }

    // Failed logins are counted twice: once for the email and once for the IP address.
    // Both are stored as SHA-256 hashes, so the login_attempts table does not keep the raw email or IP.
    private function loginKeys(string $email, string $ip): array
    {
        return [hash('sha256', 'email:' . strtolower($email)), hash('sha256', 'ip:' . $ip)];
    }

    // Brute-force protection: true when the email or the IP has 10 or more failed logins
    // in the last 15 minutes (900 seconds).
    public function throttled(string $email, string $ip): bool
    {
        // First clean up attempts that are older than 15 minutes.
        $this->execute('DELETE FROM login_attempts WHERE attempted_at<?', [time() - 900]);
        foreach ($this->loginKeys($email, $ip) as $key) {
            $count = (int) ($this->one(
                'SELECT COUNT(*) AS n FROM login_attempts WHERE identifier=? AND attempted_at>=?',
                [$key, time() - 900]
            )['n'] ?? 0);
            if ($count >= 10) { return true; }
        }
        return false;
    }

    // Save one failed attempt for the email key and one for the IP key.
    public function loginFailure(string $email, string $ip): void
    {
        foreach ($this->loginKeys($email, $ip) as $key) {
            $this->execute('INSERT INTO login_attempts(identifier,attempted_at) VALUES(?,?)', [$key, time()]);
        }
    }

    // After a successful login, forget the failed attempts for this email (the IP attempts stay).
    public function clearLoginFailures(string $email): void
    {
        $this->execute(
            'DELETE FROM login_attempts WHERE identifier=?',
            [hash('sha256', 'email:' . strtolower($email))]
        );
    }

    // All decks of the user, with the number of cards, cards due now and "mastered" cards
    // (cards in the review state with an interval of 21 days or more).
    public function decks(int $userId, string $query = '', string $subject = ''): array
    {
        // LEFT JOIN keeps empty decks in the list. Progress rows are joined only when they belong
        // to the deck owner (p.user_id=d.user_id), and WHERE d.user_id=? keeps other users' decks out.
        $sql = "SELECT d.*, COUNT(f.id) card_count, COALESCE(SUM(CASE WHEN p.due_at<=? THEN 1 ELSE 0 END),0) due_count,
         COALESCE(SUM(CASE WHEN p.review_state='review' AND p.interval_days>=21 THEN 1 ELSE 0 END),0) mastered_count
         FROM decks d LEFT JOIN flashcards f ON f.deck_id=d.id LEFT JOIN card_progress p ON p.flashcard_id=f.id AND p.user_id=d.user_id WHERE d.user_id=?";
        $params = [utc_now(), $userId];
        if ($query !== '') {
            // like_term() escapes % and _ (with !), so the search text is matched as plain text
            // anywhere in the title or subject.
            $sql .= " AND (d.title LIKE ? ESCAPE '!' OR d.subject LIKE ? ESCAPE '!')";
            $params[] = like_term($query);
            $params[] = like_term($query);
        }
        if ($subject !== '') {
            $sql .= ' AND d.subject=?';
            $params[] = $subject;
        }
        // Most recently updated decks first.
        $sql .= ' GROUP BY d.id,d.user_id,d.title,d.description,d.subject,d.color,d.created_at,d.updated_at ORDER BY d.updated_at DESC,d.id DESC';
        // Add a progress percentage to each deck: mastered cards out of all cards (0 for an empty deck).
        return array_map(static function ($d) {
            $d['progress'] = (int) $d['card_count']
                ? (int) round(100 * (int) $d['mastered_count'] / (int) $d['card_count'])
                : 0;
            return $d;
        }, $this->all($sql, $params));
    }

    // The user's different deck subjects (empty subjects skipped), sorted A to Z.
    public function subjects(int $userId): array
    {
        return array_column(
            $this->all(
                "SELECT DISTINCT subject FROM decks WHERE user_id=? AND subject<>'' ORDER BY subject",
                [$userId]
            ),
            'subject'
        );
    }

    // One deck with the same counters as decks(). Returns null when the deck does not exist
    // or belongs to another user (d.id=? AND d.user_id=?).
    public function deck(int $id, int $userId): ?array
    {
        $d = $this->one(
            "SELECT d.*,COUNT(f.id) card_count,COALESCE(SUM(CASE WHEN p.due_at<=? THEN 1 ELSE 0 END),0) due_count,COALESCE(SUM(CASE WHEN p.review_state='review' AND p.interval_days>=21 THEN 1 ELSE 0 END),0) mastered_count FROM decks d LEFT JOIN flashcards f ON f.deck_id=d.id LEFT JOIN card_progress p ON p.flashcard_id=f.id AND p.user_id=d.user_id WHERE d.id=? AND d.user_id=? GROUP BY d.id,d.user_id,d.title,d.description,d.subject,d.color,d.created_at,d.updated_at",
            [utc_now(), $id, $userId]
        );
        if ($d) {
            $d['progress'] = $d['card_count'] ? (int) round(100 * $d['mastered_count'] / $d['card_count']) : 0;
        }
        return $d;
    }

    // Create a new deck owned by this user and return its id.
    public function createDeck(int $userId, array $data): int
    {
        $this->execute(
            'INSERT INTO decks(user_id,title,description,subject,color,created_at,updated_at) VALUES(?,?,?,?,?,?,?)',
            [$userId, $data['title'], $data['description'], $data['subject'], $data['color'], utc_now(), utc_now()]
        );
        return (int) $this->pdo->lastInsertId();
    }

    // "AND user_id=?" means the update only happens when the deck belongs to this user.
    public function updateDeck(int $id, int $userId, array $data): void
    {
        $this->execute(
            'UPDATE decks SET title=?,description=?,subject=?,color=?,updated_at=? WHERE id=? AND user_id=?',
            [$data['title'], $data['description'], $data['subject'], $data['color'], utc_now(), $id, $userId]
        );
    }

    // Delete the deck only if the user owns it. The database then also deletes its flashcards,
    // their progress and their review history (ON DELETE CASCADE).
    public function deleteDeck(int $id, int $userId): void
    {
        $this->execute('DELETE FROM decks WHERE id=? AND user_id=?', [$id, $userId]);
    }

    // Cards of one deck with their study progress. The join with decks and d.user_id=?
    // makes sure the deck belongs to this user.
    public function cards(int $deckId, int $userId, string $query = ''): array
    {
        $sql = 'SELECT f.*,p.review_state,p.due_at,p.total_reviews,p.interval_days FROM flashcards f JOIN decks d ON d.id=f.deck_id JOIN card_progress p ON p.flashcard_id=f.id AND p.user_id=d.user_id WHERE f.deck_id=? AND d.user_id=?';
        $params = [$deckId, $userId];
        if ($query !== '') {
            // Optional search in the question and answer text.
            $sql .= " AND (f.question LIKE ? ESCAPE '!' OR f.answer LIKE ? ESCAPE '!')";
            $params[] = like_term($query);
            $params[] = like_term($query);
        }
        // Newest cards first.
        return $this->all($sql . ' ORDER BY f.id DESC', $params);
    }

    // One card with its deck title and all progress fields. Returns null when the card
    // does not exist or is in another user's deck.
    public function card(int $id, int $userId): ?array
    {
        return $this->one(
            'SELECT f.*,d.title deck_title,p.review_state,p.due_at,p.interval_days,p.ease_factor,p.repetition_count,p.total_reviews,p.last_rating,p.last_reviewed_at FROM flashcards f JOIN decks d ON d.id=f.deck_id JOIN card_progress p ON p.flashcard_id=f.id AND p.user_id=d.user_id WHERE f.id=? AND d.user_id=?',
            [$id, $userId]
        );
    }

    public function createCard(int $deckId, int $userId, array $data): int
    {
        // Ownership check: the deck must exist and belong to this user.
        if (!$this->deck($deckId, $userId)) { throw new DomainException('Deck unavailable.'); }
        // importCards() already opens one transaction for many cards. In that case this method
        // joins it instead of starting its own.
        $ownTransaction = !$this->pdo->inTransaction();
        if ($ownTransaction) { $this->pdo->beginTransaction(); }
        try {
            // Three writes that must succeed together: the card, its progress row (due right away)
            // and the deck's "last updated" time.
            $this->execute(
                'INSERT INTO flashcards(deck_id,question,answer,explanation,created_at,updated_at) VALUES(?,?,?,?,?,?)',
                [$deckId, $data['question'], $data['answer'], $data['explanation'], utc_now(), utc_now()]
            );
            $id = (int) $this->pdo->lastInsertId();
            $this->execute(
                'INSERT INTO card_progress(user_id,flashcard_id,due_at) VALUES(?,?,?)',
                [$userId, $id, utc_now()]
            );
            $this->execute(
                'UPDATE decks SET updated_at=? WHERE id=? AND user_id=?',
                [utc_now(), $deckId, $userId]
            );
            if ($ownTransaction) { $this->pdo->commit(); }
            return $id;
        } catch (Throwable $e) {
            // Roll back only our own transaction; during an import, importCards() rolls back everything.
            if ($ownTransaction && $this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        }
    }

    public function updateCard(int $id, int $userId, array $data): void
    {
        // card() returns null for a missing card or a card of another user, so nothing is changed.
        $card = $this->card($id, $userId);
        if (!$card) { return; }
        // Update the card and the deck's "last updated" time together, or not at all.
        $this->pdo->beginTransaction();
        try {
            // The subquery limits the update to cards that are in this user's decks.
            $this->execute(
                'UPDATE flashcards SET question=?,answer=?,explanation=?,updated_at=? WHERE id=? AND deck_id IN(SELECT id FROM decks WHERE user_id=?)',
                [$data['question'], $data['answer'], $data['explanation'], utc_now(), $id, $userId]
            );
            $this->execute(
                'UPDATE decks SET updated_at=? WHERE id=? AND user_id=?',
                [utc_now(), $card['deck_id'], $userId]
            );
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    public function deleteCard(int $id, int $userId): void
    {
        // Stop quietly if the card is missing or belongs to another user.
        $card = $this->card($id, $userId);
        if (!$card) { return; }
        $this->pdo->beginTransaction();
        try {
            // Delete only a card from this user's decks. Its progress and review history are
            // deleted by the database (ON DELETE CASCADE).
            $this->execute(
                'DELETE FROM flashcards WHERE id=? AND deck_id IN(SELECT id FROM decks WHERE user_id=?)',
                [$id, $userId]
            );
            $this->execute(
                'UPDATE decks SET updated_at=? WHERE id=? AND user_id=?',
                [utc_now(), $card['deck_id'], $userId]
            );
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Import many cards in one transaction: if one row fails, none of the rows are saved.
    public function importCards(int $deckId, int $userId, array $rows): int
    {
        if (!$this->deck($deckId, $userId)) { throw new DomainException('Deck unavailable.'); }
        $this->pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $this->createCard($deckId, $userId, $row);
            }
            $this->pdo->commit();
            return count($rows);
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    // Card ids for a study session (at most 200). "due" mode only takes cards whose due time
    // has come; "practice" mode takes all cards.
    public function studyCards(int $userId, ?int $deckId, string $mode): array
    {
        if (!in_array($mode, ['due', 'practice'], true)) {
            throw new DomainException('Choose due review or intentional practice.');
        }
        // Only cards from this user's decks.
        $sql = 'SELECT f.id FROM flashcards f JOIN decks d ON d.id=f.deck_id JOIN card_progress p ON p.flashcard_id=f.id AND p.user_id=d.user_id WHERE d.user_id=?';
        $params = [$userId];
        // Optional: study only one deck.
        if ($deckId) {
            $sql .= ' AND d.id=?';
            $params[] = $deckId;
        }
        if ($mode === 'due') {
            $sql .= ' AND p.due_at<=?';
            $params[] = utc_now();
        }
        // Cards that became due first come first.
        return array_map('intval', array_column($this->all($sql . ' ORDER BY p.due_at,f.id LIMIT 200', $params), 'id'));
    }

    /** Save one rating for a card. Returns false when this exact submission was already saved before. */
    public function review(int $userId, int $cardId, string $rating, bool $practice, string $submissionKey): bool
    {
        if (!in_array($rating, Scheduler::RATINGS, true)) {
            throw new DomainException('Choose a valid review rating.');
        }
        // The submission key is the one-time nonce of the study form: 1 to 64 letters, digits, "_" or "-".
        if ($submissionKey === '' || strlen($submissionKey) > 64 || !preg_match('/^[A-Za-z0-9_-]+$/D', $submissionKey)) {
            throw new DomainException('This review could not be verified. Start a new session.');
        }
        // One transaction: the new schedule and the history row are saved together, or not at all.
        $this->pdo->beginTransaction();
        try {
            // SELECT ... FOR UPDATE locks this user's progress row for the card until commit or rollback.
            // A second request for the same card (for example a double click) has to wait here.
            // The lock is taken before any normal read, so with InnoDB REPEATABLE READ the reads below
            // see data that another request has just committed.
            $this->one(
                'SELECT flashcard_id FROM card_progress WHERE flashcard_id=? AND user_id=? FOR UPDATE',
                [$cardId, $userId]
            );
            // submission_key is UNIQUE in review_history. If the key is already there,
            // this answer was saved before.
            $existing = $this->one(
                'SELECT user_id,flashcard_id FROM review_history WHERE submission_key=?',
                [$submissionKey]
            );
            if ($existing) {
                // The saved key must be for the same user and card; otherwise refuse it.
                if ((int) $existing['user_id'] !== $userId || (int) $existing['flashcard_id'] !== $cardId) {
                    throw new DomainException('This review submission belongs to a different card or account.');
                }
                // Same answer sent twice: save nothing new and return false.
                $this->pdo->commit();
                return false;
            }
            // Read the card inside the transaction; card() also checks that it belongs to this user.
            $card = $this->card($cardId, $userId);
            if (!$card) { throw new DomainException('This card is no longer available.'); }
            // In due mode, a card that is not due yet is refused (it was probably already reviewed).
            if (!$practice && $card['due_at'] > utc_now()) {
                throw new DomainException('This card is already scheduled for later. Start a new session.');
            }
            // Practice keeps the schedule as it is; a due review asks the Scheduler for the next due date.
            $next = $practice ? $card : (new Scheduler())->schedule($card, $rating);
            if (!$practice) {
                $this->execute(
                    'UPDATE card_progress SET review_state=?,due_at=?,interval_days=?,ease_factor=?,repetition_count=?,total_reviews=?,last_rating=?,last_reviewed_at=? WHERE flashcard_id=? AND user_id=?',
                    [
                        $next['review_state'],
                        $next['due_at'],
                        $next['interval_days'],
                        $next['ease_factor'],
                        $next['repetition_count'],
                        $next['total_reviews'],
                        $next['last_rating'],
                        $next['last_reviewed_at'],
                        $cardId,
                        $userId
                    ]
                );
            } elseif (!in_array($rating, Scheduler::RATINGS, true)) {
                // Practice answers: the rating was already checked at the top, this is a second safety check.
                throw new DomainException('Choose a valid review rating.');
            }
            // Every answer (due or practice) is written to the history with its submission key.
            // If the same key were ever inserted twice, the UNIQUE index would make the INSERT fail
            // and the catch block below would undo the whole review.
            $this->execute(
                'INSERT INTO review_history(user_id,flashcard_id,rating,interval_before,interval_after,reviewed_at,is_practice,submission_key) VALUES(?,?,?,?,?,?,?,?)',
                [
                    $userId,
                    $cardId,
                    $rating,
                    $card['interval_days'],
                    $next['interval_days'],
                    utc_now(),
                    (int) $practice,
                    $submissionKey
                ]
            );
            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            // Undo everything from this review (this also releases the row lock) and pass the error on.
            if ($this->pdo->inTransaction()) { $this->pdo->rollBack(); }
            throw $e;
        }
    }

    // Summary numbers for the dashboard and study pages: totals, today's work and day streaks.
    public function stats(int $userId): array
    {
        $decks = $this->decks($userId);
        // Total reviews, and how many different cards were reviewed today.
        // Dates are stored in UTC, so the first 10 characters of a DATETIME (Y-m-d) are the day.
        $summary = $this->one(
            'SELECT COUNT(*) reviews,COUNT(DISTINCT CASE WHEN substr(reviewed_at,1,10)=? THEN flashcard_id END) today_cards FROM review_history WHERE user_id=?',
            [gmdate('Y-m-d'), $userId]
        );
        // Cards reviewed today that are now scheduled for a later time.
        $todayScheduled = (int) ($this->one(
            'SELECT COUNT(*) n FROM card_progress WHERE user_id=? AND substr(last_reviewed_at,1,10)=? AND due_at>?',
            [$userId, gmdate('Y-m-d'), utc_now()]
        )['n'] ?? 0);
        // Every different day with at least one review, oldest first.
        $days = array_column(
            $this->all(
                'SELECT DISTINCT substr(reviewed_at,1,10) review_date FROM review_history WHERE user_id=? ORDER BY review_date',
                [$userId]
            ),
            'review_date'
        );
        // Longest streak: go through the days in order and count days that directly follow the previous one.
        $longest = 0;
        $run = 0;
        $previous = null;
        foreach ($days as $day) {
            $run = $previous !== null && (new DateTimeImmutable($previous))->modify('+1 day')->format('Y-m-d') === $day
                ? $run + 1
                : 1;
            $longest = max($longest, $run);
            $previous = $day;
        }
        // Current streak: count back day by day. If there is no review today yet, start from
        // yesterday, so the streak is not shown as broken before the user studies today.
        $current = 0;
        $cursor = new DateTimeImmutable('today');
        $set = array_fill_keys($days, true);
        if (!isset($set[$cursor->format('Y-m-d')])) { $cursor = $cursor->modify('-1 day'); }
        while (isset($set[$cursor->format('Y-m-d')])) {
            $current++;
            $cursor = $cursor->modify('-1 day');
        }
        return [
            'decks' => count($decks),
            'cards' => array_sum(array_column($decks, 'card_count')),
            'due' => array_sum(array_column($decks, 'due_count')),
            'reviews' => (int) $summary['reviews'],
            'today_cards' => (int) $summary['today_cards'],
            'today_scheduled' => $todayScheduled,
            'current_streak' => $current,
            'longest_streak' => $longest
        ];
    }

    // Number of reviews on each of the last 14 days (today included). Days without reviews get 0.
    public function daily(int $userId): array
    {
        $start = (new DateTimeImmutable('today'))->modify('-13 days');
        $rows = $this->all(
            'SELECT substr(reviewed_at,1,10) review_date,COUNT(*) n FROM review_history WHERE user_id=? AND reviewed_at>=? GROUP BY substr(reviewed_at,1,10)',
            [$userId, $start->format('Y-m-d H:i:s')]
        );
        // Turn the rows into a "date => count" lookup.
        $map = array_column($rows, 'n', 'review_date');
        $daily = [];
        for ($i = 0; $i < 14; $i++) {
            $d = $start->add(new DateInterval('P' . $i . 'D'));
            $daily[] = [
                'date' => $d->format('Y-m-d'),
                'label' => $d->format('D'),
                'count' => (int) ($map[$d->format('Y-m-d')] ?? 0)
            ];
        }
        return $daily;
    }

    // How many times the user picked each rating (again, hard, good, easy). Unused ratings count as 0.
    public function ratings(int $userId): array
    {
        return array_replace(
            array_fill_keys(Scheduler::RATINGS, 0),
            array_map(
                'intval',
                array_column(
                    $this->all(
                        'SELECT rating,COUNT(*) n FROM review_history WHERE user_id=? GROUP BY rating',
                        [$userId]
                    ),
                    'n',
                    'rating'
                )
            )
        );
    }

    // The 12 most recent reviews with the card question and deck title.
    // Both the review (h.user_id) and the deck (d.user_id) must belong to this user.
    public function activity(int $userId): array
    {
        return $this->all(
            'SELECT h.rating,h.reviewed_at,h.is_practice,f.question,d.title deck_title FROM review_history h JOIN flashcards f ON f.id=h.flashcard_id JOIN decks d ON d.id=f.deck_id WHERE h.user_id=? AND d.user_id=? ORDER BY h.reviewed_at DESC,h.id DESC LIMIT 12',
            [$userId, $userId]
        );
    }

    // Search the question and answer of all the user's cards (up to 100 results).
    // An empty search returns an empty list without running a query.
    public function searchCards(int $userId, string $query): array
    {
        return $query === ''
            ? []
            : $this->all(
                "SELECT f.*,d.title deck_title FROM flashcards f JOIN decks d ON d.id=f.deck_id WHERE d.user_id=? AND (f.question LIKE ? ESCAPE '!' OR f.answer LIKE ? ESCAPE '!') ORDER BY d.title,f.id LIMIT 100",
                [$userId, like_term($query), like_term($query)]
            );
    }
}
