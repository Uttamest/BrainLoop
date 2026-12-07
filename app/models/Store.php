<?php

declare(strict_types=1);

namespace App\Models;

use App\Services\Scheduler;
use DateTimeImmutable;
use DateTimeZone;
use DomainException;
use PDO;
use Throwable;

final class Store
{
    private const LOGIN_WINDOW = 900;
    private const MAX_LOGIN_ATTEMPTS = 10;
    private const MASTERED_INTERVAL = 21;
    private const STUDY_LIMIT = 200;
    private const ACTIVITY_LIMIT = 12;
    private const SEARCH_LIMIT = 100;
    private const STATISTICS_DAYS = 14;

    private const VALID_RATINGS = [
        'again',
        'hard',
        'good',
        'easy',
    ];

    public function __construct(
        private PDO $pdo
    ) {}

    // =========================================================
    // DATABASE HELPERS
    // =========================================================

    private function all(
        string $sql,
        array $params = []
    ): array {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function one(
        string $sql,
        array $params = []
    ): ?array {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);

        $result = $statement->fetch(PDO::FETCH_ASSOC);

        return $result === false ? null : $result;
    }

    private function execute(
        string $sql,
        array $params = []
    ): void {
        $statement = $this->pdo->prepare($sql);
        $statement->execute($params);
    }

