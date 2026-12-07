# BrainLoop final submission: change summary

Date: **4 December 2026**. This summary lists what changed in the final submission pass and what was deliberately left unchanged. The dated test and comparison results are in [VERIFICATION.md](VERIFICATION.md).

## What did not change

- The website's design, layout, pages, navigation, features and wording.
- The database structure (the eight tables, their columns, keys and constraints) and the business rules (scheduling, Learn and Quick review, ownership checks, security checks).
- File names, folder layout, routes and database connection settings.
- The learner database. Nothing was imported into it, dropped or reset.

We found no confirmed functional error during this pass, so no behaviour was changed to fix one.

## Source code: readability and comments only

- Every PHP file gained short comments in plain English that say what a class or function is for and why a less obvious step is there, for example why a row is locked before it is read. Long one-line functions and conditions were split over several lines. View templates keep their compact HTML lines, because reflowing them would change the page output.
- PHP's own tokenizer shows the same code tokens in all 70 PHP files before and after, once whitespace and comments are ignored. Inline HTML, strings and the newline after each closing tag are included in that comparison.
- `public/assets/css/styles.css` and `responsive.css` were stored as long minified lines. They are now formatted one declaration per line. The other three style sheets gained short section comments. All five files have the same CSS rules as before.
- `database/schema.mysql.sql` gained short comments. `database/brainloop.sql` was regenerated from it with `scripts/build-import.php`; apart from those comments its SQL is unchanged.
- The PowerShell launcher scripts and `START_LOCAL.cmd` gained comments only.

## Documentation

- **README.md:** added the problem statement, objectives, features, technologies, project structure, architecture, database structure, known limitations, future improvements, conclusion and references, with a contents line at the top. The installation, usage, troubleshooting and testing sections were kept.
- **Project report:** added a Conclusion section with known limitations and future improvements, and updated Appendix D for the final presentation. The eight professor headings and nineteen prompts are unchanged. The PDF was regenerated.
- **Concise documentation (7 December 2026):** `docs/BrainLoop_Project_Documentation_Concise.pdf`, with its source `docs/PROJECT_DOCUMENTATION_CONCISE.md`, is a short version of the report. It follows the professor's template exactly: the cover, the team table, the eight sections and the nineteen prompts in order, without the guidance lines. It includes the required sequence and class diagrams and the use case diagram. The full report remains the detailed version.
- **PRESENTATION_GUIDE.md:** rewritten for Presentation V2 (timings, prompt-to-slide map, diagram sources, demo plan, rehearsal questions).
- **PROFESSOR_ALIGNMENT.md, TEAM_CONTRIBUTIONS.md, ENGINEERING_HANDOFF.md, VERIFICATION.md:** slide numbers and file names now point to Presentation V2. VERIFICATION.md has a new dated section for this pass.

## Presentation

- **Presentation V2 is the final deck.** It grew from 16 to 22 slides (20 minutes, about five minutes per member) and is saved as `docs/Presentation_V2.pptx` with `docs/Presentation_V2.pdf`.
- New slides, all drawn from our own code, schema and screenshots: the learner journey with six real screenshots, the navigation structure, the registration and login flow, the request path through the layers with the PDO code, the four architectural views on their own slide, the ER diagram of the eight tables, and an input-processing-output view of rating a due card. Reuse, licenses and configuration now have their own slide.
- `docs/Presentation_V2_Speaker_Notes.pdf`: one page per slide with the slide image, what to say, key technical points, the transition and the estimated duration, followed by a timing overview.
- `docs/Professor_Possible_QnA.pdf`: 66 questions in eight groups (general, HTML/CSS, PHP, MySQL, security, source code, challenging follow-ups, live demo requests), each with a difficulty level, a short and a detailed answer, the files to show and possible follow-ups, plus a top-20 revision page. Features that are not implemented are stated plainly.
- Before release, every factual claim in the slides, the notes, the question answers and the new document sections was checked against the source code. 76 inaccurate or overstated statements were corrected. Examples: the timeline now places the Foundation increment in October as planned; "SQL lives only in the Store" now says "learner-data SQL", because setup code also runs SQL; "every form has a CSRF token" now says "every POST form"; and the demo answers use the real button labels.

## Removed from the submission

- `docs/BrainLoop_Presentation.pptx` and `.pdf` (the first 22-slide deck) and `docs/BrainLoop_Presentation_v2.pptx` and `.pdf` (the 16-slide draft of V2). Presentation V2 replaces them. Copies are kept in a private backup outside the project folders.

## Reference review: mandatory and optional

| Requirement (source) | Type | Status |
| --- | --- | --- |
| Cover fields and the four-role team table (template p. 1) | Mandatory | Present; the role table matches the template exactly |
| Sections 1-8 with all nineteen prompts, answered for our own system (template pp. 3-4) | Mandatory | Present in order; checked by a structure script |
| A UML sequence diagram for a primary use case and a UML class diagram (section 4) | Mandatory | Present (Learn sequence; domain and implementation class diagrams) |
| Four architectural views and justified patterns (section 5) | Mandatory | Present |
| Reuse list, license audit, version control and branching (section 6) | Mandatory | Answered; the branching workflow is described as a plan, because no enforced branch history exists for this release |
| Testing approach, TDD statement and review process (section 7) | Mandatory | Answered honestly: automated regression suites, no TDD history, no formal inspections |
| Refactoring examples and a three-year handoff plan (section 8) | Mandatory | Present |
| Final project presentation (course plan, week 14) | Mandatory | Presentation V2, planned for 8 December 2026 |
| Extra sections, custom diagrams and appendices (template instructions) | Optional | Added (appendices A-E, 13 UML diagrams, Conclusion) |
| Suggested tools: Jira/Trello, Lucidchart/Draw.io, Git, IDEs, JUnit/PyTest/Selenium/Jest, Jenkins/GitHub Actions (template appendix) | Optional | Git, GitHub and a GitHub Actions configuration are used; the others were not needed |
| Later lecture topics: dependability and security, project management, quality standards (weeks 11-13) | Optional for the report | Covered where relevant (threats and safeguards, risks, quality management) |
