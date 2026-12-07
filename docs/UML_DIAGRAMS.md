# BrainLoop UML diagrams

We use these diagrams to explain BrainLoop's goals, structure, behavior and installation. The 13 SVG files in `docs/uml` are drawn to match the current code. Open [the standalone diagram gallery](UML_DIAGRAMS.html) to view the models in one page.

## Use case diagram

A visitor, a signed-in learner and the local operator are shown with their goals inside the BrainLoop boundary; the optional phpMyAdmin import of the starter SQL sits outside it. «include» marks a step that always runs inside its goal, and only Review due flashcards changes due dates.

![Use case diagram](uml/use-case.svg)

## Domain model

The eight stored concepts (User, Deck, Flashcard, CardProgress, ReviewHistory, LearnSession, LearnSessionItem and LoginAttempt) are shown with their attributes and the multiplicities the application enforces. They are implemented as MySQL tables and PDO arrays, not as PHP entity classes.

![Domain model](uml/domain-model.svg)

## Database ER diagram

The eight InnoDB tables from `database/schema.mysql.sql` are drawn in crow's-foot notation with their primary, foreign and unique keys and each ON DELETE rule. Deleting a deck or card cascades through its progress and history, while saved Learn results keep `original_card_id` after their card link is set to NULL.

![Database ER diagram](uml/database-erd.svg)

## Implementation class diagram

The diagram names the actual PHP 8.2 classes under `app/`: six final controllers, Store with its LearnStore trait, Database, Scheduler, LearnSession and the setup and sample-content services. Records stay PDO arrays; Store::review() calls Scheduler to save a rating, and StudyController::show() calls it only to preview the next intervals.

![Implementation class diagram](uml/implementation-classes.svg)

## Learn implementation class diagram

LearnController uses the pure LearnSession service and Store, which composes the LearnStore trait; session state is a PHP array, not an entity class. Learn does not call Scheduler or write `card_progress` or `review_history`.

![Learn implementation class diagram](uml/learn-classes.svg)

## Due flashcard review sequence diagram

One reveal and one rating for a card: each rating is a single locked MySQL transaction that saves the new schedule (due mode) and one `review_history` row. An alt fragment shows practice keeping the due date, and a repeated submission key never earns a second credit.

![Due flashcard review sequence diagram](uml/review-sequence.svg)

## Learn answer sequence diagram

One POST /learn/answer is graded in PHP, saved in one transaction with a row lock and a revision check, and shown after a redirect. A break fragment covers an invalid nonce and an alt fragment covers a stale revision; neither gives extra credit.

![Learn answer sequence diagram](uml/learn-sequence.svg)

## Flashcard session activity diagram

Review due cards or practice a deck one card at a time: recall, show the answer, rate, and the rating is saved before the next card appears. Finishing early loses nothing, and practice adds history without changing the due date.

![Flashcard session activity diagram](uml/study-activity.svg)

## Learn activity diagram

Learn repeats a card until it has two correct answers, including one written answer; Quick review gives each card one try. The diagram also shows server-side grading, the atomic save, finishing early and the stored phase and status values; neither mode changes review schedules.

![Learn activity diagram](uml/learn-activity.svg)

## Flashcard session state diagram

The temporary `$_SESSION['study']` array for due review or practice moves between Question shown and Answer revealed for each card and ends as Completed or Finished early. Each accepted rating is saved to MySQL at once, and a stale nonce gives no extra credit.

![Flashcard session state diagram](uml/session-state.svg)

## Card-scheduling state diagram

Only new, relearning and review are stored values of `card_progress.review_state`: every card starts as new, and Scheduler::schedule() moves it to review or relearning. The transition table matches [SCHEDULING.md](SCHEDULING.md), and practice ratings fire no transition.

![Card-scheduling state diagram](uml/scheduling-state.svg)

## Four architectural views

One sheet shows the logical, process, development and physical views: controllers, views, Store and the pure services; one PHP request per page with locked transactions for saves; the folders behind one front controller; and the single-PC installation.

![Four architectural views](uml/architecture-views.svg)

## Physical deployment: local Windows installation

The browser, XAMPP Apache 2.4.58 with PHP 8.2.12, and the separate Oracle MySQL Community Server 8.4.13 run on one Windows 11 PC, with HTTP on localhost port 80 and SQL on loopback port 3306. The MySQL data directory and PHP session files stay outside the served htdocs folder; phpMyAdmin is optional.

![Physical deployment: local Windows installation](uml/physical-deployment.svg)
