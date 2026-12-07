# BrainLoop engineering handoff

**Documentation revision: 4 December 2026.** This appendix covers the 3 December Learn increment and the 4 December interface refinement pass, and supports Sections 5–8 of the professor's project template. Test records keep their execution dates. The public GitHub repository is a separate, older snapshot and was not updated in this pass. Our classroom presentation and submission remain planned for 8 December 2026.

## 1. What we inspected

We inspected the root and public entry points, PHP bootstrap/helpers, controllers, views, `Store`, scheduling/setup/sample services, MySQL schema/import, local launch scripts, test runners, license, and GitHub workflow. Installed executables and license files supplied the runtime inventory.

| Item | Evidence and limit |
| --- | --- |
| Source architecture | `index.php`, `public/index.php`, and the files under `app/` show the actual responsibilities described below. |
| Verified runtime versions | Apache HTTP Server **2.4.58**, PHP **8.2.12**, Oracle MySQL Community Server **8.4.13**, and phpMyAdmin **5.2.1** were read from installed executables/version files. |
| Read-only connection check, November 30 | `scripts/diagnose.php` confirmed actual MySQL **8.4.13**, connection timezone **+00:00**, charset **utf8mb4**, and **6/6 InnoDB tables**. It read no learner account/study records and changed no stored data. The two Learn tables were added on 3 December, so the current schema has eight tables. |
| Final local gate, 4 December 2026 (after the interface refinement pass) | **493** automated checks passed with **0** failures, plus **70** PHP files passed syntax. Model/scheduler 95; demo and SQL import 26; HTTP root/mounted 92/95; real Apache fresh copy 34; Learn engine 45; Learn persistence 28; Learn HTTP root/mounted 39/39. The **16** new assertions are eight checks, each run at the site root and under `/BrainLoop`. See [VERIFICATION.md](VERIFICATION.md) and [report-metrics.json](report-metrics.json). |
| Baseline re-run, 4 December 2026 (before the refinement pass) | Earlier the same day, before any interface change, **477** checks passed with **0** failures and **70** PHP files passed syntax. HTTP root/mounted were 87/90 and Learn HTTP root/mounted 36/36; the other suites had the same counts as the final gate. |
| Browser captures, 4 December 2026 | Headless Microsoft Edge, driven by an authoring script outside the website, ran against a disposable copy of the site with its own temporary database; both were removed afterwards. **74** full-page captures before and **74** after the changes, at 1440x900 and 390x844, cover every public and signed-in page, a Learn session (multiple choice, a deliberate miss, a written answer, Finish early), a partial Quick review, and a due review with reveal and rating. No horizontal overflow, console errors or HTTP errors were recorded. A structured interface review of the captures and the source found **61** issues; after checking each against the code and tests, **35** were confirmed and fixed. These captures are separate from the PHP total. |
| Learner data during the 4 December pass | All suites used their own temporary MySQL schemas, and the Apache suite used its own temporary htdocs copy. The normal learner database was backed up privately before work, and its table checksums were compared after the pass. |
| Earlier browser checks, 4 December 2026 (Learn increment, before the refinement pass) | **197** browser checks across **56** page/viewport cases at 375, 768, 1024 and 1440 pixels, plus **117** separate HTML render checks, passed with no failures. These counts are separate from the PHP suite total. |
| Initial Learn persistence, December 3 | **27** checks passed on an owned temporary genuine MySQL schema. They cover full 205-card persistence, ownership, fixed selections, stale revisions, rollback, saved results, deletion and unchanged scheduled progress/history. |
| Earlier automated gate, November 30 | **95** model/database, **24** demo/import, **87** root HTTP, **90** mounted HTTP, and **34** Apache fresh-copy checks passed: **330** automated checks, plus **61** PHP syntax checks. This remains the dated record for the rating refactor. |
| Earlier browser checks, November 29 | Sample login, Korean search, practice and responsive navigation passed. These browser observations keep their own date. |
| Git state | `git status`, `git remote -v`, and `git log` each reported **not a Git repository** in the inspected folder. A separate public repository was verified on December 2 at `fe61f0323a33703415148997999663a2fdb28716`, with real commits and merged pull requests. This local folder is not that Git checkout, and the public repository was **not updated** in the 4 December pass. See [GITHUB_EVIDENCE.md](GITHUB_EVIDENCE.md). |
| CI state | `.github/workflows/ci.yml` exists. It configures push/pull-request checks on PHP 8.2/8.3/8.4 with a MySQL 8.4 service, PDO MySQL and DOM. No hosted run of that local full-regression workflow was verified. Four separate targeted remote workflows passed at the pinned revision. Static Pages deployment also succeeded, but it does not run PHP/MySQL. |
| Team responsibilities | Our team allocation is recorded in [TEAM_CONTRIBUTIONS.md](TEAM_CONTRIBUTIONS.md). Commit counts, hours and attendance were not available as supporting records. |

