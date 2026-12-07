# Software engineering lecture mapping

We used the nine software engineering lectures to organize our requirements, design models, architecture, testing, and maintenance plan. The tables below show how each topic relates to BrainLoop.

## References

Page numbers refer to physical PDF pages starting at 1. The handouts place several slides on one page, so the slide counters are different from these references. The nine documents contain 208 PDF pages in total.

| Reference | Lecture file | Topic | Pages |
| --- | --- | --- | ---: |
| L01 | SE_L01.pdf | Introduction | 20 |
| L02 | SE_L2.pdf | Software Processes | 20 |
| L03 | SEL03.pdf | Agile software development | 23 |
| L04 | SEL04.pdf | Requirements Engineering | 30 |
| L05 | SE_L05.pdf | System Modeling | 21 |
| L06 | SE_L06_ARCHITECTURAL+DESIGN.pdf | Architectural Design | 20 |
| L07 | SE_07_Design+and+Implementation.pdf | Design and Implementation | 21 |
| L08 | SE_ch_8_Software+Testing.pdf | Software Testing | 22 |
| L09 | SEL09.pdf | Software Evolution | 31 |

Lecture 9 covers Software Evolution. Our backlog and project-planning references mainly come from Lecture 3, pages 12-15, and the process-measurement discussion in Lecture 2, pages 17-19.

## Application to BrainLoop

The source references identify the relevant implementation. Planned items, such as classroom acceptance and performance measurement, remain separate from completed implementation and recorded test results.


### L01 - Introduction

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Software engineering includes more than programs | 4, 5, 6 | We explain BrainLoop as application, setup, tests, operating instructions, and maintenance information. A polished interface alone does not demonstrate the whole engineering process. | README.md, scripts/setup.php, tests/run.php, tests/http.php |
| Essential quality attributes | 5, 20 | We relate shared templates/Scheduler to maintainability, ownership/CSRF/transactions to dependability, indexes to efficiency, and semantic responsive forms to acceptability. User acceptance and load targets need separate evidence. | app/services/Scheduler.php, app/core/Database.php, app/bootstrap.php, public/assets/css/responsive.css |
| Lifecycle activities | 6, 20 | We trace requested learning features into routes, data, executable checks, and future changes. | public/index.php, app/controllers, tests |
| Application classification and appropriate methods | 7, 8, 9 | We classify BrainLoop as an interactive web information system. Server-rendered forms and transactions fit its local scope; embedded control and large distributed services are not its architecture. | public/index.php, app/models/Store.php, app/views |
| Professional responsibility and confidentiality | 10, 11, 12 | Protect learner decks, exclude credentials/runtime data from Git, credit the four named contributors, and separate actual tests from planned checks. Lecture branding does not establish BrainLoop's institutional affiliation. | .gitignore, SECURITY.md, app/models/Store.php, app/views/pages/about.php |
| Appropriate reuse in web engineering | 8, 9 | We identify native sessions, password functions, PDO, database services, and shared views as reuse while honoring the no-JavaScript/no-frontend-framework constraints. | app/bootstrap.php, app/controllers/AuthController.php, app/core/Database.php, app/views/partials |
| Digital learning environment example | 18, 19 | We use the example to motivate learner-centered organization. BrainLoop remains a standalone flashcard application, without the lecture's multi-service learning environment or third-party integration. | Outside the chosen design; app/views/pages/about.php, app/config.php, public/index.php |

