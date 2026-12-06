
<?php

declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/**
 * BrainLoop Spaced Repetition Scheduler.
 *
 * Implements a deterministic, simplified SM-2-inspired algorithm
 * for calculating flashcard review intervals and learning progress.
 *
 * All review timestamps are calculated and stored in UTC.
 *
 * This is a custom scheduling algorithm, not the official SM-2
 * or FSRS implementation.
 */
final class Scheduler
{
    public const RATINGS = [
        'again',
        'hard',
        'good',
        'easy',
    ];

    public const MAX_INTERVAL_DAYS = 36500;

    private const MIN_EASE_FACTOR = 1.30;
    private const MAX_EASE_FACTOR = 3.00;
    private const DEFAULT_EASE_FACTOR = 2.50;

    private const RELEARNING_MINUTES = 10;
    private const MINUTES_PER_DAY = 1440;

    private const AGAIN_EASE_PENALTY = 0.20;
    private const HARD_EASE_PENALTY = 0.15;
    private const EASY_EASE_BONUS = 0.15;

    private const HARD_MULTIPLIER = 1.20;
    private const EASY_MULTIPLIER = 1.30;

    private const MAX_REPETITIONS = 2147483647;

    private const STATE_REVIEW = 'review';
    private const STATE_RELEARNING = 'relearning';

    private const FIRST_INTERVALS = [
        'hard' => 1,
        'good' => 1,
        'easy' => 4,
    ];

    private const SECOND_INTERVALS = [
        'hard' => 3,
        'good' => 6,
        'easy' => 8,
    ];

    /**
     * Calculate the next review schedule for a flashcard.
     *
     * @param array $progress Existing flashcard review progress.
     * @param string $rating User-selected review rating.
     * @param DateTimeImmutable|null $now Optional reference time.
     *
     * @return array{
     *     review_state: string,
     *     due_at: string,
     *     interval_days: int|float,
     *     ease_factor: float,
     *     repetition_count: int,
     *     total_reviews: int,
     *     last_rating: string,
     *     last_reviewed_at: string
     * }
     *
     * @throws InvalidArgumentException If the rating is invalid.
     */
    public function schedule(
        array $progress,
        string $rating,
        ?DateTimeImmutable $now = null
    ): array {
        $this->validateRating($rating);

        $now = $this->normalizeTime($now);

        $ease = $this->normalizeEase(
            $progress['ease_factor'] ?? self::DEFAULT_EASE_FACTOR
        );

        $previousInterval = $this->normalizeInterval(
            $progress['interval_days'] ?? 0
        );

        $repetitions = $this->normalizeCounter(
            $progress['repetition_count'] ?? 0,
            self::MAX_REPETITIONS
        );

        $totalReviews = $this->normalizeCounter(
            $progress['total_reviews'] ?? 0
        );

        if ($rating === 'again') {
            $interval = self::RELEARNING_MINUTES
                / self::MINUTES_PER_DAY;

            $due = $now->modify(
                '+' . self::RELEARNING_MINUTES . ' minutes'
            );

            $ease = $this->clampEase(
                $ease - self::AGAIN_EASE_PENALTY
            );

            $repetitions = 0;
            $state = self::STATE_RELEARNING;
        } else {
            $interval = $this->calculateInterval(
                $rating,
                $previousInterval,
                $ease,
                $repetitions
            );

            $due = $now->modify(
                '+' . $interval . ' days'
            );

            $ease = $this->calculateEase(
                $ease,
                $rating
            );

            $repetitions = $this->incrementCounter(
                $repetitions,
                self::MAX_REPETITIONS
            );

            $state = self::STATE_REVIEW;
        }

        return [
            'review_state' => $state,
            'due_at' => $due->format('Y-m-d H:i:s'),
            'interval_days' => $interval,
            'ease_factor' => round($ease, 2),
            'repetition_count' => $repetitions,
            'total_reviews' => $this->incrementCounter(
                $totalReviews
            ),
            'last_rating' => $rating,
            'last_reviewed_at' => $now->format('Y-m-d H:i:s'),
        ];
    }

