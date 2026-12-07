# Software Engineering Project Documentation

**Course:** Software Engineering – 502098-002/3

**Department:** Intelligence Computing

**Project Title:** BrainLoop

**Submitted to:** Hamdi Ahmed

**Date:** December 2026

## Project Team (Group of 4)

| Role | Student Name | Student ID | Industry Equivalent Responsibility |
| --- | --- | --- | --- |
| Product Owner / Analyst | THAPA MANISHA | 20244114 | Requirements elicitation, user stories, stakeholder communication |
| ScrumMaster / Developer | B K SURAJ | 20244108 | Agile process management, unblocking team, backend coding |
| Lead Architect / Developer | SHRESTHA UTTAM | 20244110 | Architectural views, pattern selection, database design |
| QA Lead / Developer | KHAND THAKURI SHRADDHA | 20244122 | Test-first development, configuration management, CI/CD pipeline |

<!-- body -->

## 1. Executive Summary & Business Vision (Chapter 1)

### System Vision

Students often keep revision notes in many places, reread answers instead of testing themselves, and find it hard to know what to revise next. BrainLoop is a private flashcard website for students and self-directed learners. Learners turn their notes into decks of question-and-answer cards and practise recall before the answer is shown. They can study in four ways: guided Learn, a one-pass Quick review, scheduled due flashcards and free practice. Their progress is saved and shown honestly. The value is organised, active practice in one private place. We have not measured any effect on grades or long-term memory, so we do not claim one.

### Product Type

BrainLoop is a **generic product**. Every learner gets the same functions and adds their own subject content. No single customer commissioned it or set its requirements, so it is not a customized product. It is a student project, so we make no claim about sales or real customers.

## 2. Software Process & Agile Methodology (Chapters 2 & 3)

### Process Model

We used **incremental development**. Each increment added a small working part of the system; our dated test gates start on 29 November. This fits BrainLoop because the features depend on each other: an account must exist before a deck, a card before a review, and reviews before progress can be shown. A plan-driven approach would have fixed everything too early. Pure reuse-oriented configuration did not fit either, because the study rules are our own. Our planned schedule runs from 15 September to 8 December 2026.

| Increment | Working result |
| --- | --- |
| Foundation | Routing, sessions, database connection, public pages, register and log in |
| Learning content | Private decks and cards with validated forms |
| Recall workflow | Question, reveal, rating, scheduling and results |
| Learning feedback | Search, progress, settings, CSV import and export, local setup |
| Learn and Quick review (3 December) | Automatic grading, repeated recall and saved session results |
| Interface refinement (4 December) | Clearer labels and feedback, focus rings, contrast, phone layout |

### Agile Practices

- **User stories:** the system is specified by seven user stories (US01-US07, Section 3). Each is linked to functional requirements and acceptance checks.
- **Frequent releases:** our dated changes each ended in a working local version and a passing automated gate: 330 checks on 29 and 30 November, 477 after the Learn increment and 493 after the interface pass on 4 December. We did not publish numbered releases.
- **XP practices:** we used automated regression tests and small, separate modules. We have no records of pair programming and no proof that tests were written before the code, so we do not claim pair programming or test-first development. For the next defect we plan to write the failing test first.

### Team Organization

We used the four role names from the template. Manisha (Product Owner / Analyst) keeps the product backlog: the user stories and their acceptance conditions. Suraj (ScrumMaster / Developer) tracks tasks and blockers and coordinates the integration of forms and controllers. Uttam (Lead Architect / Developer, team leader) owns the architecture, database and integration. Shraddha (QA Lead / Developer) owns testing and release checks. Our main work areas were: Manisha CSS and visual design, Suraj templates, forms and navigation, Uttam backend, MySQL and documentation, and Shraddha testing and validation. These final roles took effect on 3 December 2026. We did not keep minutes of daily stand-ups, so we do not claim them. For the remaining work we plan a short daily status exchange (done, next, blockers) and a weekly integration review.

## 3. Requirements Engineering (Chapter 4)

### User Requirements

| ID | User story |
| --- | --- |
| US01 | As a learner, I want to organise questions into subject decks so I can revise one topic at a time. |
| US02 | As a learner, I want to attempt an answer before I see it so that studying means recall, not rereading. |
| US03 | As a learner, I want my honest rating to schedule the next review so I know which cards need attention. |
| US04 | As a learner, I want to practise any card without moving its schedule so I can revise before a test. |
| US05 | As a learner, I want my decks to stay private and exportable so I control my own material. |
| US06 | As a local operator, I want a guided XAMPP setup so the project works after copying the folder. |
| US07 | As a learner, I want automatic feedback and repeated recall until I reach a clear session goal, or one quick pass through every card. |

