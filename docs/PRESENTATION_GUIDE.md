# BrainLoop presentation guide

Presentation: **8 December 2026** (planned). Guide revised: **4 December 2026**.

Our final deck is **Presentation V2**: the PowerPoint file [Presentation_V2.pptx](Presentation_V2.pptx), with a PDF copy in [Presentation_V2.pdf](Presentation_V2.pdf). It has **22 widescreen slides** for **20 minutes**, including a two-minute Learn demo on slide 9. Each member speaks for about five minutes, and questions follow the talk.

Two PDFs support the rehearsal:

- [Presentation_V2_Speaker_Notes.pdf](Presentation_V2_Speaker_Notes.pdf): one page per slide with the slide image, what to say, key technical points, the transition to the next slide and the estimated duration. The same notes are in the PPTX speaker notes.
- [Professor_Possible_QnA.pdf](Professor_Possible_QnA.pdf): 66 likely questions in eight groups, with short and detailed answers, the files to point at, follow-ups and a top-20 revision page.

We built the slides from real screenshots of the website and from diagrams drawn from our own code and schema. Every slide was rendered and checked in Microsoft PowerPoint on the development PC, and the PPTX passed an Open XML structure check. **We have not tested the deck on the classroom PC or projector.**

Earlier decks (a first 22-slide version and a 16-slide draft of V2) are replaced by Presentation V2 and are not part of the submission.

## Speakers and assigned roles

| Speaker | Slides | Time | Assigned professor role | Focus |
| --- | --- | --- | --- | --- |
| SHRESTHA UTTAM | 1-5 | 0:00-5:00 | Lead Architect / Developer | Topics 1-2: problem, vision, product type, learner journey, team and process |
| THAPA MANISHA | 6-10 | 5:00-10:00 | Product Owner / Analyst | Topic 3: requirements, navigation, study modes, the Learn demo and interface quality |
| B K SURAJ | 11-16 | 10:00-15:00 | ScrumMaster / Developer | Topics 4-5: use case, login flow, sequence and class diagrams, request flow and the four views |
| KHAND THAKURI SHRADDHA | 17-22 | 15:00-20:00 | QA Lead / Developer | Topics 6-8: database, input-processing-output, reuse and licenses, testing, handoff and close |

The final handoff roles took effect on **3 December 2026**. Uttam remains team leader. Our main contribution areas are unchanged: Uttam mainly backend, MySQL, integration, GitHub and documentation; Manisha mainly CSS, visual design and responsive layouts; Suraj mainly frontend templates, forms and navigation; Shraddha mainly testing, validation and regression checks.

| Role | Student Name | Student ID | Industry Equivalent Responsibility |
| --- | --- | --- | --- |
| Product Owner / Analyst | THAPA MANISHA | 20244114 | Requirements elicitation, user stories, stakeholder communication |
| ScrumMaster / Developer | B K SURAJ | 20244108 | Agile process management, unblocking team, backend coding |
| Lead Architect / Developer | SHRESTHA UTTAM | 20244110 | Architectural views, pattern selection, database design |
| QA Lead / Developer | KHAND THAKURI SHRADDHA | 20244122 | Test-first development, configuration management, CI/CD pipeline |

The responsibility wording comes from the professor's template. It describes each role; it is not a record of past stand-ups, test-first chronology or formal inspections, which we did not log.

## Timed slide route

Slide titles are copied from the deck. The small label above each title names the professor topic or prompt. The eight dots at the bottom of each content slide show which of the eight topics we are in.

