# Software Engineering Project Documentation

**Course:** Software Engineering – 502098-002/3

**Department:** Intelligence Computing

**Project Title:** BrainLoop

**Submitted to:** Hamdi Ahmed

**Date:** December 2026

**Project Team (Group of 4)**

| Role | Student Name | Student ID | Industry Equivalent Responsibility |
| --- | --- | --- | --- |
| Product Owner / Analyst | THAPA MANISHA | 20244114 | Requirements elicitation, user stories, stakeholder communication |
| ScrumMaster / Developer | B K SURAJ | 20244108 | Agile process management, unblocking team, backend coding |
| Lead Architect / Developer | SHRESTHA UTTAM | 20244110 | Architectural views, pattern selection, database design |
| QA Lead / Developer | KHAND THAKURI SHRADDHA | 20244122 | Test-first development, configuration management, CI/CD pipeline |

These final roles took effect on 3 December 2026. Uttam remains our team leader.

Confirmed contribution areas: Uttam mainly worked on the backend, MySQL, integration, GitHub and documentation while taking part across the project; Manisha on CSS, visual design and responsive layouts; Suraj on frontend templates, forms and navigation; Shraddha on testing, validation and regression checks.

Planned project period: 15 September-8 December 2026. Our presentation and submission are planned for 8 December 2026.

Document revision: 4 December 2026.

## 1. Executive Summary & Business Vision (Chapter 1)

### System Vision

BrainLoop helps learners turn scattered revision notes into private decks, attempt recall before revealing an answer, and return to material when it is due. Our intended users are students and self-directed learners who need a clear review workflow. The value is organized practice and understandable progress records; we have not measured an improvement in grades or long-term retention.

### Product Type

We classify BrainLoop as a generic learning-product design developed as a student project. Different learners receive the same account, deck, card, review and progress functions. No external customer commissioned a bespoke organizational workflow. The current class project is not evidence of commercial sales, market adoption or a paying customer base. Custom subject content belongs to each learner; it does not change the underlying product classification.

Students often keep revision material across notebooks, documents, and disconnected files. Locating the right question, deciding what to review, and noticing missed revision can take time away from learning. BrainLoop addresses this organizational problem with private decks, concise questions and answers, an explicit review queue, and a record of study activity.

The application is intended for university and college students, examination preparation, language learning, and self-directed revision. It is a learning organizer and recall practice tool. It does not promise a particular examination result or a scientifically measured retention percentage.

### Objectives

- Provide an understandable account and private workspace for each learner.
- Support complete deck and flashcard creation, editing, search, import, export, and deletion.
- Keep the answer out of the initial study response so learners attempt recall first.
- Use deterministic recall ratings to update actual MySQL due dates and preserve review history.
- Display activity, due counts, streaks, and deck progress from stored records.
- Run locally by copying the whole folder into XAMPP htdocs and opening its index page.

### Four study modes

A deck page offers four buttons: "Learn this deck", "Quick review", "Review due cards" and "Practice flashcards". The main navigation has Dashboard, My decks, Learn, Flashcards, Progress and Search. The Flashcards item opens the "Scheduled reviews" page (route /study), where due reviews and practice for every deck start.

| Mode (button) | Session goal and behavior | Persistent effect |
| --- | --- | --- |
| Learn ("Learn this deck") | Select one deck or all decks. Questions mix multiple choice and written answers. Unfinished and missed cards come back. A card counts as learned in that session after two accumulated correct responses, including at least one written answer. | Saves learn_sessions and learn_session_items only. "Learned" means the session goal was met; it is not proof of permanent retention. |
| Quick review ("Quick review") | One accepted attempt per selected card, with honest correct or missed feedback. Missed cards do not return. | Saves learn_sessions and learn_session_items only. Quick review never labels a card learned. |
| Due flashcards ("Review due cards") | Review only due cards: reveal the answer, then rate Again, Hard, Good or Easy. The scheduler sets the next due date. A session has at most 200 cards. | Updates card_progress and appends review_history in one transaction. |
| Practice flashcards ("Practice flashcards") | Reveal and self-rate any card at any time, including cards that are not due. | Appends a practice row to review_history; due dates and other scheduling fields stay unchanged. |

Learn and Quick review never write card_progress or review_history. They therefore do not move due dates, inflate review-history streaks or change rating charts. Their saved result pages report their own session activity, without promising future retention.

### Scope boundary

The delivered scope covers a single PHP application, MySQL persistence, browser forms, and local Apache hosting. Email delivery, password-reset emails, public deck sharing, mobile applications, payment processing, and external authentication are outside this release. The interface runs without JavaScript or a frontend build system.

The distinction between a system specification, its implementation, and a test result follows the introductory lecture discussion of software processes and essential quality attributes. [L01, PDF p 5; L02, PDF pp 1 to 3]

### Stakeholders, feasibility and professional responsibility

| Stakeholder | Need | Project response |
| --- | --- | --- |
| Learner | Private, organized revision and clear next steps | Owned decks, due reviews, understandable ratings, genuine activity data. |
| Project team | Maintainable work allocation and integration | Shared design conventions, PHP modules, task responsibilities, regression tests. |
| Class assessor | Evidence connecting engineering decisions to working software | Requirements, design models, traceability, test record, demonstration plan. |
| Local installation operator | Reliable setup, backup, and protected configuration | MySQL launcher, SQL import or browser setup, protected folders, and local instructions. |

### Feasibility assessment

Technical feasibility is supported by the installed XAMPP environment, PHP 8.2 or newer, the PDO MySQL driver, and a MySQL server. The website uses semantic HTML and CSS; no package installation or browser scripting is needed. A local installation can operate without an external API or an internet connection once the source and required server software are present.

Operational feasibility depends on a learner being able to understand decks, questions, answer reveal, and self-ratings. Empty states and direct labels reduce the amount of instruction required. The setup guide distinguishes the database administrator used during installation from the ordinary BrainLoop learning account.

We use our existing computers, PHP, MySQL, and Apache for development and local demonstrations. Our budget therefore focuses on the equipment and software already available. We assess the remaining work through deliverables and acceptance criteria.

### Ethical and privacy responsibilities

We store each learner's name, email address, password hash, and study records. Ownership checks protect those records from other accounts. Our About page introduces the team using our group photograph, names, student IDs, and contribution areas. We are responsible for respecting privacy, crediting resources, and checking the study material we include. [L01, PDF pp 10 to 12]

## 2. Software Process & Agile Methodology (Chapters 2 & 3)

### Process Model

We chose an iterative and incremental approach because the learning workflow can be checked in small working parts. Our plan starts with accounts and decks, then adds flashcards, scheduled study, analytics, local setup, and interface refinement. Each increment has acceptance criteria and integration checks. [L02, PDF pp 4 to 5 and 15 to 16]

Our process artifacts include seven user stories, requirements, acceptance cases, a planned incremental schedule and automated regression runners. We borrow backlog and review ideas from agile development. The available package does not establish dated frequent releases, daily standups, pair-programming sessions or a test-first development history. We therefore describe those routines prospectively rather than present them as completed Scrum or XP practice. [L03, PDF p 7 and pp 12 to 15]

| Increment | Working outcome | Review evidence |
| --- | --- | --- |
| Foundation | Routing, sessions, database connection, public pages | Setup and syntax checks; protected-route behavior. |
| Learning content | Owned decks and cards with validated forms | CRUD, ownership, multiline text, and empty-state checks. |
| Recall workflow | Question, reveal, rating, scheduling, and results | Fixed-clock scheduler tests and HTTP study checks. |
| Learning feedback | Search, analytics, profile, CSV, and setup | Real-history calculations and negative/edge cases. |
| Learn and Quick review | Automatic grading, repeated recall, two Learn tables, saved results | Learn engine, persistence and Learn HTTP suites; the Learn increment gate passed 477 assertions with 0 failures (4 December, before the interface refinement). |
| Interface refinement (done, 4 December 2026) | Flashcards navigation label, one breadcrumb trail, focus rings and contrast, phone focus mode, clearer feedback in all four modes | Full gate before editing (477 passed, 0 failed) and after (493 passed, 0 failed); 74 before and 74 after browser captures. |
| Release preparation | Documentation, presentation deck and class demo | Report and deck updated on 4 December. Clean-PC trial, rehearsal, backup check and the 8 December presentation are planned. |

The interface refinement on 4 December 2026 was the last increment before release. It changed HTML, CSS and PHP only: no JavaScript, no schema change, and no change to the study rules, routes or security checks. We re-ran the full gate before any change, then made the changes together with 16 new assertions for the new behavior, and re-ran the gate. A structured review of the browser captures and the source raised 61 issues; after checking each against the code and tests, we confirmed and fixed 35. Section 7 records the results.

### Agile Practices

| Practice | What is established | How we will manage the next change |
| --- | --- | --- |
| User stories and increments | US01-US07, FR/NFR, acceptance cases and the planned delivery sequence exist. | Use one small goal with acceptance conditions; complete the learner path before optional features. |
| Regression feedback | Native PHP test runners cover scheduling, MySQL, HTTP and copied-folder Apache behavior. | Run focused checks while editing and the full gate before release. |
| Frequent releases | The current working package is available. The 4 December refinement is a dated local increment with a before and after gate, but it was not published as a versioned release. | Record a versioned package, changes and actual checks for each subsequent release. |
| Pair work and TDD | We have no dated pair-work log or test-before-code chronology, including for the 16 assertions added on 4 December. | Use a failing behavior check for the next defect; record the sequence if claiming TDD. |
| Scrum ceremonies | The four professor roles are assigned for the final handoff on 3 December; earlier standup minutes remain unavailable. | Use the assigned owners for requirements, coordination, architecture and QA; record future ceremonies when they occur. |

### Team Organization

For the final handoff, Manisha is Product Owner / Analyst; Suraj is ScrumMaster / Developer; Uttam is Lead Architect / Developer and team leader; Shraddha is QA Lead / Developer. Manisha maintains learner requirements and acceptance criteria; Suraj coordinates remaining tasks and blockers; Uttam owns architectural and MySQL integration decisions; Shraddha owns test and release evidence. Their confirmed CSS, frontend, backend and testing contributions remain separate in Appendix C.

The exact industry-responsibility wording on the cover defines each assigned remit. It is not a record that past Scrum ceremonies, test-first chronology or a production CI/CD deployment occurred. For example, Suraj retains his frontend focus while coordinating PHP request integration with Uttam; Shraddha will apply test-first checks to future fixes without rewriting the historical test sequence.

For remaining work we propose a brief daily status exchange covering completed work, next work and blockers, plus a weekly integration review. The shared task record should name the requirement, owner, acceptance check and any shared-file dependency. A change affecting a form, controller and query needs agreement across the relevant owners before integration. We have no attendance record establishing that this routine occurred on every earlier day.

Incremental delivery suits the dependency chain: a card must exist before it can be reviewed; review history must exist before progress can be validated. We retain a planned deadline and baseline requirements so iteration does not become uncontrolled scope growth. Reuse of Apache, PHP and MySQL is part of implementation, while the overall project process remains incremental rather than a wholesale off-the-shelf product configuration.

## 3. Requirements Engineering (Chapter 4)

### User Requirements

| Story | Learner goal | Primary requirements |
| --- | --- | --- |
| US01 | As a learner, I want to organize questions into subject decks so I can revise a topic without searching unrelated notes. | FR03, FR04, FR12 |
| US02 | As a learner, I want to attempt an answer before seeing it so my session involves recall rather than immediate rereading. | FR07, FR08 |
| US03 | As a learner, I want my honest rating to schedule the next review so I know which cards need attention. | FR09, FR11 |
| US04 | As a learner, I want optional practice without moving my schedule so I can revise before a class or test intentionally. | FR10 |
| US05 | As a learner, I want my decks to remain private and exportable so I control my learning material. | FR02, FR06, FR13 |
| US06 | As a local operator, I want a guided XAMPP setup so the project works after copying the folder. | FR14, FR16 |
| US07 | As a learner, I want automatic choice/written feedback and repeated recall until I meet a clear session goal, or one quick pass through every selected card. | FR17 to FR20 |

We use user stories to express a learner's goal and use cases to describe the main interaction and its alternatives. The UML use case diagram groups the main tasks; Appendix A gives their conditions and outcomes. [L03, PDF p 7; L05, PDF pp 6 to 8]

These requirements are grounded in the revision workflow and project constraints. We do not claim stakeholder interviews or surveys that were not recorded. The team can refine the backlog after a learner performs the acceptance scenarios, while preserving traceability to the agreed baseline.

### System Requirements

### Functional system requirements

The following requirements describe observable application behavior. They are expressed separately from implementation choices so that a reviewer can test what a learner receives. Functional requirements identify services; quality requirements constrain those services. This separation follows Requirements Engineering. [L04, PDF pp 5 to 9 and 18 to 24]

