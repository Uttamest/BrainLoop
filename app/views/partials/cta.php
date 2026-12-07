<?php /* Call-to-action banner near the end of public pages; the text and link change for signed-in users. */ ?>
<section class="cta-section container">
  <div class="cta-orbit orbit-one" aria-hidden="true"></div><div class="cta-orbit orbit-two" aria-hidden="true"></div>
  <span class="pill pill-light"><?= icon('book',15) ?> YOUR NEXT STUDY SESSION</span>
  <h2><?= $user ? 'Ready for your<br>next review?' : 'Ready to make<br>learning stick?' ?></h2>
  <p><?= $user ? 'Choose a deck for your next review or practice session.' : 'Create your first deck and start reviewing today.' ?></p>
  <a class="btn btn-white" href="<?= e(url($user ? '/study' : '/register')) ?>"><?= $user ? 'Open flashcards' : 'Create your free account' ?></a>
</section>