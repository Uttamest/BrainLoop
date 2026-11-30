# Study controller checks

## November 30, 2026 (Asia/Seoul)

The team rewrote `StudyController` in `7392f6e`. A blank line before its opening PHP tag made the strict-types declaration invalid, so the controller could not load. Both the direct syntax check and the new controller suite exited 255 with `strict_types declaration must be the very first statement in the script` before this fix.

The production change removes only that leading blank line. All rewritten methods and study behavior are retained. A separate `Study checks` workflow now checks the controller, shared input helpers and regression suite on PHP 8.2, 8.3 and 8.4. It does not depend on open installer PR #4 or search feedback PR #6.

Run the focused lifecycle suite with PHP 8.2 or newer:

```sh
php -d output_buffering=0 tests/study-controller.php
```

All seven cases passed locally on XAMPP PHP 8.2.12 after the prefix correction:

- An all-decks due session starts with the authenticated owner and candidate order, keeps the answer/explanation out of the unrevealed payload, reveals it, records two ratings with the right owner/card/mode/token, rotates the next token, and finishes with actual totals/recall counts. The results payload omits internal card state and ownership metadata; unrelated session settings survive.
- Practice includes a future card and passes the practice flag to the review boundary.
- Stale submissions, rating before reveal and invalid ratings preserve the queue/counts and perform no review write.
- Removed and no-longer-due cards are skipped without credit; a card due exactly at the fixed test clock remains eligible.
- Empty or invalid choices create no study session, and an early exit retains the workload without awarding credit for unreviewed cards.
- A different signed-in owner cannot resume the prior active session or view its result payload.

The seven study cases, all 13 existing overview cases, all three study dependency syntax checks and `git diff --check` passed locally. CI outcomes are recorded separately on the pull request.

## Limits and unavailable checks

The suite executes the real controller and input helpers with a fixed clock, synthetic store, authentication/render/redirect collaborators and in-memory `$_SESSION`. It opens no application bootstrap, private configuration, database, session files, HTTP server or browser. Store calls are asserted at the boundary; real SQL ownership, review transactions, duplicate submission persistence and practice scheduling are not verified here. The tests cover the all-decks path, not deck-specific requests, presentation, middleware, CSRF, routing or browser accessibility.

The updated `CONTRIBUTING.md` was read before this change. Its required `php tests/run.php`, `php tests/http.php` and `php tests/http.php --subdirectory` commands were attempted: each exited 1 because the runner is absent. A full application cannot be verified before editing in this checkout: the public entry point/assets and schema are still missing, and `DeckController.php` still has its existing syntax failure. Deck-specific study also depends on the unresolved DeckController interface. These blockers remain outside this prefix correction; no database, HTTP, styled layout, keyboard or screen-reader result is claimed. Closed runtime restoration PR #3 is not repeated.