    private function transaction(callable $callback): mixed
    {
        $ownsTransaction = !$this->pdo->inTransaction();

        if ($ownsTransaction) {
            $this->pdo->beginTransaction();
        }

        try {
            $result = $callback();

            if ($ownsTransaction) {
                $this->pdo->commit();
            }

            return $result;
        } catch (Throwable $exception) {
            if ($ownsTransaction && $this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            throw $exception;
        }
    }

    private function today(): DateTimeImmutable
    {
        return new DateTimeImmutable(
            'today',
            new DateTimeZone('UTC')
        );
    }

    private function touchDeck(int $deckId, int $userId): void
    {
        $this->execute(
            'UPDATE decks
             SET updated_at = ?
             WHERE id = ? AND user_id = ?',
            [utc_now(), $deckId, $userId]
        );
    }

    // =========================================================
    // USER ACCOUNT MANAGEMENT
    // =========================================================

    public function user(int $id): ?array
    {
        return $this->one(
            'SELECT * FROM users WHERE id = ?',
            [$id]
        );
    }

    public function userByEmail(string $email): ?array
    {
        return $this->one(
            'SELECT * FROM users
             WHERE LOWER(email) = LOWER(?)',
            [trim($email)]
        );
    }

    public function createUser(
        string $name,
        string $email,
        string $password
    ): int {
        $now = utc_now();

        $this->execute(
            'INSERT INTO users (
                full_name,
                email,
                password_hash,
                created_at,
                updated_at
             ) VALUES (?, ?, ?, ?, ?)',
            [
                trim($name),
                trim($email),
                password_hash($password, PASSWORD_DEFAULT),
                $now,
                $now,
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function updateProfile(
        int $id,
        string $name,
        string $email
    ): void {
        $this->execute(
            'UPDATE users
             SET full_name = ?,
                 email = ?,
                 updated_at = ?
             WHERE id = ?',
            [
                trim($name),
                trim($email),
                utc_now(),
                $id,
            ]
        );
    }

    public function updatePassword(
        int $id,
        string $password
    ): void {
        $this->execute(
            'UPDATE users
             SET password_hash = ?,
                 updated_at = ?
             WHERE id = ?',
            [
                password_hash($password, PASSWORD_DEFAULT),
                utc_now(),
                $id,
            ]
        );
    }

    // =========================================================
    // LOGIN SECURITY AND RATE LIMITING
    // =========================================================

    private function emailKey(string $email): string
    {
        return hash(
            'sha256',
            'email:' . strtolower(trim($email))
        );
    }

    private function loginKeys(
        string $email,
        string $ip
    ): array {
        return [
            $this->emailKey($email),
            hash('sha256', 'ip:' . $ip),
        ];
    }

    public function throttled(
        string $email,
        string $ip
    ): bool {
        $cutoff = time() - self::LOGIN_WINDOW;

        $this->execute(
            'DELETE FROM login_attempts
             WHERE attempted_at < ?',
            [$cutoff]
        );

        foreach ($this->loginKeys($email, $ip) as $key) {
            $result = $this->one(
                'SELECT COUNT(*) AS n
                 FROM login_attempts
                 WHERE identifier = ?
                   AND attempted_at >= ?',
                [$key, $cutoff]
            );

            $count = (int) ($result['n'] ?? 0);

            if ($count >= self::MAX_LOGIN_ATTEMPTS) {
                return true;
            }
        }

        return false;
    }

    public function loginFailure(
        string $email,
        string $ip
    ): void {
        $this->transaction(function () use ($email, $ip): void {
            $now = time();

            foreach ($this->loginKeys($email, $ip) as $key) {
                $this->execute(
                    'INSERT INTO login_attempts (
                        identifier,
                        attempted_at
                     ) VALUES (?, ?)',
                    [$key, $now]
                );
            }
        });
    }

    public function clearLoginFailures(string $email): void
    {
        $this->execute(
            'DELETE FROM login_attempts
             WHERE identifier = ?',
            [$this->emailKey($email)]
        );
    }

    // =========================================================
    // DECK MANAGEMENT
    // =========================================================

    private function deckSelect(): string
    {
        return "
            SELECT
                d.*,
                COUNT(f.id) AS card_count,
                COALESCE(
                    SUM(
                        CASE
                            WHEN p.due_at <= ? THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS due_count,
                COALESCE(
                    SUM(
                        CASE
                            WHEN p.review_state = 'review'
                             AND p.interval_days >= ?
                            THEN 1
                            ELSE 0
                        END
                    ), 0
                ) AS mastered_count
            FROM decks d
            LEFT JOIN flashcards f
                ON f.deck_id = d.id
            LEFT JOIN card_progress p
                ON p.flashcard_id = f.id
               AND p.user_id = d.user_id
        ";
    }

    private function deckGroupBy(): string
    {
        return '
            GROUP BY
                d.id,
                d.user_id,
                d.title,
                d.description,
                d.subject,
                d.color,
                d.created_at,
                d.updated_at
        ';
    }

    private function formatDeck(array $deck): array
    {
        $deck['card_count'] = (int) $deck['card_count'];
        $deck['due_count'] = (int) $deck['due_count'];
        $deck['mastered_count'] = (int) $deck['mastered_count'];

        $deck['progress'] = $deck['card_count'] > 0
            ? (int) round(
                100 * $deck['mastered_count'] / $deck['card_count']
            )
            : 0;

        return $deck;
    }

    public function decks(
        int $userId,
        string $query = '',
        string $subject = ''
    ): array {
        $sql = $this->deckSelect() . '
            WHERE d.user_id = ?
        ';

        $params = [
            utc_now(),
            self::MASTERED_INTERVAL,
            $userId,
        ];

        $query = trim($query);
        $subject = trim($subject);

        if ($query !== '') {
            $sql .= "
                AND (
                    d.title LIKE ? ESCAPE '!'
                    OR d.subject LIKE ? ESCAPE '!'
                )
            ";

            $params[] = like_term($query);
            $params[] = like_term($query);
        }

        if ($subject !== '') {
            $sql .= ' AND d.subject = ?';
            $params[] = $subject;
        }

        $sql .= $this->deckGroupBy();
        $sql .= ' ORDER BY d.updated_at DESC, d.id DESC';

        return array_map(
            fn(array $deck): array => $this->formatDeck($deck),
            $this->all($sql, $params)
        );
    }

    public function subjects(int $userId): array
    {
        return array_column(
            $this->all(
                "SELECT DISTINCT subject
                 FROM decks
                 WHERE user_id = ?
                   AND subject <> ''
                 ORDER BY subject",
                [$userId]
            ),
            'subject'
        );
    }

    public function deck(
        int $id,
        int $userId
    ): ?array {
        $sql = $this->deckSelect()
            . ' WHERE d.id = ? AND d.user_id = ?'
            . $this->deckGroupBy();

        $deck = $this->one(
            $sql,
            [
                utc_now(),
                self::MASTERED_INTERVAL,
                $id,
                $userId,
            ]
        );

        return $deck === null
            ? null
            : $this->formatDeck($deck);
    }

    public function createDeck(
        int $userId,
        array $data
    ): int {
        $now = utc_now();

        $this->execute(
            'INSERT INTO decks (
                user_id,
                title,
                description,
                subject,
                color,
                created_at,
                updated_at
             ) VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $userId,
                $data['title'],
                $data['description'],
                $data['subject'],
                $data['color'],
                $now,
                $now,
            ]
        );

        return (int) $this->pdo->lastInsertId();
    }

    public function updateDeck(
        int $id,
        int $userId,
        array $data
    ): void {
        $this->execute(
            'UPDATE decks
             SET title = ?,
                 description = ?,
                 subject = ?,
                 color = ?,
                 updated_at = ?
             WHERE id = ? AND user_id = ?',
            [
                $data['title'],
                $data['description'],
                $data['subject'],
                $data['color'],
                utc_now(),
                $id,
                $userId,
            ]
        );
    }

    public function deleteDeck(
        int $id,
        int $userId
    ): void {
        $this->execute(
            'DELETE FROM decks
             WHERE id = ? AND user_id = ?',
            [$id, $userId]
        );
    }

    // =========================================================
    // FLASHCARD MANAGEMENT
    // =========================================================

    public function cards(
        int $deckId,
        int $userId,
        string $query = ''
    ): array {
        $sql = '
            SELECT
                f.*,
                p.review_state,
                p.due_at,
                p.total_reviews,
                p.interval_days
            FROM flashcards f
            INNER JOIN decks d
                ON d.id = f.deck_id
            INNER JOIN card_progress p
                ON p.flashcard_id = f.id
               AND p.user_id = d.user_id
            WHERE f.deck_id = ?
              AND d.user_id = ?
        ';

        $params = [$deckId, $userId];
        $query = trim($query);

        if ($query !== '') {
            $sql .= "
                AND (
                    f.question LIKE ? ESCAPE '!'
                    OR f.answer LIKE ? ESCAPE '!'
                )
            ";

            $params[] = like_term($query);
            $params[] = like_term($query);
        }

        return $this->all(
            $sql . ' ORDER BY f.id DESC',
            $params
        );
    }

    public function card(
        int $id,
        int $userId
    ): ?array {
        return $this->fetchCard($id, $userId);
    }

    private function fetchCard(
        int $id,
        int $userId,
        bool $forUpdate = false
    ): ?array {
        return $this->one(
            'SELECT
                f.*,
                d.title AS deck_title,
                p.review_state,
                p.due_at,
                p.interval_days,
                p.ease_factor,
                p.repetition_count,
                p.total_reviews,
                p.last_rating,
                p.last_reviewed_at
             FROM flashcards f
             INNER JOIN decks d
                ON d.id = f.deck_id
             INNER JOIN card_progress p
                ON p.flashcard_id = f.id
               AND p.user_id = d.user_id
             WHERE f.id = ?
               AND d.user_id = ?' . ($forUpdate ? ' FOR UPDATE' : ''),
            [$id, $userId]
        );
    }

    private function assertDeckOwnership(
        int $deckId,
        int $userId
    ): void {
        $deck = $this->one(
            'SELECT id FROM decks
             WHERE id = ? AND user_id = ?',
            [$deckId, $userId]
        );

        if ($deck === null) {
            throw new DomainException('Deck unavailable.');
        }
    }

    private function insertCard(
        int $deckId,
        int $userId,
        array $data
    ): int {
        $now = utc_now();

        $this->execute(
            'INSERT INTO flashcards (
                deck_id,
                question,
                answer,
                explanation,
                created_at,
                updated_at
             ) VALUES (?, ?, ?, ?, ?, ?)',
            [
                $deckId,
                $data['question'],
                $data['answer'],
                $data['explanation'],
                $now,
                $now,
            ]
        );

        $cardId = (int) $this->pdo->lastInsertId();

        $this->execute(
            'INSERT INTO card_progress (
                user_id,
                flashcard_id,
                due_at
             ) VALUES (?, ?, ?)',
            [$userId, $cardId, $now]
        );

        return $cardId;
    }