### L02 - Software Processes

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Process descriptions and mixed approaches | 2, 3 | Our plan combines stable security and data requirements with small, validated increments. The project schedule records planned deliverable dates. | Planned review; README.md, CONTRIBUTING.md, tests |
| Waterfall and incremental development | 3, 4, 5 | Design ownership and data integrity early, then evolve deck, review, analytics, and deployment features through coherent increments with regression checks. | app/controllers, app/models/Store.php, app/services/Scheduler.php |
| Integration, configuration, and reuse | 5, 6, 7 | We treat XAMPP, Apache, PHP, PDO, and MySQL as reused infrastructure and the application as original code. We record compatibility assumptions rather than claiming a reused frontend framework. | app/core/Database.php, app/config.php, scripts/setup.php, docs/DEPLOYMENT.md |
| Specification and design activities | 8, 9 | We separate learner needs from the PHP controller/Store/Scheduler/schema design. We document form payloads, data ownership, and scheduling inputs/outputs as contracts. | app/controllers/DeckController.php, app/controllers/StudyController.php, app/core/Database.php, app/services/Scheduler.php |
| Validation and testing stages | 10, 11 | We distinguish Scheduler/model checks, HTTP workflows, browser inspection, and real learner acceptance. Automated success is not customer validation or proof of all quality requirements. | tests/run.php, tests/http.php, docs/TESTING.md |
| Prototyping and production quality | 12, 13, 14 | The illustrative landing-page preview is not a functional study session. The actual application needs authorization, validation, scheduling, and persistence independently of the preview. | app/views/pages/home.php, app/controllers/StudyController.php, app/models/Store.php |
| Change anticipation and tolerance | 12, 13, 15 | Database, scheduling, URL, and template boundaries localize MySQL and /BrainLoop mount changes. We document the affected requirements, tests, and deployment assumptions. | app/core/Database.php, app/core/helpers.php, app/services/Scheduler.php, app/views/layouts/main.php |
| Incremental development versus delivery | 15, 16 | We plan auth, decks/cards, study, then analytics increments. We identify XAMPP as local delivery for the local class demonstration. | Planned review; README.md, docs/DEPLOYMENT.md, public/index.php |
| Process improvement and measurement | 17, 18, 19 | We plan escaped-defect, acceptance-failure, and change-lead-time measures. Test count or source structure cannot establish an institutional maturity level. | Planned review; tests/run.php, tests/http.php, .github/workflows/ci.yml, CONTRIBUTING.md |

### L03 - Agile software development

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Agile values and context | 3, 4, 18, 19 | We plan short validated increments with explicit data/security requirements and handover notes. Iterative work alone does not prove formal Scrum adoption. | Planned review; README.md, CONTRIBUTING.md, docs/TESTING.md |
| User stories and task decomposition | 6, 7, 8 | We derive stories for deck creation, answer reveal, recall rating, and progress inspection, with acceptance criteria. Backlog items and estimates for future work are marked as proposed. | Planned review; app/controllers/DeckController.php, app/controllers/StudyController.php, app/views/pages/results.php |
| Simple design and refactoring | 6, 8, 9 | Shared security/URL helpers, reusable views, and Scheduler separation reduce repetition. We review Store's broad responsibilities and dense controllers before adding features; avoid speculative abstractions. | app/core/helpers.php, app/models/Store.php, app/controllers, app/services/Scheduler.php |
| Test-first practice and regression | 5, 6, 9, 10, 11 | We use executable PHP and HTTP checks for regression testing. For new work, our plan is to define the expected behavior before refining the implementation. | tests/run.php, tests/http.php, .github/workflows/ci.yml |
| Pair programming and shared ownership | 6, 11 | We plan peer walkthroughs for authentication, review transactions, and schema changes so that knowledge is shared across the team. | Planned review; CONTRIBUTING.md, app/controllers/AuthController.php, app/models/Store.php |
| Scrum framework and sprint cycle | 12, 13, 14, 15 | We use backlog and review ideas to organize increments. Our final role table (effective 3 December 2026) names Manisha Product Owner / Analyst, Suraj ScrumMaster / Developer, Uttam Lead Architect / Developer and Shraddha QA Lead / Developer. Uttam remains team leader, and Manisha, Suraj and Shraddha keep their main CSS, frontend and testing areas. Role titles alone do not prove formal sprints. | Planned review; docs/TEAM_CONTRIBUTIONS.md, app/views/pages/about.php, README.md, CONTRIBUTING.md |
| Scaling and coordination limits | 16, 20, 21, 22, 23 | BrainLoop's small scope calls for simple interfaces and integration checks, not invented enterprise Scrum, product lines, or distributed infrastructure. | Outside the chosen design; app/controllers, app/models/Store.php, .github/workflows/ci.yml |
| Agile maintenance and handover | 17, 18, 19 | We document the schema, scheduling rules, HTTP/session behavior, configuration, deployment, and repeatable tests so another student can maintain the application. | docs/SCHEDULING.md, docs/DEPLOYMENT.md, docs/TESTING.md, README.md |

