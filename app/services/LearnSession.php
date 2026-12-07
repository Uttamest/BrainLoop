<?php
declare(strict_types=1);
namespace App\Services;

use DomainException;
use InvalidArgumentException;

/** Pure session transitions; only the controller loads owned cards or saves snapshots. */
final class LearnSession
{
    // Learn repeats a card until it is learned; Quick review asks each card only once.
    public const MODES = ['learn', 'quick'];
    // Longest answer we accept, counted in characters (not bytes).
    public const MAX_RESPONSE_CHARACTERS = 5000;

    /** Build a new session state; the cards are asked in the order they were given. */
    public static function create(
        array $cardIds,
        string $mode,
        int $ownerId,
        ?int $deckId,
        int $recordId,
        string $startedAt
    ): array {
        if (!in_array($mode, self::MODES, true)) {
            throw new InvalidArgumentException('Choose Learn or Quick review.');
        }

        // Every card id must be a positive whole number and may appear only once.
        $ids = [];
        foreach ($cardIds as $id) {
            if (!is_int($id) || $id < 1 || isset($ids[$id])) {
                throw new InvalidArgumentException('Select distinct available flashcards.');
            }
            $ids[$id] = true;
        }

        // A session needs at least one card, a real owner and a saved record id.
        if (!$ids || $ownerId < 1 || $recordId < 1) {
            throw new InvalidArgumentException('Select at least one flashcard.');
        }

        // Counters for each card, used by the Learn rules and the final summary.
        $items = [];
        foreach (array_keys($ids) as $index => $id) {
            $items[$id] = [
                'flashcard_id' => $id,
                'position' => $index + 1,
                'attempts' => 0,
                'correct_count' => 0,
                'written_correct' => 0,
                'retries' => 0,
                'learned' => false,
                'unavailable' => false,
                'last_correct' => null
            ];
        }

        // The queue holds the card ids that still have to be asked.
        return [
            'id' => $recordId,
            'user_id' => $ownerId,
            'deck_id' => $deckId,
            'mode' => $mode,
            'status' => 'active',
            'revision' => 0,
            'started_at' => $startedAt,
            'finished_at' => null,
            'queue' => array_keys($ids),
            'items' => $items,
            'phase' => 'question',
            'current' => null,
            'feedback' => null,
            'nonce' => self::nonce()
        ];
    }

    /** The card shown right now, or else the next card in the queue (null when the queue is empty). */
    public static function currentId(array $state): ?int
    {
        return isset($state['current']['card_id'])
            ? (int) $state['current']['card_id']
            : (isset($state['queue'][0]) ? (int) $state['queue'][0] : null);
    }

    /** Normalize Unicode whitespace; equivalent() also supports Unicode case without mbstring. */
    public static function normalize(string $text): string
    {
        if (!self::validResponse($text, false)) {
            throw new InvalidArgumentException('Use valid text of at most 5,000 characters.');
        }

        // Turn every run of spaces, tabs, new lines or other Unicode spaces into one normal space.
        $text = preg_replace('/[\p{Z}\s]+/u', ' ', $text);
        $text = trim((string) $text);

        // Lowercase the text; mb_strtolower also handles non-English letters when mbstring is installed.
        return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
    }

    /** True when two answers are the same after normalizing spaces and letter case. */
    public static function equivalent(string $left, string $right): bool
    {
        $left = self::normalize($left);
        $right = self::normalize($right);

        // Whole-string literal match (preg_quote); the i and u flags ignore letter case, also for non-English letters.
        return preg_match('~\A' . preg_quote($right, '~') . '\z~iu', $left) === 1;
    }

