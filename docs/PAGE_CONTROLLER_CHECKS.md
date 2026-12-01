# Page controller checks

## November 28, 2026 (Asia/Seoul)

The team refactored `PageController` in main `2c8485e`. This independent increment adds checks for the dashboard and analytics paths without changing production code or depending on the installer checks in open PR #4.

Run the suite with PHP 8.2 or newer and the DOM extension:

```sh
php -d output_buffering=0 tests/page-controller.php
```

All 13 cases passed locally on XAMPP PHP 8.2.12. They check:

- Both overview modes retain the signed-in owner's statistics, decks, daily counts, recall ratings and activity, with the correct page title. Each mode is tested with each of two signed-in synthetic owners who have different collection/history values.
- A rejection from the authentication collaborator stops both modes before obtaining a store or reading/rendering private data.
- Failures from each of the five data reads propagate unchanged, without rendering partial statistics as a successful overview.
- The real shared renderer, layout and two page views render populated and empty collections. Checks cover escaped owned deck text, absence of the other owner's deck/link, mounted `/BrainLoop/` links, the main/heading structure, zero statistics, empty guidance, no invented activity and no scripts. Empty daily/ratings fixtures preserve the actual store contract of 14 zero-count days and four zero-valued recall ratings.

To verify that these regressions detect owner drift, each of the five controller data reads was temporarily redirected to synthetic owner 29 instead of signed-in owner 17, one at a time. A separate mutation hard-coded the current user to owner 17. Every mutation made the suite fail. The exact original controller bytes were restored after each check, and the final suite passed again. No mutation or production change is committed.

All eight overview/test dependency syntax checks and `git diff --check` passed locally. The `Overview checks` workflow runs the same scoped lints and suite on PHP 8.2, 8.3 and 8.4 with DOM. CI outcomes are recorded separately on the pull request.

## Search query feedback — November 29, 2026 (Asia/Seoul)

The team made search independent of `DeckController` in `de1b6f0`. Its new validator silently replaced rejected queries with an empty search. A regression run against that source passed four search cases and failed five rejection/correction cases before this increment's production change.

Rejected searches now return 422 with an announced, described field error. Ordinary overlong text remains escaped in the input for correction. Malformed UTF-8, NUL, nontext values and remaining ASCII controls are rejected without echoing those bytes. Blank/whitespace searches remain ordinary empty searches; valid queries retain the current 200-character Unicode limit and trimmed value. Invalid and blank searches perform no result reads, and rejected queries are no longer presented as empty searches or searches with no matches.

Run the additional suite with:

```sh
php -d output_buffering=0 tests/search-controller.php
```

All ten search cases and the existing 13 overview cases passed locally on PHP 8.2.12 with output buffering disabled. Search checks execute the real controller through its injected synthetic store and then render the real shared layout and search view. They cover safe draft/quote escaping, malformed values, 200/201 Unicode characters, valid results for two signed-in owners, valid queries with no matches, correction clearing errors, authentication rejection before reads and original data-error propagation. DOM checks verify the error association/alert, native mounted GET form/links, preserved draft values, response status and absence of misleading result guidance on rejection. No JavaScript is added.

All ten scoped dependency syntax checks and `git diff --check` passed. The existing `Overview checks` workflow now includes both suites and the search dependencies on PHP 8.2, 8.3 and 8.4. CI outcomes are recorded separately on the pull request.

## Boundaries of this evidence

The tests execute the real page controller and presentation files. Authentication and render boundaries are isolated collaborators; overview store access is isolated, and search uses its injected synthetic store. Captured responses are passed to the real shared renderer with an explicit synthetic user. No application bootstrap, private configuration, database, session files, browser server or production data is opened. The checks establish controller behavior with its authentication/owner inputs, not the correctness of SQL authorization, authentication middleware, sessions or HTTP routing.

The existing `DeckController.php` syntax failure still prevents full application loading. Main also still lacks the public entry point/assets, database schema and broader `tests/run.php`/`tests/http.php` runners referenced in README. Full application syntax, HTTP/database integration, browser layouts and accessibility therefore remain unverified. The search error uses the existing field-error presentation, but no styled browser, keyboard or screen-reader audit is claimed while runtime/assets are missing. Earlier runtime restoration PR #3 remains closed and unmerged; it is not repeated here. Installer PR #4 is still independent of this change.
