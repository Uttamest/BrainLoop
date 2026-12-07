# Deck and card form descriptions

## December 7, 2026 (Asia/Seoul)

The deck and card forms already displayed field errors, but their controls did
not reference those messages. The forms now mark rejected fields with
`aria-invalid="true"` and associate each message through `aria-describedby`.
Card question, answer and context hints, and the deck subject hint, have stable
IDs and remain associated in both clean and invalid responses. The native
Deck color fieldset and its radio choices reference the single color error.
Visible text, field limits, form methods, routes, labels and persistence behavior
are unchanged. Clean and corrected responses omit stale error states.

Run the focused dependency-free checks with PHP 8.2+ and DOM:

```sh
php -d output_buffering=0 tests/form-errors.php
```

All nine cases passed locally on XAMPP PHP 8.2.12 with output buffering disabled.
They render the real forms and shared layout for create/edit, clean/invalid and
corrected responses, then inspect the resulting HTML with DOMDocument. The
assertions verify field labels, hint/error relationships, unique and resolvable
description IDs, native color grouping/selection, escaped retained values and
messages, mounted `/BrainLoop/` actions, POST/CSRF preservation and absence of
scripts. The suite also rejects loading the real Store, LocalInstaller,
application bootstrap or database configuration.

All seven scoped dependency lints passed, as did all 49 existing isolated cases
(installer 11, overview 13, search 10, study controller 11 and study results 4),
the Scheduler loading guard and `git diff --check`. The `Form accessibility
checks` workflow runs the seven lints and DOM cases on PHP 8.2, 8.3 and 8.4; CI
outcomes are recorded on the pull request.

These are semantic rendering checks with synthetic form data and an explicit
synthetic user, not database or full HTTP tests. They do not prove screen-reader
behavior, CSS layout, keyboard usability or formal accessibility conformance.
The required `php tests/run.php`, `php tests/http.php` and
`php tests/http.php --subdirectory` commands were attempted and each exited 1
because its runner is absent in this increment's base. Existing incomplete
runtime dependencies still prevent claiming a complete application flow.
No private data, configuration, database, session files or network request was
used by these checks. Browser verification, if performed with a later runtime
restoration, must be reported separately against that exact source state.
