<?php
// Learn results page: summary numbers and a card-by-card list for one saved Learn or Quick review session.

$quickResult = ($result['mode'] ?? 'learn') === 'quick';
// Partial means the session is not completed (finished early, a card became unavailable, or still running)
$partialResult = !empty($result['partial']);
// A running session can be opened from the history list; then this page shows a snapshot
$activeResult = ($result['status'] ?? '') === 'active';
// Saved totals; max(0, ...) keeps the numbers from going below zero
$resultTotal = max(0, (int) ($result['total_cards'] ?? 0));
$resultLearned = max(0, (int) ($result['learned_count'] ?? 0));
$resultReviewed = max(0, (int) ($result['reviewed_count'] ?? 0));
$resultAttempts = max(0, (int) ($result['attempts'] ?? 0));
$resultCorrect = max(0, (int) ($result['correct_attempts'] ?? 0));
$resultUnavailable = max(0, (int) ($result['unavailable_count'] ?? 0));
// Button links: back to the deck (or all decks), and start again with the same deck pre-selected
$resultsDeckPath = !empty($result['deck_id']) ? '/decks/'.(int) $result['deck_id'] : '/decks';
$restartLearnPath = '/learn'.(!empty($result['deck_id']) ? '?deck_id='.(int) $result['deck_id'] : '');
?>
<div class="learn-shell learn-results">
  <nav class="breadcrumb page-breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('/learn')) ?>">Learn</a><span aria-hidden="true">/</span><span aria-current="page">Session results</span></nav>
  <section class="learn-result-hero" aria-labelledby="learn-result-heading"><span class="learn-result-icon"><?= icon($partialResult ? 'book' : 'check', 34) ?></span><p class="eyebrow"><?= $quickResult ? 'QUICK REVIEW' : 'LEARN' ?> SUMMARY</p><h1 id="learn-result-heading"><?= $activeResult ? 'Your saved session snapshot.' : ($partialResult ? 'A good place to pause.' : ($quickResult ? 'Your quick review is complete.' : 'Your Learn session is complete.')) ?></h1><p><?= $activeResult ? 'These are the answers saved so far. Return to Learn to resume if this browser still has your active session.' : ($partialResult ? 'Your submitted answers are saved. Start a new session when you’re ready to practice again.' : ($quickResult ? 'You’ve checked your recall. Use the results below to choose what to practice next.' : 'Take a look at what you recalled and which cards may need another session.')) ?></p><div class="learn-result-metrics"><div><strong><?= $quickResult ? $resultReviewed : $resultLearned ?><span> / <?= $resultTotal ?></span></strong><span><?= $quickResult ? 'Cards reviewed' : 'Cards learned this session' ?></span></div><div><strong><?= $resultCorrect ?><span> / <?= $resultAttempts ?></span></strong><span>Correct answers</span></div><div><strong><?= $quickResult ? max(0, $resultReviewed - $resultCorrect) : max(0, $resultAttempts - $resultCorrect) ?></strong><span><?= $quickResult ? 'Answers to revisit' : 'Missed attempts' ?></span></div></div><div class="learn-result-actions"><a class="btn btn-primary" href="<?= e(url($restartLearnPath)) ?>"><?= $activeResult ? 'Return to Learn' : 'Choose a new session' ?></a><a class="btn btn-secondary" href="<?= e(url($resultsDeckPath)) ?>"><?= !empty($result['deck_id']) ? 'Back to deck' : 'My decks' ?></a></div></section>

  <?php if (!empty($result['items'])): ?>
    <section class="learn-result-breakdown" aria-labelledby="learn-breakdown-heading"><div class="learn-breakdown-heading"><div><p class="eyebrow">CARD BY CARD</p><h2 id="learn-breakdown-heading"><?= $quickResult ? 'What needs another look?' : 'Your session at a glance' ?></h2></div><span><?= $resultTotal ?> <?= $resultTotal === 1 ? 'card' : 'cards' ?></span></div><ol class="learn-result-list"><?php foreach ($result['items'] as $item):
        // Status of each card: unavailable, learned, answered at least once, last answer correct, or not answered yet
        $unavailableItem = !empty($item['unavailable']);
        $learnedItem = !empty($item['learned']);
        $reviewedItem = (int) ($item['attempts'] ?? 0) > 0;
        $correctItem = $reviewedItem && !empty($item['last_correct']);
        $pendingItem = !$unavailableItem && !$reviewedItem; ?><li><span class="learn-result-item-icon<?= !$unavailableItem && ($quickResult ? $correctItem : $learnedItem) ? ' is-complete' : '' ?><?= $pendingItem ? ' is-pending' : '' ?>"><?= icon($unavailableItem ? 'info' : ($pendingItem ? 'clock' : (($quickResult ? $correctItem : $learnedItem) ? 'check' : 'book')), 18) ?></span><div class="learn-result-item-copy"><h3><?= e($item['question'] ?? 'Unavailable card') ?></h3><p><?= (int) ($item['attempts'] ?? 0) ?> <?= (int) ($item['attempts'] ?? 0) === 1 ? 'attempt' : 'attempts' ?><?php if (!$quickResult && $reviewedItem): ?> <span aria-hidden="true">·</span> <?= min(2, (int) ($item['correct_count'] ?? 0)) ?> of 2 correct<?php endif; ?></p></div><span class="learn-item-status<?= !$unavailableItem && ($quickResult ? $correctItem : $learnedItem) ? ' is-complete' : '' ?><?= $pendingItem ? ' is-pending' : '' ?>"><?= $unavailableItem ? 'Unavailable' : ($quickResult ? ($reviewedItem ? ($correctItem ? 'Correct' : 'Practice again') : 'Not answered') : ($learnedItem ? 'Learned this session' : ($reviewedItem ? 'Keep practicing' : 'Not answered'))) ?></span></li><?php endforeach; ?></ol></section>
  <?php endif; ?>
  <aside class="learn-results-note"><?= icon('calendar', 23) ?><div><h2>Keep coming back to it.</h2><p>These results describe this session. Scheduled reviews help you revisit the material over time, and their due dates have not changed.</p><a class="text-link" href="<?= e(url('/study')) ?>">See scheduled reviews</a></div></aside>
  <?php if ($resultUnavailable > 0): ?><p class="learn-session-note"><?= icon('info', 16) ?><?= $resultUnavailable ?> <?= $resultUnavailable === 1 ? 'card was' : 'cards were' ?> unavailable during this session. Unavailable cards do not count as learned.</p><?php endif; ?>
  <?php if ((int) ($result['unavailable_now'] ?? 0) > $resultUnavailable): ?><p class="learn-session-note"><?= icon('info', 16) ?>Some cards are no longer available. The saved totals reflect what was completed during the session.</p><?php endif; ?>
  <?php if (!empty($result['finished_at'])): ?><p class="learn-finished-at">Finished <?= e(format_date($result['finished_at'], 'M j, Y · H:i')) ?> UTC</p><?php endif; ?>
</div>
