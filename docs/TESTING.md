# Testing BrainLoop

We check the scheduler separately from the database, then test the full browser workflow through HTTP and an actual Apache copy. The recorded results are in [VERIFICATION](VERIFICATION.md).

## Run the checks

Start local MySQL first. Open PowerShell in the BrainLoop folder and run each suite with XAMPP's PHP:

    & "C:\xampp\php\php.exe" tests/run.php
    & "C:\xampp\php\php.exe" tests/demo.php
    & "C:\xampp\php\php.exe" tests/learn.php
    & "C:\xampp\php\php.exe" tests/learn-store.php
    & "C:\xampp\php\php.exe" tests/learn-http.php
    & "C:\xampp\php\php.exe" tests/learn-http.php --subdirectory
    & "C:\xampp\php\php.exe" tests/http.php
    & "C:\xampp\php\php.exe" tests/http.php --subdirectory
    & "C:\xampp\php\php.exe" tests/apache-copy.php

The last command also needs XAMPP Apache on port 80 and the C:\xampp\htdocs folder (set BRAINLOOP_TEST_XAMPP_PATH if XAMPP is somewhere else). Tests need PHP 8.2+, PDO MySQL and DOM. HTTP tests also need proc_open and allow_url_fopen in CLI PHP.

The local test administrator is root with an empty password. This is the local database login, not the website's sample login (demo@brainloop.local). A different test server can be selected using BRAINLOOP_TEST_DB_HOST, BRAINLOOP_TEST_DB_PORT, BRAINLOOP_TEST_DB_USER and BRAINLOOP_TEST_DB_PASSWORD. Use a local development/test server: the tests create and drop their own temporary schemas and accounts.

## What each suite checks

| Suite | Main checks |
| --- | --- |
| tests/run.php | Deterministic rating intervals, UTC/date boundaries, validation/escaping, MySQL vendor/settings, constraints, transactions, ownership, retries, CSV-related data handling, real analytics and practice preserving schedules |
| tests/demo.php | Shared starter content, Korean UTF-8, demo hash, eight-table import, idempotence, edited-password/card preservation, legacy six-table additive upgrade preserving all rows, and rejection of malformed Learn queue-position uniqueness |
| tests/learn.php | Choice/written grading, Unicode matching/bounds, nonce/phase transitions, repeat-until-learned rules, Quick review, unavailable cards, and isolated MySQL engine-to-store integration |
| tests/learn-store.php | Full 205-card persistence, private/fixed selections, optimistic revisions, rollback, totals, partial/completed results, current text/deletion, cascades, and unchanged scheduled progress/history |
| tests/learn-http.php | Real authenticated Learn forms, accepted/invalid answers, feedback/continue/exit, saved results, private access and stale submissions. Interface regression checks: the feedback page title announces the result ("Not quite"), Quick review says "One try per card" instead of an attempt counter, and a missed written answer restates the wording and punctuation rule |
| tests/learn-http.php --subdirectory | The Learn workflow under /BrainLoop/ with installation-prefixed forms, assets and redirects, including the same interface checks |
| tests/http.php | Registration/login/logout, private routes, deck/card forms, CSRF, owner access, answer withholding/reveal, ratings, stale submissions, partial sessions, search, settings, CSV, sample script and rendered links. Interface regression checks: a page with its own breadcrumb shows one trail and the navigation says Flashcards, the deck deletion page states how many flashcards will be removed, Show answer returns to `#study-answer`, due ratings preview when a new card returns ("Next review in 10 minutes / 1 day / 4 days"), and practice says the due date will not change |
| tests/http.php --subdirectory | The same workflow and interface checks through /BrainLoop/, checking route and redirect prefixes |
| tests/apache-copy.php | A new temporary htdocs copy, local browser setup, retained local database settings, sample content, private paths and a real saved review |

The interface regression checks were added on 4 December 2026. They are ordinary assertions inside tests/http.php and tests/learn-http.php, so each one runs at the host root and under /BrainLoop (eight checks, sixteen assertions). They check the rendered HTML text and links. They do not check colours, focus rings or layout, which stay in the manual checklist below.

On 4 December 2026 the nine runs passed 493 assertions with no failures. The per-suite counts are in [VERIFICATION](VERIFICATION.md).

The fixtures use randomly named schemas/accounts. The Apache test uses a randomly named htdocs directory and checks its owned path before cleanup. Normal accounts and learning records are excluded from these fixtures. Each suite returns a nonzero exit code if a check fails.

For checks that do not connect to MySQL:

    & "C:\xampp\php\php.exe" -n tests/subject-filter.php --without-mbstring
    & "C:\xampp\php\php.exe" tests/run.php --unit-only
    & "C:\xampp\php\php.exe" tests/demo.php --unit-only
    & "C:\xampp\php\php.exe" tests/learn.php --unit-only

A unit-only pass covers the scheduler, helpers, sample content and the Learn engine; it does not mean database integration has been checked. The separate subject-filter command uses `-n` to check exact Unicode filtering without loading `mbstring` from php.ini.

## SQL fixture line endings

`tests/demo.php` compares the checked-in sample import with PHP-generated SQL byte for byte. The [.gitattributes](../.gitattributes) rules keep `database/schema.mysql.sql` and `database/brainloop.sql` checked out with LF endings, including on Windows with `core.autocrlf=true`. The exact-byte assertion remains unchanged.

Inspect the checkout and run its database-free comparison with:

    git ls-files --eol -- database/schema.mysql.sql database/brainloop.sql
    & "C:\xampp\php\php.exe" tests/demo.php --unit-only

