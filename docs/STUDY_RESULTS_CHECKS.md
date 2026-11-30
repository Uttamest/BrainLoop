# Study result checks

## December 1, 2026 (Asia/Seoul)

The results view treated `completed = 0, total = 0` as a successful completion and also claimed saved reviews or updated due dates when someone left before reviewing a card. It now says that no cards were reviewed and that this session saved no reviews. Positive completed/partial sessions retain their existing copy, metrics, recall counts, mode guidance and return links.

Reachability was checked separately with the real `StudyController` from main `14bdab4` and an in-memory synthetic store/request harness: starting with one candidate and removing it before `show()` produced a finished summary with zero completed and zero total; starting and immediately exiting produced zero completed, total one and `abandoned = true`. This was a controller-only check with no database, server or persisted harness, not an HTTP integration result.

Run the committed shared-view suite with PHP 8.2+ and DOM:

```sh
php -d output_buffering=0 tests/study-results.php
```

Before the view change, both zero-review cases failed while both positive-review cases passed. All four cases now pass locally on XAMPP PHP 8.2.12. They render eight summaries through the real shared renderer, layout and results view: due/practice modes with zero eligible cards, no reviews before early exit, completed positive reviews and partial positive progress. Assertions cover accurate headings/explanations, unchanged workload/recall counts, mode-specific guidance, the main heading, no scripts and mounted `/BrainLoop/` return/analytics links.

All 13 existing overview cases, all six result/test dependency syntax checks and `git diff --check` also passed locally. The independent `Study result checks` matrix runs those scoped lints and the view suite on PHP 8.2, 8.3 and 8.4; existing overview CI remains separate. CI outcomes are recorded on the pull request.

## Current source and verification limits

The suite supplies an explicit synthetic user and summary to the real renderer. It opens no application bootstrap, private configuration, database, session files, HTTP server or browser. These DOM assertions do not verify real review persistence, controller/routing integration, SQL ownership, session middleware, styled layouts, keyboard navigation, screen readers or accessibility conformance.

The latest upload `11e97c7` replaced only `BrainLoop.zip`; it did not add extracted runtime files. The archive was not opened or extracted. Current source still lacks public entry points/assets, the schema and `tests/run.php`/`tests/http.php`. The updated CONTRIBUTING commands `php tests/run.php`, `php tests/http.php` and `php tests/http.php --subdirectory` were attempted again; each exited 1 because its input file is absent. The required styled viewport/keyboard review cannot be performed against this checkout while its runtime and CSS are missing; no such review or screenshot is claimed. The production change preserves the existing page structure and CSS hooks.

The team independently corrected the StudyController prefix and replaced the old deck-controller dependency in `14bdab4`. Open PR #7's prefix correction is therefore superseded; its old lifecycle harness also needs the new POST request context before it can be used against current main. That is a separate maintainer review task, not repeated here. Existing `DeckController.php` syntax failure and the absent runtime still block full application verification. Installer PR #4 and search-feedback PR #6 remain independent; closed restoration PR #3 is not repeated or reopened.
