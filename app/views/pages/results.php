<?php
$ratingLabels = ['again'=>'Again','hard'=>'Hard','good'=>'Good','easy'=>'Easy'];
$hasReviews = (int) $result['completed'] > 0;
$complete = $hasReviews && empty($result['abandoned']) && $result['completed'] >= $result['total'];
?>
<section class="panel results-panel">
<span class="result-icon"><?= icon($complete ? 'check' : 'book',38) ?></span><p class="eyebrow"><?= $result['mode'] === 'practice' ? 'PRACTICE REFLECTION' : 'SESSION REFLECTION' ?></p><h1><?= $hasReviews ? ($complete ? 'A little wiser than before.' : 'Every little bit counts.') : 'No cards reviewed yet.' ?></h1><p class="results-intro"><?= $hasReviews ? ($complete ? 'You showed up, put your memory to work, and made room for progress.' : 'Your completed reviews are saved. Come back whenever you’re ready for another step.') : 'This session ended before you reviewed a card. You can return when you are ready.' ?></p>
<div class="result-metrics"><div><strong><?= (int) $result['completed'] ?></strong><span>Cards reviewed</span></div><div><strong><?= (int) $result['total'] ?></strong><span>Cards in session</span></div><div><strong><?= $result['mode'] === 'practice' ? 'Practice' : 'Review' ?></strong><span>Session mode</span></div></div>
<h2>Your recall, at a glance</h2><div class="rating-summary"><?php foreach ($ratingLabels as $rating=>$label): ?><div class="rating-summary-item rating-<?= e($rating) ?>"><strong><?= (int) ($result['ratings'][$rating] ?? 0) ?></strong><span><?= e($label) ?></span></div><?php endforeach; ?></div>
<p class="muted"><?= $hasReviews ? ($result['mode'] === 'practice' ? 'Your practice ratings are in your review history. Your scheduled due dates have not changed.' : 'Your next review dates have been updated to reflect your ratings. Cards rated Again become due in 10 minutes.') : 'This session did not save any reviews.' ?></p>
<div class="form-actions centered"><a class="btn btn-secondary" href="<?= e(url('/analytics')) ?>"><?= icon('analytics',18) ?> View analytics</a><a class="btn btn-primary" href="<?= e(url(!empty($result['deck_id']) ? '/decks/'.(int)$result['deck_id'] : '/dashboard')) ?>"><?= !empty($result['deck_id']) ? 'Back to deck' : 'Back to dashboard' ?> <?= icon('arrow',18) ?></a></div>
<p class="page-footnote">Finished <?= e(format_date($result['finished_at'],'M j, Y · H:i')) ?> UTC</p>
</section>