Both paths should report `i/lf`, `w/lf` and `text eol=lf`. Existing files may retain CRLF until refreshed; adding attributes alone does not necessarily rewrite them. Preserve any local SQL edits and verify in a clean worktree before refreshing an existing checkout.

## Manual navigation and responsive checks

1. Open the homepage, guide, login and About page. Confirm the current page is underlined in the public header.
2. Check the sample login panel and sign in with the sample account.
3. Find Dashboard, My decks, Learn, Flashcards, Progress and Search in the desktop sidebar, the mobile bottom bar and the mobile Menu. Flashcards opens /study, whose heading is "Scheduled reviews".
4. Open each starter deck. Confirm Korean characters display correctly and the deck page offers Learn this deck, Quick review, Review due cards and Practice flashcards.
5. Add a deck/card, submit invalid fields, and confirm that labels and messages explain what to fix. Open the delete page for a deck and check that it states how many flashcards will be removed.
6. Start a due review with Review due cards (or from Flashcards). Try to recall, then select Show answer and confirm the page lands on the answer and the rating buttons. Check that each rating says when the card returns ("Next review in ..."), rate, and inspect the results.
7. Use Practice flashcards. Confirm the note "This card's due date will not change" and that future due dates are kept.
8. Open Progress and Search, then use the back links and breadcrumbs. Each page should show one location trail.
9. Use the keyboard only. Every text field and select should show a clear focus ring; Learn mode cards and answer choices use a solid ring; the white button on the purple call-to-action band uses a white ring.
10. Check the mobile Menu/Close control and the bottom navigation. On a phone width, start a flashcard session and a Learn session: the bottom bar is hidden while the session is open, and the Menu button still reaches every page. In a flashcard session, Back to deck and Finish session stay available; in Learn, Back to deck, Finish early, Check answer and Continue can be reached without hunting.
11. Inspect representative pages at 390 (or 375), 768, 1024 and 1440 pixels wide for overflow or blocked controls. On a 1440x900 screen, confirm the sidebar scrolls to its last link instead of clipping it.
12. Start Learn for one deck and for all decks; answer a choice and then a written question, deliberately miss once, inspect the feedback and verify the retry queue. The feedback should say what happens next, and a missed written answer should restate that letter case and extra spaces are ignored but wording and punctuation must match.
13. Reach two correct answers, including at least one written, for a card; confirm that "learned this session" counts only that rule-qualified card. Finish early and inspect the saved partial result, including cards marked "Not answered".
14. Use Quick review for one pass. Confirm the "One try per card" label, honest correct and missed counts, no learned credit, and unchanged due dates/history. Remove a selected card and check the honest unavailable result.

The automated structural HTML scan on 4 December 2026 (21 pages, recorded in [VERIFICATION](VERIFICATION.md)) also checked that no script elements or inline event handlers are rendered. It is useful evidence for our HTML/CSS/PHP implementation, but it does not replace manual usability testing. The 4 December 2026 browser captures recorded in [VERIFICATION](VERIFICATION.md) are separate from the PHP totals, and the script that drove them is not part of the package.

## PHP and PowerShell syntax

Use php -l for the root entry point and PHP files under app, public, scripts and tests (70 files on 4 December 2026):

    & "C:\xampp\php\php.exe" -l index.php
    Get-ChildItem app, public, scripts, tests -Recurse -Filter *.php | ForEach-Object { & "C:\xampp\php\php.exe" -l $_.FullName }

Parse PowerShell launch/setup files before trying them on a fresh computer. After changing the sample content source, run scripts/build-import.php and check that the generated SQL matches the shared PHP content.

## Continuous integration

The current repository workflow is [Subject filter checks](../.github/workflows/subject-filter-checks.yml), triggered by pushes and pull requests. The historical class-release references to `.github/workflows/ci.yml` do not identify a file in this checkout.

| Job | Environment | Checks |
| --- | --- | --- |
| `subject-filter` (three matrix jobs) | PHP 8.2, 8.3 and 8.4 | Three dependency syntax checks, the Unicode subject-filter suite with `mbstring` disabled, and `run.php`, `demo.php` and `learn.php` with `--unit-only`. |
| `integration` (one job) | PHP 8.4 with PDO MySQL and DOM; disposable MySQL 8.4 service | Refuse a checkout containing private local configuration; lint public PHP source; run all eight non-Apache database and HTTP commands listed above, including root and `/BrainLoop/` flows. |

Rechecked on **9 December 2026**: the [main push run](https://github.com/Uttamest/BrainLoop/actions/runs/47981694101) for [`e3a9fdb`](https://github.com/Uttamest/BrainLoop/tree/e3a9fdb8a6be4cb324ca3d7d6c98b36e839b502a), executed on **8 December**, completed with all four jobs successful. Its integration log records **71 PHP syntax checks** and **459 assertions passed, 0 failed**. MySQL/HTTP integration is verified on PHP 8.4 only; the other PHP versions run the database-free jobs. Per-suite counts and the historical Windows unit-check failure are in the [9 December verification record](VERIFICATION.md#ci-documentation-refresh---9-december-2026); the [13 December record](VERIFICATION.md#sql-checkout-portability---13-december-2026) documents the targeted checkout fix.

The historical **493** local assertions include **34 Apache-copy checks** that this workflow does not run. Hosted CI also does not establish browser layout, keyboard usability, accessibility conformance, classroom acceptance or production deployment. The [2 December GitHub evidence](GITHUB_EVIDENCE.md) retains its older revision and scope; it is not the current run record. The project plan names 8 December for the class demonstration; completion requires its own evidence.