    public function createCard(
        int $deckId,
        int $userId,
        array $data
    ): int {
        return $this->transaction(
            function () use ($deckId, $userId, $data): int {
                $this->assertDeckOwnership($deckId, $userId);

                $cardId = $this->insertCard(
                    $deckId,
                    $userId,
                    $data
                );

                $this->touchDeck($deckId, $userId);

                return $cardId;
            }
        );
    }

    public function updateCard(
        int $id,
        int $userId,
        array $data
    ): void {
        $this->transaction(
            function () use ($id, $userId, $data): void {
                $card = $this->card($id, $userId);

                if ($card === null) {
                    return;
                }

                $this->execute(
                    'UPDATE flashcards
                     SET question = ?,
                         answer = ?,
                         explanation = ?,
                         updated_at = ?
                     WHERE id = ?
                       AND deck_id IN (
                           SELECT id
                           FROM decks
                           WHERE user_id = ?
                       )',
                    [
                        $data['question'],
                        $data['answer'],
                        $data['explanation'],
                        utc_now(),
                        $id,
                        $userId,
                    ]
                );

                $this->touchDeck(
                    (int) $card['deck_id'],
                    $userId
                );
            }
        );
    }

    public function deleteCard(
        int $id,
        int $userId
    ): void {
        $this->transaction(
            function () use ($id, $userId): void {
                $card = $this->card($id, $userId);

                if ($card === null) {
                    return;
                }

                $this->execute(
                    'DELETE FROM flashcards
                     WHERE id = ?
                       AND deck_id IN (
                           SELECT id
                           FROM decks
                           WHERE user_id = ?
                       )',
                    [$id, $userId]
                );

                $this->touchDeck(
                    (int) $card['deck_id'],
                    $userId
                );
            }
        );
    }