## 2. Architectural views

The overview figure below puts the logical, process, development and physical views on one page. The subsections give the source-level detail behind each quadrant.

![Four architectural views of BrainLoop: logical, process, development and physical](uml/architecture-views.svg)

### Logical view: the responsibilities learners depend on

We organize BrainLoop around account access, private content, Learn and Quick review, traditional review scheduling, and learning progress. `AuthController` handles accounts; `DeckController` handles content and CSV; `StudyController` coordinates reveal/rating; `LearnController` coordinates choice/written responses and feedback; `PageController` supplies dashboard/search/analytics data. `Store` composes `LearnStore` for owner-scoped Learn persistence. `LearnSession` supplies pure grading/state transitions; `Scheduler` calculates due dates. Views reuse shared layouts and partials.

Learners reach these responsibilities through six main navigation items: Dashboard, My decks, Learn, Flashcards, Progress and Search. Flashcards opens `/study`, whose page heading is "Scheduled reviews"; this item was labelled Study before 4 December, and the route did not change. A deck page offers "Learn this deck", "Quick review", "Review due cards" and "Practice flashcards".

User, Deck, Flashcard, Card Progress, Review History, Login Attempt and Learn session/item records are MySQL rows and PDO associative arrays. Authentication and browser study state use PHP session arrays. `LearnSession` is the actual service class that transforms those arrays; it is not an entity class for the similarly named database table. The [domain model](uml/domain-model.svg) shows these eight persistent concepts with their key attributes and the multiplicities the application enforces. The [database ERD](uml/database-erd.svg) shows the eight tables, their keys and the `ON DELETE` rule of every foreign key.

The separation supports maintainability and privacy: templates do not build database queries, the scheduling service does not read HTTP input or connect to MySQL, and private data is selected through an authenticated owner's ID. The database schema supplies foreign keys, cascades, unique email/progress/submission constraints, and due/history indexes.

**Evidence:** `app/controllers/*.php`, `app/models/Store.php`, `app/services/Scheduler.php`, `app/views/`, and `database/schema.mysql.sql`.

### Process view: what happens while the application runs

The browser sends normal GET/POST requests to Apache. PHP checks the session, request method, CSRF token, and relevant ownership rules, then either renders HTML or redirects after a successful POST. MySQL is a separate process reached through PDO. There is no background review worker: the due queue is selected when the learner starts a session using `due_at <= current UTC time`.

For a due flashcard review (UC03; the Learn flow, our primary use case, follows below):

