<?php
declare(strict_types=1);

namespace App\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

/** A deterministic, simplified SM-2-inspired scheduler; not the official SM-2 algorithm. */
final class Scheduler
{
    // The four buttons a user can press after reviewing a card.
    public const RATINGS = ['again', 'hard', 'good', 'easy'];
    // Longest allowed interval: 36,500 days, about 100 years.
    public const MAX_INTERVAL_DAYS = 36500;

    /** Work out the next due date and the new progress values for one review of a card. */
    public function schedule(array $progress, string $rating, ?DateTimeImmutable $now = null): array
    {
        if (!in_array($rating, self::RATINGS, true)) {
            throw new InvalidArgumentException('Unknown review rating.');
        }

        // Always work in UTC so saved dates do not depend on the server time zone.
        $now = ($now ?? new DateTimeImmutable('now', new DateTimeZone('UTC')))
            ->setTimezone(new DateTimeZone('UTC'));

        // Read the saved progress and keep it in safe ranges: ease 1.3 to 3.0 (2.5 if none is saved yet),
        // previous interval 0 to the maximum, and repetitions never below 0.
        $ease = min(3.0, max(1.3, (float) ($progress['ease_factor'] ?? 2.5)));
        $previous = min(self::MAX_INTERVAL_DAYS, max(0.0, (float) ($progress['interval_days'] ?? 0)));
        $repetitions = max(0, (int) ($progress['repetition_count'] ?? 0));

        if ($rating === 'again') {
            // Again: show the card again in 10 minutes (stored as 10/1440 of a day), lower the ease
            // by 0.2 (never below 1.3) and restart the count of successful reviews.
            $interval = 10 / 1440;
            $due = $now->modify('+10 minutes');
            $ease = max(1.3, $ease - 0.2);
            $repetitions = 0;
            $state = 'relearning';
        } else {
            // Early successful steps are explicit. Later steps use the PRE-review ease factor.
            // First success: Hard 1 day, Good 1 day, Easy 4 days.
            $first = ['hard' => 1, 'good' => 1, 'easy' => 4];
            // Second success: Hard 3 days, Good 6 days, Easy 8 days.
            $second = ['hard' => 3, 'good' => 6, 'easy' => 8];
            if ($repetitions === 0) {
                $interval = $first[$rating];
            } elseif ($repetitions === 1) {
                // Never shorter than one day more than the previous interval.
                $interval = max($previous + 1, $second[$rating]);
            } else {
                // Later successes grow the previous interval: Hard x1.2, Good x ease, Easy x ease x1.3.
                $multiplier = match ($rating) {
                    'hard' => 1.2,
                    'good' => $ease,
                    'easy' => $ease * 1.3,
                };
                // Round up, and always at least one day more than the previous interval.
                $interval = max($previous + 1, ceil($previous * $multiplier));
            }

            // Whole days only, between 1 day and the maximum.
            $interval = (int) min(self::MAX_INTERVAL_DAYS, max(1, ceil($interval)));
            $due = $now->modify('+' . $interval . ' days');

            // After the interval is set: Hard lowers the ease by 0.15 (minimum 1.3),
            // Easy raises it by 0.15 (maximum 3.0) and Good keeps it the same.
            $ease = match ($rating) {
                'hard' => max(1.3, $ease - 0.15),
                'easy' => min(3.0, $ease + 0.15),
                default => $ease,
            };
            ++$repetitions;
            $state = 'review';
        }

        // The new progress values for this card; dates are UTC in MySQL DATETIME format.
        return [
            'review_state' => $state,
            'due_at' => $due->format('Y-m-d H:i:s'),
            'interval_days' => $interval,
            'ease_factor' => round($ease, 2),
            'repetition_count' => $repetitions,
            'total_reviews' => max(0, (int) ($progress['total_reviews'] ?? 0)) + 1,
            'last_rating' => $rating,
            'last_reviewed_at' => $now->format('Y-m-d H:i:s'),
        ];
    }
}
