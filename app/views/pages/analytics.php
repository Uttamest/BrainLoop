<?php
// Progress page: review totals and streaks, daily activity chart, rating split and progress per deck.

// Reviews in the chart period and the number of all ratings; 0 shows an empty message instead of a chart
$periodReviews = (int) array_sum(array_column($daily, 'count'));
$ratingTotal = (int) array_sum($ratings);
?>
<header class="page-heading"><div><p class="eyebrow">REVIEW HISTORY</p><h1>Review progress</h1><p>See your scheduled reviews, flashcard practice, and recall ratings. Learn and Quick review results are saved separately on Learn.</p></div><a class="btn btn-primary" href="<?= e(url('/study')) ?>"><?= icon('cards',18) ?> Open flashcards</a></header>
<section class="stats-grid" aria-label="Learning statistics">
  <?php
  // One stat card per item: [key in $stats, label, icon name]
  foreach ([
      ['reviews','Total reviews','cards'],
      ['today_cards','Cards reviewed today','calendar'],
      ['current_streak','Current streak · days','flame'],
      ['longest_streak','Longest streak · days','target']
  ] as [$key,$label,$symbol]): ?>
    <article class="stat-card"><span class="stat-icon"><?= icon($symbol,22) ?></span><div><span class="stat-label"><?= e($label) ?></span><strong class="stat-value"><?= (int) $stats[$key] ?></strong></div></article>
  <?php endforeach; ?>
</section>
<div class="analytics-summary"><span><?= (int) $stats['decks'] ?> decks</span><span><?= (int) $stats['cards'] ?> flashcards</span><span><?= (int) $stats['due'] ?> due now</span><span>Calendar days in UTC</span></div>
<?php if (!(int) $stats['reviews']): ?><section class="panel analytics-empty"><span class="empty-icon"><?= icon('analytics',30) ?></span><div><h2>No study activity yet</h2><p>Your statistics will update after your first completed review or practice rating.</p></div><a class="btn btn-secondary" href="<?= e(url((int) $stats['cards'] > 0 ? '/study' : ($decks ? '/decks/'.(int)$decks[0]['id'].'/cards/create' : '/decks/create'))) ?>"><?= (int) $stats['cards'] > 0 ? 'Start studying' : ($decks ? 'Add your first flashcard' : 'Create your first deck') ?></a></section><?php endif; ?>
<div class="grid-2 analytics-grid">
  <section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">REVIEW HISTORY</p><h2>Daily activity</h2></div><span class="badge">Last <?= count($daily) ?> days</span></div>
    <?php if ($periodReviews === 0): ?><div class="chart-empty-state"><span class="chart-empty-icon"><?= icon('calendar',28) ?></span><h3>No reviews in this period</h3><p>Review and practice ratings will appear on the day they are completed.</p></div>
    <?php else: ?>
      <div class="chart-bars analytics-chart" role="list" aria-label="Daily reviews, last <?= count($daily) ?> days">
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
    <p class="page-footnote">Includes scheduled reviews and intentional practice. Dates use UTC.</p>
  </section>
  <section class="panel">
    <div class="panel-heading"><div><p class="eyebrow">YOUR RECALL RATINGS</p><h2>Rating distribution</h2></div><?= icon('target') ?></div>
    <?php if ($ratingTotal === 0): ?><div class="chart-empty-state"><span class="chart-empty-icon"><?= icon('target',28) ?></span><h3>No ratings recorded</h3><p>Rate your recall after revealing an answer to begin your rating history.</p></div>
    <?php else: ?>
      <div class="rating-bars">
        <?php foreach (['again'=>'Again','hard'=>'Hard','good'=>'Good','easy'=>'Easy'] as $rating=>$label):
            $ratingCount = (int) ($ratings[$rating] ?? 0);
            // Safe to divide: this part only runs when $ratingTotal is above 0
            $percent = (int) round($ratingCount/$ratingTotal*100); ?>
          <div class="rating-row rating-<?= e($rating) ?>"><div><span><?= e($label) ?></span><strong><?= $ratingCount ?> <span class="muted">· <?= $percent ?>%</span></strong></div><div class="progress-track" aria-hidden="true"><span class="progress-fill" style="width: <?= $percent ?>%"></span></div></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
    <p class="page-footnote">Ratings reflect your own assessment of how well you recalled each answer.</p>
  </section>
</div>
<section class="panel">
  <div class="panel-heading"><div><p class="eyebrow">BY SUBJECT</p><h2>Review progress by deck</h2></div><a class="text-link" href="<?= e(url('/decks')) ?>">View decks</a></div>
  <?php if (!$decks): ?><p class="empty-copy">Create a deck to start tracking progress across your subjects.</p>
  <?php else: ?>
    <div class="table-scroll" role="region" aria-label="Review progress by deck table" tabindex="0"><table class="data-table"><caption class="sr-only">Your decks and scheduled review progress</caption><thead><tr><th scope="col">Deck</th><th scope="col">Cards</th><th scope="col">Due now</th><th scope="col">Cards at 21+ days</th></tr></thead><tbody>
    <?php foreach ($decks as $deck): ?><tr><th scope="row"><a href="<?= e(url('/decks/' . ((int) $deck['id']))) ?>"><?= e($deck['title']) ?></a><span class="table-subtext"><?= e($deck['subject'] ?: 'General') ?></span></th><td><?= (int) $deck['card_count'] ?></td><td><?= (int) $deck['due_count'] ?></td><td><div class="table-progress"><div class="progress-track"><span class="progress-fill" style="width: <?= (int) $deck['progress'] ?>%"></span></div><span><?= (int) $deck['progress'] ?>%</span></div></td></tr><?php endforeach; ?>
    </tbody></table></div>
  <?php endif; ?>
  <p class="page-footnote">Review progress is the share of cards in the review stage with an interval of at least 21 days. It is separate from cards learned in a Learn session. Streaks count distinct UTC dates with recorded review or flashcard practice ratings; a study day today or yesterday can continue your current streak.</p>
</section>
<section class="panel"><div class="panel-heading"><h2>Recent review activity</h2></div>
  <?php if (!$activity): ?><p class="empty-copy">Completed review and practice ratings will appear here.</p>
  <?php else: ?><ol class="activity-list"><?php foreach ($activity as $item): ?><li class="activity-item"><span class="activity-icon"><?= icon('check',17) ?></span><div><strong><?= e(excerpt($item['question'],100)) ?></strong><p><?= e($item['deck_title']) ?> · <?= e(ucfirst($item['rating'])) ?><?= !empty($item['is_practice']) ? ' · Practice' : '' ?></p></div><time datetime="<?= e($item['reviewed_at']) ?>"><?= e(format_date($item['reviewed_at'],'M j · H:i')) ?> UTC</time></li><?php endforeach; ?></ol><?php endif; ?>
</section>
