# Study controller checks

## December 2, 2026 (Asia/Seoul)

The team corrected the PHP prefix and added POST enforcement and direct owner-scoped deck lookups in `14bdab4`. PR #7's production prefix correction is therefore obsolete. Its seven-case harness also lacked a request method: running that unchanged harness against current main produced seven 405 failures and no passing cases.

This refresh reuses those seven lifecycle cases with an explicit POST request context and adds four cases for the current request/deck flow. It changes no production files and does not repeat the prefix correction. It is prepared as the replacement for the stale study-check proposal, rather than a parallel controller fix.

Run the available suite without a database:

```sh
php -d output_buffering=0 tests/study-controller.php
```

All 11 cases passed locally on PHP 8.2.12. The retained cases cover all-decks due/practice progression, answer redaction/reveal, rating guards, candidate eligibility, empty choices, abandonment and incompatible session/result ownership. The new cases verify:

- Start, reveal, rate and early-exit requests reject GET, HEAD and a missing request method with 405, preserving session state and performing no additional store reads or review writes. All 12 action/method combinations are checked.
- Two different signed-in synthetic owners select and display their own deck, retaining the same owner at deck lookup, candidate query and card lookup boundaries.
- Missing and other-owner deck choices return 404 before candidate reads and preserve the existing active session.
- In the tested eligible-card scenario, a selected deck removed after start is rechecked and yields no card payload or consumed card.

Two temporary production mutations tested the value of the new coverage: disabling the POST guard and hard-coding the deck lookup owner to 17 each made a new case fail. The exact controller bytes were restored after each experiment, and the final 11 cases passed again. No mutation or production change is committed.

All 13 existing overview cases, all three study/test dependency syntax checks and `git diff --check` also passed locally. The `Study checks` workflow runs its scoped lints and suite on PHP 8.2, 8.3 and 8.4; existing overview CI remains separate. CI outcomes are recorded on the pull request.

## Verification boundaries

These tests execute the real current `StudyController` and input helpers with a fixed synthetic clock, in-memory session data, and authentication/store/render/redirect collaborators. Deck records and owner checks in the store double are synthetic. The assertions verify controller request policy and forwarding to that model interface, not actual SQL authorization, session middleware, HTTP status delivery, CSRF, review transactions, duplicate persistence, scheduling or browser behavior. No private configuration, application bootstrap, database, session files, server or browser is opened. No interface or production rendering change is made.

The required CONTRIBUTING commands `php tests/run.php`, `php tests/http.php` and `php tests/http.php --subdirectory` were attempted on this checkout; each exited 1 because the runner is absent. Public entry/assets and the schema remain absent, and the existing `DeckController.php` syntax error still blocks full application verification. The upload remains an archive rather than extracted runtime source; it was not opened or extracted. These scoped results do not establish full-app readiness. Installer PR #4, search feedback PR #6 and result feedback PR #8 remain independent; closed runtime restoration PR #3 is not repeated.