### System Requirements

**Functional requirements (what the system does)**

| ID | Requirement | ID | Requirement |
| --- | --- | --- | --- |
| FR01 | Register and log in; passwords stored only as hashes | FR11 | Calculate progress (totals, daily activity, ratings, streaks) from stored records |
| FR02 | Limit every private page and record to its owner | FR12 | Search the learner's own decks and cards |
| FR03 | Create, view, edit, search and delete decks | FR13 | Update profile; current password needed to change email or password |
| FR04 | Create, edit and delete flashcards | FR14 | Install or upgrade the database without losing data |
| FR05 | Import cards from CSV (max 1 MB, 500 cards, all or nothing) | FR15 | Show accurate project and team information |
| FR06 | Export a deck as CSV | FR16 | Work from any XAMPP htdocs subfolder |
| FR07 | Select due cards only (max 200 per session) | FR17 | Learn or Quick review over one deck or all decks |
| FR08 | Show the question first; reveal the answer on request | FR18 | Grade choices and typed answers; Learn repeats until two correct, one typed |
| FR09 | Save a rating and the next due date together, once only | FR19 | Save honest Learn results with revision checks |
| FR10 | Practise any card without changing its due date | FR20 | Keep Learn and Quick review separate from the review schedule |

**Non-functional requirements (constraints)**

| ID | Quality | Requirement and how we check it |
| --- | --- | --- |
| NFR01 | Security | Prepared SQL, password hashing, CSRF tokens on POST, owner checks; negative tests |
| NFR02 | Data integrity | A rating and its history are saved in one transaction; Learn saves use revision checks |
| NFR03 | Usability | Clear labels, validation messages and feedback; reviewed from browser captures |
| NFR04 | Responsive layout | No horizontal overflow at 390 px and 1440 px widths |
| NFR05 | Accessibility | Labelled fields, visible focus, 4.5:1 text contrast (self-check, not a formal audit) |
| NFR06 | Portability | Runs on XAMPP PHP 8.2+ with genuine MySQL 8.0.16+ by copying one folder |
| NFR07 | Maintainability | Controllers, data access, rules and views kept in separate modules |
| NFR08 | Predictability | The same card progress, rating and time always give the same next date |
| NFR09 | Privacy | Configuration, database files, scripts, tests and documents are blocked from the web |
| NFR10 | Efficiency | Indexed queries and bounded imports; load testing is future work |

## 4. System Modeling (Chapter 5)

### Context & Interaction

The system boundary contains the PHP application: routing, accounts, private decks and cards, study sessions, scheduling and data access. Outside it are three actors. A **Visitor** can register or log in. A signed-in **Learner** manages decks and cards, imports and exports CSV files, searches, studies in the four modes and views progress. The **Local operator** runs the first-time setup from the same computer. The browser, Apache and MySQL are the runtime environment; BrainLoop uses no external email, payment or login service.

![Figure 1. Use case diagram](uml/use-case.svg)

Our primary use case is Learn (UC07); Figure 2 follows one answer. The browser posts the answer with the CSRF token and a one-time nonce. LearnController reloads the owned card, and LearnSession grades the answer. Store then saves the result inside a transaction that locks the session row and checks its revision. Only after the commit is the learner redirected to the feedback page. A stale or repeated form earns no extra credit.

![Figure 2. UML sequence diagram: answering one Learn question](uml/learn-sequence.svg)

### Structural Model

A User owns Decks, and each Deck contains Flashcards. Each Flashcard has exactly one CardProgress record (state, due date, interval and ease) and any number of ReviewHistory rows. A LearnSession belongs to a User and is made of LearnSessionItems, one per selected card. LoginAttempt stands alone and is used for sign-in limits. In the code, these classes are MySQL tables read as PDO arrays.

![Figure 3. UML class diagram: core classes, attributes and relationships](uml/domain-model.svg)

## 5. Architectural Design (Chapter 6)

### Architectural Views

