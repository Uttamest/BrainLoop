<?php
// Learn session page: shows one question, and after the answer is checked, the feedback for it.
// Every form here also sends the session nonce; the controller ignores an old nonce,
// so pressing a button twice or going back does not count an answer twice.

// "quick" is Quick review (one try per card); anything else is a normal Learn session
$quickReview = ($session['mode'] ?? 'learn') === 'quick';
$learnProgress = $progress ?? [];
$learnTotal = max(0, (int) ($learnProgress['total'] ?? 0));
// Quick review counts reviewed cards; Learn counts cards learned in this session
$learnDone = max(0, (int) ($learnProgress[$quickReview ? 'reviewed' : 'learned'] ?? 0));
$learnPercent = $learnTotal > 0 ? min(100, (int) round($learnDone / $learnTotal * 100)) : 0;
// Feedback only exists after an answer has been checked
$hasFeedback = is_array($feedback ?? null);
$isCorrect = $hasFeedback && !empty($feedback['correct']);
// The question asks for either a typed (written) answer or a multiple-choice answer
$writtenQuestion = ($questionType ?? 'written') === 'written';
// Correct answers on this card so far, kept between 0 and 2 for the goal display
$cardCorrectCount = min(2, max(0, (int) ($card['correct_count'] ?? 0)));
$cardWrittenCorrect = !empty($card['written_correct']);
// Go back to the deck if the session is for one deck, otherwise to the Learn page
$learnBackPath = !empty($session['deck_id']) ? '/decks/'.(int) $session['deck_id'] : '/learn';
// Learn rule: a card is learned after two correct answers, and at least one of them must be written
$cardLearnedNow = !$quickReview && $isCorrect && $cardCorrectCount >= 2 && $cardWrittenCorrect;
?>
<div class="learn-shell learn-session">
  <div class="learn-session-top"><a class="text-link" href="<?= e(url($learnBackPath)) ?>"><?= !empty($session['deck_id']) ? 'Back to deck' : 'Learn overview' ?></a><span class="learn-mode-label"><?= icon($quickReview ? 'cards' : 'target', 16) ?><?= $quickReview ? 'Quick review' : 'Learn' ?></span><details class="learn-exit"><summary>Finish early</summary><div><strong>Finish this session?</strong><p>Your submitted answers will be saved. You can start a new session anytime.</p><form method="post" action="<?= e(url('/learn/exit')) ?>"><?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($nonce) ?>"><button class="btn btn-secondary" type="submit">Finish and see results</button></form></div></details></div>

  <header class="learn-session-heading"><p class="eyebrow"><?= e($deck['title'] ?? 'ALL MY DECKS') ?></p><h1><?= $quickReview ? 'See what you remember.' : 'One question at a time.' ?></h1></header>
  <section class="learn-progress" aria-label="Session progress"><div class="learn-progress-caption"><span><strong><?= $learnDone ?></strong> of <?= $learnTotal ?> <?= $quickReview ? 'cards reviewed' : 'cards learned this session' ?></span><span><?= $learnPercent ?>%</span></div><div class="learn-progress-track" role="progressbar" aria-label="<?= $quickReview ? 'Cards reviewed' : 'Cards learned this session' ?>" aria-valuemin="0" aria-valuemax="<?= max(1, $learnTotal) ?>" aria-valuenow="<?= min($learnDone, $learnTotal) ?>"><span style="width: <?= $learnPercent ?>%"></span></div></section>

  <div class="learn-workspace">
    <section class="learn-question-panel" aria-labelledby="learn-question">
      <div class="learn-question-meta"><span><?= icon($writtenQuestion ? 'edit' : 'cards', 17) ?><?= $writtenQuestion ? 'Written answer' : 'Choose an answer' ?></span><span><?= $quickReview ? 'One try per card' : 'Attempt ' . max(1, (int) ($currentAttempt ?? 1)) ?></span></div>
      <h2 id="learn-question"><?= nl2br(e($card['question'])) ?></h2>

      <?php
      // Before the answer is checked, show the answer form; after that, show the feedback
      if (!$hasFeedback): ?>
        <form class="learn-answer-form" method="post" action="<?= e(url('/learn/answer')) ?>" autocomplete="off">
          <?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($nonce) ?>">
          <?php if ($writtenQuestion): ?>
            <div class="form-field"><label for="learn-response">Your answer</label><textarea id="learn-response" name="response" rows="3" maxlength="5000" required spellcheck="false" autocapitalize="none" aria-describedby="learn-answer-hint<?= !empty($errors['response']) ? ' response-error' : '' ?>"<?= !empty($errors['response']) ? ' aria-invalid="true"' : '' ?>><?= e($response ?? '') ?></textarea><p class="learn-answer-hint" id="learn-answer-hint">Type the answer from memory. Letter case and extra spaces are ignored; wording and punctuation must match your card.</p><?= field_error('response') ?></div>
          <?php else: ?>
            <fieldset class="learn-choices"><legend>Select one answer</legend><?php foreach (($choices ?? []) as $choiceIndex => $choice): ?><label class="learn-choice"><input type="radio" name="choice" value="<?= e($choice['id']) ?>" required<?= !empty($errors['choice']) ? ' aria-describedby="choice-error" aria-invalid="true"' : '' ?>><span class="learn-choice-letter" aria-hidden="true"><?= $choiceIndex < 26 ? chr(65 + $choiceIndex) : (int) $choiceIndex + 1 ?></span><span class="learn-choice-text"><?= nl2br(e($choice['text'])) ?></span><span class="learn-choice-check" aria-hidden="true"><?= icon('check', 15) ?></span></label><?php endforeach; ?></fieldset><?= field_error('choice') ?>
          <?php endif; ?>
          <div class="learn-answer-actions"><span>Submit your answer to see feedback.</span><button class="btn btn-primary" type="submit">Check answer</button></div>
        </form>
      <?php else: ?>
        <section class="learn-feedback <?= $isCorrect ? 'learn-feedback-correct' : 'learn-feedback-retry' ?>" aria-labelledby="learn-feedback-heading">
          <div class="learn-feedback-heading"><span class="learn-feedback-icon"><?= icon($isCorrect ? 'check' : 'info', 23) ?></span><div><h3 id="learn-feedback-heading"><?= $isCorrect ? 'Correct.' : 'Not quite.' ?></h3><p><?= $isCorrect ? ($quickReview ? 'Your answer is recorded.' : 'That’s one more successful recall.' . ($cardLearnedNow ? ' This card is learned for this session.' : ' It will come back until it has two correct answers, including one written.')) : ($quickReview ? 'Compare your answer with the one on your card.' : 'Review the answer. This card will return for another try.') ?></p></div></div>
          <?php if (!$isCorrect && $writtenQuestion): ?><p class="learn-feedback-rule">Letter case and extra spaces are ignored; wording and punctuation must match your card.</p><?php endif; ?>
          <?php if (!$isCorrect): ?><div class="learn-feedback-response"><span>Your answer</span><p><?= nl2br(e($feedback['response'] ?? '')) ?></p></div><?php endif; ?>
          <div class="learn-expected"><span>Answer on your card</span><p><?= nl2br(e($feedback['expected'] ?? '')) ?></p></div>
          <?php if (!empty($feedback['explanation'])): ?><div class="learn-explanation"><span><?= icon('lightbulb', 16) ?>Explanation</span><p><?= nl2br(e($feedback['explanation'])) ?></p></div><?php endif; ?>
        </section>
        <form class="learn-continue-form" method="post" action="<?= e(url('/learn/continue')) ?>"><?= csrf_field() ?><input type="hidden" name="nonce" value="<?= e($nonce) ?>"><button class="btn btn-primary" type="submit"><?= (int) ($learnProgress['remaining'] ?? 1) <= 0 ? 'See session results' : 'Continue' ?></button></form>
      <?php endif; ?>
    </section>

    <aside class="learn-goal-panel" aria-labelledby="learn-goal-heading"><span class="learn-goal-icon"><?= icon($quickReview ? 'cards' : 'target', 27) ?></span><p class="eyebrow"><?= $quickReview ? 'ONE PASS' : 'YOUR GOAL' ?></p><h2 id="learn-goal-heading"><?= $quickReview ? 'Recall, then check.' : 'A clear goal for this card.' ?></h2><?php if ($quickReview): ?><p>Answer each card once. Feedback will help you decide what to practice next.</p><?php else: ?><p>A card is learned in this session when you answer it correctly twice, including once in writing.</p><div class="learn-card-goal"><div><span>Correct answers on this card</span><strong><?= $cardCorrectCount ?> / 2</strong></div><div class="learn-goal-checks" aria-hidden="true"><span<?= $cardCorrectCount >= 1 ? ' class="is-complete"' : '' ?>><?= icon('check', 16) ?></span><span<?= $cardCorrectCount >= 2 ? ' class="is-complete"' : '' ?>><?= icon('check', 16) ?></span></div><p class="learn-written-status<?= $cardWrittenCorrect ? ' is-complete' : '' ?>"><?= icon($cardWrittenCorrect ? 'check' : 'edit', 15) ?><?= $cardWrittenCorrect ? 'Written recall complete' : 'One correct written answer needed' ?></p></div><?php endif; ?><div class="learn-session-counts"><div><span>Answers checked</span><strong><?= max(0, (int) ($learnProgress['attempts'] ?? 0)) ?></strong></div><div><span>Correct answers</span><strong><?= max(0, (int) ($learnProgress['correct'] ?? 0)) ?></strong></div></div><p class="learn-goal-footnote">Scheduled review dates stay unchanged.</p></aside>
  </div>
  <?php if (!empty($learnProgress['unavailable'])): ?><p class="learn-session-note"><?= icon('info', 16) ?><?= (int) $learnProgress['unavailable'] ?> <?= (int) $learnProgress['unavailable'] === 1 ? 'card is' : 'cards are' ?> no longer available and will be skipped.</p><?php endif; ?>
</div>
