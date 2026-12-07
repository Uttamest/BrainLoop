<?php
// Flashcard session page: one card at a time; reveal the answer, then rate how well you recalled it.
// The controller removes the answer until the reveal form is sent, so it is not in the page before that.
// The reveal and rating forms send the session nonce, so a repeated submit is not saved twice.

// Share of the cards in this session that are already rated
$studyPercent = $total > 0 ? (int) round(($session['completed'] / $total) * 100) : 0;
?>
<div class="study-shell">
<div class="study-top"><a class="text-link" href="<?= e(url(!empty($deck['id']) ? '/decks/'.(int)$deck['id'] : '/study')) ?>"> <?= !empty($deck['id']) ? 'Back to deck' : 'Study overview' ?></a><span class="badge <?= $session['mode'] === 'practice' ? 'badge-teal' : 'badge-purple' ?>"><?= $session['mode'] === 'practice' ? 'PRACTICE MODE' : 'DUE REVIEW' ?></span><form method="post" action="<?= e(url('/study/exit')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-small" type="submit">Finish session <?= icon('close',16) ?></button></form></div>
<header class="study-heading"><p class="eyebrow"><?= e($deck['title'] ?? 'All decks') ?></p><h1>Review flashcards</h1><p>Card <?= (int) $position ?> of <?= (int) $total ?> <span aria-hidden="true">·</span> <?= (int) $session['completed'] ?> completed</p></header>
<div class="study-progress"><div class="progress-track" role="progressbar" aria-label="Study session progress" aria-valuenow="<?= $studyPercent ?>" aria-valuemin="0" aria-valuemax="100" aria-valuetext="<?= (int) $session['completed'] ?> of <?= (int) $total ?> cards rated"><span class="progress-fill" style="width: <?= $studyPercent ?>%"></span></div><span><?= $studyPercent ?>%</span></div>
<article class="study-flashcard <?= $revealed ? 'is-revealed' : '' ?>">
<div class="study-card-top"><span class="study-label"><?= icon('cards',16) ?> QUESTION</span><span class="badge"><?= e(ucfirst(str_replace('_',' ',$card['review_state'] ?? 'new'))) ?></span></div>
<div class="study-question"><h2><?= nl2br(e($card['question'])) ?></h2></div>
<?php if ($revealed): ?>
<div class="study-answer" id="study-answer"><span class="study-label">THE ANSWER</span><div class="answer-text"><?= nl2br(e($card['answer'])) ?></div><?php if (!empty($card['explanation'])): ?><div class="study-explanation"><span class="study-label"><?= icon('lightbulb',16) ?> EXPLANATION</span><p><?= nl2br(e($card['explanation'])) ?></p></div><?php endif; ?></div>
<?php else: ?>
<div class="study-card-hint"><?= icon('sparkles',18) ?> Try to recall the answer before revealing it.</div>
<?php endif; ?>
</article>
<div class="study-controls">
<?php if (!$revealed): ?>
<form method="post" action="<?= e(url('/study/reveal')) ?>#study-answer"><?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($session['nonce']) ?>"><button class="btn btn-primary reveal-button" type="submit">Show answer </button></form><p>Try saying the answer out loud, or write it down.</p>
<?php else: ?>
<h2 id="rating-heading">How well did you recall it?</h2><p class="rating-help" id="rating-help"><?= $session['mode'] === 'practice' ? 'Practice ratings are saved to your history. This card’s due date will not change.' : 'Choose the rating that best describes your recall. It sets when this card is due next.' ?></p><form method="post" action="<?= e(url('/study/rate')) ?>"><?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($session['nonce']) ?>"><div class="rating-grid" role="group" aria-labelledby="rating-heading" aria-describedby="rating-help"><?php foreach (['again'=>['Again','Could not recall'],'hard'=>['Hard','Difficult recall'],'good'=>['Good','Successful recall'],'easy'=>['Easy','Quick recall']] as $ratingValue => [$ratingLabel,$ratingHint]): ?><button class="rating-button rating-<?= $ratingValue ?>" name="rating" value="<?= $ratingValue ?>" type="submit"><strong><?= $ratingLabel ?></strong><span><?= $ratingHint ?></span><?php if (!empty($nextReviews[$ratingValue])): ?><small class="rating-next">Next review <?= e($nextReviews[$ratingValue]) ?></small><?php endif; ?></button><?php endforeach; ?></div></form>
<?php endif; ?>
</div>
<p class="page-footnote"><?= $session['mode'] === 'practice' ? 'Practice is recorded in your history. Existing due dates and scheduling stay unchanged.' : 'Your rating is saved immediately. Each card appears once in this session.' ?></p>
</div>
