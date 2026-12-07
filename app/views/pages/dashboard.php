<?php
// Dashboard: greeting, overview numbers, today's reviews, recent decks and the last seven days of activity.

// Keep only the last seven days for the small activity chart
$daily = array_slice($daily, -7);
// Greet the user by the first word of their full name
$firstName = explode(' ', trim($user['full_name']))[0];
$greeting = 'Hello';
$due = (int) $stats['due'];
// Cards reviewed today that are now scheduled for a later time
$reviewedLater = (int) $stats['today_scheduled'];
// Today's queue = cards already reviewed today + cards still due now
$reviewWorkload = $reviewedLater + $due;
$reviewPercent = $reviewWorkload > 0 ? (int) round($reviewedLater / $reviewWorkload * 100) : 0;
$weekReviews = (int) array_sum(array_column($daily, 'count'));
$hasCards = (int) $stats['cards'] > 0;
$hasDecks = !empty($decks);
// Main button: study when there are cards, otherwise add a card to the first deck
// (the most recently updated one), otherwise create a deck
$nextStep = $hasCards ? '/study' : ($hasDecks ? '/decks/' . (int) $decks[0]['id'] . '/cards/create' : '/decks/create');
?>
<header class="page-heading">
  <div><p class="eyebrow">DASHBOARD</p><h1><?= e($greeting) ?>, <?= e($firstName) ?>.</h1><p>Your decks, scheduled reviews, and recent study activity in one place.</p></div>
  <a class="btn btn-secondary" href="<?= e(url('/decks/create')) ?>"><?= icon('plus') ?> Create a deck</a>
</header>
<section class="stats-grid" aria-label="Learning overview">
  <?php
  // One stat card per item: [key in $stats, label, icon name, small note]
  foreach ([
      ['decks','Total decks','decks','Subject collections'],
      ['cards','Total flashcards','cards','Across all decks'],
      ['due','Due for review','clock','Ready to review now'],
      ['current_streak','Current streak','flame','Consecutive study days']
  ] as [$key,$label,$symbol,$footnote]): ?>
    <article class="stat-card"><span class="stat-icon"><?= icon($symbol,22) ?></span><div><span class="stat-label"><?= e($label) ?></span><strong class="stat-value"><?= (int) $stats[$key] ?></strong></div><span class="stat-footnote"><?= e($footnote) ?></span></article>
  <?php endforeach; ?>
