<?php
// Flashcard session results: cards rated, the session mode and how many times each rating was used.
$ratingLabels = ['again'=>'Again','hard'=>'Hard','good'=>'Good','easy'=>'Easy'];
// Complete only when the user did not finish early and every card in the session was rated
$complete = empty($result['abandoned']) && $result['completed'] >= $result['total'];
?>
<section class="panel results-panel">
<span class="result-icon"><?= icon($complete ? 'check' : 'book',38) ?></span><p class="eyebrow"><?= $result['mode'] === 'practice' ? 'PRACTICE SUMMARY' : 'REVIEW SUMMARY' ?></p><h1><?= $complete ? 'Session complete' : 'Session finished' ?></h1><p class="results-intro"><?= $complete ? 'Your completed ratings have been saved.' : 'Your completed ratings are saved. You can continue studying whenever you are ready.' ?></p>
<div class="result-metrics"><div><strong><?= (int) $result['completed'] ?></strong><span>Cards reviewed</span></div><div><strong><?= (int) $result['total'] ?></strong><span>Cards in session</span></div><div><strong><?= $result['mode'] === 'practice' ? 'Practice' : 'Review' ?></strong><span>Session mode</span></div></div>
<?php
// Cards that were still without a rating when the session ended
$unrated = max(0, (int) $result['total'] - (int) $result['completed']);
if ($unrated > 0): ?><p class="results-unrated"><?= $unrated ?> <?= $unrated === 1 ? 'card was' : 'cards were' ?> not rated<?= $result['mode'] === 'practice' ? '.' : ' and stay due for your next review.' ?></p><?php endif; ?>
<h2>Recall ratings</h2><div class="rating-summary"><?php foreach ($ratingLabels as $rating=>$label): ?><div class="rating-summary-item rating-<?= e($rating) ?>"><strong><?= (int) ($result['ratings'][$rating] ?? 0) ?></strong><span><?= e($label) ?></span></div><?php endforeach; ?></div>
<p class="muted"><?= $result['mode'] === 'practice' ? 'Your practice ratings are in your review history. Your scheduled due dates have not changed.' : 'Your next review dates have been updated to reflect your ratings. Cards rated Again become due in 10 minutes.' ?></p>
<div class="form-actions centered"><a class="btn btn-secondary" href="<?= e(url(!empty($result['deck_id']) ? '/decks/'.(int)$result['deck_id'] : '/dashboard')) ?>"><?= !empty($result['deck_id']) ? 'Back to deck' : 'Back to dashboard' ?></a><a class="btn btn-primary" href="<?= e(url('/study')) ?>">Continue studying</a></div><a class="results-progress-link text-link" href="<?= e(url('/analytics')) ?>">View your progress</a>
<p class="page-footnote">Finished <?= e(format_date($result['finished_at'],'M j, Y · H:i')) ?> UTC</p>
</section>