    /**
     * Calculate the next successful review interval.
     *
     * Initial reviews use predefined intervals.
     * Subsequent reviews use the pre-review ease factor.
     */
    private function calculateInterval(
        string $rating,
        float $previousInterval,
        float $ease,
        int $repetitions
    ): int {
        if ($repetitions === 0) {
            $interval = self::FIRST_INTERVALS[$rating];
        } elseif ($repetitions === 1) {
            $interval = max(
                $previousInterval + 1,
                self::SECOND_INTERVALS[$rating]
            );
        } else {
            $multiplier = match ($rating) {
                'hard' => self::HARD_MULTIPLIER,
                'good' => $ease,
                'easy' => $ease * self::EASY_MULTIPLIER,
                default => throw new InvalidArgumentException(
                    'Invalid successful review rating.'
                ),
            };

            $interval = max(
                $previousInterval + 1,
                ceil($previousInterval * $multiplier)
            );
        }

        return (int) min(
            self::MAX_INTERVAL_DAYS,
            max(1, ceil($interval))
        );
    }

    /**
     * Adjust the ease factor based on review performance.
     */
    private function calculateEase(
        float $ease,
        string $rating
    ): float {
        $adjustedEase = match ($rating) {
            'again' => $ease - self::AGAIN_EASE_PENALTY,
            'hard' => $ease - self::HARD_EASE_PENALTY,
            'good' => $ease,
            'easy' => $ease + self::EASY_EASE_BONUS,
            default => throw new InvalidArgumentException(
                'Unknown review rating.'
            ),
        };

        return $this->clampEase($adjustedEase);
    }

    /**
     * Validate the supplied review rating.
     */
    private function validateRating(string $rating): void
    {
        if (!in_array($rating, self::RATINGS, true)) {
            throw new InvalidArgumentException(
                'Invalid review rating. Expected again, hard, good, or easy.'
            );
        }
    }

    /**
     * Normalize all scheduling timestamps to UTC.
     */
    private function normalizeTime(
        ?DateTimeImmutable $now
    ): DateTimeImmutable {
        $timezone = new DateTimeZone('UTC');

        return ($now ?? new DateTimeImmutable('now', $timezone))
            ->setTimezone($timezone);
    }

    /**
     * Normalize stored ease values and reject non-finite numbers.
     */
    private function normalizeEase(mixed $value): float
    {
        if (!is_numeric($value)) {
            return self::DEFAULT_EASE_FACTOR;
        }

        $ease = (float) $value;

        if (!is_finite($ease)) {
            return self::DEFAULT_EASE_FACTOR;
        }

        return $this->clampEase($ease);
    }

    /**
     * Keep the ease factor within supported limits.
     */
    private function clampEase(float $ease): float
    {
        return min(
            self::MAX_EASE_FACTOR,
            max(self::MIN_EASE_FACTOR, $ease)
        );
    }

    /**
     * Normalize existing review intervals.
     */
    private function normalizeInterval(mixed $value): float
    {
        if (!is_numeric($value)) {
            return 0.0;
        }

        $interval = (float) $value;

        if (!is_finite($interval)) {
            return 0.0;
        }

        return min(
            (float) self::MAX_INTERVAL_DAYS,
            max(0.0, $interval)
        );
    }

    /**
     * Normalize counters without allowing negative values
     * or integer overflow.
     */
    private function normalizeCounter(
        mixed $value,
        int $maximum = PHP_INT_MAX
    ): int {
        if (is_int($value)) {
            return min($maximum, max(0, $value));
        }

        if (!is_numeric($value)) {
            return 0;
        }

        $number = (float) $value;

        if (!is_finite($number) || $number <= 0) {
            return 0;
        }

        if ($number >= $maximum) {
            return $maximum;
        }

        return (int) $number;
    }

    /**
     * Increment a counter without exceeding its maximum value.
     */
    private function incrementCounter(
        int $value,
        int $maximum = PHP_INT_MAX
    ): int {
        return $value >= $maximum
            ? $maximum
            : $value + 1;
    }
}