    /** Check that text is valid UTF-8, has no null bytes and is at most 5,000 characters long. */
    public static function validResponse(string $text, bool $requireContent = true): bool
    {
        // Fast byte check first (one UTF-8 character is at most 4 bytes), then block null bytes and invalid UTF-8.
        if (
            strlen($text) > self::MAX_RESPONSE_CHARACTERS * 4
            || str_contains($text, "\0")
            || preg_match('//u', $text) !== 1
        ) {
            return false;
        }

        // Count real characters, not bytes.
        if (preg_match_all('/./us', $text) > self::MAX_RESPONSE_CHARACTERS) {
            return false;
        }

        // When content is required, at least one character must not be whitespace.
        return !$requireContent || preg_match('/[^\p{Z}\s]/u', $text) === 1;
    }

    /** A hash of the card text, used to notice if the card was edited after its question was prepared. */
    private static function fingerprint(array $card): string
    {
        return hash('sha256', implode("\0", [
            (string) $card['id'],
            (string) $card['question'],
            (string) $card['answer'],
            (string) ($card['explanation'] ?? '')
        ]));
    }

    /** True when the prepared question belongs to this card and the card has not changed since. */
    public static function currentMatches(array $state, array $card): bool
    {
        return isset($state['current']['fingerprint'])
            && (int) $state['current']['card_id'] === (int) $card['id']
            && hash_equals($state['current']['fingerprint'], self::fingerprint($card));
    }

    /** The controller must constrain the supplied card and distractor pool to the owner. */
    public static function prepare(array $state, array $card, array $answerPool): array
    {
        // Nothing to prepare unless the session is active and waiting for a question.
        if ($state['status'] !== 'active' || $state['phase'] !== 'question') {
            return $state;
        }

        // The card passed in must be the first card in the queue and still available.
        $id = (int) ($state['queue'][0] ?? 0);
        if (
            $id === 0
            || $id !== (int) $card['id']
            || !isset($state['items'][$id])
            || $state['items'][$id]['unavailable']
        ) {
            throw new DomainException('This flashcard is unavailable.');
        }

        // Keep the question that is already prepared if the card is unchanged (and, for multiple choice,
        // the answer pool too). A page reload then does not reshuffle the choices or change the nonce.
        $poolHash = hash('sha256', serialize($answerPool));
        if (
            self::currentMatches($state, $card)
            && ($state['current']['type'] === 'written' || ($state['current']['pool_hash'] ?? '') === $poolHash)
        ) {
            return $state;
        }

        if (!self::validResponse((string) $card['answer'])) {
            throw new DomainException('This flashcard needs a valid answer before studying.');
        }

        // Collect wrong options from the answer pool. Skip invalid text, the correct answer and duplicates.
        $alternatives = [];
        foreach ($answerPool as $candidate) {
            // A pool entry can be a card row with an 'answer' key or a plain string.
            $answer = is_array($candidate) ? ($candidate['answer'] ?? null) : $candidate;
            if (
                !is_string($answer)
                || !self::validResponse($answer)
                || self::equivalent($answer, (string) $card['answer'])
            ) {
                continue;
            }
            $duplicate = false;
            foreach ($alternatives as $prior) {
                if (self::equivalent($answer, $prior)) {
                    $duplicate = true;
                    break;
                }
            }
            if (!$duplicate) {
                $alternatives[] = $answer;
            }
        }

        // A card is multiple choice until it has been answered correctly once; after that it is written.
        // If there are no wrong options to show, it is a written question straight away.
        $useChoice = $state['items'][$id]['correct_count'] === 0 && (bool) $alternatives;
        $choices = [];
        $correctOption = null;
        if ($useChoice) {
            // The correct answer plus up to three random wrong options.
            shuffle($alternatives);
            $texts = [(string) $card['answer'], ...array_slice($alternatives, 0, 3)];

            // Each option gets a random token as its id, so the page never reveals which one is correct.
            foreach ($texts as $index => $text) {
                $token = bin2hex(random_bytes(16));
                $choices[$token] = $text;
                if ($index === 0) {
                    $correctOption = $token;
                }
            }

            // Shuffle the order of the options while keeping each token linked to its text.
            $keys = array_keys($choices);
            shuffle($keys);
            $choices = array_replace(array_fill_keys($keys, ''), $choices);
        }

        // Save the prepared question; the fingerprint and pool hash let us detect later changes.
        $state['current'] = [
            'card_id' => $id,
            'type' => $useChoice ? 'choice' : 'written',
            'choices' => $choices,
            'correct_option' => $correctOption,
            'expected' => (string) $card['answer'],
            'question' => (string) $card['question'],
            'explanation' => (string) ($card['explanation'] ?? ''),
            'fingerprint' => self::fingerprint($card),
            'pool_hash' => $poolHash
        ];

        // A new question gets a new nonce, so a form from an older page is rejected.
        $state['nonce'] = self::nonce();
        return $state;
    }