| Slide | Title on the slide | Label above the title | Speaker | Time |
| --- | --- | --- | --- | --- |
| 1 | BrainLoop | (title slide) | SHRESTHA UTTAM | 0:00-0:30 |
| 2 | Revision is scattered. BrainLoop puts it in one loop | System Vision · Product Type | SHRESTHA UTTAM | 0:30-1:45 |
| 3 | One learner, six steps through BrainLoop | System Vision in practice · the learner journey | SHRESTHA UTTAM | 1:45-2:45 |
| 4 | Four professor roles, one shared product | Team Organization | SHRESTHA UTTAM | 2:45-3:45 |
| 5 | Small working increments, checked before the next | Process Model · Agile Practices | SHRESTHA UTTAM | 3:45-5:00 |
| 6 | From user story to requirement to automated check | User Requirements · System Requirements | THAPA MANISHA | 5:00-5:55 |
| 7 | How the pages connect | Interface requirements · navigation structure | THAPA MANISHA | 5:55-6:40 |
| 8 | Four ways to study the same cards | Functional requirements in use: four study modes | THAPA MANISHA | 6:40-7:30 |
| 9 | Live demo: one Learn session in two minutes | Live demonstration · 2 minutes | THAPA MANISHA | 7:30-9:30 |
| 10 | Designed for every screen and every keyboard | Interface and quality requirements | THAPA MANISHA | 9:30-10:00 |
| 11 | Who uses BrainLoop, and for which goals | Context & Interaction · UML use case diagram | B K SURAJ | 10:00-10:50 |
| 12 | Register and log in: every check on the way | Context & Interaction · registration and login flow | B K SURAJ | 10:50-11:40 |
| 13 | How one Learn answer becomes one saved result | Context & Interaction · UML sequence diagram | B K SURAJ | 11:40-12:35 |
| 14 | Core classes, their attributes and relationships | Structural Model · UML class diagram | B K SURAJ | 12:35-13:25 |
| 15 | One request through the layers | Architectural Patterns · frontend–backend interaction | B K SURAJ | 13:25-14:15 |
| 16 | Four views of the same system | Architectural Views | B K SURAJ | 14:15-15:00 |
| 17 | Eight MySQL tables and how they relate | Object-Oriented Design · classes mapped to MySQL tables | KHAND THAKURI SHRADDHA | 15:00-15:50 |
| 18 | Rating a due card: input, processing, output | Object-Oriented Design · input → processing → output | KHAND THAKURI SHRADDHA | 15:50-16:35 |
| 19 | Reused components, their licenses, and versions | Software Reuse · License Management · Configuration Management | KHAND THAKURI SHRADDHA | 16:35-17:25 |
| 20 | Proving it works, and saying what we have not proved | Development Testing · Quality Management | KHAND THAKURI SHRADDHA | 17:25-18:40 |
| 21 | Change the structure safely, then hand over everything | Refactoring Strategy · Future Handoff Plan | KHAND THAKURI SHRADDHA | 18:40-19:35 |
| 22 | Thank you | (closing slide) | KHAND THAKURI SHRADDHA | 19:35-20:00 |

## What each diagram shows

The diagrams were drawn from the code and schema, not from a template. If you are asked, you can open the source next to the slide.

| Slide | Diagram | Drawn from |
| --- | --- | --- |
| 3 | Learner journey with six real screenshots | The sample account on a disposable local copy of the site |
| 7 | Navigation structure (public pages, sign-in, the six labels and their pages) | `$navItems` in `app/views/layouts/main.php`; routes in `public/index.php` |
| 11 | UML use case diagram | `docs/uml/use-case.svg` |
| 12 | Registration and login activity flow | `AuthController::register()`, `login()`; `Store::throttled()` |
| 13 | UML sequence diagram for one Learn answer | `LearnController`, `LearnSession::answer()`, `LearnStore::saveLearnSession()` |
| 14 | UML class diagram (domain classes) | `database/schema.mysql.sql`; `docs/uml/domain-model.svg` |
| 15 | Request path through the layers, with the PDO code | `.htaccess`, `public/index.php`, `Store::all()` |
| 16 | Logical, process, development and physical views | Folder structure; `docs/uml/architecture-views.svg`, `physical-deployment.svg` |
| 17 | ER diagram of the eight tables (keys, multiplicities, CASCADE and SET NULL) | `database/schema.mysql.sql`; `docs/uml/database-erd.svg` |
| 18 | Input, processing and output of rating a due card | `StudyController::rate()`, `Store::review()`, `Scheduler::schedule()` |
| 20 | Native chart of passed checks per suite | `docs/report-metrics.json` |

## Professor topics and all nineteen prompts

Every content slide names its section at the top. The report keeps every exact prompt as a subheading. This crosswalk shows where each prompt is explained in the talk. In two sections the slides take the prompts in a different order from the template (Team Organization before Process Model, Patterns before Views); every prompt is still covered.

