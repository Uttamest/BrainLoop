# BrainLoop professor-template alignment

Review date: **4 December 2026**. This crosswalk maps the professor's eight exact section headings and nineteen exact prompts to our report sections, supporting figures and presentation slides. We checked the report's answers against the source, the diagrams and the dated verification record.

**Covered** means the report answers the prompt with project evidence and states what remains unverified. It does not mean that every practice named in the template happened in the past; see [Evidence limits](#evidence-limits).

The professor requires the baseline sections and their prompts. The template's named project-management, modeling, IDE, testing and CI products are suggestions; our native PHP test harness and our HTML/CSS/PHP/MySQL stack remain appropriate.

## Submission package

| Item | Where | Status |
| --- | --- | --- |
| Report | [PROJECT_REPORT.md](PROJECT_REPORT.md) and [BrainLoop_Project_Report.pdf](BrainLoop_Project_Report.pdf), regenerated from the Markdown | Dated 4 December 2026 |
| Presentation | [Presentation_V2.pptx](Presentation_V2.pptx) (22 widescreen slides with speaker notes) and its [PDF copy](Presentation_V2.pdf); [speaker notes PDF](Presentation_V2_Speaker_Notes.pdf), [likely questions PDF](Professor_Possible_QnA.pdf) and [PRESENTATION_GUIDE.md](PRESENTATION_GUIDE.md) | Checked on this PC in Microsoft PowerPoint, which exported every slide as an image for inspection and saved the PDF; not tested on the classroom PC or projector. Delivery planned for 8 December 2026 |
| UML figures | 13 SVG files in `docs/uml`, collected in [UML_DIAGRAMS.html](UML_DIAGRAMS.html) | Drawn to match the code |
| Team allocation | [TEAM_CONTRIBUTIONS.md](TEAM_CONTRIBUTIONS.md) and [report-metadata.json](report-metadata.json) | Effective 3 December 2026 |
| Verification | [VERIFICATION.md](VERIFICATION.md) and [report-metrics.json](report-metrics.json) | 493 passed, 0 failed on 4 December 2026 |
| Source-level evidence | [ENGINEERING_HANDOFF.md](ENGINEERING_HANDOFF.md) | Revision of 4 December 2026 |

## Exact cover

| Cover field | Entry |
| --- | --- |
| Project | BrainLoop |
| Document | Software Engineering Project Documentation |
| Course | Software Engineering – 502098-002/3 |
| Department | Intelligence Computing |
| Submitted to | Hamdi Ahmed |
| Report date | 4 December 2026 |
| Presentation and submission | 8 December 2026 (planned) |

| Role | Student Name | Student ID | Industry Equivalent Responsibility |
| --- | --- | --- | --- |
| Product Owner / Analyst | THAPA MANISHA | 20244114 | Requirements elicitation, user stories, stakeholder communication |
| ScrumMaster / Developer | B K SURAJ | 20244108 | Agile process management, unblocking team, backend coding |
| Lead Architect / Developer | SHRESTHA UTTAM | 20244110 | Architectural views, pattern selection, database design |
| QA Lead / Developer | KHAND THAKURI SHRADDHA | 20244122 | Test-first development, configuration management, CI/CD pipeline |

This is our final handoff allocation, effective **3 December 2026**. Uttam remains team leader. The last column reproduces the template's wording and defines each person's remit for the handoff. Our confirmed contribution areas are kept separate in [TEAM_CONTRIBUTIONS.md](TEAM_CONTRIBUTIONS.md): Uttam mainly backend, MySQL, integration, GitHub and documentation; Manisha mainly CSS, visual design and responsive layouts; Suraj mainly frontend templates, forms and navigation; Shraddha mainly testing, validation and regression checks.

## Crosswalk by section

Each heading below reproduces the professor's section label, and each bold prompt reproduces the exact prompt label. Report links point to the matching prompt subheading in [PROJECT_REPORT.md](PROJECT_REPORT.md). Figures are in `docs/uml` unless another folder is shown. Slide numbers refer to [Presentation_V2.pptx](Presentation_V2.pptx). Slide 1 is the title and slide 22 closes the talk; every content slide names its section, and the eight dots at the bottom show the topic order.

## 1. Executive Summary & Business Vision (Chapter 1)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P01 **System Vision** | Section 1, [System Vision](PROJECT_REPORT.md#system-vision) | None | 2-3 | **Covered** |
| P02 **Product Type** | Section 1, [Product Type](PROJECT_REPORT.md#product-type) | None | 2 | **Covered** |

- **System Vision:** scattered revision material, students and self-directed learners, private decks, active recall and scheduled practice. Objectives and the scope boundary are stated; we claim no measured improvement in grades or retention.
- **Product Type:** a generic learning-product design developed as a student project. Every learner gets the same functions; no commissioning customer, sales or adoption figures are claimed.

## 2. Software Process & Agile Methodology (Chapters 2 & 3)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P03 **Process Model** | Section 2, [Process Model](PROJECT_REPORT.md#process-model); Appendix C | [planned-timeline.svg](assets/planned-timeline.svg) | 5 | **Covered** |
| P04 **Agile Practices** | Section 2, [Agile Practices](PROJECT_REPORT.md#agile-practices) | None | 5 | **Covered** |
| P05 **Team Organization** | Section 2, [Team Organization](PROJECT_REPORT.md#team-organization); cover; Appendix C | None | 4 | **Covered** |

- **Process Model:** incremental development, justified by the dependencies between accounts, content, review and progress. [PROJECT_PLAN.md](PROJECT_PLAN.md) and the timeline figure are a planned schedule for 15 September-8 December 2026, not a historical log.
- **Agile Practices:** user stories, acceptance cases and regression feedback. Remote commits and merges are recorded separately in [GITHUB_EVIDENCE.md](GITHUB_EVIDENCE.md). Pair work, test-first chronology and past Scrum ceremonies remain unverified.
- **Team Organization:** the exact four-role table above, dated 3 December 2026, with confirmed contribution areas kept separate. Standup records were not available, so we do not claim past standups.

## 3. Requirements Engineering (Chapter 4)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P06 **User Requirements** | Section 3, [User Requirements](PROJECT_REPORT.md#user-requirements); Appendix A | [use-case.svg](uml/use-case.svg) | 6 | **Covered** |
| P07 **System Requirements** | Section 3, [System Requirements](PROJECT_REPORT.md#system-requirements) | None | 6 | **Covered** |

- **User Requirements:** US01-US07. Appendix A expands UC01-UC07 with conditions, main flows, alternatives and outcomes. US07/UC07 cover Learn and Quick review, including grading, retries and honest saved results.
- **System Requirements:** FR01-FR20 and NFR01-NFR10, mapped to controllers, Store, services and tests. FR17-FR20 and AC14-AC17 cover full selections, automatic grading, persisted results and unchanged scheduling/history.

Slide 3 shows the learner journey with real screenshots. Slides 7-10 add the navigation structure, the four study modes, the two-minute Learn demonstration and the interface requirements.

## 4. System Modeling (Chapter 5)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P08 **Context & Interaction** | Section 4, [Context & Interaction](PROJECT_REPORT.md#context--interaction) | [use-case.svg](uml/use-case.svg), [learn-sequence.svg](uml/learn-sequence.svg), [review-sequence.svg](uml/review-sequence.svg) | 11-13 | **Covered** |
| P09 **Structural Model** | Section 4, [Structural Model](PROJECT_REPORT.md#structural-model) | [domain-model.svg](uml/domain-model.svg), [implementation-classes.svg](uml/implementation-classes.svg), [learn-classes.svg](uml/learn-classes.svg) | 14 | **Covered** |

- **Context & Interaction:** the use case diagram shows three actors outside the application boundary (a Visitor, a signed-in Learner and the Local operator); the database is an internal component, not an actor. The Learn sequence, our primary use case (UC07), shows one accepted answer, graded and committed before feedback. The second sequence covers a due review: Browser, StudyController, Store, Scheduler and MySQL with guards, row locking, commit and redirect.
- **Structural Model:** the implementation class diagrams name actual PHP classes, including LearnController, LearnSession and the LearnStore trait. The domain model shows the eight persistent concepts with attributes and multiplicities; the code implements them as tables plus PDO arrays, not entity classes.

Slide 12 (Context & Interaction) adds the registration and login flow. Section 4 also contains the behavior models: [study-activity.svg](uml/study-activity.svg), [session-state.svg](uml/session-state.svg), [scheduling-state.svg](uml/scheduling-state.svg) and [learn-activity.svg](uml/learn-activity.svg).

## 5. Architectural Design (Chapter 6)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P10 **Architectural Views** | Section 5, [Architectural Views](PROJECT_REPORT.md#architectural-views) | [architecture-views.svg](uml/architecture-views.svg), [physical-deployment.svg](uml/physical-deployment.svg) | 16 | **Covered** |
| P11 **Architectural Patterns** | Section 5, [Architectural Patterns](PROJECT_REPORT.md#architectural-patterns) | [architecture-views.svg](uml/architecture-views.svg) (logical and development quadrants show the layers) | 15 | **Covered** |

- **Architectural Views:** Logical, Process, Development and Physical views of one implementation. Due cards are selected during requests; there is no background review worker. The observed deployment is one Windows PC; wider hosting remains a proposal. [ENGINEERING_HANDOFF.md](ENGINEERING_HANDOFF.md) gives the source-level detail.
- **Architectural Patterns:** front controller, MVC-inspired layers, repository-style Store, client-server monolith and server-rendered forms, with benefits and tradeoffs for maintainability, consistent safeguards, testability and local deployment.

The presentation takes patterns (slide 15, with the request path and the PDO code) before views (slide 16); the report keeps the professor's order.

## 6. Design, Implementation & Reuse (Chapter 7)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P12 **Object-Oriented Design** | Section 6, [Object-Oriented Design](PROJECT_REPORT.md#object-oriented-design) | [domain-model.svg](uml/domain-model.svg) (Section 4), [database-erd.svg](uml/database-erd.svg) (Appendix B) | 17-18 | **Covered** |
| P13 **Software Reuse & Open Source** | Section 6, [Software Reuse & Open Source](PROJECT_REPORT.md#software-reuse--open-source) | None | 19 | **Covered** |
| P14 **License Management** | Section 6, [License Management](PROJECT_REPORT.md#license-management) | None | 19 | **Covered** |
| P15 **Configuration Management** | Section 6, [Configuration Management](PROJECT_REPORT.md#configuration-management) | None | 19 | **Covered** |

- **Object-Oriented Design:** controllers, Store, Database, Scheduler, LearnSession, the LearnStore trait and the setup/sample services mapped to code. Records stay PDO arrays. The database ERD shows the eight tables, keys and `ON DELETE` rules.
- **Software Reuse & Open Source:** native PHP APIs, shared views/helpers/sample content, installed server components, optional phpMyAdmin and CI-only actions. No framework, Composer or npm packages.
- **License Management:** MIT project source, Apache License 2.0, PHP License 3.01 for the installed PHP 8.2.12, MySQL Community GPLv2 with its notices, phpMyAdmin GPLv2, the XAMPP compilation and MIT CI actions. The team photograph keeps a separate media-rights context. Our MIT notice does not relicense installed runtimes, optional tools or the photograph.
- **Configuration Management:** the local release is kept apart from the [public repository snapshot](GITHUB_EVIDENCE.md) verified on 2 December at `fe61f0323a33703415148997999663a2fdb28716`. The repository was not updated in the 4 December pass. The working and served copies are compared by relative path, directory list and SHA-256. The branching and concurrent-change workflow is a proposal; branch protection and peer sign-offs remain unverified.

Slide 17 is the ER diagram of the eight tables and slide 18 follows one feature (rating a due card) from input through processing to output. The four study rules are on slide 8.

## 7. Software Testing & Validation (Chapter 8)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P16 **Development Testing** | Section 7, [Development Testing](PROJECT_REPORT.md#development-testing) | None | 20 | **Covered** |
| P17 **Quality Management** | Section 7, [Quality Management](PROJECT_REPORT.md#quality-management) | None | 20 | **Covered** |

- **Development Testing:** a native PHP CLI, assertion and HTTP harness with nine suites. [TESTING.md](TESTING.md), [VERIFICATION.md](VERIFICATION.md) and [report-metrics.json](report-metrics.json) record repeatable checks with their dates. Existing regression tests do not establish historical TDD.
- **Quality Management:** owner checks, CSRF, POST-only changes, nonces, revision checks and transactions, plus negative tests. The 4 December browser captures and a structured interface review (61 issues found, 35 confirmed and fixed) are recorded separately from the PHP total. The focus and contrast targets (WCAG 2.2 AA) were self-checked. The configured local CI workflow is kept apart from the targeted remote runs.

The presentation covers Development Testing and Quality Management together on slide 20.

Recorded automated evidence, final gate on **4 December 2026** after the interface refinement pass:

| Suite | Passed | Failed |
| --- | ---: | ---: |
| Model and scheduler | 95 | 0 |
| Demo and SQL import | 26 | 0 |
| HTTP at host root | 92 | 0 |
| HTTP mounted under `/BrainLoop` | 95 | 0 |
| Real Apache fresh copy | 34 | 0 |
| Learn engine | 45 | 0 |
| Learn persistence | 28 | 0 |
| Learn HTTP at host root | 39 | 0 |
| Learn HTTP mounted under `/BrainLoop` | 39 | 0 |
| **Automated total** | **493** | **0** |

All **70 PHP files** passed syntax checks. Earlier the same day, before any interface change, the baseline re-run passed **477** with **0** failures. The **16** new assertions are eight checks, each run at the root and mounted. Separately, headless Microsoft Edge took **74** full-page captures before and **74** after the changes at 1440x900 and 390x844, on a disposable copy with its own temporary database, with no horizontal overflow, console errors or HTTP errors. These captures are not added to the PHP total. Older records keep their own dates: the Learn increment browser checks (197 checks across 56 page/viewport cases, earlier on 4 December), the 30 November refactor gate and the 29 November browser checks.

## 8. Software Evolution & Maintenance (Chapter 9)

| Prompt | Report location | Supporting figures | Slides | Status |
| --- | --- | --- | --- | --- |
| P18 **Refactoring Strategy** | Section 8, [Refactoring Strategy](PROJECT_REPORT.md#refactoring-strategy); [REFACTORING_RECORD.md](REFACTORING_RECORD.md) | None | 21 | **Covered** |
| P19 **Future Handoff Plan** | Section 8, [Future Handoff Plan](PROJECT_REPORT.md#future-handoff-plan); [ENGINEERING_HANDOFF.md](ENGINEERING_HANDOFF.md) | None | 21 | **Covered** |

- **Refactoring Strategy:** the 30 November shared-rating refactor. StudyController and Store reuse `Scheduler::RATINGS` for validation and zero counters, with values, order, errors, scheduling, schema, routes and interface preserved. Before the change 95 model and 90 mounted HTTP checks passed; afterwards 330 automated checks and 61 syntax checks passed. Learn (3 December) is a feature addition. The 4 December interface pass is a usability change verified by regression checks (477 before, 493 after), not a pure refactor.
- **Future Handoff Plan:** the files, configuration, data, design, test and license inventory, and the December 2026-December 2029 roadmap: reproducible handoff and recovery, 2027 maintenance, 2028 measured growth and refactoring, and conditional 2029 deployment and review decisions. The four roles allocate the final handoff. Future capacity, multi-node hosting and completed maintenance work are not claimed.

## Evidence limits

- The role titles define the handoff remit from 3 December 2026. They do not show that daily standups, pair programming, test-first development, formal inspections or a CI/CD deployment happened earlier. We claim no hours, commit counts or attendance records.
- The tests are regression evidence. Historical TDD is not claimed.
- The focus and contrast work was a self-check against WCAG 2.2 AA targets. There is no formal accessibility certification and no usability study with learners.
- No load or capacity testing was done.
- There is no production deployment. The observed installation is one Windows PC; the static GitHub Pages deployment does not run PHP/MySQL.
- No hosted CI run of the full local gate has been verified. The four targeted remote workflows belong to the 2 December snapshot, and the public repository was not updated in this pass.
- "Learned this session" is the Learn session rule (two accumulated correct responses, including at least one written). It is not proof of permanent retention.
- The planned timeline is a planning baseline, not a historical log.
- The 8 December presentation, submission and classroom acceptance are planned, not done.

## Checks for this revision

- [x] [PROJECT_REPORT.md](PROJECT_REPORT.md) contains the eight exact section headings in order and all nineteen exact prompt subheadings.
- [x] The cover fields and role table match [report-metadata.json](report-metadata.json).
- [x] The slide numbers above match the slide titles in the current deck.
- [x] Every figure linked above exists in `docs/uml` or `docs/assets`.
- [x] The test totals match [report-metrics.json](report-metrics.json): 493 passed, 0 failed, 70 PHP files passed syntax.
- [x] Older evidence keeps its own date: the 29 November browser checks, the 30 November refactor, the 2 December repository snapshot and the earlier 4 December baseline.