| View | BrainLoop |
| --- | --- |
| Logical | Controllers (Auth, Deck, Study, Learn, Page, Install) handle requests. The rule classes LearnSession (grading) and Scheduler (next due date) have no database code. Store and its LearnStore trait run the learner-data queries, and PHP templates render the pages. |
| Process | Each page request runs PHP inside Apache. PHP checks the method, CSRF token, input and ownership, then queries MySQL through PDO and returns HTML, a CSV file or a 303 redirect. Ratings and Learn answers use row-locking transactions. There are no background jobs. |
| Development | index.php and public/ are the entry points. app/ holds controllers, core, models, services and views; database/ the schema and import; tests/ the test scripts; scripts/ the setup tools; docs/ the documentation. Classes are loaded by a small autoloader, with no framework or Composer. |
| Physical | One Windows PC: the browser, XAMPP Apache 2.4.58 with PHP 8.2.12 on port 80, and a separate Oracle MySQL 8.4.13 server on 127.0.0.1:3306. The data folder is outside htdocs. |

### Architectural Patterns

| Pattern | Why it fits our non-functional requirements |
| --- | --- |
| Client-Server | The browser only follows links and submits forms. All rules and data stay on the server (security, privacy). |
| Layered, MVC-inspired | Controllers, rules, data access and views each have one place, so changes stay local (maintainability). |
| Front controller | Every page request passes one entry point that checks the method and CSRF token (security). |
| Repository (Store) | Apart from setup code, learner-data SQL lives in one class with owner checks and transactions (security, data integrity). |
| Server-rendered forms with Post/Redirect/Get | No JavaScript or build step, and a refresh never resends a successful form (portability, data integrity). |

## 6. Design, Implementation & Reuse (Chapter 7)

### Object-Oriented Design

| UML model element | Code |
| --- | --- |
| Domain classes (User, Deck, Flashcard, CardProgress, ReviewHistory, LoginAttempt, LearnSession, LearnSessionItem) | MySQL tables in database/schema.mysql.sql. Associations become foreign keys; multiplicities become constraints or Store rules. |
| Data access | app/models/Store.php with the LearnStore trait; receives its PDO connection through the constructor |
| Next-review rule | app/services/Scheduler.php: schedule(progress, rating, time) returns the new schedule |
| Learn rules | app/services/LearnSession.php: pure functions for grading, retries and session state |
| Use cases | Six final controller classes in app/controllers with static action methods |

We did not create PHP entity classes for the domain model. Records stay as PDO arrays, which keeps the code small, and the UML relationships are enforced by foreign keys, constraints and Store rules.

### Software Reuse & Open Source

We reused the server stack instead of writing our own: Apache HTTP Server 2.4.58 and PHP 8.2.12 from XAMPP, and Oracle MySQL Community Server 8.4.13. From PHP we use PDO, sessions, password_hash/password_verify and the CSV functions. phpMyAdmin 5.2.1 is optional for administration. A GitHub Actions configuration references actions/checkout and shivammathur/setup-php. The application has no framework, no Composer or npm packages, no JavaScript library and no external web API.

### License Management