### L04 - Requirements Engineering

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| User and system requirements | 3, 18, 22 | We connect learner statements with precise behavior: due review uses due_at <= current UTC, and ratings persist history plus scheduling changes. | app/views/pages/how.php, app/controllers/StudyController.php, app/models/Store.php |
| Stakeholders and viewpoints | 4, 11, 12, 13 | We identify guests, registered learners, the four-person team, and local deployment operator. | Planned review; app/views/pages/about.php, README.md, app/controllers/AuthController.php |
| Functional, non-functional, and domain requirements | 5, 6, 7, 8 | We classify CRUD/review/search as services; privacy, no JavaScript, PHP/PDO, responsiveness, and portability as constraints; deterministic scheduling/UTC as domain behavior. | public/index.php, app/bootstrap.php, app/services/Scheduler.php, docs/SCHEDULING.md |
| Ambiguity, completeness, and consistency | 6, 7, 19 | We define due review, practice, mastery, streak, and reviewed-today separately. Practice can count in activity while preserving scheduled progress; specify that difference explicitly. | app/models/Store.php, app/controllers/StudyController.php, app/views/pages/analytics.php, app/views/pages/study.php |
| Measurable quality requirements | 8, 9 | Convert premium/responsive/easy-to-use goals into viewport, keyboard, error, and workflow criteria. Since 4 December we also use WCAG 2.2 AA focus and contrast targets, checked by ourselves rather than by a formal audit. Response-time, learner error-rate, availability, and load limits remain proposed unless measured. | public/assets/css/responsive.css, app/views/layouts/main.php, docs/TESTING.md, docs/VERIFICATION.md |
| Requirements elicitation | 10, 11, 12, 13, 14, 15 | Our requirements baseline comes from the project brief and the working application. Interviews and observation are possible next steps for validating the learning workflow. | Planned review; README.md, app/views/pages/home.php, app/views/pages/how.php |
| Stories, scenarios, and use cases | 15, 22 | Specify successful review plus invalid CSRF, unauthorized card, stale nonce, empty queue, practice, early exit, and deleted-card alternatives. The database is internal, not the learner actor. | app/controllers/StudyController.php, app/models/Store.php, tests/http.php |
| Standard requirement wording | 18, 19 | We use stable FR/NFR IDs and one obligation per statement; explain answer secrecy, ownership, CSRF, UTC, and CSV limits without mixing design detail into every user need. | Planned review; app/controllers/DeckController.php, app/controllers/StudyController.php, app/bootstrap.php |
| Structured and tabular specifications | 20, 21 | We use a decision table for Again/Hard/Good/Easy and explicit Scheduler contracts. State review preconditions and atomic schedule/history postconditions, with practice as a separate case. | app/services/Scheduler.php, app/models/Store.php, docs/SCHEDULING.md, tests/run.php |
| Requirements document organization | 22, 23, 24 | Organize scope, users, glossary, constraints, FR/NFR, interfaces, schema, acceptance, and future changes. We distinguish requirements, as-built design, and recommended improvements. | Planned review; README.md, docs/DEPLOYMENT.md, docs/SCHEDULING.md |
| Validation and traceability | 24, 25, 26 | Link each requirement to routes, controllers, schema/services, views, and assertions. Human acceptance stays pending until users actually execute and approve it. | public/index.php, tests/run.php, tests/http.php, docs/TESTING.md |
| Requirements change management | 26, 27, 28 | We describe MySQL and mounted-path support as visible current changes. We plan future change requests with affected requirements/components/tests and compatibility plans; we do not state costs that we have not measured. | app/core/Database.php, app/core/helpers.php, app/config.php, tests/DatabaseSandbox.php |