| ID | Functional requirement | Acceptance condition |
| --- | --- | --- |
| FR01 | Register and authenticate learners | Validate name/email/password; reject duplicate email; hash passwords; regenerate the session after sign-in. |
| FR02 | Protect private routes and resources | Anonymous requests reach login; every owned resource is constrained to the authenticated learner. |
| FR03 | Manage decks | Create, view, edit, filter, search, and confirm deletion of owned decks; show real card and due counts. |
| FR04 | Manage flashcards | Store nonempty multiline questions and answers, optional explanations, and edit/delete owned cards. |
| FR05 | Import flashcards | Accept valid UTF-8 CSV headers and data; enforce 1 MiB and 500-card limits; reject invalid batches without partial import. |
| FR06 | Export owned decks | Return CSV with the expected columns and neutralize formula-leading spreadsheet cells. |
| FR07 | Select due reviews | Select new or due cards with due_at no later than current UTC time; omit future cards; limit a session to 200 cards. |
| FR08 | Reveal answers deliberately | Initial study HTML contains the question but no answer or explanation; POST Show answer renders the answer and returns the learner to the answer and rating buttons. |
| FR09 | Record recall ratings | Accept Again, Hard, Good, or Easy only after reveal; each due rating button states when the card returns; save scheduling and history atomically; prevent duplicate credit. |
| FR10 | Provide intentional practice | Allow non-due cards to be practiced; state that the due date will not change; record practice history while leaving scheduling fields unchanged. |
| FR11 | Calculate learning analytics | Derive totals, daily activity, rating distribution, distinct-day streaks, and deck progress from stored learner records. |
| FR12 | Search private content | Search deck title/subject and card question/answer with prepared queries and escaped LIKE metacharacters. |
| FR13 | Maintain account settings | Update profile data; require the current password for an email change and for a password change. |
| FR14 | Initialize or upgrade the local database | Install eight tables and starter content; preserve a valid legacy six-table installation during additive migration; reject incompatible Learn constraints. |
| FR15 | Present accurate project information | About contains the team photograph and exact team details; the footer contains no member names or IDs. |
| FR16 | Support a copied XAMPP folder | Both /BrainLoop/ and /BrainLoop/index.php work; links, forms, assets, redirects, and cookies retain the installation path. |
| FR17 | Select every owned Learn card | Choose a deck or all decks, then Learn or Quick review; freeze the complete selection without the traditional 200-card session limit. |
| FR18 | Grade answers and repeat recall | Use distinct alternatives from the selected owned scope, then written recall after a success or as fallback; in Learn repeat until two correct recalls include at least one written answer. |
| FR19 | Persist honest Learn results | Save attempts, correct attempts, retries, learned/reviewed and unavailable counts with fixed item positions and optimistic revisions; show saved complete or partial results only to the owner. |
| FR20 | Separate learning from scheduling | Learn and Quick review never update card_progress or review_history; Quick review attempts each selected card once and awards no learned count. |

### Non-functional requirements

| ID | Quality area | Verification target |
| --- | --- | --- |
| NFR01 | Security | Prepared statements, password hashing, CSRF on POST, owner checks, safe errors, and secure session settings are verified by code review and negative tests. |
| NFR02 | Data integrity | A scheduled review and its history commit together. Learn item/summary snapshots commit atomically with fixed selections and expected revisions. |
| NFR03 | Usability | Every principal task has clear labels, helpful validation, preserved nonsecret input, feedback that says what happens next, and meaningful empty states. Checked on 4 December 2026 by a structured review of before and after browser captures (61 issues raised, 35 confirmed and fixed) and by HTTP assertions on the new feedback text. No usability study with learners has been run. |
| NFR04 | Responsive layout | Full-page captures of every public and signed-in page at 390x844 and 1440x900 show no page-level horizontal overflow (4 December 2026). Earlier checks also covered 375, 768 and 1024 CSS pixels. |
| NFR05 | Accessibility | Semantic landmarks; labeled controls, with hints and errors linked to their fields on the deck, card, CSV import and account settings forms; a visible focus ring on every text field, select, Learn mode card and answer choice; text equivalents for charts; reduced-motion styling. A WCAG 2.2 AA contrast self-check targets at least 4.5:1 for informative text and about 3:1 for field borders. This is a self-check; a formal accessibility audit remains future work. |
| NFR06 | Local portability | Run with PHP 8.2+, PDO MySQL, and XAMPP Apache using a folder copy and the root index entry point. |
| NFR07 | Maintainability | Separate request controllers, database queries, pure scheduling, reusable views, and URL/security helpers. |
| NFR08 | Predictability | The same progress, rating, and fixed UTC review time produce the same next schedule. Practice cannot silently change due dates. |
| NFR09 | Privacy | Keep private configuration, database backups, scripts, test files, and reports out of public HTTP access in the htdocs layout. |
| NFR10 | Efficient operation | Use local assets and ownership/due/history indexes. Imports and distractor pools are bounded; Learn retains every selected card. Load/memory capacity benchmarking remains future work. |

We assess quality in several ways: functional tests check behavior, negative cases check security rules, interface checks cover layout and keyboard use, and installation checks cover local operation. Our acceptance review also considers validity, consistency, completeness, realism, and verifiability. [L04, PDF pp 25 to 26; L08, PDF pp 20 to 21]

### Requirement to implementation and verification mapping

| Requirements | Principal implementation | Evidence location |
| --- | --- | --- |
| FR01, FR13 | AuthController; Store user/profile/password methods | HTTP authentication/settings checks and password-hash checks. |
| FR02 to FR06, FR12 | DeckController; Store; validation/escaping helpers | CRUD, ownership, CSV, search, and rollback checks. |
| FR07 to FR10 | StudyController; Scheduler; Store review transaction | Fixed-clock scheduler cases and HTTP study/retry/practice checks. |
| FR11 | Store stats/daily/ratings/activity methods; analytics views | Real-history, unique-card, date-bucket, and streak cases. |
| FR14, FR16 | SQL import; LocalInstaller; root entry; URL helpers; Apache rules | SQL import checks, mounted HTTP suite, and Apache fresh-copy checks. |
| FR15 | About view; team photograph; footer partial; shared layout | Image HTTP check and browser/footer inspection. |
| FR17 to FR20 | LearnController; LearnSession; LearnStore trait; two Learn tables and views | Pure transitions, isolated MySQL persistence and Learn HTTP checks. |

Traceability helps assess a requested change before implementation: identify affected requirements, modules, test cases, documentation, and responsibilities. Requirements management and impact analysis support this practice. [L04, PDF pp 26 to 28; L09, PDF pp 5 to 9]

Appendix A expands the main use cases and AC01-AC17. Each testable requirement has an observable outcome; response-time targets and formal accessibility conformance remain unmeasured future work, rather than fabricated results.

## 4. System Modeling (Chapter 5)

### Context & Interaction

The BrainLoop application boundary includes PHP routing, authentication, owned content, study-session state, scheduling, persistence access and rendered pages. The learner uses browser forms; the local operator initializes and backs up MySQL. Apache/PHP, MySQL and the browser are runtime infrastructure around those application responsibilities. There is no external authentication, email, payment or learning API in the current boundary. [L05, PDF pp 3 to 4]

The use case diagram shows three actors: a Visitor who is not signed in, a signed-in Learner, and the Local operator on the same computer. The Visitor can register an account or log in. The Learner's goals are managing decks and flashcards, CSV import and export, search, Learn, Quick review, viewing saved Learn results, reviewing due flashcards, practicing flashcards, viewing progress and updating settings. The operator runs first-time setup or imports the starter SQL through the optional phpMyAdmin. «include» marks steps that always run inside a goal: Learn and Quick review always check the answer and save the session result; due review always reveals, rates and saves the next due date; practice always reveals, rates and saves a practice record with the due date unchanged.

### Use case diagram

The goals sit inside the application boundary. Only Review due flashcards changes due dates; Learn and Quick review save their results to learn_sessions and learn_session_items.

![Use case diagram](uml/use-case.svg)

### Learn answer sequence diagram (primary use case)

Our primary use case is UC07, Learn. The sequence diagram follows one accepted answer, the step a learner repeats throughout a session:

- The browser posts the answer, the CSRF token and the session nonce to /learn/answer. The front controller checks CSRF and calls LearnController::answer().
- If the nonce is stale, a break fragment ends the request with "That action was already processed." and no grading happens.
- LearnController reloads the current owned card and answer pool through Store. LearnSession::answer() grades the chosen option or the normalized written text, updates the counters and queue, moves to the feedback phase and rotates the nonce. This new state is not yet published.
- persist() asks Store::saveLearnSession() to save the summary and items with the expected revision. The trait locks the learn_sessions row with SELECT ... FOR UPDATE, writes the items and summary, increments the revision and commits.
- An alt fragment shows the two outcomes. If the row is active and the revision matches, the new state goes into $_SESSION['learn'] and a 303 redirect shows the feedback. Otherwise the save is refused with "This session changed." and the answer earns no credit.

![Learn answer sequence diagram](uml/learn-sequence.svg)

### Scheduled-rating sequence diagram

The second sequence diagram covers UC03, a due flashcard review. An authenticated learner reveals the current owned card, then posts one rating. StudyController checks the nonce and the rating; Store::review() locks the card_progress row before reading it, checks the submission key and ownership, calls Scheduler for the new due date, and commits the progress update and one review_history row together. An alt fragment shows that practice records history but keeps the due date. A rejection or rollback gives no partial review credit.

![Scheduled-rating sequence diagram](uml/review-sequence.svg)

### Structural Model

We show the structure at two levels. The domain model gives the core classes, their key attributes and their relationships. The implementation diagrams show the PHP classes that do the work.

### Domain model

The eight core classes are User, Deck, Flashcard, CardProgress, ReviewHistory, LoginAttempt, LearnSession and LearnSessionItem. A User owns Decks; a Deck contains Flashcards; each Flashcard has exactly one CardProgress, because Store::createCard() adds it with the card; a Flashcard is rated in zero or more ReviewHistory rows. A LearnSession belongs to one User, may be scoped to one Deck, and consists of one or more LearnSessionItems, which are deleted with their session. LoginAttempt has no foreign key.

In the code, these domain classes are realized as MySQL tables and PDO associative arrays, not as PHP entity classes. Store and its LearnStore trait read and write the rows with prepared SQL, and foreign keys carry the relationships.

![Domain model: core classes, attributes and relationships](uml/domain-model.svg)

### Implementation class diagram

The diagram shows the actual PHP 8.2 classes under app/: six final controllers with static actions, Store with its LearnStore trait, Database, Scheduler, LearnSession, LocalInstaller, DemoSeeder and SampleContent, plus the store() and db() helper functions. Store::review() calls Scheduler::schedule() and saves the result. StudyController::show() calls the same method only to preview when each rating would bring the card back.

![Implementation class diagram](uml/implementation-classes.svg)

### Learn implementation class diagram

LearnController uses the pure LearnSession service and Store. Store composes LearnStore as a trait; records and session state remain arrays, not entity classes. Learn does not call Scheduler or write card_progress or review_history.

![Learn implementation class diagram](uml/learn-classes.svg)

PDO and DateTimeImmutable are PHP-provided objects. Section 6 maps the models to source; Appendix B gives the table-level ER diagram and data dictionary. Dependency lines are selected rather than exhaustive.

### Flashcard session activity diagram

The activity covers both due review and practice: the empty queue, the question/reveal/rate loop, and completion. Practice records activity without moving the due schedule.

![Flashcard session activity diagram](uml/study-activity.svg)

### Flashcard session state diagram

Session state controls answer visibility and progress through the queue. Finishing early shows the results for the cards already rated; the results page says how many cards were not rated and that they stay due.

![Flashcard session state diagram](uml/session-state.svg)

### Card-scheduling state diagram

Only new, relearning, and review are persisted states. Again and successful ratings update due dates through the Scheduler service.

![Card-scheduling state diagram](uml/scheduling-state.svg)

### Learn activity and state diagram

Learn uses accumulated successful recalls including written recall; Quick review makes one pass. Question and feedback phases are temporary; summaries and item counters persist separately from scheduling.

![Learn activity and state diagram](uml/learn-activity.svg)

Session state is temporary: question, revealed answer, accepted rating and completion. Scheduling state persists: new, relearning or review. Practice records an event without moving that persistent schedule. These distinctions prevent a UI transition from being mistaken for a saved schedule update. [L05, PDF pp 8 and 14 to 17]

Due and practice flashcard pages omit the answer/explanation before reveal. Learn written questions omit the expected answer before submission; a choice question necessarily shows candidate answers, including the correct candidate, without a correct-option flag. Expected-answer feedback appears only after an accepted submission.

## 5. Architectural Design (Chapter 6)

BrainLoop is a layered, server-rendered monolith. A browser exchanges ordinary GET and POST requests with a PHP front controller. Controllers validate actions and delegate persistence to Store and scheduling to Scheduler. Reusable views render escaped HTML; CSS provides responsive presentation. MySQL is the authoritative persistent store. This combines client-server communication with an MVC-style separation and a repository-like data access component. It does not use a single-page application or an external backend service. [L06, PDF pp 8 to 12]

The layers below map directly to folders in the source.