    /** Check the one-time form nonce in constant time (hash_equals). */
    public static function validNonce(array $state, string $nonce): bool
    {
        return $nonce !== '' && isset($state['nonce']) && hash_equals($state['nonce'], $nonce);
    }

    /** Check one answer, update the card's counters and move to the feedback step. */
    public static function answer(array $state, string $nonce, mixed $response, mixed $choice): array
    {
        // Answers are only accepted while a question is on screen.
        if ($state['status'] !== 'active' || $state['phase'] !== 'question' || !$state['current']) {
            throw new DomainException('Continue after the feedback before answering another question.');
        }

        // Each nonce works only once, so a double click or an old form cannot submit the same answer twice.
        if (!self::validNonce($state, $nonce)) {
            throw new DomainException('That answer was already processed.');
        }

        $current = $state['current'];
        $id = (int) $current['card_id'];

        // The question must still be for the first card in the queue.
        if ((int) ($state['queue'][0] ?? 0) !== $id) {
            throw new DomainException('This question has moved on.');
        }

        if ($current['type'] === 'written') {
            // Written answer: compare after normalizing whitespace and letter case.
            if (!is_string($response) || !self::validResponse($response)) {
                throw new InvalidArgumentException('Write an answer of 1-5,000 valid characters.');
            }
            $submitted = $response;
            $correct = self::equivalent($submitted, $current['expected']);
        } else {
            // Multiple choice: the token must be one of the options shown; compare tokens in constant time.
            if (!is_string($choice) || !array_key_exists($choice, $current['choices'])) {
                throw new InvalidArgumentException('Choose one of the answers shown.');
            }
            $submitted = $current['choices'][$choice];
            $correct = hash_equals($current['correct_option'], $choice);
        }

        // Update this card's counters directly inside $state (by reference).
        $item = &$state['items'][$id];
        $item['attempts']++;
        // Every attempt after the first one counts as a retry.
        $item['retries'] = max(0, $item['attempts'] - 1);
        $item['last_correct'] = $correct;
        if ($correct) {
            $item['correct_count']++;
            if ($current['type'] === 'written') {
                $item['written_correct']++;
            }
        }

        // Learn rule: a card is learned after at least two correct answers, and at least one of them
        // must be a written answer. Quick review never marks a card as learned.
        $item['learned'] = $state['mode'] === 'learn'
            && $item['correct_count'] >= 2
            && $item['written_correct'] >= 1;

        // Take the card off the front of the queue. In Learn mode a card that is not learned yet goes
        // to the back to be asked again; in Quick review every card gets only one try.
        array_shift($state['queue']);
        if ($state['mode'] === 'learn' && !$item['learned']) {
            $state['queue'][] = $id;
        }

        // Break the reference so later code cannot change the card by accident.
        unset($item);

        // Show feedback next and rotate the nonce so this answer cannot be sent again.
        $state['phase'] = 'feedback';
        $state['feedback'] = [
            'correct' => $correct,
            'expected' => $current['expected'],
            'response' => $submitted,
            'explanation' => $current['explanation']
        ];
        $state['nonce'] = self::nonce();
        return $state;
    }