    public function importCards(
        int $deckId,
        int $userId,
        array $rows
    ): int {
        if ($rows === []) {
            return 0;
        }

        return $this->transaction(
            function () use ($deckId, $userId, $rows): int {
                $this->assertDeckOwnership($deckId, $userId);

                $imported = 0;

                foreach ($rows as $row) {
                    $this->insertCard(
                        $deckId,
                        $userId,
                        $row
                    );

                    $imported++;
                }

                $this->touchDeck($deckId, $userId);

                return $imported;
            }
        );
    }

    // =========================================================
    // STUDY SESSION MANAGEMENT
    // =========================================================

    public function studyCards(
        int $userId,
        ?int $deckId,
        string $mode
    ): array {
        $sql = '
            SELECT f.id
            FROM flashcards f
            INNER JOIN decks d
                ON d.id = f.deck_id
            INNER JOIN card_progress p
                ON p.flashcard_id = f.id
               AND p.user_id = d.user_id
            WHERE d.user_id = ?
        ';

        $params = [$userId];

        if ($deckId !== null && $deckId > 0) {
            $sql .= ' AND d.id = ?';
            $params[] = $deckId;
        }

        if ($mode === 'due') {
            $sql .= ' AND p.due_at <= ?';
            $params[] = utc_now();
        }

        $sql .= ' ORDER BY p.due_at, f.id';
        $sql .= ' LIMIT ' . self::STUDY_LIMIT;

        return array_map(
            'intval',
            array_column(
                $this->all($sql, $params),
                'id'
            )
        );
    }

    // =========================================================
    // SPACED REPETITION AND REVIEW HISTORY
    // =========================================================

    private function lockCardProgress(
        int $userId,
        int $cardId
    ): void {
        if (
            $this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME)
            !== 'mysql'
        ) {
            return;
        }