### L05 - System Modeling

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Complementary model perspectives | 1, 2, 3 | Our 13 diagrams cover use cases, the domain model, the database ER schema, implementation and Learn classes, review and Learn sequences, activity and state models, four architectural views and deployment. We separate conceptual domain models from actual PHP classes. | docs/UML_DIAGRAMS.md, docs/uml, public/index.php, app/controllers, app/core/Database.php, app/services/Scheduler.php |
| System boundary and context | 3, 4, 5 | We identify browser, Apache/PHP, MySQL, and CSV boundary crossings. Email delivery, external authentication, and external learning APIs are absent and must not be added as existing services. | app/bootstrap.php, app/controllers/DeckController.php, app/core/Database.php, docs/DEPLOYMENT.md |
| Use case modeling | 6, 7 | We model login/registration, decks/cards, import/export, search, Learn, Quick review, due review/practice, analytics, account updates and first-time setup with ownership/session preconditions and alternate outcomes. | docs/uml/use-case.svg, app/controllers/AuthController.php, app/controllers/DeckController.php, app/controllers/StudyController.php, app/controllers/LearnController.php, tests/http.php |
| Sequence modeling and guarded alternatives | 8 | We model POST start -> GET question -> POST reveal -> GET answer -> POST rate -> transaction -> redirect, including CSRF, nonce replay, and ownership rejection. A second sequence shows one accepted Learn answer with its revision check. | public/index.php, app/controllers/StudyController.php, app/controllers/LearnController.php, app/models/Store.php, tests/http.php |
| Class models and associations | 10, 11, 12 | We show actual Controller/Store/Database/Scheduler/LearnSession classes separately from the domain model of eight stored concepts with multiplicities. Those records are PDO arrays rather than PHP entity classes. | docs/uml/domain-model.svg, app/controllers, app/models/Store.php, app/core/Database.php, app/services/Scheduler.php |
| Part-whole lifecycle relationships | 13 | We explain deck-card lifecycle ownership, cardinalities, and cascade deletion of cards/progress/history. We distinguish conceptual part-whole notation from the relational ER representation. | app/core/Database.php, app/controllers/DeckController.php, tests/run.php |
| Data-driven activity models | 14 | We model CSV upload/header/UTF-8/row validation, transaction, inserts, success redirect, and rollback/rejection branches. We keep this separate from the human study workflow. | app/controllers/DeckController.php, app/models/Store.php, tests/http.php |
| Behavioral/state-machine models | 14, 15, 16, 17 | We separate persisted new/relearning/review states from question-hidden/revealed/rated/completed/exited UI states. We describe rating guards, nonce renewal, Again resets, and due-time eligibility without inventing another stored state. | app/services/Scheduler.php, app/controllers/StudyController.php, app/core/Database.php, tests/run.php |
| MDE/MDA limits | 17, 18, 19, 20 | BrainLoop is manually written PHP with a MySQL backend. Documentation diagrams do not generate the app, and configurable deployment does not demonstrate an MDA toolchain. | Outside the chosen design; app/controllers, app/models/Store.php, app/core/Database.php |