| Exact baseline section | Prompt | Slide |
| --- | --- | --- |
| 1. Executive Summary & Business Vision (Chapter 1) | **System Vision** | 2 (journey on 3) |
| | **Product Type** | 2 |
| 2. Software Process & Agile Methodology (Chapters 2 & 3) | **Process Model** | 5 |
| | **Agile Practices** | 5 |
| | **Team Organization** | 4 |
| 3. Requirements Engineering (Chapter 4) | **User Requirements** | 6 |
| | **System Requirements** | 6 (supported by 7, 8 and 10) |
| 4. System Modeling (Chapter 5) | **Context & Interaction** | 11-13 |
| | **Structural Model** | 14 |
| 5. Architectural Design (Chapter 6) | **Architectural Views** | 16 |
| | **Architectural Patterns** | 15 |
| 6. Design, Implementation & Reuse (Chapter 7) | **Object-Oriented Design** | 17-18 |
| | **Software Reuse & Open Source** | 19 |
| | **License Management** | 19 |
| | **Configuration Management** | 19 |
| 7. Software Testing & Validation (Chapter 8) | **Development Testing** | 20 |
| | **Quality Management** | 20 |
| 8. Software Evolution & Maintenance (Chapter 9) | **Refactoring Strategy** | 21 |
| | **Future Handoff Plan** | 21 |

## Before class

1. Follow the [README](../README.md): the project folder must be at `C:\xampp\htdocs\BrainLoop`. Run `START_LOCAL.cmd`, then open `http://localhost/BrainLoop/index.php`. Use XAMPP Apache/PHP with the separate genuine MySQL server; leave the XAMPP database button stopped so nothing else takes port 3306.
2. Remember the **two different logins**. **BrainLoop website:** `demo@brainloop.local` / `BrainLoop123!` (the documented sample account). **Local MySQL:** `root` with a blank password, on loopback `127.0.0.1:3306` only. The blank database password is not the website password.
3. Sign in and open My decks. Check Korean Basics, General Knowledge and Computer Basics; fresh starter content has ten cards in each. Leave the demo browser on the Learn page for Korean Basics (deck page, **Learn this deck**). The page should show **Start session**. If it shows **Resume session**, that browser profile already has an active session, and **Start a new session** would save the old one as a partial result.
4. On the classroom PC, open [Presentation_V2.pptx](Presentation_V2.pptx) in PowerPoint. Check that **Segoe UI**, **Segoe UI Semibold** and **Consolas** display without substitution, that the Korean text on slide 9 renders, that the slide 20 chart appears, and that Presenter View shows the speaker notes. We have only checked this on the development PC.
5. Keep [Presentation_V2.pdf](Presentation_V2.pdf) on the same machine as a fallback if PowerPoint is unavailable. If you present from the PDF, use the speaker-notes PDF for the cues.
6. Keep the real [choice](screenshots/learn-choice.jpg), [written](screenshots/learn-written.jpg), [feedback](screenshots/learn-feedback.jpg) and [results](screenshots/learn-results.jpg) screenshots ready. Slide 9 shows the written question and the phone feedback.
7. A prepared written-stage session is optional. If you use one, prepare it only in a **separate browser profile** and say in class that it was prepared. Tabs in the same profile share one PHP session and one active queue. A card asks for a written answer only after its first correct answer, and the queue works through the other cards before that card returns, so the written stage does not follow straight after one answer.
8. Rehearse with a timer and practise each handover. Use the keyboard (arrow keys for the answer choices, Tab and Enter) where it helps, and keep the question and feedback readable on the projector.

## Two-minute Learn demo: slide 9 (7:30-9:30)

| Relative time | Action | Speaking point |
| --- | --- | --- |
| 0:00-0:30 | Switch to the prepared browser (signed in as the sample account). Open Learn for Korean Basics and point to both session types, then start a Learn session. | Learn repeats unfinished cards; Quick review makes one pass. |
| 0:30-1:00 | Answer one multiple-choice question with **Check answer** and read the feedback. Point to the goal panel. | Feedback appears only after Check answer. A card needs two correct answers, including one written answer, before it counts as learned in this session. |
| 1:00-1:25 | Show the real written-question screenshot on slide 9, or the disclosed prepared session in its separate profile. | Letter case and extra spaces are ignored; wording and punctuation must match the card. |
| 1:25-1:50 | Return to the live session, open **Finish early**, choose **Finish and see results**. | This is an honest partial result: what was attempted, what remains unfinished, and scheduled due dates did not change. |
| 1:50-2:00 | Return to the slides for slide 10. | "That was Learn. One more thing about the interface before Suraj continues." |

**Answer cue:** the real written screenshot asks **"What does 안녕하세요 mean?"**. Its answer is **`Hello.`**, including the period. Other prompts have different answers, so use the answer saved on that card.