</section>
<div class="dashboard-grid">
  <div class="dashboard-main">
    <section class="review-banner">
      <div>
        <span class="badge badge-purple"><?= $due > 0 ? 'TODAY’S REVIEWS' : ($hasCards ? 'SCHEDULE UP TO DATE' : ($hasDecks ? 'ADD STUDY MATERIAL' : 'GET STARTED')) ?></span>
        <h2><?= $due > 0 ? $due . ($due === 1 ? ' card is ready for review.' : ' cards are ready for review.') : ($hasCards ? 'You’re up to date.' : ($hasDecks ? 'Add your first flashcards.' : 'Build your first study deck.')) ?></h2>
        <p><?= $due > 0 ? 'Review your due cards and rate your recall to schedule the next session.' : ($hasCards ? 'No cards are due right now. You can practice your material or add new flashcards.' : ($hasDecks ? 'Your decks are ready. Add a question and answer to begin your first review.' : 'Create a deck, add a few focused questions, and begin your first review.')) ?></p>
        <?php if ($reviewWorkload > 0): ?>
          <div class="today-review-snapshot">
            <div class="progress-caption"><strong>Today’s review queue</strong><span><?= $reviewPercent ?>%</span></div>
            <div class="progress-track" role="progressbar" aria-label="Today’s review queue" aria-valuenow="<?= $reviewPercent ?>" aria-valuemin="0" aria-valuemax="100"><span class="progress-fill" style="width: <?= $reviewPercent ?>%"></span></div>
            <p class="field-hint"><?= $reviewedLater ?> reviewed today and scheduled later · <?= $due ?> due now</p>
            <p class="field-hint">The queue updates as cards become due.</p>
          </div>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?= e(url($nextStep)) ?>"><?= icon($hasCards ? 'study' : ($hasDecks ? 'cards' : 'plus')) ?> <?= $due > 0 ? 'Start review' : ($hasCards ? 'Open flashcards' : ($hasDecks ? 'Add your first flashcard' : 'Create your first deck')) ?></a>
      </div>
    </section>
    <?php if ($hasCards): ?>
      <section class="learn-entry learn-entry-dashboard" aria-labelledby="dashboard-learn-heading"><span class="learn-entry-icon"><?= icon('sparkles',26) ?></span><div><p class="eyebrow">TRY YOUR RECALL</p><h2 id="dashboard-learn-heading">Give your cards another look.</h2><p>Build recall with checked answers, or take a quick single pass.</p></div><div class="learn-entry-actions"><a class="btn btn-primary" href="<?= e(url('/learn')) ?>">Start Learn</a><form method="post" action="<?= e(url('/learn/start')) ?>"><?= csrf_field() ?><input type="hidden" name="mode" value="quick"><button class="btn btn-secondary" type="submit">Quick review</button></form></div></section>
    <?php endif; ?>
    <nav class="quick-actions" aria-label="Quick actions">
      <a class="quick-action" href="<?= e(url('/decks/create')) ?>"><?= icon('plus',20) ?><span><strong>Create a deck</strong><small>Organize a new subject</small></span></a>
      <a class="quick-action" href="<?= e(url($decks ? '/decks/'.(int)$decks[0]['id'].'/cards/create' : '/decks/create')) ?>"><?= icon('cards',20) ?><span><strong>Add a flashcard</strong><small><?= $decks ? 'Add to your latest deck' : 'Create a deck first' ?></small></span></a>
      <a class="quick-action" href="<?= e(url('/learn')) ?>"><?= icon('sparkles',20) ?><span><strong>Learn your cards</strong><small>Checked recall and quick review</small></span></a>
      <a class="quick-action" href="<?= e(url('/analytics')) ?>"><?= icon('analytics',20) ?><span><strong>View progress</strong><small>Check your study activity</small></span></a>
    </nav>
    <?php
    // The getting-started checklist stays until the first review or practice rating is saved
    if (!(int) $stats['reviews']): ?>
      <section class="panel getting-started">
        <div class="panel-heading"><div><p class="eyebrow">GETTING STARTED</p><h2>Your first study session</h2></div><a class="text-link" href="<?= e(url('/how-it-works')) ?>">Study guide</a></div>
        <ol class="setup-checklist">
          <li class="<?= $hasDecks ? 'is-complete' : 'is-next' ?>"><span class="checklist-icon"><?= icon($hasDecks ? 'check' : 'decks',20) ?></span><div><strong><?= $hasDecks ? 'Your deck is ready' : 'Create a deck' ?></strong><p><?= $hasDecks ? 'Keep a separate deck for each subject or topic.' : 'Give your questions a home, such as Biology or Korean Basics.' ?></p><?php if (!$hasDecks): ?><a href="<?= e(url('/decks/create')) ?>">Create your first deck</a><?php endif; ?></div><span class="checklist-status"><?= $hasDecks ? 'Done' : 'Next step' ?></span></li>
          <li class="<?= $hasCards ? 'is-complete' : ($hasDecks ? 'is-next' : '') ?>"><span class="checklist-icon"><?= icon($hasCards ? 'check' : 'cards',20) ?></span><div><strong><?= $hasCards ? 'Flashcards added' : 'Add your flashcards' ?></strong><p><?= $hasCards ? 'You have material ready to review.' : 'Write one clear question and answer on each card.' ?></p><?php if ($hasDecks && !$hasCards): ?><a href="<?= e(url('/decks/'.(int)$decks[0]['id'].'/cards/create')) ?>">Add your first flashcard</a><?php endif; ?></div><span class="checklist-status"><?= $hasCards ? 'Done' : ($hasDecks ? 'Next step' : 'After your deck') ?></span></li>
          <li class="<?= $hasCards ? 'is-next' : '' ?>"><span class="checklist-icon"><?= icon('study',20) ?></span><div><strong>Review your first card</strong><p>Try to recall the answer, reveal it, then choose a recall rating.</p><?php if ($hasCards): ?><a href="<?= e(url('/study')) ?>">Start your first review</a><?php endif; ?></div><span class="checklist-status"><?= $hasCards ? 'Next step' : 'After your cards' ?></span></li>
        </ol>
      </section>
    <?php endif; ?>
    <section class="panel">
      <div class="panel-heading"><div><p class="eyebrow">YOUR COLLECTION</p><h2>Recent decks</h2></div><a class="text-link" href="<?= e(url('/decks')) ?>">View all decks</a></div>
      <?php if ($decks): ?><p class="learn-activity-note">Review progress is the share of cards in the review stage with an interval of at least 21 days. Learn session results are separate.</p><?php endif; ?>
      <?php if (!$decks): ?>
        <div class="empty-state"><span class="empty-icon"><?= icon('decks',32) ?></span><h3>No decks yet</h3><p>A deck keeps related flashcards together. Create your first deck to start building your study material.</p><a href="<?= e(url('/decks/create')) ?>" class="btn btn-primary"><?= icon('plus') ?> Create your first deck</a></div>
      <?php else: ?>
        <div class="deck-grid compact-decks">
          <?php foreach (array_slice($decks,0,4) as $deck): ?>
            <article class="deck-card" style="--deck-color: <?= e($deck['color']) ?>">
              <div class="deck-card-top"><span class="deck-color"><?= icon('decks',22) ?></span><span class="badge"><?= e($deck['subject'] ?: 'General') ?></span></div>
              <h3><a href="<?= e(url('/decks/' . ((int) $deck['id']))) ?>"><?= e($deck['title']) ?></a></h3>
              <p><?= e(excerpt($deck['description'] ?: 'No description added.',90)) ?></p>
              <div class="deck-meta"><span><?= (int) $deck['card_count'] ?> <?= (int) $deck['card_count'] === 1 ? 'card' : 'cards' ?></span><span><?= (int) $deck['due_count'] ?> due</span></div>
              <div class="progress-track" role="progressbar" aria-label="<?= e($deck['title']) ?> review progress" aria-valuenow="<?= (int) $deck['progress'] ?>" aria-valuemin="0" aria-valuemax="100"><span class="progress-fill" style="width: <?= (int) $deck['progress'] ?>%"></span></div>
              <div class="deck-footer"><span><?= (int) $deck['progress'] ?>% review progress</span><a class="text-link" href="<?= e(url('/decks/' . ((int) $deck['id']))) ?>">Open deck</a></div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  </div>
  <aside class="dashboard-aside">
    <section class="panel">
      <div class="panel-heading"><div><p class="eyebrow">LAST SEVEN DAYS</p><h2>Study activity</h2></div><?= icon('analytics') ?></div>
      <?php if ($weekReviews === 0): ?>
        <div class="chart-empty-state"><span class="chart-empty-icon"><?= icon('analytics',28) ?></span><h3>No reviews in this period</h3><p>Complete a review or practice session to record your activity here.</p></div>
      <?php else: ?>
        <p class="muted"><?= $weekReviews === 1 ? '1 review or practice rating' : $weekReviews . ' reviews and practice ratings' ?></p>
        <div class="chart-bars" role="list" aria-label="Daily review counts, last 7 days">
          <?php
          // Bar heights are a percent of the busiest day; max(1, ...) means we never divide by zero
          $maxDaily = max(1,...array_column($daily,'count'));
          foreach ($daily as $day):
              // A day with any reviews gets at least 1% so its bar is still visible
              $height = $day['count'] > 0 ? max(1,round($day['count']/$maxDaily*100)) : 0; ?>
            <?php $dayCount = (int) $day['count']; ?><div class="chart-column" role="listitem"><span class="chart-value" aria-hidden="true"><?= $dayCount ?></span><div class="chart-bar-track" aria-hidden="true"><span class="chart-bar<?= $height === 0 ? ' is-zero' : '' ?>" style="height: <?= $height ?>%"></span></div><span class="chart-label" aria-hidden="true"><?= e($day['label']) ?></span><span class="sr-only"><?= e(format_date($day['date'], 'l, M j')) ?>: <?= $dayCount ?> <?= $dayCount === 1 ? 'review' : 'reviews' ?></span></div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
      <p class="learn-activity-note">Learn and Quick review results are saved separately on the Learn page.</p><a class="text-link" href="<?= e(url('/analytics')) ?>">View review progress</a>
    </section>
    <section class="panel">
      <div class="panel-heading"><h2>Recent activity</h2><span class="badge"><?= (int) $stats['reviews'] ?> total</span></div>
      <?php if (!$activity): ?><p class="empty-copy">No reviews recorded yet. Completed review and practice ratings will appear here.</p>
      <?php else: ?><ol class="activity-list"><?php foreach (array_slice($activity,0,4) as $item): ?><li class="activity-item"><span class="activity-icon"><?= icon('check',17) ?></span><div><strong><?= e($item['deck_title']) ?></strong><p><?= e(ucfirst($item['rating'])) ?><?= !empty($item['is_practice']) ? ' · Practice' : ' · Review' ?></p><time datetime="<?= e($item['reviewed_at']) ?>"><?= e(format_date($item['reviewed_at'],'M j · H:i')) ?> UTC</time></div></li><?php endforeach; ?></ol><?php endif; ?>
    </section>
    <section class="tip-card"><span class="eyebrow"><?= icon('lightbulb',16) ?> STUDY TIP</span><h3>Recall before you reveal.</h3><p>Read the question and try to answer it from memory. Reveal the answer when you’re ready, then rate your recall honestly.</p></section>
  </aside>
</div>
