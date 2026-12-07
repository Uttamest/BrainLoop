# Recall-rating refactoring record

Date: 30 November 2026.

We consolidated the repeated recall-rating definitions in PHP. The four values remain Again, Hard, Good and Easy, in the same order. The change improves maintainability without changing the review workflow.

## Before the change

Scheduler already defined the four rating values in its public RATINGS constant. StudyController repeated those strings when checking a submitted rating and creating an empty session rating count. Store repeated the same values in a practice validation branch and its empty rating-distribution result.

Repeating the list made it possible for a future edit to change one PHP check or default and leave another behind.

## What changed

| Location | Previous definition | Shared definition |
| --- | --- | --- |
| StudyController::start | Four literal keys with zero counts | array_fill_keys(Scheduler::RATINGS, 0) |
| StudyController::rate | Four literal allowed values | Scheduler::RATINGS, with the same strict comparison |
| Store::review | Repeated practice-rating list | Scheduler::RATINGS, with the same error and strict comparison |
| Store::ratings | Four literal zero-count keys | array_fill_keys(Scheduler::RATINGS, 0) |

The scheduler formulas, allowed values, array order, error messages, database schema, transactions, URLs and page labels were kept. The database constraints and visible rating labels still describe the same four values. Adding a new rating later would require coordinated schema, interface and test changes as well as the PHP constant.

## Checks before and after

| Stage | Checks | Result |
| --- | --- | --- |
| Before editing | Scheduler/model/database suite | 95 passed; 0 failed |
| Before editing | Mounted HTTP workflow | 90 passed; 0 failed |
| After editing | Scheduler/model/database suite | 95 passed; 0 failed |
| After editing | Starter content and SQL import | 24 passed; 0 failed |
| After editing | Host-root HTTP workflow | 87 passed; 0 failed |
| After editing | Mounted HTTP workflow | 90 passed; 0 failed |
| After editing | Actual Apache fresh-copy installation | 34 passed; 0 failed |
| After editing | PHP syntax | 61 files; 0 errors |

The existing suites check valid and invalid ratings, saved distributions, duplicate submissions, partial sessions, scheduled intervals and practice preserving due dates. They passed with the same expected results after the change. The after-change total is 330 automated checks.

This was regression-supported refactoring. We did not describe it as historical test-driven development: the tests already existed before this change.

Pre-change source copies, post-change hashes, a unified diff and full command logs were retained in the local backup outside htdocs. The project package contains the resulting source and this record; it does not include personal database exports or local backup files.

## Later note (4 December 2026)

The shared constant now has one more user. The 4 December interface pass added a rating preview: StudyController::show() loops over Scheduler::RATINGS and calls Scheduler::schedule() for each value to show when the card would come back. No rating value, formula or rating label changed. The 330 total above belongs to 30 November; the local gate on 4 December passed 493 assertions (see [VERIFICATION.md](VERIFICATION.md)).
