# Local verification record

## SQL checkout portability - 13 December 2026

This increment starts from main `a578bc3dbabc635a4fb84ccb25c2575dc057888f` and resolves the Windows failure recorded on 9 December. With `core.autocrlf=true` and no tracked attributes file, Git stored both public SQL files as LF but checked them out as CRLF. The unchanged demo unit suite reproduced **8 passed, 1 failed** at `The SQL import matches the shared PHP source` before the correction.

The new [.gitattributes](../.gitattributes) pins only `database/schema.mysql.sql` and `database/brainloop.sql` to `text eol=lf`. In this clean task worktree, both SQL files were verified free of edits and recreated from the index with those attributes active. Their working bytes then exactly matched the unchanged index and HEAD blobs, with no CR bytes; staged and unstaged SQL diffs were empty. `git ls-files --eol` reported `i/lf w/lf` and `text eol=lf` for both. The launcher, PowerShell and PHP control paths retained unspecified attributes; no global Git setting was changed.

XAMPP PHP 8.2.12 then passed all four existing database-free suites: demo **9/9**, scheduler/helpers **41/41**, Learn **32/32**, and subject-filter **9/9** with `mbstring` disabled. The exact-byte assertion, PHP code, SQL statements, sample content, tests and workflows are unchanged. [Checkout guidance](TESTING.md#sql-fixture-line-endings), local Markdown paths/anchors, changed-file scope and `git diff --check` were checked successfully.

No private configuration, credentials, learner records or running services were accessed or changed. No database, HTTP, Apache or browser checks were run for this checkout-policy increment, and no new hosted run is claimed here. Earlier test results and limitations retain their original dates and scope.

## Private-file staging guard - 12 December 2026

At main `8549e9285641a370a06f99a99ccd848b33e6224a`, no `.gitignore` was tracked even though the contribution and setup instructions relied on it. A baseline `git check-ignore --no-index` check left the synthetic local-configuration, installation-lock and test-artifact paths unignored. This increment adds the repository ignore file and [staging guidance](../README.md#5-check-the-database-connection-settings); it changes no application, database, workflow or runtime behavior.

Git ignore checks used NUL-delimited path strings only, without creating or opening private files. All 17 private/runtime paths were ignored; all 14 public/source paths remained visible, including configuration examples, the database schema/starter SQL, study-pack CSVs, tests and documentation assets. A tracked-path check found no existing tracked file matched by the new rules; this is a filename check, not a credential or history audit. Markdown destinations/anchors, the changed-file scope and `git diff --check` passed.

No private configuration, credentials, learner records or running services were accessed or changed. No existing tracked files were removed or untracked. Local application, database, HTTP and browser suites were not rerun for this repository-staging change; their earlier recorded results retain their dates and scope.

## Account and data-location guide - 10 December 2026

This documentation-only increment starts from main `29f0d796d275228fcd7c3bd17f5a11f70190b4e8`. The README troubleshooting table now links to [Find your cards on the right installation](FINDING_YOUR_CARDS.md): a guide to checking the website/account, clearing filters, understanding one-question and due-review views, and distinguishing CSV content transfers from a database backup.

Claims were checked against the current public source: database selection in `app/config.php` and `app/core/Database.php`; owner/filter and CSV behavior in `DeckController`, `Store` and the deck templates; one-question study rendering in `StudyController` and the study view; and readiness handling in `LocalInstaller`. The existing study-pack guidance also states that copying CSVs does not synchronize separate databases. No diagnosis of a particular learner's installation or account is claimed.

Local Markdown destinations/anchors and the changed-file scope were checked, and `git diff --check` passed. The existing database-free subject-filter suite passed all nine cases with XAMPP PHP 8.2.12 and `mbstring` disabled. Application, schema, workflow and runtime files are unchanged. No private settings, credentials, live records or running services were read or changed; no database, HTTP, Apache or browser checks were run for this documentation increment. Earlier verification results retain their dates and scope.

## CI documentation refresh - 9 December 2026

This documentation-only increment starts from main `e3a9fdb8a6be4cb324ca3d7d6c98b36e839b502a`. It corrects the current workflow path and separates the hosted matrix from the historical local class-release gate in [TESTING](TESTING.md#continuous-integration). The earlier class-release handoff retains its historical date and scope. No application, test, workflow, configuration or runtime file changes are included.

### Hosted evidence inspected on 9 December

The [main push run 47981694101](https://github.com/Uttamest/BrainLoop/actions/runs/47981694101) executed on **8 December 2026**, at the exact base revision above. GitHub run/job metadata confirmed that all four jobs completed successfully. The checked-in [workflow](../.github/workflows/subject-filter-checks.yml) runs three PHP 8.2/8.3/8.4 unit/filter jobs and one PHP 8.4 integration job using a disposable MySQL 8.4 service.

Each unit/filter job passed three scoped lints, nine subject-filter cases without `mbstring`, 41 scheduler/helper unit cases, nine demo unit cases and 32 Learn unit cases. The integration job passed 71 public-source PHP syntax checks and these eight suite runs:

| Suite | Passed | Failed |
| --- | ---: | ---: |
| `tests/run.php` | 95 | 0 |
| `tests/demo.php` | 26 | 0 |
| `tests/learn.php` | 45 | 0 |
| `tests/learn-store.php` | 28 | 0 |
| `tests/learn-http.php` | 39 | 0 |
| `tests/learn-http.php --subdirectory` | 39 | 0 |
| `tests/http.php` | 92 | 0 |
| `tests/http.php --subdirectory` | 95 | 0 |
| **Integration total** | **459** | **0** |

These counts exclude the 34 real-Apache checks in the historical 493-assertion local gate. This run does not verify database integration on PHP 8.2/8.3, XAMPP/Apache setup, browser layout or keyboard use, a formal accessibility audit, classroom acceptance or production deployment. The December 4 local results below retain their own date and scope.

### Local documentation checks on 9 December

The workflow path and documented commands were checked against this checkout, local Markdown links/anchors were checked, and `git diff --check` passed. No GitHub run for this new documentation commit is claimed here; the linked run covers its base revision.

Existing database-free checks were rerun with XAMPP PHP 8.2.12: subject-filter **9 passed**, scheduler/helpers **41 passed**, Learn **32 passed**. Demo unit checks returned **8 passed, 1 failed** at `The SQL import matches the shared PHP source`. Read-only regeneration confirmed exact byte equality is false but equality after only CRLF-to-LF normalization is true. The generated SQL and checked-in file were not changed, and the failing local check is not reported as passing. The hosted Linux demo suite above passed all 26 cases independently.

No local database, HTTP, Apache or browser checks were rerun for this documentation-only change. Existing preview processes, learner records and private settings were not accessed or changed. No presentation, interview, human review, backup/restore or deployment activity is inferred from this evidence.

## Concise documentation - 7 December 2026

We added [BrainLoop_Project_Documentation_Concise.pdf](BrainLoop_Project_Documentation_Concise.pdf), a short version of the report built from [PROJECT_DOCUMENTATION_CONCISE.md](PROJECT_DOCUMENTATION_CONCISE.md). A structure script confirmed the eight exact section headings, all nineteen exact prompt labels in order, the exact team table, three diagrams and no leftover guidance lines. Every factual claim was then checked against the code and the dated records. Eighteen statements were corrected before release: overstated process claims became plans or dated facts, and imprecise technical wording was made exact. No code, test or website file changed in this step, so the results below still apply.

## Final submission pass - 4 December 2026

Later on 4 December 2026 we prepared the final submission. This pass reformatted the source for readability and added short comments, replaced the presentation with Presentation V2 and updated the documents. It changed no code, no schema and no page. The changes are listed in [CHANGE_SUMMARY.md](CHANGE_SUMMARY.md). Checks ran on the same PC and versions as the section below.

### Backup before the pass

Before any change we saved a full copy of the project, a `mysqldump` of the learner database and its `CHECKSUM TABLE` values in a private folder outside both project copies.

### Code compared with the backup

- **PHP:** all 70 files were compared with the backup using PHP's own tokenizer, ignoring only whitespace and comments. All 70 have identical code tokens. Inline HTML, string literals and the newline after each closing tag are part of the comparison.
- **CSS:** all five style sheets have the same rules once comments and whitespace are ignored. `styles.css` and `responsive.css` were reformatted from minified lines; the formatter also wrote `.5` as `0.5`, quoted attribute values and spaced `!important`, which mean the same in CSS.
- **Scripts and SQL:** the three PowerShell scripts have the same PowerShell tokens apart from comments, and `START_LOCAL.cmd` has the same commands. `schema.mysql.sql` and the regenerated `brainloop.sql` have the same SQL apart from added `--` comment lines. No line endings changed in the scripts, and no non-ASCII text was added to them.

### Tests on the final files

The full gate ran on the final files: **493 assertions passed, 0 failed**, and **all 70 PHP files** passed syntax checks.

| Suite | Command | Passed |
| --- | --- | ---: |
| Model and scheduler | tests/run.php | 95 |
| Demo and standalone SQL import | tests/demo.php | 26 |
| HTTP at host root | tests/http.php | 92 |
| HTTP under /BrainLoop | tests/http.php --subdirectory | 95 |
| Actual Apache fresh copy | tests/apache-copy.php | 34 |
| Learn engine and model | tests/learn.php | 45 |
| Learn persistence | tests/learn-store.php | 28 |
| Learn HTTP at root | tests/learn-http.php | 39 |
| Learn HTTP under /BrainLoop | tests/learn-http.php --subdirectory | 39 |
| **Total** | | **493** |

### Website appearance and behaviour compared

Headless Microsoft Edge recorded 82 states of the website, once from the backup and once from the final files. Each recording used a disposable copy in htdocs with its own temporary database imported from `database/brainloop.sql`, and reduced motion was switched on. The states were every public page, the 404 page, invalid registration and login, every signed-in page, an invalid new deck, a due review (question, revealed answer, results) and a Learn session (question, feedback, results), at 1440x900 and 390x844.

- **HTML:** identical in 82 of 82 states, after the usual normalisation (form tokens, clock times, ids, shuffled choices) and the `?v=` stamp that the site adds to style-sheet links from the file's modification time.
- **Computed styles:** for every element, 60 layout and style properties plus its position and size were identical in 82 of 82 states.
- **Screenshots:** 66 of 82 were pixel-identical. The rest differ only in the clock time printed on the page (for example 08:19 UTC and 08:58 UTC), the random order of multiple-choice answers, and 2 anti-aliased pixels in a decorative drawing on the register page. Two recordings of the unchanged backup differ in the same way (72 of 82 identical).

The disposable copy and its database were removed afterwards.

### Learner data

The checksums of all eight tables in the learner database matched the values recorded before the pass. The tests and the browser comparison used temporary databases only.

### Project copies and package

After the final sync, the Desktop copy and the served copy in `C:\xampp\htdocs\BrainLoop` were identical: 154 files and 25 directories, compared by relative path and SHA-256. A read-only check of the served copy returned the home, login and features pages and the style sheet, refused `docs/`, `app/` and `README.md` with 403, and answered an unknown path with 404. The submission ZIP was extracted into a temporary folder and matched the project file for file by SHA-256. It contains no private settings file, database dump or log. The only password in the package is the documented sample-account password, plus a placeholder password used by the GitHub Actions test database.

### Presentation and documents

- [Presentation_V2.pptx](Presentation_V2.pptx) (22 slides) was produced and checked on this PC: Microsoft PowerPoint opened it, exported every slide as an image for inspection and saved [Presentation_V2.pdf](Presentation_V2.pdf). The PPTX passed an Open XML structure validation. The speaker notes run from 0:00 to 20:00 without gaps, and each note's title matches its slide.
- [Presentation_V2_Speaker_Notes.pdf](Presentation_V2_Speaker_Notes.pdf) (23 pages) and [Professor_Possible_QnA.pdf](Professor_Possible_QnA.pdf) (66 questions) were printed from HTML with headless Microsoft Edge, and their pages were inspected.
- Every factual claim in the slides, notes, answers and new document sections was checked against the source code; 76 statements were corrected before release.
- The report still has the eight professor headings and all nineteen prompts in order, and the report PDF was regenerated.
- The earlier decks were removed from `docs/` and kept in the private backup.

### Scope of this evidence

These are local results. We have not tested the deck or the demo on the classroom PC or projector, the public GitHub repository was not updated, and no hosted CI run is claimed.

## 4 December 2026 - interface refinement and final gate

On 4 December 2026 we made an interface refinement pass and then ran the full local gate again. The pass changed HTML templates, CSS and PHP only. It added no JavaScript and did not change the schema. Tests ran on Windows 11 with PHP 8.2.12, PDO MySQL, XAMPP Apache 2.4.58 and genuine Oracle MySQL Community Server 8.4.13.

### Baseline before changes

Before editing anything, we re-ran the full gate: **477 assertions passed, 0 failed**, and **all 70 PHP files** passed syntax checks. This matches the earlier Learn result recorded further below.

### Final gate

After the changes, the gate passed **493 assertions with zero failures**, and all **70 PHP files** passed syntax checks.

| Suite | Command | Passed | Change from baseline |
| --- | --- | ---: | ---: |
| Model and scheduler | tests/run.php | 95 | 0 |
| Demo and standalone SQL import | tests/demo.php | 26 | 0 |
| HTTP at host root | tests/http.php | 92 | +5 |
| HTTP under /BrainLoop | tests/http.php --subdirectory | 95 | +5 |
| Actual Apache fresh copy | tests/apache-copy.php | 34 | 0 |
| Learn engine and model | tests/learn.php | 45 | 0 |
| Learn persistence | tests/learn-store.php | 28 | 0 |
| Learn HTTP at root | tests/learn-http.php | 39 | +3 |
| Learn HTTP under /BrainLoop | tests/learn-http.php --subdirectory | 39 | +3 |
| **Total** | | **493** | **+16** |

All database suites used their own temporary MySQL schemas. The Apache suite used its own temporary htdocs copy.

### The 16 new assertions

We added eight checks. Each runs at the host root and under /BrainLoop, which gives sixteen assertions.

In tests/http.php:

1. A page that renders its own breadcrumb shows one location trail, and the main navigation says Flashcards.
2. The deck deletion page states how many flashcards will be removed.
3. Show answer returns the learner to the answer and rating buttons (`#study-answer`).
4. Due ratings preview when a new card returns ("Next review in 10 minutes", "1 day", "4 days").
5. Practice says the card's due date will not change, and shows no next-review preview.

In tests/learn-http.php:

6. The feedback page title announces the checked result ("Not quite").
7. Quick review says "One try per card" instead of showing an attempt counter.
8. A missed written answer restates the wording and punctuation rule.

These checks read the rendered HTML. Focus rings, contrast and layout are not covered by PHP assertions; they were part of the interface review below and stay in the manual checklist in [TESTING](TESTING.md).

### Browser captures

These checks are separate from the 493 PHP assertions. We drove headless Microsoft Edge with an authoring script kept outside the website. It ran against a disposable copy of the site with its own temporary database, not the normal learner database.

- **74 full-page captures before** and **74 after** the changes, at **1440x900** and **390x844**, covering every public and signed-in page.
- Flows covered: a Learn session (multiple choice, a deliberate miss, the written answer "Hello." for "What does 안녕하세요 mean?", then Finish early), a partial Quick review, and a due review with reveal and rating.
- No horizontal overflow, no console errors and no HTTP errors were recorded.
- The disposable copy and its temporary database were removed afterwards.

On the same disposable copy we also ran an automated structural HTML scan of 21 public and signed-in pages at 1440x900. It found no duplicate ids, every form control labelled, every link and button named, alt text on every image, exactly one h1 per page, no skipped heading levels, a main landmark on every page, and no script elements or inline event handlers. This is a structure check, not a formal accessibility audit.

### Interface review

A structured review of those captures and the source found **61 issues**. We checked each one against the code and the tests, merged duplicates and rejected nitpicks. **35 were confirmed and fixed.** The main changes:

- The navigation item "Study" is now "Flashcards" in the sidebar, mobile bottom bar and mobile menu. The /study route is unchanged and its heading is still "Scheduled reviews". Pages with their own breadcrumb no longer show a second, conflicting trail.
- Every text field and select shows a 2px focus ring; Learn mode cards and answer choices use a solid ring. Secondary text that carries information was darkened to at least 4.5:1. This was a self-check against WCAG 2.2 AA targets, not a formal audit.
- During a flashcard or Learn session on a phone, the bottom bar is hidden; the Menu button still reaches every page.
- Due-review ratings say when the card returns. The preview uses the same Scheduler::schedule() call that Store::review() makes when the rating is saved, and nothing is written until the learner rates. Practice says the due date will not change.
- Show answer lands on the answer and rating buttons. Learn feedback says what happens next, and form hints and errors are linked to their fields.

SQL, prepared statements, owner checks, CSRF, POST-only changes, nonces, revision checks, transactions, the schema, routes, sample content and the Learn, Quick review, due and practice rules were left unchanged by design.

### Learner data and project copies

We backed up the normal learner database privately before starting; the backup is not part of the project package. After the pass, we compared its table checksums with the ones taken before work: all eight tables were identical, so the checks and captures did not touch learner data.

The primary working copy (C:\Users\acer\OneDrive\Desktop\BrainLoop) and the served copy (C:\xampp\htdocs\BrainLoop) are synchronized and compared by relative path, directory list and SHA-256. This comparison is part of our release step and is repeated after the final synchronization.

### Report, screenshots and presentation

- All ten screenshots in docs/screenshots were recaptured from the refined interface under the same filenames.
- [BrainLoop_Project_Report.pdf](BrainLoop_Project_Report.pdf) was regenerated from [PROJECT_REPORT.md](PROJECT_REPORT.md) through a print layout in headless Edge. The authoring script is not part of the package.
- At this point the presentation was a 22-slide deck (BrainLoop_Presentation.pptx with a PDF export). It was produced and checked on this PC: Microsoft PowerPoint opened the PPTX, exported every slide as an image for inspection and saved the PDF, and the PPTX passed an Open XML structure validation. It has since been replaced by Presentation V2 (see the final submission pass below).
- A 16-slide first draft of Presentation V2 was checked the same way on 4 December 2026. It was later extended into the final 22-slide Presentation V2.

### Scope of this evidence

These checks do not establish formal accessibility certification, a usability study with learners, load or capacity testing, a production deployment, a hosted CI run of the full local gate, historical test-first chronology, or the completed 8 December presentation and acceptance, which are still planned. The public GitHub repository was not updated in this pass. [GITHUB_EVIDENCE.md](GITHUB_EVIDENCE.md) describes a separate, older snapshot verified on 2 December.

Earlier verification records follow with their original dates. They describe the project as it was at that time.

## 4 December 2026 (earlier) - Learn, Quick review and upgrade verification

This was the gate for the Learn increment, before the interface refinement above. It passed **477 assertions with zero failures**, plus syntax checks for **all 70 PHP files**. Tests ran on Windows with PHP 8.2.12, PDO MySQL and genuine Oracle MySQL Community Server 8.4.13. The current totals are in the section above.

| Suite | Passed | Main evidence |
| --- | ---: | --- |
| Model and scheduler | 95 | Existing scheduling, ownership and database behavior |
| Demo and standalone SQL import | 26 | Eight-table import, sample content, preservation and installer recognition |
| HTTP at host root | 87 | Existing account, content and flashcard flows |
| HTTP under /BrainLoop | 90 | Mounted links, cookies, forms and assets |
| Actual Apache fresh copy | 34 | Browser setup, index page, login, MySQL and review |
| Learn engine and model | 45 | Mixed questions, normalization, full queues and unavailable cards |
| Learn persistence | 28 | Ownership, atomic counters, revisions, deletion and saved earned totals |
| Learn HTTP at root | 36 | Request methods, CSRF, answer withholding, replay and completion |
| Learn HTTP under /BrainLoop | 36 | The same Learn behavior in the copied-folder layout |

All database runners used randomly named, owned temporary schemas and scoped test identities. The Apache runner used its own temporary htdocs copy. Test fixtures did not change the normal learner database.

The gate caught and corrected first-run recognition of the two additive Learn tables. A regression now checks that an existing six-table installation stays configured, receives both new tables, and preserves every existing row. A second check rejects a malformed Learn table missing its queue-position uniqueness constraint. Fresh eight-table setup and phpMyAdmin-style SQL import both close setup correctly.

### Browser and rendered-interface checks

For the Learn increment, the actual application passed **197 headless-browser checks**, covering **56 page/viewport combinations** at **375, 768, 1024 and 1440 pixels**. A separate set of **117 HTML render checks** also passed. These counts are separate from the 477 PHP assertions.

The browser completed a ten-card Learn session with **21 real submitted answers**, including one deliberate miss and the required written recalls. It completed Quick review with **exactly ten submitted answers**. Selected-deck distractors, keyboard radio selection, Tab/Enter submission, Continue, resume, partial exit, result persistence and responsive overflow checks passed. No browser or HTTP errors were recorded. These activities used a disposable demonstration database, not the normal sample account's history.

Eight screenshots were captured from the real disposable application for this update. Choice, written and feedback screenshots framed the whole question panel. Other captures showed the dashboard, overview, results, mobile view and three sample decks. These files were later recaptured from the refined interface under the same filenames (see the section above), so the images now in docs/screenshots show the refined interface.

### Report and presentation review

The report version reviewed at that point contained 58 pages and ten diagrams. Every page was rendered and inspected. Its cover roles, eight chapter headings and nineteen prompts were checked against the professor's reference. The presentation reviewed at that point had 22 slides with a planned 1,200-second delivery and 300 seconds per speaker. All slides were rendered and inspected individually; repaired text wraps and diagram layouts were rendered and checked again. Saved notes contained the intended cues and sources, with native bullets and consistent headings. This review does not claim that an exported PowerPoint file was tested in the classroom. In the later pass above, the report PDF was regenerated and the presentation was rendered and inspected again.

### Scope of this evidence

The checks establish the recorded local behaviors. They do not establish a retention improvement, measured multi-user capacity, formal accessibility certification, production deployment, historical test-first chronology or completed 8 December classroom acceptance. The pinned GitHub checks documented in GITHUB_EVIDENCE.md concern a separate earlier remote revision. This local Learn update was not pushed to GitHub.

Earlier verification records follow with their original dates.

## November 30, 2026 - rating refactor and professor-template alignment

We reran the automated checks on Oracle MySQL Community Server 8.4.13 after consolidating the PHP recall-rating definitions. Before editing, the 95 model checks and 90 mounted HTTP checks passed. After editing, all 330 checks passed: 95 model, 24 sample/SQL import, 87 host-root HTTP, 90 mounted HTTP and 34 actual Apache fresh-copy checks. All 61 PHP files passed syntax checks.

The source changes preserve the four rating values, zero-count defaults, validation messages, scheduling formulas, schema and browser workflow. Before/after source hashes and the diff were recorded outside the project folders. See [REFACTORING_RECORD.md](REFACTORING_RECORD.md).

The professor-template revision adds the eight required documentation sections, architecture views, reuse/license inventory and a three-year handoff plan. The manual browser checks below were performed on November 29; the November 30 work does not claim a new manual browser run.

## November 29, 2026

We checked this revision on Windows using PHP 8.2.12, PDO MySQL, XAMPP Apache and **Oracle MySQL Community Server 8.4.13**.

| Check | Recorded result |
| --- | --- |
| PHP syntax | 61 files checked; 0 syntax errors |
| PowerShell launch/setup syntax | 0 parse errors |
| Scheduler, helpers, model and database suite | 95 passed; 0 failed |
| Sample content and SQL import suite | 24 passed; 0 failed |
| HTTP suite at host root | 87 passed; 0 failed |
| HTTP suite mounted at /BrainLoop/ | 90 passed; 0 failed |
| Fresh-copy setup through actual Apache | 34 passed; 0 failed |
| MySQL connection | Actual server product/version checked; UTC, utf8mb4 and 6 InnoDB tables (before the two Learn tables were added) |
| Local launcher | Existing local server/Apache recognized; connection check completed |
| phpMyAdmin connection | HTTP 200; BrainLoop MySQL selected; actual MySQL 8.4.13 and Import action present |
| Sample account | Correct published login; 3 decks and 30 cards |
| Browser workflow | Korean card text, search, answer withholding/reveal, saved practice result and Progress page checked |
| Responsive navigation | Representative screens checked at 375, 768, 1024 and 1440 pixels without horizontal page overflow |
| Mobile navigation | Menu/Close, all main destinations, settings, study guide and logout visible; five main tasks in the bottom bar at that time |

The model, HTTP and sample tests used isolated temporary MySQL schemas and accounts. The Apache test used its own temporary htdocs copy and database. Each runner cleaned up its owned fixtures. Hosted GitHub Actions and public HTTPS deployment were not run as part of these local checks.

The sample SQL import was tested on a fresh database and imported again. The checks confirmed three decks, thirty cards, Korean text, a verified password hash, no imported review history, and preservation of an existing changed password or edited card. The importer does not create MySQL users or change database-server passwords.

We also used the actual sample account for one browser practice review of a Korean card. The resulting practice event is real and remains visible in this PC's sample progress. All thirty cards stayed due; practice did not change their scheduled dates. A fresh installation from brainloop.sql starts without that event.

## Existing data and source copies

Before changing the database connection, source folders and the existing database were backed up outside htdocs. The existing learner's one account, one deck, two cards, two progress records and two history records were transferred to MySQL and checked. Sample content was added under a separate sample account.

The previous database files and older verification records were retained outside the current project package. They were not presented as evidence for the new MySQL checks.

The release process compares relative file paths, directory lists and SHA-256 hashes between Desktop/BrainLoop and htdocs/BrainLoop after synchronization. Source copies use the same MySQL connection; live database records remain outside the project folders.

Both copies use the default root/blank-password connection without app/config.local.php. This also lets a full folder copy on another PC reach first-time setup when its database has not been imported yet.

## Reproduce the checks

From the project folder with MySQL running, these commands reproduce the nine runs in the current gate, followed by the connection diagnosis:

    & "C:\xampp\php\php.exe" tests/run.php
    & "C:\xampp\php\php.exe" tests/demo.php
    & "C:\xampp\php\php.exe" tests/learn.php
    & "C:\xampp\php\php.exe" tests/learn-store.php
    & "C:\xampp\php\php.exe" tests/learn-http.php
    & "C:\xampp\php\php.exe" tests/learn-http.php --subdirectory
    & "C:\xampp\php\php.exe" tests/http.php
    & "C:\xampp\php\php.exe" tests/http.php --subdirectory
    & "C:\xampp\php\php.exe" tests/apache-copy.php
    & "C:\xampp\php\php.exe" scripts/diagnose.php

Apache must also be running for the fresh-copy test. The syntax check commands are in [TESTING](TESTING.md). The browser captures need the separate authoring script, which is not part of the package. The planned classroom presentation and acceptance on 8 December 2026 remain separate from the local checks recorded here.