| Component | License | How we comply |
| --- | --- | --- |
| BrainLoop source | MIT | We keep the copyright and permission notice in LICENSE |
| Apache HTTP Server 2.4.58 | Apache License 2.0 | Used as installed; its notices stay with it if redistributed |
| PHP 8.2.12 | PHP License 3.01 | Used as installed; we checked the license of this exact version |
| Oracle MySQL Community Server 8.4.13 | GPLv2 (with Oracle's notices) | Runs as a separate server; we do not bundle or modify it |
| phpMyAdmin 5.2.1 | GPLv2 | Optional tool, not part of the application or the package |
| GitHub Actions (checkout, setup-php) | MIT | Referenced in the CI file only; no code is copied into the project |

Our MIT license covers only our own code. Each reused component keeps its own license. The team photograph is our own media and is not covered by the MIT license.

### Configuration Management

We use Git with a public GitHub repository. A snapshot verified on 2 December 2026 (main at fe61f03) shows merged pull requests and four targeted GitHub Actions checks on PHP 8.2-8.4. The final local release has not been pushed yet. Until it is, we keep the working copy and the served htdocs copy identical and compare them by path and SHA-256 hash. Private settings (app/config.local.php) are ignored by Git.

Our branching strategy for further work: main stays releasable; each change gets a short feature or fix branch owned by one person; before merging, the branch is updated from main, the tests are run and another member reviews the diff. We resolve conflicts by comparing both intended behaviours with the requirement, agreeing the combined result and re-running the affected tests. This is our plan for the next changes; branch protection has not been verified on the repository.

## 7. Software Testing & Validation (Chapter 8)

### Development Testing

We tested components with seven plain PHP test scripts, run as nine suites. We used no external framework such as PHPUnit. Each suite creates its own temporary MySQL database, so learner data is never touched. Unit tests check the Scheduler with a fixed clock and the Learn rules. Database tests check constraints, ownership, rollback and revisions. HTTP tests drive real requests at the site root and under /BrainLoop, and one suite installs a fresh copy under Apache. Test cases include boundaries (empty and maximum text, 1 MB uploads, 500-card imports) and negative cases (another user's id, a missing CSRF token, a replayed rating).

| Suite | Passed | Suite | Passed |
| --- | ---: | --- | ---: |
| Model and scheduler | 95 | Learn engine | 45 |
| SQL import and sample data | 26 | Learn persistence | 28 |
| HTTP at site root | 92 | Learn HTTP at site root | 39 |
| HTTP under /BrainLoop | 95 | Learn HTTP under /BrainLoop | 39 |
| Real Apache fresh copy | 34 | **Total (4 December 2026)** | **493 passed, 0 failed** |

All 70 PHP files also pass a syntax check. We used automated testing but not test-driven development: we cannot show that tests were written before the code.

### Quality Management

We relied on source review and regression testing, not formal program inspections. For the 30 November refactor and the 4 December interface pass we ran checks before editing and the full gate afterwards. On 4 December we also captured every page in a browser before and after the interface pass (74 captures each, at desktop and phone size). A structured review of those captures and the source raised 61 issues, and we confirmed and fixed 35 of them. For future changes we plan a second-member review of the changed request path, the SQL owner checks and the page output together, including rejected cases; a failing test blocks the change. We have no signed inspection minutes, and the full gate has not run on hosted CI.

## 8. Software Evolution & Maintenance (Chapter 9)

### Refactoring Strategy

- **Shared rating list (30 November 2026):** the four rating names were repeated in four places in StudyController and Store. We replaced the copies with the existing Scheduler::RATINGS constant. The same values, order, errors and pages remained. The model and mounted HTTP checks passed before the change, and all 330 checks passed after it.
- **Readability pass (4 December 2026):** we added short comments to all 70 PHP files, split long one-line code and reformatted two minified style sheets. We proved that behaviour did not change in three ways. PHP's tokenizer shows identical code in all 70 files. The CSS rules are identical. A browser recording of 82 page states gave identical HTML and computed styles before and after. The full gate passed again (493, 0 failed).

New features such as Learn are not called refactoring, because they change behaviour.

### Future Handoff Plan

| Need | Documents and configuration files |
| --- | --- |
| Deploy | README.md, START_LOCAL.cmd, scripts/start-local.ps1, scripts/install-mysql.ps1, docs/DEPLOYMENT.md |
| Configure | app/config.php, app/config.local.example.php, .env.example, .htaccess, SECURITY.md |
| Data | database/schema.mysql.sql, database/brainloop.sql, backup and restore steps in README.md |
| Maintain | docs/PROJECT_REPORT.md, docs/uml/, docs/SCHEDULING.md, docs/ENGINEERING_HANDOFF.md, CONTRIBUTING.md |
| Verify | tests/, docs/TESTING.md, docs/VERIFICATION.md, .github/workflows/ci.yml |

Three-year plan (proposed): in December 2026, hand over and practise a restore on a second PC. In 2027, review PHP and MySQL updates and check backups monthly, rehearse a restore every quarter, and run the test gate before every change. In 2028, measure performance with a stated dataset before optimising, and add paging or indexes only where needed. In 2029, review whether to host it publicly with HTTPS, a restricted database user and protected backups, or to archive it.

## Appendix: Tools and Technologies Used

| Category | What we used |
| --- | --- |
| Project management | User stories, acceptance conditions and a planned schedule (docs/PROJECT_PLAN.md) |
| System modeling and UML | Diagrams drawn as SVG files in docs/uml |
| Version control | Git and GitHub |
| Automated testing | Our own PHP test scripts with temporary MySQL databases |
| CI | GitHub Actions: local .github/workflows/ci.yml (hosted run not verified); four separate targeted workflows passed on the public repository |
| Runtime | XAMPP Apache 2.4.58, PHP 8.2.12, Oracle MySQL Community Server 8.4.13 |