This is a preview, not ten finished cards in two minutes. Use Finish early while work remains; a session whose goal is already met finishes as completed. If the server or login fails, walk through the real screenshots on slide 9 and say they are screenshots, not a new live save.

## Keep the four modes distinct

| Mode | Start from the deck page | How it works | Finishes when | Saved in | Due dates |
| --- | --- | --- | --- | --- | --- |
| Learn | **Learn this deck**, then choose Learn | Mixed multiple-choice and written questions. Missed and unfinished cards come back. | Each available card has two accumulated correct answers, including at least one written | `learn_sessions`, `learn_session_items` | Unchanged |
| Quick review | **Quick review** | One accepted attempt per selected card, with feedback after each answer ("One try per card"). Reports correct and missed honestly; never labels cards learned. | Every selected card answered once | `learn_sessions`, `learn_session_items` | Unchanged |
| Due flashcards | **Review due cards** | Reveal the answer, then self-rate Again, Hard, Good or Easy. Each rating button shows when the card will return. | All due cards in the session rated (at most 200 per session, earliest due first) | `card_progress`, `review_history` | Scheduler sets the next due date |
| Practice flashcards | **Practice flashcards** | Reveal and self-rate any card at any time. The page says "This card's due date will not change." | All cards in the session rated (at most 200 per session) | `review_history` only | Unchanged |

"Learned this session" is the application's session rule, not proof of permanent retention. Learn and Quick review never write `card_progress` or `review_history`, so flashcard streaks and rating charts are unaffected. The main navigation item **Flashcards** opens `/study`, whose heading is **Scheduled reviews**. That page lists each deck with **Review due cards** (when cards are due) and **Practice all cards**; the deck page offers the same two flashcard modes as **Review due cards** and **Practice flashcards**.

Learn and Quick review keep every owned card in the selected deck or in all decks; there is no 200-card queue cap. The 200-answer limit applies only to the pool of multiple-choice distractors. During an active session, unavailable cards get no learned credit. Deleting a card after a session finishes keeps the earned totals, and current availability is reported separately.

## Current evidence for slide 20

- **4 December 2026, final local gate:** **493 assertions passed, 0 failed**. All **70 PHP files** passed syntax checks.
- Suites: model/scheduler **95**; demo and starter SQL import **26**; HTTP at site root **92**; HTTP mounted under `/BrainLoop` **95**; real Apache fresh copy **34**; Learn engine **45**; Learn persistence **28**; Learn HTTP at root **39**; Learn HTTP mounted **39**.
- The same day, before the interface changes, the baseline run gave 477 passed and 0 failed. The 16 new assertions are 8 checks, each run at root and mounted: one breadcrumb trail plus the Flashcards label, the card count in deck deletion, Show answer returning to the answer, the next-review preview on due ratings, the practice due-date note, the feedback page title, "One try per card" in Quick review, and the wording/punctuation rule after a missed written answer.
- Every suite uses its own temporary MySQL schema, and the Apache suite uses its own temporary htdocs copy. The normal learner database was backed up before the work and its table checksums were compared afterwards.
- **Browser checks are separate and are not added to 493.** Headless Microsoft Edge ran against a disposable copy of the site with its own temporary database (both removed afterwards). We took 74 full-page captures before and 74 after the interface changes, at 1440x900 and 390x844, covering every public and signed-in page, a Learn session (multiple choice, a deliberate miss, the written answer "Hello." for "What does 안녕하세요 mean?", Finish early), a partial Quick review and a due review with reveal and rating. There was no horizontal overflow, no console error and no HTTP error.
- **Local results are not GitHub results.** The public repository was not updated in this pass. [GITHUB_EVIDENCE.md](GITHUB_EVIDENCE.md) records an older snapshot verified on 2 December at `fe61f0323a33703415148997999663a2fdb28716`, with targeted hosted runs. No hosted CI run of the full local gate is claimed.
- Not claimed: formal accessibility certification, a usability study with learners, load or capacity testing, production deployment, historical TDD, or a completed 8 December presentation and acceptance.

## Questions to rehearse

The full set, with files and follow-ups, is in [Professor_Possible_QnA.pdf](Professor_Possible_QnA.pdf). These are the ones we expect most.

**Why use Apache and MySQL?** Apache runs PHP; MySQL stores accounts, cards, schedules and results. Opening `index.php` as a normal file does not run the application.

**Is "learned this session" permanent mastery?** No. It is the session rule: two correct answers, including one written. It says nothing about future retention. Scheduled-review progress is a separate, interval-based indicator.

