<?php
// Flashcards page: start a review of all due cards, or review or practice one deck.
// Due reviews change the next due date; practice saves the rating but keeps the date.
$dueCount = (int) $stats['due'];
$cardCount = (int) $stats['cards'];
?>
<header class="page-heading"><div><p class="eyebrow">FLASHCARDS</p><h1>Scheduled reviews</h1><p>Reveal each answer and rate your recall. Due reviews plan the next review date; practice keeps it unchanged.</p></div><a class="btn btn-secondary" href="<?= e(url('/decks')) ?>"><?= icon('decks',18) ?> My decks</a></header>
<section class="review-banner">
  <div>
    <span class="badge badge-purple">DUE REVIEW</span>
    <h2><?= $dueCount > 0 ? $dueCount . ($dueCount === 1 ? ' card is ready for review.' : ' cards are ready for review.') : ($cardCount > 0 ? 'You’re up to date.' : 'Add flashcards to begin.') ?></h2>
    <p><?= $dueCount > 0 ? 'Work through your queue. Each recall rating sets the next review date for that card.' : ($cardCount > 0 ? 'No scheduled reviews are due right now. You can still practice any of your decks below.' : 'Each new flashcard is ready for a first review as soon as you add it.') ?></p>
    <?php if ($dueCount > 0): ?>
      <form method="post" action="<?= e(url('/study/start')) ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="due"><button class="btn btn-primary" type="submit"><?= icon('study') ?> Review all due cards</button></form>
    <?php elseif ($cardCount > 0): ?><a class="btn btn-secondary" href="#study-decks">Choose a deck to practice</a>
    <?php elseif ($decks): ?><a class="btn btn-primary" href="<?= e(url('/decks/'.(int)$decks[0]['id'].'/cards/create')) ?>"><?= icon('plus',18) ?> Add your first flashcard</a>
    <?php else: ?><a class="btn btn-primary" href="<?= e(url('/decks/create')) ?>"><?= icon('plus',18) ?> Create your first deck</a><?php endif; ?>
  </div>
</section>
<section class="learn-entry learn-entry-compact" aria-labelledby="review-learn-heading"><span class="learn-entry-icon"><?= icon('sparkles',25) ?></span><div><h2 id="review-learn-heading">Want to answer before you reveal?</h2><p>Learn checks your answers and brings missed cards back. Quick review gives you a single pass. Neither changes your due dates.</p></div><a class="btn btn-secondary" href="<?= e(url('/learn')) ?>">Choose Learn or Quick review</a></section>
<details class="study-mode-help">
  <summary><?= icon('info',18) ?> What’s the difference between review and practice?</summary>
  <div class="study-mode-explanation"><div><h2>Due review</h2><p>Only cards that are ready now. Your rating updates each card’s next due date.</p></div><div><h2>Practice</h2><p>Any card in the deck, even if it is not due. Ratings are recorded, but scheduled due dates stay the same.</p></div></div>
</details>
<section class="panel" id="study-decks">
  <div class="panel-heading"><div><p class="eyebrow">YOUR DECKS</p><h2>Choose what to study</h2></div><a class="text-link" href="<?= e(url('/decks/create')) ?>"><?= icon('plus',16) ?> New deck</a></div>
  <?php if (!$decks): ?><div class="empty-state"><span class="empty-icon"><?= icon('study',34) ?></span><h3>No decks yet</h3><p>Create a deck for a subject, add a few questions, and start your first review.</p><a class="btn btn-primary" href="<?= e(url('/decks/create')) ?>">Create a deck</a><a class="empty-state-help" href="<?= e(url('/how-it-works')) ?>">Read the study guide</a></div>
  <?php else: ?>
    <div class="deck-grid">
      <?php foreach ($decks as $deck): ?>
        <article class="deck-card" style="--deck-color: <?= e($deck['color']) ?>">
          <div class="deck-card-top"><span class="deck-color"><?= icon('decks',24) ?></span><span class="badge"><?= e($deck['subject'] ?: 'General') ?></span></div>
          <h3><a href="<?= e(url('/decks/'.(int)$deck['id'])) ?>"><?= e($deck['title']) ?></a></h3>
          <div class="deck-meta"><span><?= (int) $deck['card_count'] ?> <?= (int) $deck['card_count'] === 1 ? 'card' : 'cards' ?></span><span><?= (int) $deck['due_count'] ?> due now</span></div>
          <?php if ((int) $deck['card_count'] > 0): ?>
            <div class="study-deck-actions">
              <?php if ((int) $deck['due_count'] > 0): ?><form method="post" action="<?= e(url('/study/start')) ?>"><?= csrf_field() ?><input type="hidden" name="deck_id" value="<?= (int) $deck['id'] ?>"><input type="hidden" name="mode" value="due"><button class="btn btn-primary btn-small" type="submit">Review due cards</button></form><?php endif; ?>
              <form method="post" action="<?= e(url('/study/start')) ?>"><?= csrf_field() ?><input type="hidden" name="deck_id" value="<?= (int) $deck['id'] ?>"><input type="hidden" name="mode" value="practice"><button class="btn btn-secondary btn-small" type="submit">Practice all cards</button></form>
            </div>
            <?php if (!(int) $deck['due_count']): ?><p class="deck-queue-status">No cards due. Practice is optional.</p><?php endif; ?>
          <?php else: ?><p class="deck-queue-status">This deck is empty.</p><a class="text-link" href="<?= e(url('/decks/'.(int)$deck['id'].'/cards/create')) ?>">Add flashcards</a><?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
<p class="page-footnote">Each session includes up to 200 cards, shown once each. Your progress is saved after every rating. Cards rated Again are due in 10 minutes.</p>