    /** Leave the feedback screen and go back to the question step. */
    public static function advance(array $state, string $nonce): array
    {
        // Only allowed from the feedback step with the current nonce; an old or repeated form is rejected.
        if (
            $state['status'] !== 'active'
            || $state['phase'] !== 'feedback'
            || !self::validNonce($state, $nonce)
        ) {
            throw new DomainException('That feedback has already moved on.');
        }
        $state['phase'] = 'question';
        $state['current'] = null;
        $state['feedback'] = null;
        $state['nonce'] = self::nonce();
        return $state;
    }

    /** Take a card out of the session when it can no longer be studied. */
    public static function unavailable(array $state, int $id): array
    {
        if (!isset($state['items'][$id])) {
            throw new DomainException('This flashcard is unavailable.');
        }
        $currentId = self::currentId($state);
        $state['items'][$id]['unavailable'] = true;
        $state['items'][$id]['learned'] = false;

        // Remove the card from the queue.
        $state['queue'] = array_values(array_filter(
            $state['queue'],
            static fn (int $queued): bool => $queued !== $id
        ));

        // If it was the card on screen, drop its question and feedback so the next card can be prepared.
        if ($currentId === $id) {
            $state['phase'] = 'question';
            $state['current'] = null;
            $state['feedback'] = null;
        }
        $state['nonce'] = self::nonce();
        return $state;
    }

    /** End the session and record when it finished. */
    public static function finish(array $state, string $finishedAt): array
    {
        $summary = self::summary($state);

        // 'partial' if cards are still waiting in the queue or some cards became unavailable; otherwise 'completed'.
        $state['status'] = ($state['queue'] || $summary['unavailable_count'] > 0) ? 'partial' : 'completed';
        $state['finished_at'] = $finishedAt;
        $state['phase'] = 'finished';
        $state['current'] = null;
        $state['feedback'] = null;
        $state['nonce'] = self::nonce();
        return $state;
    }

    /** Totals for the whole session, used for the summary. */
    public static function summary(array $state): array
    {
        $summary = [
            'mode' => $state['mode'],
            'status' => $state['status'],
            'total_cards' => count($state['items']),
            'learned_count' => 0,
            'reviewed_count' => 0,
            'attempts' => 0,
            'correct_attempts' => 0,
            'retries' => 0,
            'unavailable_count' => 0,
            'started_at' => $state['started_at'],
            'finished_at' => $state['finished_at'],
            'revision' => $state['revision']
        ];
        foreach ($state['items'] as $item) {
            // An unavailable card never counts as learned.
            $summary['learned_count'] += $item['learned'] && !$item['unavailable'] ? 1 : 0;
            // A card counts as reviewed once it has been answered at least one time.
            $summary['reviewed_count'] += $item['attempts'] > 0 ? 1 : 0;
            $summary['attempts'] += $item['attempts'];
            $summary['correct_attempts'] += $item['correct_count'];
            $summary['retries'] += $item['retries'];
            $summary['unavailable_count'] += $item['unavailable'] ? 1 : 0;
        }
        return $summary;
    }

    /** Short progress numbers for the study page. */
    public static function progress(array $state): array
    {
        $s = self::summary($state);
        return [
            'total' => $s['total_cards'],
            'learned' => $s['learned_count'],
            'reviewed' => $s['reviewed_count'],
            'remaining' => count($state['queue']),
            'attempts' => $s['attempts'],
            'correct' => $s['correct_attempts'],
            'retries' => $s['retries'],
            'unavailable' => $s['unavailable_count']
        ];
    }

    /** The options for a multiple-choice question as id/text pairs; empty for written questions. */
    public static function choices(array $state): array
    {
        $choices = [];
        // Options are only shown while a question is waiting for an answer.
        if ($state['phase'] === 'question') {
            foreach ($state['current']['choices'] ?? [] as $id => $text) {
                $choices[] = ['id' => $id, 'text' => $text];
            }
        }
        return $choices;
    }

    /** A new random one-time token (48 hex characters). */
    private static function nonce(): string
    {
        return bin2hex(random_bytes(24));
    }
}