1. `StudyController::start()` stores an owned card-ID queue, mode, progress, reveal flag, and fresh nonce in `$_SESSION`.
2. `show()` renders the question. It removes the answer/explanation from the supplied card data until reveal has been requested.
3. A reveal POST validates the nonce, marks the current card revealed, and redirects (303) to the flashcard session page (`/study/session`). The form's `#study-answer` fragment survives the redirect, so the browser lands on the answer and rating buttons.
4. On a due review, the rating buttons then say when the card would return (for a new card: "Next review in 10 minutes / 1 day / 4 days"). `show()` builds this preview with the same pure `Scheduler::schedule()` call that `Store::review()` makes when the rating is saved; nothing is written until the learner rates. Practice says "This card's due date will not change."
5. A rating POST validates the reveal state, rating, and nonce. `Store::review()` starts a transaction and locks the progress row with `SELECT ... FOR UPDATE` before reading scheduling state.
6. For a due review, `Scheduler` returns the next state/date and the transaction saves that schedule together with one review-history row. A unique submission key and session nonce prevent repeated credit. Practice records actual activity while leaving scheduling fields unchanged.
7. A fresh nonce and next card follow, or the session result page displays completed work. Exiting retains the already saved reviews and reports partial completion honestly; the result page says how many cards were not rated and that they stay due.

Native PHP session files coordinate requests using the same session; MySQL row locks protect scheduling when separate sessions reach the same card. The current installation uses one web node and calculates review queues during requests.

For Learn, the controller freezes **every selected owned card**, with no traditional 200-card queue cap. Choices use distinct answers from the selected deck, or all owned decks for all-deck selection, with a separate 200-answer distractor-pool bound. `LearnSession` uses written recall after a success or as fallback, then grades submitted tokens or text on the server. Written equivalence normalizes Unicode whitespace and letter case; punctuation and wording still matter. Invalid or blank responses add no attempt.

Learn returns unfinished and missed cards to the queue tail. A card is learned **this session** after two accumulated correct recalls including at least one written recall. The successes need not be consecutive, and the label is not proof of permanent retention. Quick review gives each selected card one accepted attempt, reports correct and missed answers honestly, and never labels a card learned. It does not automatically retry misses. Feedback says what happens next, and a missed written answer restates the matching rule (letter case and extra spaces are ignored; wording and punctuation must match).

Every accepted transition writes item counters and summary totals under a locked owned session row and expected revision. The next PHP state is published only after that transaction commits. Stale submissions cannot add credit. A card removed during an active session keeps its original identity/position, loses its live card link and becomes unavailable without learned credit. Exiting unfinished work saves a partial result; unavailable cards at finish also prevent a completed goal. Deletion after finish preserves earned summary totals, while the derived `unavailable_now` value reports currently missing content. Saved history persists, while an expired browser session does not restore its queue.

Learn and Quick review write only `learn_sessions` and `learn_session_items`; scheduled progress, traditional review history, streaks and rating charts stay unchanged. Initial written questions omit the expected answer. Choice candidates include the correct candidate without a correctness flag; expected-answer feedback follows submission. See the [Learn class](uml/learn-classes.svg), [sequence](uml/learn-sequence.svg) and [activity/state](uml/learn-activity.svg) diagrams.

**Evidence:** `app/bootstrap.php`, `public/index.php`, `app/controllers/StudyController.php`, `app/models/Store.php`, the [review sequence diagram](uml/review-sequence.svg), and the [study activity](uml/study-activity.svg), [session state](uml/session-state.svg) and [scheduling state](uml/scheduling-state.svg) diagrams.

### Development view: how we divide the source

| Module | Actual files | Responsibility |
| --- | --- | --- |
| Entry and routing | `index.php`, `public/index.php`, root/public `.htaccess` | Detect the installation prefix, dispatch routes, restrict private paths, and support `/BrainLoop/` as well as a dedicated document root. |
| Shared core | `app/bootstrap.php`, `app/core/Database.php`, `urls.php`, `helpers.php` | Autoload classes, configure sessions/headers, build local URLs, connect to genuine MySQL, escape output, and supply common form helpers. |
| Request controllers | `app/controllers/` | Validate request data and select application actions, redirects, and views. |
| Data access | `app/models/Store.php`, `LearnStore.php` trait | Prepared queries, ownership, transactions, due selection, search, analytics and revision-checked Learn snapshots. |
| Focused services | `Scheduler.php`, `LearnSession.php`, `LocalInstaller.php`, `DemoSeeder.php`, `SampleContent.php` | Scheduling, pure Learn transitions/grading, loopback setup and shared sample content. |
| Presentation | `app/views/` and `public/assets/` | Semantic HTML, reusable forms/layouts, local CSS/SVG, and project media. The About page serves a 1600px derivative of the team photo (`team-photo-1600.jpg`, about 120 KB) through `srcset`; the original 3984px photo is kept. |
| Persistence/install data | `database/schema.mysql.sql`, `database/brainloop.sql` | Eight-table schema plus the self-contained local demo import. |
| Operation and verification | `scripts/`, `tests/`, `.github/workflows/ci.yml` | Local launch/diagnostics/import generation and dependency-free PHP tests. |
| Handoff evidence | `README.md`, `docs/`, `SECURITY.md`, `CONTRIBUTING.md`, `LICENSE` | Setup, architecture, report, presentation, UML, rules, actual results, responsibilities, and license terms. |