**Does Learn change the schedule or streak?** No. Learn and Quick review write only `learn_sessions` and `learn_session_items`, never `card_progress` or `review_history`, so streaks and rating charts are unaffected.

**Why does the menu say Flashcards but the page say Scheduled reviews?** The navigation item was renamed from "Study" to "Flashcards" on 4 December. It still opens `/study`, whose heading is "Scheduled reviews". From there, or from a deck page, the learner starts a due review or flashcard practice.

**How do the rating buttons know the next review date?** They call the same pure `Scheduler::schedule()` function that `Store::review()` uses when the rating is saved, so the preview matches the saved result. Nothing is written until the learner rates. Practice says the due date will not change.

**Are missed attempts and retries the same?** No. Missed attempts are all attempts minus correct ones. Retries count each card's attempts after its first. A second correct answer can be a retry without being a miss.

**What happens when a form is submitted twice?** Learn checks the nonce and saved revision; due and practice ratings also use a unique submission key. Replays earn no duplicate credit, and related writes commit together.

**What if a card changes or disappears?** A changed question is refreshed before grading. Unavailable cards are skipped in an active session without learned credit, and finished totals survive a later deletion.

**Where are the User and Deck PHP classes?** They are stored as table rows and read as PDO arrays. The implementation class diagram in the report names the real controllers, services, Store and the LearnStore trait; the domain model on slide 14 shows the stored classes and their multiplicities.

**Is the interface accessible?** We aimed at WCAG 2.2 AA for focus and contrast: visible focus rings on fields and choices, informative secondary text at 4.5:1 or better, and keyboard-reachable controls. This was our own check, not a formal audit, and we did not run a usability study with learners.

**Did we use formal Scrum, TDD or inspections?** The four roles were assigned for the final handoff on 3 December. User stories, acceptance cases and regression results are documented. Stand-up attendance, test-before-code chronology and formal inspection minutes were not recorded, so we do not claim them.

**Did all 493 checks run on GitHub?** No. They are the local full gate, run on 4 December 2026. The public repository has separate, older targeted runs at its 2 December snapshot, and it was not updated in this pass.

**Can GitHub Pages run BrainLoop?** No. Static Pages hosting cannot run a PHP/MySQL application. Use the documented local Apache setup or a suitable PHP host.

**What structural refactor preserved behaviour?** Four repeated rating definitions now use `Scheduler::RATINGS`, supported by the dated 30 November before/after checks. Adding Learn was a feature change, not that refactor.

## Handovers and final rehearsal

- **5:00, Uttam to Manisha:** "Manisha will now explain what the learner needs and how BrainLoop delivers it."
- **10:00, Manisha to Suraj:** "Suraj will now explain our system models and architecture."
- **15:00, Suraj to Shraddha:** "Shraddha will now explain the database, implementation, testing and handoff."
- **20:00, Shraddha:** close and invite questions. Keep longer demonstrations, such as a rejected request, for the questions.
- The **15 September-8 December 2026** timeline is our planned schedule, and the three-year roadmap is a proposal. The 8 December presentation, submission and acceptance are still ahead.

## Report and diagram references

- [Project report PDF](BrainLoop_Project_Report.pdf) and its [Markdown source](PROJECT_REPORT.md)
- [Professor alignment: eight sections and nineteen prompts](PROFESSOR_ALIGNMENT.md)
- [UML gallery (13 diagrams)](UML_DIAGRAMS.html). The slides draw simplified versions of [use-case.svg](uml/use-case.svg) (slide 11), [learn-sequence.svg](uml/learn-sequence.svg) (slide 13), [domain-model.svg](uml/domain-model.svg) (slide 14), [architecture-views.svg](uml/architecture-views.svg) and [physical-deployment.svg](uml/physical-deployment.svg) (slide 16), and [database-erd.svg](uml/database-erd.svg) (slide 17).
- [Team roles and contributions](TEAM_CONTRIBUTIONS.md) and [planned schedule](PROJECT_PLAN.md)
- [Scheduling and Learn rules](SCHEDULING.md)
- [Testing guide](TESTING.md), [verification record](VERIFICATION.md) and [metrics](report-metrics.json)
- [Refactoring record](REFACTORING_RECORD.md) and [engineering handoff](ENGINEERING_HANDOFF.md)
- [Repository snapshot evidence (2 December)](GITHUB_EVIDENCE.md)