### L06 - Architectural Design

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Explicit architectural decisions | 2, 3, 4 | We explain the single PHP application, relational data, server forms, and native dependencies as scope-driven decisions, with consequences. A directory tree alone is not an architecture explanation. | index.php, public/index.php, app/bootstrap.php, app/core/Database.php |
| Quality-driven tradeoffs | 5 | Ownership helpers and transactions support privacy/consistency; local deployment simplifies operation. Apache/MySQL on one host remains a failure domain without an availability or capacity guarantee. | app/bootstrap.php, app/core/helpers.php, app/models/Store.php, docs/DEPLOYMENT.md |
| Architectural views and 4+1 | 6, 7 | Our architecture-views diagram shows the logical, process, development and physical views; the use cases and the review and Learn sequences act as the +1 scenarios. | docs/uml/architecture-views.svg, docs/uml/physical-deployment.svg, app/controllers, app/models/Store.php, docs/DEPLOYMENT.md |
| Model-View-Controller | 8, 9 | We describe MVC-style server rendering: controllers handle HTTP actions, Store/Database/Scheduler handle data/business behavior, and views present data. There is no client-side observer refresh or framework MVC runtime. | app/controllers, app/models/Store.php, app/services/Scheduler.php, app/views |
| Layered architecture | 9, 10, 16 | We show presentation, controller, application/data service, and PDO/database responsibilities. Qualify the layers: helpers access services and Store combines persistence, review orchestration, and analytics. | app/core/helpers.php, app/controllers, app/models/Store.php, app/core/Database.php |
| Repository architecture | 10, 11 | Dashboard, search, review, and analytics share the database. Store is a shared data-access class, not proof that the entire app is a pure repository architecture with no component calls. | app/models/Store.php, app/core/Database.php, app/controllers/PageController.php |
| Client-server deployment | 11, 12, 17 | We document browser, Apache/PHP handler, and MySQL. They currently run on one local PC; we do not claim production hosts, containers, replicas or third-party services. | app/core/Database.php, app/config.php, docs/DEPLOYMENT.md |
| Pipe-and-filter suitability | 12, 13 | CSV processing has conceptual stages but is not a set of independent pipe/filter components. We keep the overall architectural description centered on server-rendered information processing. | Outside the chosen design; app/controllers/DeckController.php, app/models/Store.php |
| Transactional information processing | 14, 15, 16, 17 | A rating validates session/owner, calculates scheduling, updates progress/history atomically, and redirects. Practice appends history while preserving scheduling. | app/controllers/StudyController.php, app/models/Store.php, app/services/Scheduler.php, tests/run.php |

### L07 - Design and Implementation

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| OO design stages | 3, 4, 5, 6, 7 | We derive learner/deck/card/review concepts from tasks, then map them to actual PHP classes and rows. | app/controllers, app/models/Store.php, app/core/Database.php |
| Subsystem, sequence, and state models | 7, 8, 9 | Group auth, content, review, analytics, and configuration logically. Put behavioral detail into study/rating flows instead of unnecessary state diagrams for informational pages. | Planned review; app/controllers, app/services/Scheduler.php, app/views/pages/study.php |
| Precise component interfaces | 9, 10, 21 | We document Scheduler::schedule arguments/return fields, Store::review ownership/practice/idempotency, and POST payloads. The rating preview reuses the same pure Scheduler::schedule call and saves nothing. | app/services/Scheduler.php, app/models/Store.php, app/controllers/StudyController.php, tests/run.php |
| Pattern descriptions and consequences | 10, 11, 13 | Apply this format to front controller, MVC-style rendering, PDO access, and shared templates. | public/index.php, app/controllers, app/models/Store.php, app/views/layouts/main.php |
| Observer pattern boundary | 11, 12, 13 | BrainLoop rereads state on server requests. Dashboard and analytics displaying shared data do not implement Subject/Observer registration or push updates. | Outside the chosen design; app/controllers/PageController.php, app/models/Store.php, app/views/pages/dashboard.php, app/views/pages/analytics.php |
| Reuse levels and costs | 14, 15 | We identify native PHP/PDO and XAMPP reuse. There is no Composer/frontend package stack to describe, and no measured reuse savings or procurement exercise should be invented. | app/bootstrap.php, app/core/Database.php, app/controllers/AuthController.php, README.md |
| Configuration management | 15, 16 | Git-ready files, CI workflow, contribution notes, and private-config exclusions support a controlled workflow. | .github/workflows/ci.yml, .gitignore, .env.example, CONTRIBUTING.md |
| Development and execution platforms | 16, 17, 18 | We document source versus htdocs copy, rewrite/root-entry routing, PHP/extensions, MySQL, and private storage. We distinguish GitHub source hosting from PHP application execution. | index.php, .htaccess, app/config.php, docs/DEPLOYMENT.md, README.md |
| Open-source and license records | 18, 19, 20 | Credit the team/MIT source license, exclude learner data/credentials, and identify infrastructure separately. | LICENSE, .gitignore, CONTRIBUTING.md, app/views/partials/footer.php |