This is an **MVC-inspired layered application** with a **repository-style Store** and a **front controller**. Native `spl_autoload_register` loads project classes. It uses PHP directly, with no installed MVC framework, ORM, Composer/npm manifests or vendored application packages. This small structure supports a copied-folder installation and keeps business rules and SQL out of templates.

### Physical view: where the current deployment lives

The observed deployment uses one Windows 11 PC. Apache/PHP serves `C:\xampp\htdocs\BrainLoop` at `http://localhost/BrainLoop/index.php`. The primary working copy is `C:\Users\acer\OneDrive\Desktop\BrainLoop`; the two copies are synchronized and compared by relative path, directory list and SHA-256. The browser communicates over local HTTP port 80; PHP connects to genuine Oracle MySQL 8.4.13 at `127.0.0.1:3306`, installed separately at `C:\BrainLoop-MySQL`. Its persistent data directory is `C:\BrainLoop-MySQL\data`, outside `htdocs`. Native PHP session files are configured under `C:\xampp\tmp`.

phpMyAdmin 5.2.1 is an optional administrative UI served through Apache for import and inspection. The local setup uses MySQL `root` with an empty password over the loopback connection. That database login is different from the website sample login (`demo@brainloop.local` / `BrainLoop123!`). A future public installation will need a restricted database user and protected deployment settings, as described in the roadmap.

![Observed physical deployment on one Windows PC](uml/physical-deployment.svg)

*Figure: Browser, Apache/PHP, native sessions, installed source, MySQL and optional administration share one Windows machine, with separate web and database processes.*

## 3. Object-oriented implementation and modeling accuracy

| Concept in our design | What the code actually implements |
| --- | --- |
| Database access boundary | `App\Core\Database` is a final class with a private static PDO reference, validated connection settings, product/version checks and schema initialization. |
| Repository/data-access responsibility | `App\Models\Store` is a final class with constructor-injected `PDO`; its methods implement owner-scoped queries, transactions and analytics. |
| Request coordination | `AuthController`, `DeckController`, `StudyController`, `LearnController`, `PageController`, and `InstallController` are six final PHP classes with static action methods. |
| Learn rules and persistence | `LearnSession` is a pure final service class over array state. `LearnStore` is a trait composed by Store; its fixed-selection/revision transaction persists separate session/item records. |
| Scheduling rule | `App\Services\Scheduler` is a stateless final class. `schedule()` accepts progress/rating and an optional fixed `DateTimeImmutable`, returning the next schedule as an array. |
| Local initialization and reuse | `LocalInstaller`, `DemoSeeder`, and `SampleContent` are actual final service classes. They validate setup, preserve existing demo credentials/content, and share the sample dataset between PHP and generated SQL. |
| User/deck/card/progress/history | These are table/record concepts represented by MySQL rows and PDO associative arrays. They have no separate authored entity classes or inheritance hierarchy. The [domain model](uml/domain-model.svg) draws them as conceptual classes; the [database ERD](uml/database-erd.svg) shows how they are actually stored. |
| Native library objects | PDO, DateTimeImmutable, DateTimeZone and DateInterval are reused PHP classes. Templates and shared helper functions remain procedural where that is simpler. |