        // Prevent concurrent reviews from using stale progress.
        $this->one(
            'SELECT flashcard_id
             FROM card_progress
             WHERE flashcard_id = ?
               AND user_id = ?
             FOR UPDATE',
            [$cardId, $userId]
        );
    }

    private function updateCardProgress(
        int $userId,
        int $cardId,
        array $progress
    ): void {
        $this->execute(
            'UPDATE card_progress
             SET review_state = ?,
                 due_at = ?,
                 interval_days = ?,
                 ease_factor = ?,
                 repetition_count = ?,
                 total_reviews = ?,
                 last_rating = ?,
                 last_reviewed_at = ?
             WHERE flashcard_id = ?
               AND user_id = ?',
            [
                $progress['review_state'],
                $progress['due_at'],
                $progress['interval_days'],
                $progress['ease_factor'],
                $progress['repetition_count'],
                $progress['total_reviews'],
                $progress['last_rating'],
                $progress['last_reviewed_at'],
                $cardId,
                $userId,
            ]
        );
    }

    public function review(
        int $userId,
        int $cardId,
        string $rating,
        bool $practice,
        string $submissionKey
    ): bool {
        if (!in_array($rating, self::VALID_RATINGS, true)) {
            throw new DomainException(
                'Choose a valid review rating.'
            );
        }

        if (trim($submissionKey) === '') {
            throw new DomainException(
                'Invalid review submission.'
            );
        }

        return $this->transaction(
            function () use (
                $userId,
                $cardId,
                $rating,
                $practice,
                $submissionKey
            ): bool {
                $this->lockCardProgress($userId, $cardId);

                $existingReview = $this->one(
                    'SELECT id
                     FROM review_history
                     WHERE submission_key = ?',
                    [$submissionKey]
                );

                if ($existingReview !== null) {
                    return false;
                }

                $card = $this->fetchCard($cardId, $userId, true);

                if ($card === null) {
                    throw new DomainException(
                        'This card is no longer available.'
                    );
                }

                if (!$practice && $card['due_at'] > utc_now()) {
                    throw new DomainException(
                        'This card is already scheduled for later. '
                        . 'Start a new session.'
                    );
                }

                $next = $practice
                    ? $card
                    : (new Scheduler())->schedule($card, $rating);

                if (!$practice) {
                    $this->updateCardProgress(
                        $userId,
                        $cardId,
                        $next
                    );
                }

                $this->execute(
                    'INSERT INTO review_history (
                        user_id,
                        flashcard_id,
                        rating,
                        interval_before,
                        interval_after,
                        reviewed_at,
                        is_practice,
                        submission_key
                     ) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $userId,
                        $cardId,
                        $rating,
                        $card['interval_days'],
                        $next['interval_days'],
                        utc_now(),
                        (int) $practice,
                        $submissionKey,
                    ]
                );

                return true;
            }
        );
    }

    // Dashboard Statistics

    private function calculateStreaks(array $days): array
    {
        $longest = 0;
        $run = 0;
        $previous = null;

        foreach ($days as $day) {
            $consecutive = $previous !== null
                && (new DateTimeImmutable(
                    $previous,
                    new DateTimeZone('UTC')
                ))
                    ->modify('+1 day')
                    ->format('Y-m-d') === $day;

            $run = $consecutive ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $day;
        }

        $current = 0;
        $cursor = $this->today();
        $dateSet = array_fill_keys($days, true);

        if (!isset($dateSet[$cursor->format('Y-m-d')])) {
            $cursor = $cursor->modify('-1 day');
        }

        while (isset($dateSet[$cursor->format('Y-m-d')])) {
            $current++;
            $cursor = $cursor->modify('-1 day');
        }

        return [
            'current_streak' => $current,
            'longest_streak' => $longest,
        ];
    }

    public function stats(int $userId): array
    {
        $decks = $this->decks($userId);

        $today = $this->today();
        $start = $today->format('Y-m-d H:i:s');
        $end = $today
            ->modify('+1 day')
            ->format('Y-m-d H:i:s');

        $summary = $this->one(
            'SELECT
                COUNT(*) AS reviews,
                COUNT(
                    DISTINCT CASE
                        WHEN reviewed_at >= ?
                         AND reviewed_at < ?
                        THEN flashcard_id
                    END
                ) AS today_cards
             FROM review_history
             WHERE user_id = ?',
            [$start, $end, $userId]
        );

        $scheduled = $this->one(
            'SELECT COUNT(*) AS n
             FROM card_progress
             WHERE user_id = ?
               AND last_reviewed_at >= ?
               AND last_reviewed_at < ?
               AND due_at > ?',
            [
                $userId,
                $start,
                $end,
                utc_now(),
            ]
        );

        $days = array_column(
            $this->all(
                'SELECT DISTINCT
                    SUBSTR(reviewed_at, 1, 10) AS review_date
                 FROM review_history
                 WHERE user_id = ?
                 ORDER BY review_date',
                [$userId]
            ),
            'review_date'
        );

        $streaks = $this->calculateStreaks($days);

        return [
            'decks' => count($decks),
            'cards' => array_sum(
                array_column($decks, 'card_count')
            ),
            'due' => array_sum(
                array_column($decks, 'due_count')
            ),
            'reviews' => (int) ($summary['reviews'] ?? 0),
            'today_cards' => (int) ($summary['today_cards'] ?? 0),
            'today_scheduled' => (int) ($scheduled['n'] ?? 0),
            'current_streak' => $streaks['current_streak'],
            'longest_streak' => $streaks['longest_streak'],
        ];
    }

    // =========================================================
    // DAILY STUDY ANALYTICS
    // =========================================================

    public function daily(int $userId): array
    {
        $today = $this->today();

        $start = $today->modify(
            '-' . (self::STATISTICS_DAYS - 1) . ' days'
        );

        $end = $today->modify('+1 day');

        $rows = $this->all(
            'SELECT
                SUBSTR(reviewed_at, 1, 10) AS review_date,
                COUNT(*) AS n
             FROM review_history
             WHERE user_id = ?
               AND reviewed_at >= ?
               AND reviewed_at < ?
             GROUP BY SUBSTR(reviewed_at, 1, 10)
             ORDER BY review_date',
            [
                $userId,
                $start->format('Y-m-d H:i:s'),
                $end->format('Y-m-d H:i:s'),
            ]
        );

        $map = array_column($rows, 'n', 'review_date');
        $daily = [];

        for ($i = 0; $i < self::STATISTICS_DAYS; $i++) {
            $date = $start->modify("+{$i} days");
            $key = $date->format('Y-m-d');

            $daily[] = [
                'date' => $key,
                'label' => $date->format('D'),
                'count' => (int) ($map[$key] ?? 0),
            ];
        }

        return $daily;
    }

    public function ratings(int $userId): array
    {
        $ratings = array_fill_keys(
            self::VALID_RATINGS,
            0
        );

        $rows = $this->all(
            'SELECT rating, COUNT(*) AS n
             FROM review_history
             WHERE user_id = ?
             GROUP BY rating',
            [$userId]
        );

        foreach ($rows as $row) {
            $rating = $row['rating'];

            if (array_key_exists($rating, $ratings)) {
                $ratings[$rating] = (int) $row['n'];
            }
        }

        return $ratings;
    }

    // =========================================================
    // RECENT ACTIVITY
    // =========================================================

    public function activity(int $userId): array
    {
        $sql = '
            SELECT
                h.rating,
                h.reviewed_at,
                h.is_practice,
                f.question,
                d.title AS deck_title
            FROM review_history h
            INNER JOIN flashcards f
                ON f.id = h.flashcard_id
            INNER JOIN decks d
                ON d.id = f.deck_id
            WHERE h.user_id = ?
              AND d.user_id = ?
            ORDER BY h.reviewed_at DESC, h.id DESC
            LIMIT ' . self::ACTIVITY_LIMIT;

        return $this->all(
            $sql,
            [$userId, $userId]
        );
    }

    // =========================================================
    // GLOBAL FLASHCARD SEARCH
    // =========================================================

    public function searchCards(
        int $userId,
        string $query
    ): array {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        $sql = "
            SELECT
                f.*,
                d.title AS deck_title
            FROM flashcards f
            INNER JOIN decks d
                ON d.id = f.deck_id
            WHERE d.user_id = ?
              AND (
                  f.question LIKE ? ESCAPE '!'
                  OR f.answer LIKE ? ESCAPE '!'
              )
            ORDER BY d.title, f.id
            LIMIT " . self::SEARCH_LIMIT;

        $searchTerm = like_term($query);

        return $this->all(
            $sql,
            [
                $userId,
                $searchTerm,
                $searchTerm,
            ]
        );
    }
}