### L08 - Software Testing

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Verification versus validation | 2, 3 | We use syntax checks and assertions to check conformance. Our classroom acceptance tasks will also check whether the workflow supports the learner's needs. | tests/run.php, tests/http.php, docs/TESTING.md |
| Inspection and dynamic testing | 4, 5 | We separate PHP lint/security/source review from scheduler, database, HTTP, and browser execution. Source checks alone do not establish rendering, performance, or usability. | app/bootstrap.php, tests/run.php, tests/http.php, docs/TESTING.md |
| Development testing levels | 6, 7, 11, 13 | We classify Scheduler checks as units, Store/database as component/integration, and HTTP workflows as systems. The whole database-backed runner is not pure unit testing. | tests/run.php, tests/http.php, app/services/Scheduler.php, app/models/Store.php |
| Automated setup-call-assert tests | 7, 8 | Scheduler's injected time enables exact due-date assertions; temporary databases isolate model/HTTP state. We describe the lightweight PHP harness, not nonexistent PHPUnit/JUnit dependencies. | app/services/Scheduler.php, tests/run.php, tests/DatabaseSandbox.php, tests/http.php |
| Partitions and boundaries | 9, 10, 11, 12 | We cover valid/invalid ratings, owned/other/missing IDs, empty/single/multi-card queues, past/now/future dates, limits, malformed CSV/UTF-8, SQL/XSS-like text, tokens, and replays where actual checks exist. | tests/run.php, tests/http.php, app/controllers/DeckController.php, app/core/helpers.php |
| State-transition testing | 7, 8 | Test hidden -> revealed -> rated -> next/completed plus exit/stale submissions. Test new/relearning/review scheduling separately from UI state. | app/controllers/StudyController.php, app/services/Scheduler.php, tests/run.php, tests/http.php |
| Interface and timing errors | 11, 12 | Check POST/session/nonce/ownership/practice contracts and MySQL progress-row locking. Code-level concurrency protection does not prove multi-process stress tests were run. | app/controllers/StudyController.php, app/models/Store.php, tests/http.php |
| Integrated use-case testing | 13, 14, 18, 19 | We exercise registration -> deck -> card -> study -> results -> analytics -> settings -> logout, plus cross-account denial, checking HTML and database rows including hidden answers and atomic review updates. | tests/http.php, app/controllers, app/models/Store.php |
| TDD versus regression evidence | 15, 16 | We rerun existing checks after changes; on 4 December the local gate passed 493 assertions after the interface refinement. Test-first development is our plan for new functionality; we do not claim a historical test-first record. | tests/run.php, tests/http.php, .github/workflows/ci.yml |
| Requirements-based test traceability | 2, 18 | We connect FR/NFR criteria to named assertions or explicit manual checks; unexecuted checks remain unverified rather than automatically passed. | tests/run.php, tests/http.php, docs/TESTING.md, docs/VERIFICATION.md |
| Release, performance, and stress testing | 17, 19 | Local functional checks are not independent release or capacity tests. We plan environment, workload, percentile response, failure, and recovery criteria without inventing throughput/users/results. | Planned review; docs/TESTING.md, docs/DEPLOYMENT.md, tests/http.php |
| User and acceptance testing | 20, 21, 22 | Our acceptance plan covers no-JavaScript study, keyboard use, mobile layouts, CSV exchange, privacy, and local MySQL/Apache operation. Classroom acceptance is planned for 8 December 2026. | Planned review; docs/TESTING.md, app/views/pages/study.php, app/views/pages/import.php, README.md |