| Layer | Actual source | Responsibility |
| --- | --- | --- |
| Entry and infrastructure | index.php; public/index.php; app/bootstrap.php; app/core/urls.php | Start the application, discover the installation path, configure sessions, and dispatch routes. |
| Request handling | app/controllers/*.php | Validate fields and HTTP actions, require authentication, handle PRG redirects, and select views. |
| Persistence | Store.php; LearnStore.php trait; Database.php | Prepared SQL, scoped access, schema initialization, scheduled-review transactions and revision-checked Learn snapshots. |
| Business rules | Scheduler.php; LearnSession.php; LocalInstaller.php | Deterministic review rules, pure learning-session transitions and guarded local provisioning. |
| Presentation | app/views/layouts, partials, pages; public/assets/css | Reusable semantic pages, escaped content, responsive navigation, and local branding. |

### Architectural Views

The figure shows BrainLoop from the four perspectives in the template: what it is made of (logical), how it runs (process), how the source is organized (development) and where it is installed (physical). The paragraphs and table below explain each view.

![Four architectural views: logical, process, development and physical](uml/architecture-views.svg)

Logical view: the key abstractions are account access, private learning content, a temporary study or Learn session, a next-review calculation and progress reporting. Six final controller classes (Auth, Deck, Study, Learn, Page and Install) coordinate each request through static action methods. Store, with its LearnStore trait, runs the learner-data queries; setup code (LocalInstaller, DemoSeeder) and Database::migrate also run SQL, while controllers and templates contain none. LearnSession grades answers and moves a Learn session between states; Scheduler calculates the next due date. Both services are pure: no HTTP input and no SQL. User, deck and card records are PDO arrays, not PHP classes, so we do not invent an entity hierarchy. The domain model, class diagrams and ER diagram describe complementary levels.

Process view: three runtime parts work together: the browser, Apache/PHP and the MySQL server (mysqld.exe). Each request runs index.php afresh and returns HTML, a CSV file or a 303 redirect. PHP validates the method, CSRF token, input and ownership, then uses PDO. A due rating locks the current card_progress row and commits the schedule and history together; a Learn answer locks the learn_sessions row and commits a revision-checked snapshot before the next state is published. One PHP session file per browser cookie keeps session state. There are no background workers: a due queue is built when the learner starts a review.

Development view: index.php and public/ are the entry points; app/ holds controllers, views, models, services and core; database/ holds the schema and the demo import; tests/ holds the PHP CLI test runners; scripts/ and docs/ hold operational tools and documentation. The layers are MVC-inspired behind one front controller, with no framework. spl_autoload_register loads App\ classes; there is no Composer or npm. Store takes its PDO connection through the constructor and Scheduler accepts a fixed clock, which keeps both testable without an ORM.

Physical view: the current demonstration runs on one Windows 11 PC. Browser HTTP reaches XAMPP Apache 2.4.58 with PHP 8.2.12 on localhost port 80, serving C:\xampp\htdocs\BrainLoop at localhost/BrainLoop/. PDO reaches the separate genuine Oracle MySQL Community Server 8.4.13 over loopback at 127.0.0.1:3306. MySQL data lives in C:\BrainLoop-MySQL\data, outside htdocs. phpMyAdmin is optional administration, not part of the learner request path. Future public hosting is a deployment proposal. [L06, PDF p 7]

| View | What this view explains | Actual realization |
| --- | --- | --- |
| Logical view | Account access, private decks/cards, Learn and Quick review, due and practice flashcards, and progress reporting. Controllers coordinate; Store persists; LearnSession grades and transitions; Scheduler calculates dates; templates render HTML. | app/controllers/*.php (six controllers); app/models/Store.php; app/models/LearnStore.php; app/services/LearnSession.php; app/services/Scheduler.php |
| Process view | Apache executes PHP GET/POST requests. PHP validates session/CSRF/ownership, grades Learn answers or processes flashcard ratings, and uses PDO transactions with row locks. Due queues are calculated on request. | public/index.php; app/bootstrap.php; app/controllers/StudyController.php; app/controllers/LearnController.php; app/models/Store.php |
| Development view | Entry points, shared core, controllers, Store with a composed LearnStore trait, pure services, views/assets, eight-table schema/import, scripts, tests and documentation, loaded by native PHP autoloading. | index.php; public/index.php; app/bootstrap.php; app/core/Database.php |
| Physical view | One Windows 11 PC: browser, Apache/PHP on localhost port 80, genuine MySQL 8.4.13 on 127.0.0.1:3306, data outside htdocs, optional phpMyAdmin. | START_LOCAL.cmd; scripts/start-local.ps1; scripts/install-mysql.ps1; scripts/check-server.php |

### Physical deployment: local Windows installation

Observed deployment: browser, Apache/PHP and the separate Oracle MySQL server run on one Windows PC. HTTP uses localhost port 80 and SQL uses loopback port 3306. Data and backups stay outside htdocs.

![Physical deployment: local Windows installation](uml/physical-deployment.svg)

### Architectural Patterns

| Pattern/choice | Why it fits | Tradeoff |
| --- | --- | --- |
| Front controller | Central route, method, session, setup and CSRF decisions support consistent request rules. | The route table must stay understandable and covered at root and mounted paths. |
| MVC-inspired layers | Controllers coordinate; services calculate/setup; Store persists; templates present. Changes have a clear starting point. | Separation is a convention in this small native-PHP app, not framework-enforced MVC. |
| Repository-style Store | Owner-scoped prepared queries, transactions and analytics use a consistent access boundary. | One Store can grow too broad; split behind its facade only when justified by maintenance cost. |
| Client-server monolith | One deployable source folder and one database keep local setup and debugging manageable. | Web and data tiers are separate processes but the local PC is a single failure boundary. |
| Server-rendered HTML forms | Core tasks work without JavaScript, external services or a build chain; POST/redirect behavior is explicit. | Each interaction reloads a page; offline synchronization and live collaboration are outside scope. |

## 6. Design, Implementation & Reuse (Chapter 7)

### Object-Oriented Design

We use focused final PHP classes for request coordination, database access and services. This is object-oriented modularization without an ORM. Static controller actions receive request state through helpers; Store receives a PDO connection; Scheduler accepts arrays and an optional immutable clock. The database carries persistent relationships and constraints. [L07, PDF p 9]

| Model element | Code mapping | Contract or relationship |
| --- | --- | --- |
| Database connection | App\Core\Database | Private static PDO cache; validation, product/version check and schema initialization. |
| Data access | App\Models\Store | Constructor-injected PDO; owner-scoped prepared statements; transactional review and analytics. LearnStore is composed as a trait for separate revision-checked Learn persistence. |
| Request actions | AuthController, DeckController, StudyController, PageController, InstallController, LearnController | Static action methods; not persistent domain entity objects. |
| Learn state and grading | App\Services\LearnSession | Pure static transitions over array state: prepare choices/written question, grade, retry, advance, mark unavailable, finish and summarize. |
| Learn persistence reuse | App\Models\LearnStore | Uses the Store PDO/query helpers; owner-scoped fixed queues, atomic summary/item snapshots, optimistic revisions and current-text reads. |
| Next review calculation | App\Services\Scheduler | Stateless schedule(array, rating, optional DateTimeImmutable): array. Store::review() uses it to save a rating; StudyController::show() uses the same call only to preview the next review on each rating button. |
| Local setup and sample reuse | LocalInstaller, DemoSeeder, SampleContent | Setup validation, idempotent account/deck/card initialization, shared sample source. |
| Domain classes (User, Deck, Flashcard, CardProgress, ReviewHistory, LoginAttempt, LearnSession, LearnSessionItem) | MySQL tables plus PDO/session associative arrays | The domain model's associations become foreign keys and its multiplicities become constraints or Store rules. We do not draw inheritance or methods for entity classes that do not exist. |
| Framework/library objects | PDO, DateTimeImmutable, DateTimeZone, DateInterval | Reused native runtime services, not original project classes. |

The class diagram’s Store-to-PDO association reflects its constructor-held connection. The Store-to-Scheduler dependency is a rule call during a scheduled review, not inheritance; the StudyController-to-Scheduler dependency is the read-only preview, and nothing is written until the learner rates. The controller-to-Store dependencies implement use cases. MySQL foreign keys represent the domain relationships, for example User to Deck to Flashcard; those concepts are not additional PHP entity classes. Scheduler::RATINGS supplies the shared rating vocabulary used by Store and StudyController.

### Request processing

The root index.php supports an htdocs subfolder; the public entry point remains available for a dedicated document root. URL helpers derive the installation base and apply it consistently to navigation, forms, asset versions, redirects, and cookie paths. Rewrites expose the front controller and allowed static assets while private directories have deny rules.

POST actions validate a CSRF token before state changes. Controllers parse scalar input, enforce length and identifier constraints, check authentication, and use Post Redirect Get after successful mutation. Password fields are never retained as old form values. Error rendering avoids exposing database credentials or raw stack traces.

### Module responsibilities

| Module | Implementation decision | Engineering reason |
| --- | --- | --- |
| AuthController | password_hash/password_verify, regenerated sessions, login throttling, current-password checks | Centralize authentication and reduce credential handling across templates. |
| DeckController | Owned resource lookup, validation, confirmation, CSV import/export | Keep request parsing and workflow feedback separate from SQL. |
| StudyController | Server-side queue, reveal flag, nonce, next-review preview, ratings, exit/results | Ensure the browser cannot choose an unauthorized card or rate without reveal. |
| LearnController / LearnSession | Owned full queue, question/feedback phases, server grading and retry goal | Keep the answer process explicit, retain the prior state until a save succeeds, and separate learning counts from due dates. |
| LearnStore trait | Fixed item positions, monotonic counters, row lock and expected revision | Commit item and summary changes together; reject stale or inconsistent saves without credit. |
| Store | Native prepared SQL, ownership predicates, row locks, transactions | Give all routes a consistent data-integrity boundary. |
| Scheduler | Pure deterministic function with a fixed-clock test interface | Make review rules explainable and testable independently of HTTP. |
| LocalInstaller | Loopback guard, compatibility check, schema/demo initialization, optional private settings | Keep first-time setup simple while preserving the existing MySQL account and server password. |

### Threats and safeguards

| Threat | Safeguard | Verification example |
| --- | --- | --- |
| SQL injection | Native PDO parameters; fixed SQL identifiers; validated database names | SQL-like search text remains data and does not change result ownership. |
| Cross-site scripting | Escape stored and submitted text through htmlspecialchars before HTML output | Markup-like question/search content appears as text. |
| Cross-site request forgery | Session CSRF token on all state-changing forms | Missing/incorrect token returns a rejection without mutation. |
| Direct object access | User ownership checked through Store queries and parent relationships | A second account cannot read/edit/delete/export another learner’s deck. |
| Duplicate or stale reviews | Server nonce, revealed state, unique submission key, locked current schedule | Replay does not create a second accepted rating. |
| Unsafe CSV content | Size/row/encoding validation, no executable upload storage, formula neutralization | Invalid import rolls back; dangerous export prefixes become literal text. |
| Private file disclosure | Root and per-directory Apache restrictions; only allowed assets are served | Configuration, schemas, scripts, storage, tests, and internal public paths are blocked. |

We use root with an empty database password only for the loopback class installation. Website learners still sign in with their own password-protected accounts. A public installation would need a restricted MySQL account, a private password, HTTPS, reviewed permissions, and protected backups.

The implementation lecture emphasizes interfaces, reuse, configuration, and appropriate design patterns. BrainLoop uses these ideas selectively; it does not add factories, observers, or a framework where they would introduce unnecessary complexity. [L07, PDF p 9, pp 10 to 13, and pp 15 to 16]

### Software Reuse & Open Source

Our application uses native PHP, HTML, CSS and MySQL. The source has no Composer/npm manifests, vendored application libraries, JavaScript framework or external web API integration. Reuse is concentrated in the installed server stack, native PHP APIs, shared views/helpers and project-owned sample content. The inventory separates what the application needs at runtime from optional administration and CI references. [L07, PDF pp 15 to 16 and p 20]

### License Management

| Component/version | Role and license | Compliance action |
| --- | --- | --- |
| BrainLoop original software - Local 2026 source | Application source; MIT | We retain the copyright and permission notice when sharing our source. External runtimes and the photograph keep their separate terms. |
| Apache HTTP Server - 2.4.58 installed | Web server supplied by XAMPP; Apache License 2.0 | We use the installed server. Any redistributed Apache package must retain its license, applicable NOTICE/attribution and modification notices. |
| PHP interpreter/runtime - 8.2.12 installed | Server-side language and native APIs; PHP License 3.01 in installed distribution | We checked the installed 8.2.12 notice: PHP License 3.01. We retain that release’s notices if bundling it and reassess the license when changing versions. |
| Oracle MySQL Community Server - 8.4.13 installed | Separate database server; GPL version 2 with distribution-specific additional permissions/notices | The separate server keeps its release-specific GPLv2 terms, permissions and notices. Bundling it would require applicable source/distribution obligations. |
| phpMyAdmin - 5.2.1 installed | Optional local administration tool; GPL version 2 | The optional administration tool retains its GPLv2 license and source obligations if redistributed. It is outside the learner request path. |
| XAMPP compilation - 8.2.12 local package | Development packaging/control tools; Compilation under GPL; individual product licenses remain applicable | We distinguish the compilation license from each component’s terms. This project uses XAMPP Apache/PHP/phpMyAdmin and a separate Oracle MySQL server. |
| actions/checkout - v4 reference in workflow | CI-only action reference; not vendored application code; MIT | We reference the workflow action tag and bundle no action source. Its MIT notice remains applicable to redistribution of the action itself. |
| shivammathur/setup-php - v2 reference in workflow | CI-only PHP setup action reference; not vendored application code; MIT | We reference the setup action tag and bundle no action source. Its MIT terms and the downloaded runtime’s own terms remain separate. |
| Team photograph - public/assets/images/team-photo.jpg and its 1600px derivative team-photo-1600.jpg | Team-provided project media; Not an OSS component; separate copyright/consent context | We use the team photograph for this class project. A public media redistribution license has not been established; the application MIT notice does not cover it. |

The checked PHP distribution is version 8.2.12 with PHP License 3.01. Newer PHP releases have changed license wording; a current website label must not replace the installed version’s terms. XAMPP is a compilation whose components retain their own licenses. The application MIT notice does not relicense Apache, PHP, MySQL, phpMyAdmin or the photograph.

Native PDO/password hashing/session/CSV/date APIs are supplied by PHP, not separate downloaded SDKs. Our icons and shared page templates are project assets. We use our team photograph on the About page and in the presentation deck. The application’s MIT license covers our software; a separate public media redistribution license has not been established for the photograph.

The handoff contains BrainLoop source and documentation; runtime binaries and lecture PDFs remain separate. START_LOCAL.cmd can download the official MySQL distribution. If a later release bundles binaries, retain their release-specific notices and meet their distribution terms.

### CI references and dependency boundaries

The configured workflow references actions/checkout@v4 and shivammathur/setup-php@v2. Both are external workflow actions under MIT licenses; their code is not vendored in the application. The workflow also requests PHP matrix versions 8.2/8.3/8.4 and a mysql:8.4 service. The local workflow is configured separately from the targeted workflows verified in the public repository on 2 December. A hosted run of the local class-release workflow has not been established. Exact action commits and container releases should be recorded for a controlled release.

### Primary license sources

BrainLoop original software: https://opensource.org/license/mit

Apache HTTP Server: https://httpd.apache.org/docs/2.4/license.html

PHP interpreter/runtime: https://www.php.net/license/3_01.txt

Oracle MySQL Community Server: https://www.mysql.com/about/legal/licensing/oem/

phpMyAdmin: https://www.phpmyadmin.net/license/

XAMPP compilation: https://www.apachefriends.org/about.html

actions/checkout: https://raw.githubusercontent.com/actions/checkout/v4/LICENSE

shivammathur/setup-php: https://raw.githubusercontent.com/shivammathur/setup-php/v2/LICENSE

CI action notices: https://github.com/actions/checkout/blob/v4/LICENSE and https://github.com/shivammathur/setup-php/blob/v2/LICENSE

### Configuration Management

Our local class-release folder contains no .git metadata. Separately, we inspected the public repository supplied by the team on 2 December 2026: https://github.com/Uttamest/BrainLoop at main revision fe61f0323a33703415148997999663a2fdb28716. Its latest inspected commit merged pull request #4 on 1 December at 23:35:37 UTC (2 December at 08:35:37 in Korea). Recorded merges also include scheduler rules, overview ownership, search feedback, study results and study request checks. Public history supports these integration events, but it does not prove individual student hours, formal review attendance or historical TDD. See docs/GITHUB_EVIDENCE.md and docs/github-evidence.json.

At this remote revision, Installer checks, Overview checks, Study checks and Study result checks completed successfully on PHP 8.2/8.3/8.4. The verified static Pages build does not host the PHP/MySQL application. These targeted remote runs are distinct from the full local regression gate recorded in Section 7. The remote README/setup also differs from the newer local MySQL-only class release; the local README and working copy govern this demonstration. No remote publication or branch-protection setting was changed during this audit.

The current local release has not been pushed. It includes the Learn feature and the 4 December 2026 interface refinement, and neither is part of the pinned public snapshot; we did not update the public repository in this documentation pass. Our primary working copy is C:\Users\acer\OneDrive\Desktop\BrainLoop and the served copy is C:\xampp\htdocs\BrainLoop. We keep them synchronized and compare them by relative path, directory list and SHA-256 hash. This comparison is our current configuration control for the local release; it does not replace version history, so the next step is to reconcile the local release into the repository as described below.

### Proposed branching and concurrent-change workflow

- Use a separate clone of the actual repository, review the local class-release differences, and reconcile them in a short branch after excluding private configuration, sessions, backups and learner data. Preserve the real history.
- Keep main releasable. Create short feature/ or fix/ branches for one requirement or defect. The task record names the owner, acceptance case and files likely to conflict.
- Manisha owns CSS conventions, Suraj view/form integration, Uttam backend/schema/integration, and Shraddha verification. Cross-cutting work agrees shared interfaces and field names before editing.
- Before integration, update the branch from main, run the relevant tests, inspect the diff for credentials or unrelated changes, and request a review by someone outside the main edit area.
- Resolve a conflict by reading both intended behaviors and requirements, comparing the base and both changes, and agreeing the combined result. Do not accept an entire side blindly. Re-run affected tests and root/mounted checks before completing the merge.
- Record actual reviewer, test output and change notes. Require evidence of branch protection and passing full-regression checks before treating them as enforced release controls; the current audit did not verify those settings.

Configuration is versioned through safe defaults and .env.example. app/config.local.php is optional private operator data and is absent in the current portable package. MySQL schema/import changes need explicit compatibility and backup planning. A generated SQL file is rebuilt from SampleContent/DemoSeeder and checked for equality by the demo tests, reducing divergence between setup paths.

## 7. Software Testing & Validation (Chapter 8)

Verification checks conformance to the specification; validation checks support for the learner’s intended activity. Scheduler, MySQL, HTTP, Apache installation, and browser checks follow the lecture progression from component testing through system and acceptance work. [L02, PDF pp 10 to 11; L08, PDF pp 7 to 14 and 20 to 21]

| Level | Focus | Examples |
| --- | --- | --- |
| Unit | Independent deterministic rules | Rating intervals and bounds; Learn normalization, choices, written grading, retry queue, nonce and finish states. |
| Database and model | Queries, constraints, ownership, consistency | Foreign keys, rollback, private search, Learn revisions/fixed items, 205-card persistence and unchanged schedules/history. |
| Integration and HTTP | Collaborating controllers, sessions, forms, and persistence | Registration/login/logout, CRUD, reveal, rating, duplicate submissions, settings, CSV. |
| System and deployment | The copied application in real Apache/MySQL | Fresh folder setup, index entry, subfolder links/cookies, protected files, complete review. |
| User acceptance | A learner performs meaningful tasks | Create a deck/card, complete review, interpret due work, export a deck, and use a narrow screen. |

### Development Testing

Equivalence partitions separate valid and invalid inputs. Boundaries include empty/maximum text, invalid IDs, one-MiB uploads, 500-card imports, due_at equal to now, and interval/ease caps. Negative cases change owner IDs, omit CSRF, replay ratings, and submit markup/SQL-like text. Scheduler checks use a fixed clock. [L08, PDF pp 7 to 10]

The test runners are native PHP CLI scripts with project-owned assertions, isolated MySQL fixtures and an HTTP request harness; PHPUnit, Jest and Selenium are not installed application dependencies. We used automated testing through these runners, but we cannot show that we practiced TDD. The presence of tests proves executable regression coverage, not that they were written before the code. We have no historical TDD sequence or pair-programming record, and we do not claim a test-first order for the 16 assertions added on 4 December. For the next defect we propose writing a failing behavior check first, then the smallest fix and regression pass. [L03, PDF pp 8 to 11; L08, PDF pp 15 to 16]

### Final local gate - 4 December 2026

This is our final gate, run on 4 December 2026 after the interface refinement. Environment: Windows 11, PHP 8.2.12, PDO MySQL, genuine Oracle MySQL Community Server 8.4.13. Before changing anything we re-ran the same gate as a baseline.

| Suite | Runner | Baseline before the refinement | Final after the refinement |
| --- | --- | ---: | ---: |
| PHP syntax | All PHP files | 70 files, 0 errors | 70 files, 0 errors |
| Model and scheduler | tests/run.php | 95 | 95 |
| Demo and SQL import | tests/demo.php | 26 | 26 |
| HTTP at host root | tests/http.php | 87 | 92 |
| HTTP mounted at /BrainLoop | tests/http.php --subdirectory | 90 | 95 |
| Real Apache fresh copy | tests/apache-copy.php | 34 | 34 |
| Learn engine | tests/learn.php | 45 | 45 |
| Learn persistence | tests/learn-store.php | 28 | 28 |
| Learn HTTP at host root | tests/learn-http.php | 36 | 39 |
| Learn HTTP mounted at /BrainLoop | tests/learn-http.php --subdirectory | 36 | 39 |
| **Automated total** | Nine suites | **477 passed, 0 failed** | **493 passed, 0 failed** |

Every suite used its own temporary MySQL schema, and the Apache suite used its own temporary htdocs copy. We backed up the normal learner database privately before the work and compared its table checksums after the pass. Classroom acceptance remains planned for 8 December.

### New assertions on 4 December 2026

We added eight checks for the refined interface. Each runs at the host root and under /BrainLoop, which gives the 16 new assertions. Five are in tests/http.php and three in tests/learn-http.php:

- A page with its own breadcrumb shows one trail and the Flashcards navigation label.
- Deck deletion states how many flashcards will be removed.
- Show answer returns the learner to the answer and rating buttons (#study-answer).
- Due ratings preview when a new card returns: in 10 minutes, 1 day or 4 days.
- Practice says the card's due date will not change.
- The Learn feedback page title announces the checked result.
- Quick review says "One try per card" instead of showing an attempt counter.
- A missed written answer restates the rule that wording and punctuation must match.

### Browser checks - 4 December 2026

These checks are separate from the PHP total. We used headless Microsoft Edge, driven by an authoring script outside the website, against a disposable copy of the site with its own temporary database; both were removed afterwards. We took 74 full-page captures before the changes and 74 after, at 1440x900 and 390x844. They cover every public and signed-in page, a Learn session (multiple choice, a deliberate miss, the written answer "Hello." for "What does 안녕하세요 mean?", and Finish early), a partial Quick review, and a due review with reveal and rating. The captures showed no horizontal overflow, no console errors and no HTTP errors.

A structured interface review of those captures and the source found 61 issues. We checked each one against the code and tests: duplicates were merged, nitpicks were rejected, and 35 issues were confirmed and fixed. The screenshots in docs/screenshots were then recaptured from the refined interface under the same filenames.

### Earlier dated results

We keep earlier results as history. They were correct for the code at that time.

| Date | What was checked | Result |
| --- | --- | --- |
| 4 December 2026, before the refinement | Learn and Quick review gate | 477 passed, 0 failed; 70 PHP files passed syntax. |
| 4 December 2026, before the refinement | Headless browser run and render-only HTML checks | 197 browser checks across 56 page/viewport cases at 375, 768, 1024 and 1440 pixels, including a ten-card Learn session with 21 submitted answers and a Quick review with exactly ten answers; keyboard input, resume and partial results checked. 117 render-only HTML checks passed. Neither count was added to the PHP total. |
| 30 November 2026 | Rating refactor gate | 330 passed, 0 failed (95 model, 24 sample/SQL, 87 root HTTP, 90 mounted HTTP, 34 Apache); 61 PHP files passed syntax. |
| 29 November 2026 | First gate on MySQL 8.4.13 and manual browser checks | 330 passed, 0 failed across the same five suites; 61 PHP files passed syntax. Korean card text, search, answer withholding and reveal, a saved practice result and responsive navigation at 375, 768, 1024 and 1440 pixels were checked by hand. |

These checks establish the recorded local behavior. They do not establish a formal accessibility certification, a usability study with learners, load or capacity limits, a production deployment, a hosted CI run of the full local gate, historical TDD, or the 8 December classroom acceptance.

### Reproducing the checks

From the project folder, run the commands below with Apache and MySQL already available for the final Apache check. Database tests require separate local administrator test credentials to create and remove isolated schemas and accounts; they must never target a shared production server. See docs/TESTING.md for environment variables and prerequisites.

```text
& "C:\xampp\php\php.exe" tests/learn.php
& "C:\xampp\php\php.exe" tests/learn-store.php
& "C:\xampp\php\php.exe" tests/learn-http.php
& "C:\xampp\php\php.exe" tests/learn-http.php --subdirectory
& "C:\xampp\php\php.exe" tests/run.php
& "C:\xampp\php\php.exe" tests/demo.php
& "C:\xampp\php\php.exe" tests/http.php
& "C:\xampp\php\php.exe" tests/http.php --subdirectory
& "C:\xampp\php\php.exe" tests/apache-copy.php
```

Our integration runners use temporary schemas and accounts so test data stays separate from ordinary learner records. Each runner removes its own fixtures after the checks.

### Quality Management

| Area | Evidence available | Limit / next control |
| --- | --- | --- |
| Automated regression | Dated local runner results and isolated fixture cleanup. Final gate on 4 December 2026: 493 passed, 0 failed, after a 477/0 baseline. | These are local results, distinct from the targeted remote checks. They do not establish load capacity. |
| Code/security review | Owner predicates, CSRF/method checks, escaping, transaction guards and a bounded refactor are inspectable in source and records. The 4 December refinement left SQL, ownership, CSRF, transactions and schema unchanged. | No signed formal inspection minutes or historical pair-review attendance is claimed. |
| Browser and interface validation | 4 December 2026: 74 before and 74 after full-page captures at 1440x900 and 390x844 with no overflow, console or HTTP errors; a structured interface review raised 61 issues, and 35 were confirmed and fixed. Earlier that day: 197 browser checks across 56 page/viewport cases. | Contrast and focus were self-checked against WCAG 2.2 AA targets; this is not a formal accessibility audit or a usability study with learners. Classroom acceptance remains planned. |
| CI and integration | Four targeted remote workflows passed at the pinned revision; public merges are recorded. The local YAML defines fuller MySQL regression checks. | A hosted run of the local class release, branch protection, formal peer sign-offs and dynamic production deployment were not verified. |
| Proposed change review | Require a focused diff, requirement/test link, second-person review and recorded results. | Adopt and record this policy for subsequent changes; do not backfill invented review signatures. |

A practical review reads the changed request path, SQL owner predicates and view output together. The reviewer checks rejection paths and rollback, not only the successful screenshot. UI changes also need labels, focus and narrow-screen checks. A test failure blocks release of the affected behavior until it is understood and corrected; changing an assertion solely to make it green is not acceptance.

## 8. Software Evolution & Maintenance (Chapter 9)

### Refactoring Strategy

Our concrete 30 November refactor consolidates the four rating names in Scheduler::RATINGS. StudyController uses the shared values for its allowlist and initializes zero counters with array_fill_keys; Store uses the same vocabulary for validation and zero-result aggregation. The accepted values, order, error behavior, schedule calculations, schema and UI are preserved. This is a structural change to duplicated knowledge, rather than a new study feature.

The before baseline and after regression results are recorded in docs/REFACTORING_RECORD.md. Baseline model and mounted HTTP checks were run before editing; the complete local automated gate and syntax checks were rerun afterward. The dated record is the evidence for this bounded change. No earlier refactoring commits or TDD history are inferred.

Before editing, 95 model/database checks and 90 mounted HTTP checks passed. Afterward, 330 checks passed across model (95), sample SQL (24), root HTTP (87), mounted HTTP (90) and Apache copy/install (34), with zero failures; all 61 PHP files passed syntax. These are 30 November local runs. At that time, the latest browser workflow/layout evidence was dated 29 November.

| Aspect | Before | After / preserved behavior |
| --- | --- | --- |
| Rating vocabulary | Repeated literals in controller counters/validation and Store fallback/validation. | One Scheduler::RATINGS list supplies again, hard, good, easy in the same order. |
| Session/result counters | Four explicit keys initialized to zero. | array_fill_keys uses the same ordered values with integer zero. |
| Persistence validation | Store independently repeated the accepted names. | Store validates against the shared constant; invalid input remains rejected. |
| External contract | Four rating buttons, schedules, history and result fields. | Routes, forms, error handling, schema, output keys and timing rules remain unchanged. |

Present reuse also includes shared URL helpers, layout/partials and a single SampleContent source for seeding/import SQL. These are current structural facts. Mount-path support and new sample content were feature changes, so we do not label those entire changes as behavior-preserving refactors. Future refactoring should start from an observed maintenance problem and retain behavior checks. [L03, PDF pp 9 to 11; L09, PDF pp 28 to 29]

The 3 December Learn increment is a functional change: automatic grading, a repeated-recall goal, two persistence tables and new routes/views. Keeping Learn persistence in a trait organizes that new responsibility; the increment is not presented as behavior-preserving refactoring.

The 4 December 2026 interface pass is not a refactor either. It is a usability change that learners can see: the Study navigation item became Flashcards, feedback and labels say more about what happens next, fields and choices gained focus rings, secondary text became darker, and the phone bottom bar hides during a session. What it kept unchanged were the study rules, SQL, routes, security checks and schema. We protected those with regression checks: the full gate passed before (477 passed, 0 failed) and after (493 passed, 0 failed), and 16 new assertions cover the new visible behavior.

### Next refactoring decision

If Store becomes hard to change, we can extract repeated deck aggregates or separate auth/content/review queries behind its current public facade. Before editing, capture return keys, owner filters, due predicates and fixed-clock scheduling outputs. Compare old/new results on empty, owned, foreign-owned, due/future and practice cases; run model, root/mounted HTTP and Apache checks. No data migration or feature should be hidden inside a pure structural refactor.

### Maintenance, risks and change control

| Risk | Consequence | Mitigation | Owner |
| --- | --- | --- | --- |
| Database configuration or privilege failure | Fresh setup or testing cannot connect/create tables or accounts. | Use sanitized diagnosis, verify the MySQL server and port, preserve configuration and backups, and avoid unrelated server changes. | Uttam |
| Late scope growth | Core acceptance and rehearsal displaced by optional features. | Keep a prioritized baseline; defer unrelated sharing, email, and gamification features. | Uttam with team |
| Responsive or inconsistent interface | A required form/control becomes hard to use on a small screen. | Shared CSS primitives and viewport/keyboard checks; record and retest visual defects. | Manisha and Suraj |
| Unauthorized or duplicate review | Private data leaks or the learning schedule is credited twice. | Owner predicates, CSRF, nonce, row locking, unique keys, and negative regression cases. | Uttam and Shraddha |
| Unsafe credentials or backup handling | Private data is included in source hosting or exposed through HTTP. | Loopback-only demonstration setup, ignored private files, deny rules, protected backups, and review before Git commit. | Uttam |
| Presentation environment failure | Class demonstration is delayed or cannot finish. | Rehearse a clean installation, keep the local presentation PPTX/PDF, the report and real screenshots offline, and verify Apache and MySQL before class. | All members |

Corrective maintenance fixes defects, adaptive maintenance responds to environment changes, and perfective maintenance improves maintainability or usability. The MySQL and htdocs deployment changes are examples of adapting the project to its operating environment. Interface refinements, such as the 4 December pass, and clearer documentation are perfective maintenance: they improve usability and support. These distinctions follow Software Evolution. [L09, PDF p 20 and pp 28 to 29]

### Change procedure

- Record the requested behavior and the affected requirement IDs.
- Review the impact on architecture, data, security, tests, documentation, and planned dates.
- Assign an implementation owner and a reviewer; preserve configuration and user data.
- Implement a small coherent change and run the relevant automated/manual checks.
- Update the verification record and user instructions; integrate only after acceptance.

We plan to track unresolved defects, repeated failures, requirement changes, test outcomes, and modules that are difficult to update. These records can help us decide which parts need refactoring or additional tests. [L09, PDF pp 5 to 9 and 23 to 24]

### Future Handoff Plan

A new maintainer needs a reproducible release, data ownership, working configuration, a tested restore path, design rationale, test evidence and a prioritized defect list. This is a proposed support roadmap, not a guarantee of funded staffing or completed future work.

| Period | Goal | Acceptance evidence |
| --- | --- | --- |
| December 2026 handoff | Freeze a reproducible local release and transfer operational knowledge. | A second PC can install/import, log in, study and export. Record actual versions/checks, backup and restore into an isolated database, and preserve existing learner data. Classroom acceptance is recorded only after it happens. |
| 2027 - dependable maintenance | Patch the chosen runtimes, retain regression coverage and establish auditable change management. | Monthly upstream/security review and backup checks; quarterly restore rehearsal; small reviewed changes with actual test evidence. Maintain the verified GitHub workflow and reconcile the local class release. Record actual branch protection, reviews and full regression runs before relying on release enforcement. |
| 2028 - measured growth and refactoring | Measure query/page cost and improve only demonstrated bottlenecks. | Record a representative workload before claiming capacity. Add pagination/index/query improvements and schema migrations with owner-isolation and schedule-regression tests. Preserve the HTML/CSS/PHP/MySQL stack unless new requirements explicitly change it. |
| 2029 - optional wider deployment | Expand the deployment only if usage and ownership justify it. | For public hosting, introduce HTTPS, restricted password-protected DB access and protected backups. Before multiple web nodes, plan shared session storage, secret distribution and database concurrency/restore drills. These are proposed future capabilities. |
| December 2029 review | Decide whether to continue, transfer, archive or retire the service. | A named maintainer receives the current code, data ownership/retention plan, tested restore instructions, supported runtime inventory and unresolved risks. Record the decision and migration/export path. |

### Files and configuration to transfer

Install and operate: README.md, START_LOCAL.cmd, scripts/start-local.ps1, scripts/install-mysql.ps1, scripts/check-server.php, scripts/diagnose.php, scripts/configure-phpmyadmin.php.

Configure and protect: app/config.php, .env.example, .htaccess, public/.htaccess, SECURITY.md, .gitignore.

Schema and samples: database/schema.mysql.sql, database/brainloop.sql, app/services/SampleContent.php, app/services/DemoSeeder.php, scripts/build-import.php, scripts/seed-demo.php.

Business rules and verification: app/services/Scheduler.php, docs/SCHEDULING.md, tests/run.php, tests/demo.php, tests/http.php, tests/apache-copy.php, docs/TESTING.md, docs/VERIFICATION.md, .github/workflows/ci.yml, app/services/LearnSession.php, app/models/LearnStore.php, tests/learn.php, tests/learn-store.php, tests/learn-http.php.

Design and responsibility: docs/PROJECT_REPORT.md, docs/BrainLoop_Project_Report.pdf, the UML gallery docs/UML_DIAGRAMS.html with docs/UML_DIAGRAMS.md and the 13 diagrams in docs/uml/, docs/PROJECT_PLAN.md, docs/TEAM_CONTRIBUTIONS.md, docs/ENGINEERING_HANDOFF.md, docs/REFACTORING_RECORD.md, CONTRIBUTING.md, LICENSE.

Presentation: docs/Presentation_V2.pptx (the final editable deck), docs/Presentation_V2.pdf (its PDF copy), docs/Presentation_V2_Speaker_Notes.pdf, docs/Professor_Possible_QnA.pdf, docs/PRESENTATION_GUIDE.md and the real screenshots in docs/screenshots/.

Private settings and live data transfer through a controlled channel outside the public source package. Record the supported Apache/PHP/MySQL versions, database name, service ports, backup location, retention decision and who owns access. The local root/empty-password default is for the requested loopback demonstration; a future public service needs scoped credentials, HTTPS and restricted backups.

### Scale only from measured evidence

Our current local results do not establish a user-capacity figure. Start by measuring representative deck sizes, review concurrency and history growth with a stated dataset and latency/error criteria. Use query plans to decide on indexes or pagination, preserve owner isolation, and test migrations and restore. If multiple web nodes are eventually justified, plan shared sessions, secrets and database concurrency before deploying them. A change of scale does not automatically justify replacing the working stack.

### Project outcome and remaining work

We built BrainLoop around a clear learning cycle: organize questions, attempt recall, reveal the answer, rate the attempt, and return when the card is due. PHP request handling, MySQL constraints, ownership checks, and automated tests support that cycle.

Our remaining plan focuses on a reliable installation, clear documentation, final acceptance checks, and a rehearsed demonstration with all four members. Presentation and submission remain planned for 8 December. Later work could improve scheduling usability, measure performance with a stated dataset, strengthen recovery procedures, and extend accessibility testing.

## Conclusion

BrainLoop set out to give students one private place for their revision cards and a clear way to practise recall before looking at the answer. The final version does this with four study modes: guided Learn, a one-pass Quick review, due flashcards that follow a schedule, and practice flashcards that never move a due date. It runs on one PC with XAMPP Apache and PHP and a separate genuine MySQL server, and its study rules are small PHP classes that the tests can check directly.

The project also follows the course structure. Requirements are written as user stories and system requirements; the functional requirements are linked to automated checks, and the non-functional ones have stated verification targets. The UML models describe the classes and tables the code really uses. The layered, server-rendered architecture keeps the method and CSRF checks in one front controller and all learner-data queries in one model layer (Store with its LearnStore trait). On 4 December 2026 the final local gate passed 493 automated checks with no failures.

### Known limitations

- BrainLoop is a local, single-PC installation. The MySQL root account has a blank password, which is acceptable only because the server listens on 127.0.0.1.
- The application sends no email, so there is no password reset or email verification. Learners cannot delete their own account from the settings page.
- There is no deck sharing, no paging for very long deck lists (search shows at most 100 cards) and no mobile app.
- Typed Learn answers must match the card apart from letter case and spaces; other wordings are not accepted.
- Streak days are counted in UTC, and the schema check runs on every request.
- We have not done load testing, a usability study with learners or a formal accessibility audit, and the presentation has not yet been tried on the classroom PC.

### Future improvements

- Hosting: HTTPS, a restricted database user and protected backups, as described in docs/DEPLOYMENT.md.
- Accounts: password reset by email, email verification and account deletion.
- Study: accepted alternative answers for typed questions, and a time zone per learner for streaks.
- Performance: measure a stated dataset first, then add paging or index changes only where the measurements show a need.
- Process: record a failing check before each defect fix, and run the full gate in hosted CI before a release.

Our references, the professor's documentation template and the nine lecture handouts, are listed in Appendix E.

## Appendix A - Use cases, acceptance and interface

### Use case conditions and alternatives

The following cases expand the user stories from Section 3. They describe expected behavior and rejection paths so the class demonstration can be checked consistently.

### UC01 Register an account

Preconditions: The application database is configured and the learner is signed out.

Main flow: Open registration; enter a name, email, password, and matching confirmation; submit the CSRF-protected form; the server validates and creates the account; a regenerated session opens the dashboard.

Alternatives: Invalid fields or a duplicate email produce helpful errors. A rejected request does not create a partial account. Passwords are never repopulated into the form.

Postconditions: One account exists with a password hash; the learner is authenticated.

### UC02 Create a deck and flashcard

Preconditions: The learner is authenticated.

Main flow: Create a deck with title, subject, description, and an allowed color; open it; add a question and answer with optional explanation; save; the server creates the card and its initial due progress record.

Alternatives: An empty title/question/answer is rejected. Another learner cannot select an owned deck by changing its ID.

Postconditions: The card is immediately due and appears in its owner’s deck.

### UC03 Complete a scheduled review

Preconditions: At least one owned card is due and the learner is authenticated.

Main flow: Select Review due cards on a deck page, or start a due review from the Flashcards page (Scheduled reviews); read a question; attempt recall; POST Show answer, which returns the learner to the answer and rating buttons; compare the answer; each rating button says when the card would return; choose one rating; the server validates the nonce and owner, locks progress, computes the schedule, saves history, and advances or shows results.

Alternatives: A stale nonce gives no duplicate review. A removed or newly future-due card cannot be rated as due. Invalid ratings or unrevealed answers are rejected. After finishing early, the results say how many cards were not rated and that they stay due.

Postconditions: The accepted rating is recorded once; the next due date reflects the implemented rules.

### UC04 Practice deliberately

Preconditions: An owned deck contains cards; some may not be due.

Main flow: Select Practice flashcards on a deck page, or Practice all cards on the Flashcards page; reveal each answer, read the note that the card's due date will not change, and submit ratings; finish or exit the session; view the recorded activity.

Alternatives: Leaving early preserves only reviews already submitted. Unreviewed cards do not receive credit.

Postconditions: Practice history is stored while due time, ease, interval, and scheduled-review counters remain unchanged.

### UC05 Import a CSV deck

Preconditions: The learner owns the selected deck.

Main flow: Open Import CSV; choose a UTF-8 file with question,answer and optional explanation headers; submit; validate size, rows, text, and fields; insert all accepted rows in one transaction.

Alternatives: Malformed headers, invalid UTF-8, unequal column counts, empty mandatory fields, excess size, or excess rows reject the whole batch, and the error names the bad record. The import page lists these rules, including the comma separator.

Postconditions: Either the complete validated batch is added or no imported cards are added.

### UC06 Configure a fresh local installation

Preconditions: The complete folder is in htdocs, Apache and MySQL run, and the database is not configured.

Main flow: Open index.php and keep the local host, port, database, root username, and empty database password. Setup checks compatibility, creates the tables and starter content, saves connection settings only if needed, and opens login. The same database can be initialized by importing database/brainloop.sql through phpMyAdmin.

Alternatives: Remote setup, invalid CSRF/settings, incompatible existing tables, or missing database permissions cause a safe rejection. Existing accounts, server passwords, and unrelated data are kept.

Postconditions: The eight tables and three sample decks are available. The server account and its password are unchanged.

### UC07 Complete Learn or Quick review

Primary actor: authenticated learner. Preconditions: an owned deck or all decks contains at least one card. Trigger: select Learn this deck or Quick review on a deck page, or choose a deck and a mode on the Learn page, and start.

- The server freezes every selected card ID and creates an active MySQL session with stable positions.
- A question uses distinct alternatives from the selected deck, or all owned decks in an all-deck session. The distractor pool is bounded to 200 answers. Without alternatives, or after a first successful recall, the question is written.
- The learner submits one answer. PHP validates the nonce/input and current card, grades it, and commits revised item/summary counters before publishing feedback.
- In Learn, an unfinished card returns to the queue tail; two accumulated correct recalls including one written mark it learned this session. In Quick review, the card leaves after its first attempt, correct or incorrect.
- In Learn, feedback says what happens next: the card comes back until it has two correct answers including one written, or it is learned for this session. Quick review shows "One try per card". A missed written answer restates the rule: letter case and extra spaces are ignored; wording and punctuation must match. Continue shows the next card. Finishing the goal produces completed results; Finish early, or encountering unavailable cards, produces partial results, and cards never reached are shown as "Not answered".

Alternatives: empty selection returns to content creation; malformed/empty responses add no attempt; stale forms give no extra credit; edited content refreshes the question. During an active session, deleted cards or cards without valid answers are unavailable and earn no learned credit. Later deletion preserves finished earned totals, with unavailable_now reporting missing current content separately. A deliberate new start saves the prior session; unfinished work becomes partial. Saved results remain owner-scoped after session expiry, but the expired browser queue is not restored. Learn/Quick leaves due dates and review_history unchanged.

Success outcome: saved attempts, correct attempts, retries, learned/reviewed and unavailable counts describe actual work. Quick review always has zero learned cards. A session goal is not a measured future-retention result.

### Acceptance scenarios

| Case | Scenario | Expected result | Requirements |
| --- | --- | --- | --- |
| AC01 | Copy the folder, import the MySQL SQL file, and open index.php | The home page and local assets load, and the demonstration account can study its cards. | FR14, FR16 |
| AC02 | Register valid and duplicate accounts | One hashed account per email; duplicate is rejected. | FR01 |
| AC03 | Use a second account to change a deck/card ID | No unauthorized read, edit, delete, import, export, or review. | FR02 to FR06 |
| AC04 | Create and edit multiline card content | Escaped content is retained and rendered clearly. | FR04, NFR03 |
| AC05 | Inspect initial study response before reveal | Answer and explanation are absent from its HTML. | FR08 |
| AC06 | Reveal and rate Good, then replay the POST | One history event and correct future due date. | FR09, NFR02 |
| AC07 | Start due review after scheduling future cards | Future-due cards are omitted. | FR07 |
| AC08 | Practice a future card | History grows but the complete scheduling record is unchanged. | FR10 |
| AC09 | Import valid/invalid and oversized CSV | Complete valid batch or a safe rejection with no partial import. | FR05 |
| AC10 | Export formula-leading text | Owned CSV is downloaded and leading formulas are neutralized. | FR06 |
| AC11 | Review on consecutive UTC dates | Distinct-day current/longest streak calculations match recorded history. | FR11 |
| AC12 | Check About and the global footer | Provided photo and exact team details on About; no names/IDs in footer. | FR15 |
| AC13 | Complete the workflow using keyboard and narrow viewport | Controls remain reachable with visible focus and readable content. | NFR03 to NFR05 |
| AC14 | Start a deck or all-deck Learn queue above 200 cards | Every selected owned card is retained in stable positions; no hidden 200-card cap. | FR17 |
| AC15 | Miss, retry, then complete two correct recalls including written recall | Only the rule-qualified card is learned this session; retries and correct counts are honest. | FR18 |
| AC16 | Finish Quick review and exit Learn early | Quick makes one pass with no learned credit; the saved partial Learn result retains actual work. | FR19, FR20 |
| AC17 | Replay a form or remove a selected card | No duplicate answer credit; unavailable cards are skipped without learned credit; schedules/history remain unchanged. | FR02, FR19, FR20 |

### Interface and learning experience

The interface uses the BrainLoop purple and teal identity with strong text contrast, readable system fonts, consistent spacing, rounded surfaces, and local original SVG icons. The primary task is to create a useful question, attempt recall, and return to due material. Decorative product previews on the landing page are explicitly marked as sample data.

Our dashboard calculates totals from MySQL records. A new learner starts with zero activity and onboarding actions. Labels explain due cards, today's reviews, and deck progress so learners can understand what each number represents.

The main navigation has six items: Dashboard, My decks, Learn, Flashcards, Progress and Search. Flashcards (formerly labelled Study) opens the Scheduled reviews page at /study. The top-bar trail starts from the real section, for example "Flashcards / Flashcard session", and a page that renders its own breadcrumb shows only that one trail. On phones a bottom bar holds the main tasks and a Menu button reaches every page; the active tab is marked by a top bar and heavier weight, not by color alone. During a flashcard or Learn session on a phone, the bottom bar is hidden so the card has the screen; the Menu button still reaches every page, and the session keeps Back to deck and Finish early. The desktop sidebar scrolls on short screens instead of clipping its last link.

The flashcard view emphasizes the question, deliberate answer reveal, and four descriptive rating controls. Show answer lands on the answer and rating buttons. For a due review, each rating button says when the card will return (for a new card: in 10 minutes, 1 day or 4 days); this preview uses the same Scheduler call that saves the rating, and nothing is written until the learner rates. Practice says "This card's due date will not change." Keyboard users can activate the same HTML buttons. Native details/summary controls support answer inspection outside a session.

The Learn screen uses a visible goal, labeled choice or written-answer controls, automatic feedback and an explicit Continue action. The page title announces "Correct" or "Not quite". Saved data includes retry counts; the result page displays learned or reviewed cards, correct and missed answers, per-card attempts and unavailability, and shows cards never reached as "Not answered" in a separate neutral style. Quick review is a deliberate one-pass goal, while due review remains the route that changes scheduled dates.

### About and team presentation

Our About page presents the group photograph, each member's name and student ID, and the confirmed contribution areas. The photo is served as a 1600-pixel derivative of about 120 KB (team-photo-1600.jpg) through srcset, and the original 3984-pixel photo is kept. We keep these details on the About page, while the footer contains the brand and navigation links and no member names.

### Accessibility and content conventions

These conventions target WCAG 2.2 AA. We checked them ourselves on 4 December 2026; this is not a formal accessibility audit.

- Use one main heading per page, logical subordinate headings, landmarks, and a skip link.
- Keep accessible names equal to visible labels, for example the top-bar search "Search decks and cards" and the Menu/Close control.
- Associate labels, hints and error text with inputs (aria-describedby, aria-invalid on the deck, card, CSV import and account settings forms); preserve safe input after validation failures.
- Show a 2px dark-purple focus ring on every text field and select, a solid ring on Learn mode cards and answer choices, and a white ring on the white button inside the purple call-to-action band. Resting field borders reach about 3:1 contrast.
- Keep informative secondary text (deck meta, chart values and day labels, table text, stat labels, result denominators, CSV examples, mobile bottom-bar labels) at 4.5:1 or better.
- Do not make color the only carrier of meaning: the current public page is underlined and the active mobile tab has a top bar and heavier weight.
- Announce charts as lists of days, and do not announce static rating bars as progress bars; keep the deck progress table's scroll area keyboard-focusable.
- Keep focused controls clear of the sticky top bar and fixed bottom bar with scroll padding.
- Pluralize counts, show "Due now" for cards that are already due, and use a neutral "Hello" greeting.
- Respect prefers-reduced-motion by shortening animations and transitions, and keep the full core workflow functional without JavaScript.
- Review long titles, multilingual card text, zero activity, validation errors, and narrow layouts at 390 and 1440 pixels.

## Appendix B - MySQL data dictionary and review rules

Persistent data is held in eight InnoDB tables using utf8mb4. Surrogate primary keys identify records; foreign keys and cascading deletion keep related card schedules and histories consistent. Emails are unique, each card has one progress row, and each accepted submission key is unique. The connection uses native prepared statements, a strict SQL mode, and a UTC session timezone.

The ER diagram below shows the eight InnoDB tables from database/schema.mysql.sql in crow's-foot notation, with primary, foreign and unique keys and the ON DELETE rule of every foreign key. Most foreign keys cascade. Two use SET NULL: deleting a deck clears learn_sessions.deck_id, and deleting a card clears learn_session_items.flashcard_id while original_card_id keeps the card id. Learn snapshots are separate from scheduled progress and review history, and login_attempts has no foreign key. It is the table-level counterpart of the domain model in Section 4.

![MySQL schema: eight InnoDB tables with keys and ON DELETE rules](uml/database-erd.svg)

### Normalization and deliberate redundancy

Each table records one type of fact: account identity, deck metadata, card content, current schedule, a review event, an abuse-control attempt, a Learn summary, or one card result in that Learn session. Questions and answers are not repeated across separate subject tables. The model avoids repeating deck titles in every card or storing a comma-separated list of cards in a user row. These choices support first normal form and dependencies organized around table keys.

The owner identifier is also stored in progress/history, and current scheduling counters summarize accepted scheduled reviews. This is deliberate redundancy for scoped lookups and current-state access. It requires transactionally consistent writes and owner checks. It should not be described as a proof that every derived value is independently normalized. The application joins parent ownership when reading or changing a resource.

Learn summaries aggregate item counters for fast results. Each accepted snapshot checks totals against the fixed items, then commits both atomically. original_card_id preserves selection identity when the live flashcard_id becomes null; current text is joined through owned cards. Finished earned totals are stable after later card deletion. The derived unavailable_now value describes current missing content without rewriting those totals. Raw typed responses are not persisted in these tables.

### Indexes and lifecycle

Indexes cover decks by owner and update time, cards by deck, progress by owner and due time, history by owner and review time, history by card, and login attempts by hashed identifier and time. Deleting a deck removes its cards, progress, and history through foreign keys. Analytics recalculate from the remaining history; deleted reviews do not continue contributing to totals.

Learn sessions are indexed by owner and start time. Session items have unique session/card and session/position keys. Deleting an account cascades its Learn sessions and items; deleting a deck sets the session deck link to null, and deleting a card sets its live card link to null while retaining the original ID. Unavailable cards earn no learned credit. Review-history analytics remain separate from Learn results.

### Data dictionary users

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| full_name | VARCHAR(80) | Validated learner display name, at most 80 characters. |
| email | VARCHAR(254) | Normalized account email with a unique constraint. |
| password_hash | VARCHAR(255) | One-way password hash; never a plaintext password. |
| created_at | DATETIME | Creation timestamp persisted in UTC. |
| updated_at | DATETIME | Most recent content/profile update timestamp in UTC. |

### Data dictionary decks

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| user_id | BIGINT UNSIGNED | Owner reference to users.id; relevant relationships cascade on deletion. |
| title | VARCHAR(120) | Validated deck title, at most 120 characters. |
| description | TEXT | Optional deck description, validated to at most 1500 characters. |
| subject | VARCHAR(80) | Optional subject/category, at most 80 characters. |
| color | CHAR(7) | One allowed seven-character hexadecimal deck color. |
| created_at | DATETIME | Creation timestamp persisted in UTC. |
| updated_at | DATETIME | Most recent content/profile update timestamp in UTC. |

### Data dictionary flashcards

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| deck_id | BIGINT UNSIGNED | Reference to the parent deck; cards cascade when a deck is deleted. |
| question | TEXT | Nonempty front text; application limit 2000 Unicode characters. |
| answer | TEXT | Nonempty back text; application limit 5000 Unicode characters. |
| explanation | TEXT | Optional supporting context; application limit 5000 characters. |
| created_at | DATETIME | Creation timestamp persisted in UTC. |
| updated_at | DATETIME | Most recent content/profile update timestamp in UTC. |

### Data dictionary card_progress

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| user_id | BIGINT UNSIGNED | Owner reference to users.id; relevant relationships cascade on deletion. |
| flashcard_id | BIGINT UNSIGNED | Reference to flashcards.id; unique in progress and repeatable in history. |
| review_state | VARCHAR(16) | Current state: new, relearning, or review. |
| due_at | DATETIME | Next scheduled review timestamp in UTC. |
| interval_days | DOUBLE | Current scheduling interval, including the intentional ten-minute step. |
| ease_factor | DECIMAL(4,2) | Review multiplier, clamped by the service to 1.3 through 3.0. |
| repetition_count | INT UNSIGNED | Consecutive successful scheduled reviews since the last Again. |
| total_reviews | BIGINT UNSIGNED | Number of scheduled review events; practice does not increment it. |
| last_rating | VARCHAR(8) | Most recent scheduled rating, or null before review. |
| last_reviewed_at | DATETIME | Most recent scheduled review timestamp, or null. |

### Data dictionary review_history

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| user_id | BIGINT UNSIGNED | Owner reference to users.id; relevant relationships cascade on deletion. |
| flashcard_id | BIGINT UNSIGNED | Reference to flashcards.id; unique in progress and repeatable in history. |
| rating | VARCHAR(8) | Recall rating: again, hard, good, or easy. |
| interval_before | DOUBLE | Scheduled interval before the recorded review. |
| interval_after | DOUBLE | Scheduled interval after review; equal to before for practice. |
| reviewed_at | DATETIME | History event timestamp in UTC. |
| is_practice | TINYINT UNSIGNED | 1 for intentional practice, otherwise 0. |
| submission_key | VARCHAR(64) | Unique server-generated review key for duplicate prevention. |

### Data dictionary login_attempts

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| identifier | CHAR(64) | Hashed login account/IP abuse-control identifier. |
| attempted_at | BIGINT UNSIGNED | Unix time of a recorded failed login attempt. |

### Data dictionary learn_sessions

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| user_id | BIGINT UNSIGNED | Owner reference to users.id; relevant relationships cascade on deletion. |
| deck_id | BIGINT UNSIGNED | Optional selected deck; SET NULL on deletion while retaining scope. |
| scope | VARCHAR(4) | Original selection scope: one deck or all decks. |
| mode | VARCHAR(8) | Session goal: learn or quick. |
| status | VARCHAR(12) | Persisted lifecycle: active, completed or partial. |
| total_cards | INT UNSIGNED | Original fixed selection count, including later unavailable cards. |
| learned_count | INT UNSIGNED | Cards meeting the session goal when saved; finished earned totals survive later deletion. |
| reviewed_count | INT UNSIGNED | Distinct selected cards with at least one accepted answer. |
| attempts | INT UNSIGNED | Total accepted answer submissions. |
| correct_attempts | INT UNSIGNED | Total accepted correct submissions. |
| retries | INT UNSIGNED | Sum of max(0, attempts per card minus one). |
| unavailable_count | INT UNSIGNED | Cards unavailable during the saved session; later missing content uses unavailable_now. |
| revision | INT UNSIGNED | Optimistic version incremented once per committed session transition. |
| started_at | DATETIME | Session start timestamp in UTC. |
| finished_at | DATETIME | UTC completion/exit time; null while active. |

### Data dictionary learn_session_items

| Column | SQL type | Purpose |
| --- | --- | --- |
| id | BIGINT UNSIGNED | Surrogate primary key generated by the database. |
| session_id | BIGINT UNSIGNED | Parent Learn session; cascades when that session is deleted. |
| original_card_id | BIGINT UNSIGNED | Stable original selected card ID, retained after deletion. |
| flashcard_id | BIGINT UNSIGNED | Nullable live card reference; SET NULL on deletion. Original ID remains separate. |
| position | INT UNSIGNED | Stable one-based position in the original selection. |
| attempts | INT UNSIGNED | Total accepted answer submissions. |
| correct_count | INT UNSIGNED | Successful accepted recalls for this selected card. |
| written_correct | INT UNSIGNED | Successful recalls submitted as written answers. |
| retries | INT UNSIGNED | Sum of max(0, attempts per card minus one). |
| learned | TINYINT UNSIGNED | Earned session-goal flag retained in finished history; not future retention. |
| unavailable | TINYINT UNSIGNED | Excluded during the active session because removed, unowned or unusable; no learned credit. |
| last_correct | TINYINT UNSIGNED | True or false for the last accepted answer; null before any attempt. |

### Detailed scheduling specification

Our scheduler uses a simplified SM-2-inspired approach. New cards are due immediately, and each recall rating determines the next review interval. The rating is the learner's own judgment; it helps organize practice and does not directly measure memory.

Let I be the prior interval in days, E the pre-review ease clamped to 1.3 through 3.0, and R the number of consecutive successful scheduled reviews since the last Again. The formulas below use the pre-review ease. Successful intervals are rounded up to whole days, kept at least one day, and capped at 36,500 days.

| Rating | First success or R zero | R one | R two or more | Ease update |
| --- | --- | --- | --- | --- |
| Again | 10 minutes | 10 minutes | 10 minutes | max(1.3, E - 0.20) |
| Hard | 1 day | max(I + 1, 3) | max(I + 1, ceil(I x 1.2)) | max(1.3, E - 0.15) |
| Good | 1 day | max(I + 1, 6) | max(I + 1, ceil(I x E)) | Unchanged |
| Easy | 4 days | max(I + 1, 8) | max(I + 1, ceil(I x E x 1.3)) | min(3.0, E + 0.15) |

Again resets consecutive successes to zero and sets state relearning. A successful rating sets state review and increments consecutive successes. Every accepted scheduled review increments total_reviews and records last_rating and last_reviewed_at. Next due time is actual review time plus the new interval, not the previous due date.

### Worked example

For a new card reviewed at 15 September 2026 12:00 UTC, Good gives a one-day interval and a due date of 16 September at 12:00 UTC. Repeated Good ratings when due produce intervals 1, 6, 15, and 38 days at ease 2.5. Again then schedules a ten-minute relearning step. A subsequent successful review restarts the early progression.

A changed successful rating cannot shorten the interval through the second-step rule: Easy on a new card gives four days, so a following Hard gives five days through max(I + 1, 3). Practice creates a history event with equal before/after intervals and leaves every scheduling field unchanged. See docs/SCHEDULING.md for exact service rules and tests.

## Appendix C - Timeline and team responsibilities

Our planned project period is 15 September to 8 December 2026, an inclusive span of 85 calendar days. The schedule allocates each deliverable to a responsibility area and review point. These dates are planning targets; our final milestone is the class presentation and submission on 8 December.

| Planned dates | Phase | Deliverable | Responsible area |
| --- | --- | --- | --- |
| 15 to 21 Sep | Initiation and feasibility | Problem statement, objectives, scope, team agreement | Uttam; all members review |
| 22 to 28 Sep | Requirements | User stories, FR/NFR baseline, acceptance cases | Uttam and Shraddha; team review |
| 29 Sep to 5 Oct | Analysis and modeling | Use cases, context/interaction models, draft data model | Uttam and Suraj |
| 6 to 12 Oct | Architecture and design | Layer boundaries, MySQL schema, wireframes, style system | Uttam, Manisha, Suraj |
| 13 to 19 Oct | Foundation increment | Routes, public pages, registration/login, protected shell | Uttam and Suraj; Manisha styles |
| 20 to 26 Oct | Content increment | Deck/card CRUD, owner constraints, form feedback | Uttam and Suraj; Shraddha tests |
| 27 Oct to 2 Nov | Study increment | Reveal flow, ratings, scheduler, results, retry protection | Uttam; Suraj/Manisha interface; Shraddha tests |
| 3 to 9 Nov | Progress and exchange | Analytics, search, settings, CSV import/export | Uttam and Suraj; Shraddha tests |
| 10 to 16 Nov | System integration | MySQL configuration, htdocs routing, setup, security review | Uttam and Shraddha |
| 17 to 23 Nov | Quality refinement | Responsive interface, accessible labels, negative regression | Manisha, Suraj, Shraddha |
| 24 to 30 Nov | Documentation and acceptance preparation | Report, traceability, actual test record, team review | Uttam leads; all review their areas |
| 1 to 7 Dec | Release and rehearsal | Feature freeze, clean-PC trial, backups, slides/demo rehearsal | All members; Uttam integrates |
| 8 Dec | Presentation and submission | Present, demonstrate, answer questions, submit approved package | All members |

Planned weekly delivery sequence from 15 September to 8 December 2026. Integration and review continue across phases.

![Planned weekly delivery sequence from 15 September to 8 December 2026. Integration and review continue across phases.](assets/planned-timeline.svg)

### Milestone exit criteria

| Target | Milestone | Exit evidence |
| --- | --- | --- |
| 21 Sep | Scope agreed | Problem, audience, boundaries, and team responsibilities reviewed. |
| 28 Sep | Requirements baseline | FR/NFR and acceptance cases checked for consistency and feasibility. |
| 12 Oct | Design baseline | Architecture, data relationships, wireframes, and security decisions reviewed. |
| 2 Nov | Core learning path | An owned card can be created, revealed, rated, and scheduled. |
| 23 Nov | Integrated quality baseline | Full workflow, ownership, setup, responsive layouts, and regression reviewed. |
| 30 Nov | Documentation review | Report and traceability checked against implementation and lecture references. |
| 7 Dec | Presentation readiness | Clean installation, complete test record, backup, and rehearsal completed as planned. |
| 8 Dec | Class delivery | Approved source/documentation package submitted and live demonstration presented. |

### Final professor-role allocation

| Role | Student Name | Student ID | Industry Equivalent Responsibility |
| --- | --- | --- | --- |
| Product Owner / Analyst | THAPA MANISHA | 20244114 | Requirements elicitation, user stories, stakeholder communication |
| ScrumMaster / Developer | B K SURAJ | 20244108 | Agile process management, unblocking team, backend coding |
| Lead Architect / Developer | SHRESTHA UTTAM | 20244110 | Architectural views, pattern selection, database design |
| QA Lead / Developer | KHAND THAKURI SHRADDHA | 20244122 | Test-first development, configuration management, CI/CD pipeline |

These final handoff roles were assigned on 3 December 2026. The industry column follows the professor template; it states the assigned remit. Confirmed contributions remain below, without implying past Scrum ceremonies, historical TDD or production deployment.

### Confirmed team areas

We divide the work into backend and coordination, CSS and visual design, frontend development, and testing. The allocation below gives each area an owner and identifies the shared integration and review work.

### SHRESTHA UTTAM 20244110

Lead Architect / Developer. Overall coordination and cross-module work, with primary responsibility for backend development, MySQL integration, GitHub workflow, and documentation.

Assigned handoff responsibility: Own the PHP/MySQL architecture, schema and integration decisions; maintain the architectural views, shared module contracts and technical handoff.

### THAPA MANISHA 20244114

Product Owner / Analyst. CSS and visual design, including the design system, layout, responsive styling, and interface consistency.

Assigned handoff responsibility: Maintain the learner-facing backlog and acceptance criteria, clarify requirements with the team and assessor, and connect interface decisions to user stories.

### B K SURAJ 20244108

ScrumMaster / Developer. Frontend development, including semantic HTML, page templates, forms, navigation, and frontend integration.

Assigned handoff responsibility: Coordinate the remaining task and blocker updates, organize integration reviews, and work with Uttam on the PHP request and form integration needed by frontend changes.

### KHAND THAKURI SHRADDHA 20244122

QA Lead / Developer. Testing and quality assurance, including functional scenarios, validation, regression checks, and defect reporting.

Assigned handoff responsibility: Own the acceptance and regression checklist, record failing checks before future defect fixes, verify the release configuration and CI evidence, and retain dated results.

| Member | Detailed responsibility allocation | Artifacts or review evidence |
| --- | --- | --- |
| SHRESTHA UTTAM | Coordinate scope and integration across all parts; design PHP backend and MySQL relations; implement/auth-review sessions, scheduling, queries, setup, and security; manage GitHub workflow and the final documentation package. | Controllers, Store/Database, Scheduler integration, schema/setup, repository guidance, report, and integration review. |
| THAPA MANISHA | Develop the CSS design system, page composition, typography, spacing, color treatments, responsive breakpoints, and visual consistency; review focus/contrast and the team photograph layout. | Stylesheets, responsive interface review, About/photo layout, component styling, and visual defect corrections. |
| B K SURAJ | Develop semantic page markup and reusable frontend templates; connect forms/navigation to PHP routes; implement deck/card/study/search/settings presentation and meaningful validation/empty states. | HTML/PHP view templates, base-aware links/actions, labeled forms, reusable layout, and frontend integration review. |
| KHAND THAKURI SHRADDHA | Develop functional and acceptance scenarios; exercise boundary/negative cases, ownership isolation, reveal/review behavior, MySQL installation, CSV exchange, and responsive regression; record and retest defects. | Test cases, test execution/verification records, defect notes, acceptance checklist, and presentation demonstration checks. |

### Final handoff review and accountability matrix

| Activity | Uttam | Manisha | Suraj | Shraddha |
| --- | --- | --- | --- | --- |
| Learner requirements and backlog | C | A/R | C | C |
| Remaining coordination and blockers | A | C | R | C |
| CSS and visual design | A | R | C | C |
| Frontend templates | A | C | R | C |
| Architecture, backend and MySQL | A/R | C | C | C |
| Test planning and release evidence | A | C | C | R |
| Documentation and GitHub | A/R | C | C | C |
| Class presentation | A/R | R | R | R |

A means accountable, R responsible, and C consulted. This matrix allocates the remaining handoff work under the assigned roles. Uttam coordinates overall integration, and each specialist leads the technical contribution area described above.

## Appendix D - Local operation and presentation plan

### Local MySQL and Apache setup

- Copy the complete folder to C:\xampp\htdocs\BrainLoop, including index.php and .htaccess.
- Run START_LOCAL.cmd. It starts the separate Oracle MySQL server and XAMPP Apache, then opens BrainLoop. Leave the XAMPP database button stopped while the separate server uses port 3306.
- On a fresh PC, create the database with the browser setup page, or open phpMyAdmin, connect as root with an empty password, and import database/brainloop.sql.
- Open http://localhost/BrainLoop/ or http://localhost/BrainLoop/index.php.
- Use the demonstration account listed in the README, or register a separate learner account.
- Create a card, reveal its answer, submit a rating, and check the next due date and analytics.

For the local demonstration, we connect to MySQL as root with an empty password. We can import database/brainloop.sql through phpMyAdmin or complete the guarded browser setup. Both initialize the same tables and starter content without creating server users or changing server passwords. Public hosting should use a restricted account and a protected password.

Our sample account is demo@brainloop.local with the website password BrainLoop123!. This website login is different from the local database login (root with a blank password, loopback only). The sample account contains Korean Basics, General Knowledge, and Computer Basics, with ten cards in each deck. A fresh import contains no review history; activity appears when the account is used. Learners can register a separate account for private revision.

### Operational checks

| Symptom | Check | Action |
| --- | --- | --- |
| Page cannot be reached | Apache running and correct localhost port | Start Apache and use the port configured in XAMPP. |
| Database connection fails | MySQL running, pdo_mysql enabled, port and private identity correct | Run the sanitized diagnosis command; do not print private credentials. |
| Not found after a navigation click | Whole folder structure and root .htaccess present | Use the root index entry and preserve the installation base; avoid nested copies. |
| Private file gives 403 | The file is a config/schema/script/storage path | Expected protection; use the browser application or local file system as appropriate. |
| Fresh setup reports incompatible tables | The chosen database contains unrelated or incompatible data | Choose a new database; do not delete another application’s tables. |
| Database permission error | Selected MySQL account and database privileges | Check the connection and account permissions; keep a backup before changing database settings. |

### Backups and restore

Back up the MySQL schema and data before release or risky maintenance. Keep backups outside htdocs and out of Git. Use a password prompt rather than embedding credentials in commands or screenshots. For an InnoDB dump, --single-transaction supports a consistent snapshot; an operator should verify the resulting file and test a restore into a separate database. Restore through phpMyAdmin Import or an approved MySQL client workflow after confirming the target and retaining the current backup.

```text
& "C:\BrainLoop-MySQL\server\bin\mysqldump.exe" --user=root --password --single-transaction --result-file="C:\Backups\brainloop.sql" brainloop
```

A public installation would use a maintained PHP/MySQL server, HTTPS, secure cookies, restricted database access, and protected backups. The verified GitHub repository stores source and targeted check history. Its static Pages deployment does not execute PHP/MySQL; a PHP-capable server is needed to run the application.

### Planned class demonstration and submission

Our presentation and submission are planned for 8 December 2026; neither has happened yet. Our final deck is the local file docs/Presentation_V2.pptx, and docs/Presentation_V2.pdf is its PDF copy. The deck has 22 widescreen slides with editable text and diagrams drawn from our own code and schema: the learner journey with real screenshots, the navigation structure, the use case diagram, the registration and login flow, the Learn sequence diagram, the class diagram, the request path through the layers, the four architectural views, the ER diagram, an input-processing-output view of rating a due card, and a native chart of the test results. Its speaker notes give the speaker, timing, what to say, key points, the transition and sources for each slide. The same notes are printed one slide per page in docs/Presentation_V2_Speaker_Notes.pdf, and docs/Professor_Possible_QnA.pdf collects likely questions with answers checked against the code. Both deck files were produced and checked on this PC: Microsoft PowerPoint opened the PPTX, exported every slide as an image for inspection and saved the PDF, and the PPTX passed an Open XML structure validation. The speaker-notes and question PDFs were printed from HTML with headless Microsoft Edge. We have not tested them on the classroom PC or projector.

The talk lasts twenty minutes, about five minutes per member, and questions follow. The slides follow the professor's eight sections in order; within two sections a few prompts are taken in a different order (Team Organization before Process Model, Patterns before Views). docs/PRESENTATION_GUIDE.md maps each of the nineteen prompts to a slide.

| Time | Speaker | Slides and content |
| --- | --- | --- |
| 0:00 to 5:00 | Uttam | Slides 1-5: title, System Vision and Product Type, the learner journey, Team Organization, Process Model and Agile Practices. |
| 5:00 to 10:00 | Manisha | Slides 6-10: User and System Requirements, the navigation structure, the four study modes, the two-minute Learn demonstration (7:30 to 9:30) and interface quality. |
| 10:00 to 15:00 | Suraj | Slides 11-16: Context & Interaction (use case, registration and login flow, Learn sequence), Structural Model, Architectural Patterns with the request path, and Architectural Views. |
| 15:00 to 20:00 | Shraddha | Slides 17-22: the ER diagram and an input-processing-output example for Object-Oriented Design, reuse, licenses and configuration, Development Testing and Quality Management, Refactoring Strategy and Future Handoff Plan, and the closing slide. |

### Two-minute Learn demonstration plan

The demonstration on slide 9 is a short preview of Learn, not a full session. We will not try to finish ten cards in two minutes.

| Time in the demo | Live or screenshot | What we show |
| --- | --- | --- |
| 0:00 to 0:30 | Live | Open Learn for Korean Basics and compare Learn with Quick review. |
| 0:30 to 1:00 | Live | Answer one multiple-choice question and show the feedback, which appears only after Check answer. |
| 1:00 to 1:25 | Screenshot | Explain written recall with the real screenshot below. For "What does 안녕하세요 mean?" the expected answer is "Hello." including the period: letter case and extra spaces are ignored, but wording and punctuation must match. |
| 1:25 to 1:50 | Live | Select Finish early and show the honest partial result. |
| 1:50 to 2:00 | - | Return to the slides for the last interface point before Suraj continues. |

While doing this we explain that a card counts as learned for the session only after two correct answers including one written, that this is not proof of permanent retention, and that Learn does not change due dates.

![Written recall in Learn: "What does 안녕하세요 mean?" (real screenshot of the refined interface)](screenshots/learn-written.jpg)

### Live demonstration checklist

- Before class: use the local README and START_LOCAL.cmd; confirm Apache/PHP, the separate genuine MySQL server, the exact URL, browser access, screen scaling and a backup.
- Prepare the website login demo@brainloop.local / BrainLoop123! and check the three sample decks, each with ten cards. This website login is separate from the loopback MySQL root/blank-password connection.
- Follow the demonstration plan above and keep the multiple-choice answer, the written-recall screenshot and Finish early within the 7:30 to 9:30 slot.
- Keep the talk at twenty minutes, with four speakers at about five minutes each. Keep security rejection cases for explanation or later questions.
- Bring the local PPTX and PDF and the real screenshots in docs/screenshots. Check pictures and notes on the classroom projector before the talk. If the live environment is unavailable, present the screenshot walkthrough and say that it is a fallback.

### Submission package

Include the approved source folder, root index and Apache rules, MySQL schema, README, project report and its PDF, presentation PPTX and PDF, the speaker-notes and question-preparation PDFs, planned timeline, contribution allocation, test/verification record, license, and sanitized screenshots if required by class. Exclude private database credentials, session files, runtime databases, raw backups, personal study records, and unlicensed lecture-file copies. Verify the clean package using the fresh-copy test before the planned 7 December release freeze.

## Appendix E - Course references and crosswalk

### Professor’s project documentation baseline

P0: Software Engineering Project Documentation, provided by Professor Hamdi Ahmed, Intelligence Computing, course 502098-002/3, four physical PDF pages. Page 1 supplies cover fields; page 3 requires sections 1-4; page 4 completes sections 4-8 and lists optional tools. We use its eight baseline sections to explain the decisions and evidence for BrainLoop.

| Professor requirement | Report location | Supporting artifact |
| --- | --- | --- |
| Vision and product type | Section 1 | Scope, generic product classification, stakeholders. |
| Process, agile practices and organization | Section 2; Appendix C | Stories, increments, observed/planned distinctions, team allocation. |
| User and system requirements | Section 3; Appendix A | US01-07, FR01-20, NFR01-10, AC01-17 and traceability. |
| Context, sequence and structural UML | Section 4; Appendix B | Use case diagram, Learn sequence (primary use case), review sequence, domain model, implementation and Learn class diagrams, activity/state diagrams, database ER diagram and data dictionary. |
| Four architecture views and patterns | Section 5 | Four-view figure with prose for each view, and the physical deployment diagram. |
| OO mapping, reuse, license and configuration | Section 6 | Actual class-to-code table, version-specific inventory, verified remote snapshot, unpushed local release and next-release Git/concurrency policy. |
| Development testing and quality management | Section 7 | Final 4 December gate (493 passed, 0 failed), 16 new assertions, browser captures and interface review, earlier dated results, and review and CI distinctions. |
| Refactoring and three-year handoff | Section 8 | REFACTORING_RECORD.md, the usability-change distinction, engineering evidence, handoff files and maintenance roadmap. |

### Lecture references

References use physical PDF page numbers beginning at one, because the lecture handouts contain multiple slides on a page and slide footer numbering is not always a reliable locator. Concepts are paraphrased and applied to BrainLoop; lecture text and diagrams are not reproduced as a substitute for the original resources.

### L01 Introduction

SE_L01.pdf; 20 physical PDF pages. Relevant locations: PDF p 5 and pp 10 to 12.

Concepts: Quality attributes and professional responsibility. Application: Project objectives, quality constraints, ethical/privacy responsibilities.

### L02 Software Processes

SE_L2.pdf; 20 physical PDF pages. Relevant locations: PDF pp 3 to 7, 10 to 11, and 15 to 16.

Concepts: Process models, incremental delivery, and verification/validation. Application: Incremental plan and multiple verification/validation activities.

### L03 Agile Software Development

SEL03.pdf; 23 physical PDF pages. Relevant locations: PDF pp 7 to 15.

Concepts: User stories, refactoring, test-first practices, and Scrum concepts. Application: Small backlog items, iterative review, regression, and explicit process limits.

### L04 Requirements Engineering

SEL04.pdf; 30 physical PDF pages. Relevant locations: PDF pp 5 to 9 and 18 to 28.

Concepts: Functional/nonfunctional requirements, specification, validation, change. Application: Requirements baseline, acceptance cases, traceability, and change procedure.

### L05 System Modeling

SE_L05.pdf; 21 physical PDF pages. Relevant locations: PDF pp 3 to 4 and 6 to 17.

Concepts: Context, use case, sequence, class, and state modeling. Application: System boundary, learner interactions, logical data relationships, and scheduling states.

### L06 Architectural Design

SE_L06_ARCHITECTURAL+DESIGN.pdf; 20 physical PDF pages. Relevant locations: PDF pp 7 to 12.

Concepts: Views, MVC, layers, repository, client-server. Application: Layered server-rendered architecture and actual component/runtime/deployment concerns.

### L07 Design and Implementation

SE_07_Design+and+Implementation.pdf; 21 physical PDF pages. Relevant locations: PDF p 9, pp 10 to 16, and p 20.

Concepts: Interfaces, design patterns, configuration management, licensing. Application: Simple module contracts, version control discipline, reusable templates, and MIT licensing.

### L08 Software Testing

SE_ch_8_Software+Testing.pdf; 22 physical PDF pages. Relevant locations: PDF pp 7 to 16 and 20 to 21.

Concepts: Unit, interface, system, TDD, and user/acceptance testing. Application: Test levels, boundaries, real HTTP/Apache checks, and planned classroom acceptance.

### L09 Software Evolution

SEL09.pdf; 31 physical PDF pages. Relevant locations: PDF pp 5 to 9, 20, 23 to 24, and 28 to 29.

Concepts: Change impact, maintenance, metrics, refactoring. Application: Risk/change management, maintainability, and evidence-based future improvement.

The lecture-to-project mapping is available in docs/LECTURE_MAPPING.md and docs/lecture-analysis.json. These references connect our requirements, models, architecture, testing, and maintenance plan to the course material.
