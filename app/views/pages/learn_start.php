<?php
// Learn start page: pick a deck and a session type (Learn or Quick review),
// resume an unfinished session, or open the results of recent sessions.

$learnDecks = $decks ?? [];
// Pre-select a deck: a previously submitted value first, otherwise the deck from the ?deck_id= link
$selectedDeckId = (int) old('deck_id', $deck['id'] ?? 0);
// Count the cards in all decks; with no cards at all the page shows an empty state instead of the form
$availableCardCount = 0;
foreach ($learnDecks as $learnDeck) {
    $availableCardCount += max(0, (int) ($learnDeck['card_count'] ?? 0));
}
// Only "quick" selects Quick review; any other value falls back to Learn
$selectedMode = old('mode', 'learn') === 'quick' ? 'quick' : 'learn';
?>
<div class="learn-shell learn-start">
  <?php if ($deck): ?><nav class="breadcrumb page-breadcrumb" aria-label="Breadcrumb"><a href="<?= e(url('/decks')) ?>">My decks</a><span aria-hidden="true">/</span><a href="<?= e(url('/decks/'.(int) $deck['id'])) ?>"><?= e($deck['title']) ?></a><span aria-hidden="true">/</span><span aria-current="page">Learn</span></nav><?php endif; ?>
  <header class="learn-heading">
    <div><p class="eyebrow">ACTIVE RECALL</p><h1>A little practice.<br>A clearer understanding.</h1><p>Choose a deck, answer questions, and see what needs another try.</p></div>
    <span class="learn-heading-icon" aria-hidden="true"><?= icon('book', 35) ?></span>
  </header>

  <?php if (!empty($activeSession)): $activeQuick = $activeSession['mode'] === 'quick'; ?>
    <section class="learn-resume" aria-labelledby="learn-resume-heading"><span class="learn-resume-icon"><?= icon('book', 24) ?></span><div><h2 id="learn-resume-heading">Pick up where you left off.</h2><p><?= $activeQuick ? 'Quick review' : 'Learn' ?> in progress · <?= (int) $activeSession[$activeQuick ? 'reviewed_count' : 'learned_count'] ?> of <?= (int) $activeSession['total_cards'] ?> cards <?= $activeQuick ? 'reviewed' : 'learned this session' ?>.</p></div><a class="btn btn-primary" href="<?= e(url('/learn/session')) ?>">Resume session</a></section>
  <?php endif; ?>

  <?php if ($availableCardCount > 0): ?>
    <form class="learn-start-form" method="post" action="<?= e(url('/learn/start')) ?>">
      <?= csrf_field() ?>
      <section class="learn-setup-panel" aria-labelledby="learn-deck-heading">
        <div class="learn-section-title"><span class="learn-step-number" aria-hidden="true">1</span><div><h2 id="learn-deck-heading">Choose your cards</h2><p>Focus on one subject or bring your decks together.</p></div></div>
        <div class="form-field learn-deck-field">
          <label for="learn-deck">Deck</label>
          <select id="learn-deck" name="deck_id"<?= !empty($errors['deck_id']) ? ' aria-invalid="true" aria-describedby="deck_id-error"' : '' ?>>
            <option value=""<?= !$selectedDeckId ? ' selected' : '' ?>>All my decks · <?= $availableCardCount ?> cards</option>
            <?php foreach ($learnDecks as $learnDeck): $deckCards = (int) ($learnDeck['card_count'] ?? 0); ?>
              <option value="<?= (int) $learnDeck['id'] ?>"<?= $selectedDeckId === (int) $learnDeck['id'] ? ' selected' : '' ?><?= $deckCards < 1 ? ' disabled' : '' ?>><?= e($learnDeck['title']) ?> · <?= $deckCards ?> <?= $deckCards === 1 ? 'card' : 'cards' ?><?= $deckCards < 1 ? ' (empty)' : '' ?></option>
            <?php endforeach; ?>
          </select>
          <?= field_error('deck_id') ?>
        </div>
      </section>

      <fieldset class="learn-mode-fieldset">
        <legend><span class="learn-step-number" aria-hidden="true">2</span><span>Choose your session</span></legend>
        <div class="learn-mode-grid">
          <label class="learn-mode-option">
            <input type="radio" name="mode" value="learn"<?= $selectedMode === 'learn' ? ' checked' : '' ?> required>
            <span class="learn-mode-card">
              <span class="learn-mode-top"><span class="learn-mode-icon"><?= icon('target', 25) ?></span><span class="learn-selection" aria-hidden="true"><?= icon('check', 14) ?></span></span>
              <strong>Learn</strong><span class="learn-mode-description">Build up your recall, one card at a time.</span>
              <span class="learn-mode-rule"><span><?= icon('check', 17) ?></span>Two correct answers per card</span>
              <span class="learn-mode-rule"><span><?= icon('edit', 17) ?></span>At least one correct typed answer</span>
              <span class="learn-mode-rule"><span><?= icon('loop', 17) ?></span>Missed cards return for another try</span>
              <span class="learn-mode-footnote">Finish when every available card meets the goal.</span>
            </span>
          </label>
          <label class="learn-mode-option">
            <input type="radio" name="mode" value="quick"<?= $selectedMode === 'quick' ? ' checked' : '' ?> required>
            <span class="learn-mode-card">
              <span class="learn-mode-top"><span class="learn-mode-icon learn-mode-icon-teal"><?= icon('cards', 25) ?></span><span class="learn-selection" aria-hidden="true"><?= icon('check', 14) ?></span></span>
              <strong>Quick review</strong><span class="learn-mode-description">Check what you can recall in a single pass.</span>
              <span class="learn-mode-rule"><span><?= icon('check', 17) ?></span>Answer each card once</span>
              <span class="learn-mode-rule"><span><?= icon('book', 17) ?></span>See feedback after every answer</span>
              <span class="learn-mode-rule"><span><?= icon('analytics', 17) ?></span>See which cards need more practice</span>
              <span class="learn-mode-footnote">A short check, without a repeat queue.</span>
            </span>
          </label>
        </div>
        <?= field_error('mode') ?>
      </fieldset>

      <div class="learn-start-actions"><p><?= icon('shield', 18) ?><span>Your scheduled reviews stay unchanged. <?= !empty($activeSession) ? 'Starting a new session saves your current session as a partial result.' : 'You can finish a session early.' ?></span></p><button class="btn btn-primary" type="submit"><?= !empty($activeSession) ? 'Start a new session' : 'Start session' ?></button></div>
    </form>
    <details class="learn-help"><summary>How are written answers checked?</summary><div><p>Use the answer saved on your flashcard. Letter case and extra spaces are ignored; wording and punctuation must match.</p><p>Learn uses choices where available, then asks you to type from memory. Some cards may use written questions from the start.</p></div></details>
  <?php else: ?>
    <section class="learn-empty" aria-labelledby="learn-empty-heading"><span class="learn-empty-icon"><?= icon('cards', 36) ?></span><h2 id="learn-empty-heading">Your first question starts here.</h2><p>Add a few flashcards to a deck, then come back for a Learn session or a quick review.</p><div class="form-actions centered"><?php if ($learnDecks): ?><a class="btn btn-primary" href="<?= e(url('/decks/'.(int) ($deck['id'] ?? $learnDecks[0]['id']).'/cards/create')) ?>">Add flashcards</a><a class="btn btn-secondary" href="<?= e(url('/decks')) ?>">My decks</a><?php else: ?><a class="btn btn-primary" href="<?= e(url('/decks/create')) ?>">Create a deck</a><?php endif; ?></div><a class="text-link" href="<?= e(url('/how-it-works')) ?>">Read the study guide</a></section>
  <?php endif; ?>
  <?php if (!empty($recentSessions)): ?>
    <section class="learn-history" aria-labelledby="learn-history-heading"><div class="learn-history-heading"><div><p class="eyebrow">SAVED RESULTS</p><h2 id="learn-history-heading">Your recent sessions</h2></div><span>Last <?= count($recentSessions) ?></span></div><ol><?php foreach ($recentSessions as $recent):
        $recentQuick = $recent['mode'] === 'quick';
        // A session that is still running only has a saved snapshot, not final results
        $recentActive = $recent['status'] === 'active'; ?><li><span class="learn-history-icon"><?= icon($recentQuick ? 'cards' : 'target', 20) ?></span><div><h3><?= $recentQuick ? 'Quick review' : 'Learn' ?><span aria-hidden="true"> · </span><span><?= e(($recent['scope'] ?? (!empty($recent['deck_id']) ? 'deck' : 'all')) === 'all' ? 'All my decks' : ($recent['deck_title'] ?? 'Unavailable deck')) ?></span></h3><p><?= (int) $recent[$recentQuick ? 'reviewed_count' : 'learned_count'] ?> / <?= (int) $recent['total_cards'] ?> <?= $recentQuick ? 'reviewed' : 'learned' ?> <span aria-hidden="true">·</span> <?= $recentActive ? 'In progress' : ($recent['status'] === 'completed' ? 'Complete' : 'Finished early') ?> <span aria-hidden="true">·</span> <?= e(format_date($recent['finished_at'] ?? $recent['started_at'], 'M j, H:i')) ?> UTC</p></div><a class="text-link" href="<?= e(url('/learn/results?id='.(int) $recent['id'])) ?>" aria-label="<?= e(($recentActive ? 'View saved snapshot of ' : 'View results for ').($recentQuick ? 'Quick review' : 'Learn').' started '.format_date($recent['started_at'], 'M j, H:i').' UTC') ?>"><?= $recentActive ? 'View snapshot' : 'View results' ?></a></li><?php endforeach; ?></ol><p class="learn-history-note">Results stay saved to your account. An unfinished question queue can be resumed only in the browser session where it was started.</p></section>
  <?php endif; ?>
</div>
