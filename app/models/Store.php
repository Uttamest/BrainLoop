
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