The implementation uses objects for selected boundaries and services alongside arrays, functions, and PHP includes. Encapsulation is concentrated in database access, request coordination and focused services; the domain records remain data arrays.

## 4. Reuse and component-specific licenses

We reuse the web/database runtime and native PHP APIs rather than adding a framework. HTML/CSS and browser forms provide the interface; PHP supplies sessions, password hashing, PDO, date objects, escaping, CSV handling and file operations. The app does not call an external learning API or authentication provider. Its GitHub actions are CI references, not vendored application code.

The following inventory identifies the used components and their evidence. It is not a complete software bill of materials for every optional tool in the XAMPP distribution.

| Component and observed/reference version | License and source | Handoff treatment |
| --- | --- | --- |
| BrainLoop original software, 2026 source | **MIT**, as written in the project's [LICENSE](../LICENSE); [OSI MIT text](https://opensource.org/license/mit). | Keep the copyright/permission notice with redistributed software. The project license does not replace third-party runtime terms. |
| Apache HTTP Server **2.4.58** | **Apache License 2.0**; installed `C:\xampp\apache\LICENSE.txt` and [official Apache license](https://httpd.apache.org/docs/2.4/license.html). | If distributing the server or modifications, retain its license, applicable NOTICE/attribution and change notices. |
| PHP **8.2.12** | Installed distribution contains **PHP License 3.01** at `C:\xampp\php\license.txt`; [official 3.01 text](https://www.php.net/license/3_01.txt). | Retain the selected distribution's notices when distributing it. The [current licensing page](https://www.php.net/license/) now describes PHP License v4/BSD-3-Clause for newer PHP releases; this audit scopes 3.01 to the installed 8.2.12 runtime. |
| Oracle MySQL Community Server **8.4.13** | **GPLv2**, with the release's additional permissions and third-party notices; installed `C:\BrainLoop-MySQL\server\LICENSE`; [Oracle licensing explanation](https://www.mysql.com/about/legal/licensing/oem/). | Keep the exact release's license/notices and comply with applicable source-distribution obligations if shipping the server. MIT on BrainLoop does not relicense MySQL. |
| phpMyAdmin **5.2.1** | **GPLv2**; installed `C:\xampp\phpMyAdmin\LICENSE` and [official phpMyAdmin license](https://www.phpmyadmin.net/license/). | Keep its license/source obligations if distributing that optional administration tool. It is not required for the learner request path after setup. |
| XAMPP **8.2.12 compilation** | Apache Friends explains that the **compilation is GPL**, while contained products keep their own licenses. [Official XAMPP explanation](https://www.apachefriends.org/about.html). | Check the actual included products and their notices instead of describing the entire bundle as MIT or assigning one license to every component. This project uses a separately installed Oracle MySQL server. |
| `actions/checkout@v4` | **MIT**; [official action license](https://raw.githubusercontent.com/actions/checkout/v4/LICENSE). | Referenced by the CI YAML, not copied into BrainLoop's PHP runtime. Keep its upstream notices if the action itself is redistributed. |
| `shivammathur/setup-php@v2` | **MIT**; [official action license](https://raw.githubusercontent.com/shivammathur/setup-php/v2/LICENSE). | CI-only reference. The action's own license does not replace the licenses of PHP or other tools it installs. |
| `public/assets/images/team-photo.jpg` and its 1600px derivative `team-photo-1600.jpg` | Team-supplied group photograph used on the About page and in the presentation; **not an OSS component**. The derivative is a resized copy of the same photograph and carries the same terms. | Keep its attribution and provenance with the project. Check the photographer's rights and wider redistribution permission before a public release; no separate media license was supplied. |

Our package keeps original project code/assets separate from installed runtime binaries. The MySQL installer downloads the official distribution. A distributed runtime bundle must retain the release-specific third-party notices and main licenses. Report-generation tools are authoring utilities outside the HTML/CSS/PHP/MySQL application runtime.

## 5. Configuration management and evidence-based quality practice

We ship `.editorconfig`, `.gitattributes`, `.gitignore`, `CONTRIBUTING.md`, `SECURITY.md`, and a GitHub Actions workflow. The public repository provides separate evidence of commits, merged pull requests and hosted targeted checks at its 2 December snapshot. The local class release, including the Learn increment and the 4 December interface pass, is a different snapshot. We did not update the repository in this pass, so the local release still needs reviewed reconciliation before publication. See [GITHUB_EVIDENCE.md](GITHUB_EVIDENCE.md).

For the next maintained release, we propose a protected `main` branch and small feature/fix branches. Our review allocation follows the team specialties: Uttam coordinates shared backend/integration files, Manisha reviews CSS/layout, Suraj reviews templates/forms, and Shraddha reviews test evidence. Each change should identify its requirement/defect, list affected modules, record focused/regression results, and receive a review before integration. Conflicts should be resolved with the relevant owner, followed by rerunning affected checks. This is the next-release policy for the existing repository. Branch protection and formal peer sign-offs remain unverified.

| Practice | What we can say |
| --- | --- |
| Automated development/system tests | Native PHP CLI runners, fixed-clock scheduler assertions, negative ownership/security cases, HTTP form flows, and a real Apache fresh-copy suite exist. The dated results above are recorded local evidence. |
| Test-driven development | The order of test and implementation work was not recorded, so historical TDD is unverified. For future defects, we can retain a failing test before applying the fix. |
| Pair programming | Pair-session records were unavailable. We plan pairing for sensitive review/authorization changes. |
| Formal inspections | Signed inspection minutes, participant records and formal inspection reports were unavailable. The available evidence covers source review and regression checking. On 4 December, a structured review of the before/after browser captures and the source listed 61 interface issues, and 35 were confirmed and fixed. That is a recorded review, not a formal inspection. |
| Accessibility and usability | The 4 December pass aimed at WCAG 2.2 AA for focus rings and text contrast and was self-checked against the captures and source. There is no formal accessibility certification and no usability study with learners. |
| Continuous integration | The local full-regression workflow is configured; its hosted execution is unverified. Four targeted workflows in the separate remote snapshot passed on PHP 8.2/8.3/8.4. Its `checkout@v4`, `setup-php@v2` and `mysql:8.4` references should be reviewed/pinned appropriately when creating a controlled remote release. |
| Deployment automation | Local setup/launcher scripts exist. The local workflow has no production deployment stage. The remote static Pages deployment cannot execute the dynamic PHP/MySQL application. |

## 6. Refactoring: current evidence and the next safe steps

On **30 November 2026**, we consolidated four repeated PHP recall-rating definitions around the existing `Scheduler::RATINGS` constant. `StudyController::start()` and `Store::ratings()` now create zero counts with `array_fill_keys`; `StudyController::rate()` and the practice-rating check in `Store::review()` use the shared allowed values. The values/order, error messages, scheduling formulas, schema, transactions, URLs and page labels stayed the same.

The **3 December Learn increment** adds behavior, routes, views and two tables. It is a feature addition, distinct from the earlier behavior-preserving rating refactor. Its persistence trait keeps the new data responsibility separate while retaining the existing Store facade.

The **4 December interface refinement pass** is a usability change verified by regression checks, not a pure refactor. It changes what learners see and what screen readers announce: the Study navigation item became Flashcards, breadcrumbs follow the real section, focus rings and text contrast are stronger, due-rating buttons preview the next review, phone sessions hide the bottom bar, feedback explains what happens next, and form hints and errors are linked to their fields. SQL, prepared statements, owner checks, CSRF, POST-only mutations, nonces, revision checks, transactions, the schema, routes, sample content and the Learn, Quick review, due and practice rules were left unchanged by design. Before any change we re-ran the gate (477 passed, 0 failed); afterwards 493 passed with 0 failures. The 16 new assertions pin the new visible behavior, and the before/after browser captures are recorded in Section 1. The rating preview calls the existing pure `Scheduler::schedule()` rather than copying interval arithmetic into a template, so one scheduling rule still serves both the preview and the saved review.

The [refactoring record](REFACTORING_RECORD.md) reports **95 model checks and 90 mounted HTTP checks before editing**, followed by **95 model, 24 demo, 87 root HTTP, 90 mounted HTTP and 34 Apache checks afterward**: 330 automated checks with no failures, plus 61 syntax checks. Pre-change source, post-change hashes, diff and command logs were retained in the local backup. This is a bounded structural improvement supported by existing regression tests.

Other consolidation points are visible in the current source: local URL construction is shared in `app/core/urls.php`; navigation/layout/form feedback is reused through templates and helpers; and `SampleContent` feeds PHP setup and the generated SQL import. `tests/demo.php` verifies that the checked-in import matches its shared source, while root/mounted HTTP tests check the route contract.

The inspected local folder has no Git history. The independently verified remote history describes a different source snapshot. The dated rating-list record supports this specific refactor. Adding copied-folder deployment, changing the demo dataset or changing interface wording changes behavior and belongs in the feature history.

Our next refactoring candidates are specific and testable:

- If `Store` becomes hard to change, separate account/content/review query responsibilities behind its existing public facade. Preserve ownership predicates, return shapes, transaction boundaries and method contracts.
- Consolidate repeated validation only where real duplication has appeared. Preserve error messages/statuses unless a requirement explicitly changes them.
- Keep scheduling pure and fixed-clock testable. A pure refactor must return the same state, interval, ease, due time and counters for the same input.
- Use model plus root/mounted HTTP tests as regression gates. Data migration, changed rules, and new user behavior must be labeled separately from structural cleanup.

## 7. Deployment and maintenance handoff package

| What the new team needs | Files/artifacts to transfer |
| --- | --- |
| Install and diagnose | `README.md`, `START_LOCAL.cmd`, `scripts/start-local.ps1`, `install-mysql.ps1`, `check-server.php`, `diagnose.php`, and `configure-phpmyadmin.php`. |
| Understand configuration/security | `app/config.php`, `.env.example`, root/public Apache rules, `SECURITY.md`, `.gitignore`, and the operator's private settings through a separate protected channel if present. |
| Rebuild schema/sample content | `database/schema.mysql.sql`, `database/brainloop.sql`, `SampleContent.php`, `DemoSeeder.php`, `scripts/build-import.php`, and `scripts/seed-demo.php`. Existing demo credentials and learner edits are preserved by repeat setup. |
| Maintain study rules | `Scheduler.php`, `LearnSession.php`, `LearnController.php`, `LearnStore.php`, [SCHEDULING.md](SCHEDULING.md), and deterministic transition tests. |
| Reproduce checks | `tests/run.php`, `demo.php`, `http.php`, `apache-copy.php`, `learn.php`, `learn-store.php`, `learn-http.php`, [TESTING.md](TESTING.md), [VERIFICATION.md](VERIFICATION.md), [report-metrics.json](report-metrics.json), [REFACTORING_RECORD.md](REFACTORING_RECORD.md), and `.github/workflows/ci.yml`. The browser captures were driven by an authoring script outside the website; that script is not part of the package. |
| Explain the product/design | [PROJECT_REPORT.md](PROJECT_REPORT.md) and [BrainLoop_Project_Report.pdf](BrainLoop_Project_Report.pdf) (regenerated from the Markdown), the [UML gallery](UML_DIAGRAMS.html) with the 13 SVG diagrams in `docs/uml`, [PROJECT_PLAN.md](PROJECT_PLAN.md), [PROFESSOR_ALIGNMENT.md](PROFESSOR_ALIGNMENT.md), [TEAM_CONTRIBUTIONS.md](TEAM_CONTRIBUTIONS.md), `CONTRIBUTING.md`, this appendix and `LICENSE`. |
| Present the project | [Presentation_V2.pptx](Presentation_V2.pptx) (22 editable 16:9 slides with speaker notes) and its PDF copy [Presentation_V2.pdf](Presentation_V2.pdf); [Presentation_V2_Speaker_Notes.pdf](Presentation_V2_Speaker_Notes.pdf); [Professor_Possible_QnA.pdf](Professor_Possible_QnA.pdf); [PRESENTATION_GUIDE.md](PRESENTATION_GUIDE.md); screenshots in `docs/screenshots/`. Both deck files were produced and checked on this PC: Microsoft PowerPoint opened the PPTX, exported every slide as an image for inspection and saved the PDF. They have not been tested on the classroom PC or projector. |
| Recover actual user data | A separately protected MySQL backup plus tested restore instructions. Source and `brainloop.sql` sample import are not a backup of live learner records. |

The numbers a successor needs most often, as recorded on 4 December 2026:

| Item | Recorded value |
| --- | --- |
| Runtime | Windows 11; XAMPP Apache 2.4.58; PHP 8.2.12; Oracle MySQL Community Server 8.4.13 at `127.0.0.1:3306`; optional phpMyAdmin 5.2.1 |
| Website | `http://localhost/BrainLoop/index.php` |
| Website sample login | `demo@brainloop.local` / `BrainLoop123!` |
| Local database login | `root` with a blank password, loopback only |
| Database | `brainloop`: eight InnoDB utf8mb4 tables (`users`, `decks`, `flashcards`, `card_progress`, `review_history`, `login_attempts`, `learn_sessions`, `learn_session_items`) |
| Automated gate | 493 passed, 0 failed; 70 PHP files passed syntax (baseline earlier the same day: 477 passed, 0 failed) |
| Browser captures | 74 before and 74 after the interface pass at 1440x900 and 390x844; counted separately from the PHP total |
| UML | 13 SVG diagrams in `docs/uml`, collected in [UML_DIAGRAMS.html](UML_DIAGRAMS.html) |
| Presentation | Presentation V2: 22 slides, 20 minutes, five minutes per member; planned for 8 December 2026 |

The local demonstration uses root with a blank password through loopback only; that is not the website login. A future public service will require a restricted database user, protected credentials, HTTPS, secure cookies, restricted administrative access and protected backups.

## 8. Three-year roadmap: December 2026 to December 2029

| Period | Planned work | Evidence needed before we call it complete |
| --- | --- | --- |
| December 2026 handoff | Freeze the agreed source/schema/docs, identify the receiving maintainer, run a clean-PC install/import and the published checks, rehearse restore into a separate database, and complete the planned classroom demonstration. | Actual versions and results, a tested restore, a reviewed package, and acceptance recorded after it occurs. Preserve existing learner data and the agreed local credentials. |
| 2027: dependable maintenance | Review runtime/security updates monthly, check backups regularly, rehearse a restore quarterly, and maintain real issue/branch/review records and reconcile the local release with the verified remote. | A dated maintenance log, restore evidence, resolved defects with regression checks, and actual remote/CI results rather than only a workflow file. Files: tests, CI YAML, `SECURITY.md`, `CONTRIBUTING.md`, and verification record. |
| 2028: measured growth | Measure representative page/query cost, then add pagination/index/query improvements where a demonstrated bottleneck exists. Split responsibilities behind stable interfaces if the code needs it. | A reproducible workload, before/after measurements, reviewed schema migration/rollback steps, ownership tests and unchanged scheduling results for pure refactors. Files: `Store.php`, schema, tests and deployment notes. |
| 2029: optional wider deployment | Only if usage/ownership warrants it, move to a maintained public host with HTTPS and scoped credentials. Before multiple web nodes, plan shared session storage, secret distribution, database contention monitoring and recovery drills. | A verified deployment topology and security/restore checks. Shared sessions, replicas, queues and cloud hosting remain proposed until actually implemented and tested. Keep the agreed application stack unless a new requirement authorizes a change. |
| December 2029 review | Decide whether to continue, transfer, archive or retire the service. Update the runtime/license inventory, unresolved-risk list, data-retention/export plan and successor responsibilities. | A named owner, current source/release record, recoverable data, documented user-data handling and an explicit continuation or retirement decision. |

This proposed roadmap connects future work to the files and acceptance evidence a successor can use.