### L09 - Software Evolution

| Concept | PDF pages | Application to our project | Source or planned review |
| --- | --- | --- | --- |
| Evolution, servicing, and phase-out | 2, 3, 4 | BrainLoop is actively evolving; database/hosting changes illustrate that. There is no basis to label it obsolete or phased out. | app/config.php, app/core/Database.php, app/core/helpers.php, README.md |
| Change impact and release planning | 5, 6, 7 | We trace MySQL/mount changes through configuration, SQL, routes/views, tests, and deployment instructions, preserving data and planning rollback. | app/core/Database.php, app/models/Store.php, app/core/helpers.php, tests/DatabaseSandbox.php, docs/DEPLOYMENT.md |
| Program understanding before change | 7, 9 | We document controllers, schema, session state, Scheduler, and deployment, including ownership, due filtering, and atomic history/schedule invariants. | app/controllers/StudyController.php, app/models/Store.php, app/core/Database.php, docs/SCHEDULING.md |
| Urgent fixes and regression discipline | 7, 8 | We plan backup, targeted checks, controlled release, and follow-up review for urgent fixes. A written procedure does not prove an emergency occurred. | Planned review; SECURITY.md, tests/run.php, tests/http.php, docs/DEPLOYMENT.md |
| Development-to-maintenance handover | 8, 9 | Our handover package contains runnable instructions, scheduling formulas, schema and configuration details, and the test inventory. | README.md, docs/SCHEDULING.md, docs/TESTING.md, CONTRIBUTING.md |
| Conditional legacy assessment | 10, 11, 12, 13, 14, 15, 16, 17, 18 | We use these dimensions as a future health checklist, for later maintenance decisions. Assess platform support, data integrity, tests, and maintainer knowledge before replacement. | Planned review; app/config.php, app/core/Database.php, docs/DEPLOYMENT.md, tests |
| Maintenance categories | 20, 30 | We classify bug/security corrections as corrective work, XAMPP/MySQL/mount support as adaptation, and new learning features as functional change; do not fabricate effort totals. | app/core/Database.php, app/core/helpers.php, app/controllers, docs/DEPLOYMENT.md |
| Maintenance prediction and metrics | 21, 22, 23, 24 | We review Store and route/controller concentration as potential hotspots. We plan issue counts, impact-analysis/change lead time, and failure recurrence as future measures, for future review. | Planned review; app/models/Store.php, public/index.php, app/controllers/DeckController.php, CONTRIBUTING.md |
| Reengineering and continuous refactoring | 25, 26, 27, 28, 31 | The as-built report is reverse-engineering documentation. Splitting Store can be refactoring; MySQL/new features exceed pure refactoring and need migration/compatibility checks. | app/models/Store.php, app/core/Database.php, tests/run.php, tests/http.php |
| Code smells and speculative generality | 28, 29 | We review repeated deck aggregate SQL, validation arrays, and dense route/controller methods before extension. Prefer justified extractions with regression checks instead of adding patterns only to name them. | app/models/Store.php, app/controllers/DeckController.php, public/index.php, app/core/helpers.php |

## Modeling decisions

- Our UML class diagrams name actual PHP classes. Users, decks, flashcards, progress, review events and Learn results are stored as MySQL rows and returned through PDO arrays; the separate domain model and ER diagram show those stored concepts.
- The application uses server-rendered pages. It has no client-side Observer mechanism or model-to-code generation.
- We use separate diagrams for the temporary study session and the persisted scheduling state. The scheduling formulas are documented in [SCHEDULING.md](SCHEDULING.md).
- Our project schedule is a planned baseline for 15 September to 8 December 2026. Test results keep their own recorded dates.

The machine-readable index is available in [lecture-analysis.json](lecture-analysis.json). [UML_DIAGRAMS.md](UML_DIAGRAMS.md) lists our 13 diagrams, and [UML_DIAGRAMS.html](UML_DIAGRAMS.html) is the gallery.
