# Authentication controller loading

## December 7, 2026 (Asia/Seoul)

The current authentication controller began with a blank line before `<?php`.
Running `php -l app/controllers/AuthController.php` failed with exit 255 because
`strict_types` was not the first statement. The production correction removes
only that leading blank line. Registration, login, logout, account settings,
validation, session handling and persistence code are unchanged.

Run the real-file loading check without a database:

```sh
php -l app/controllers/AuthController.php
php -l tests/auth-load.php
php -d output_buffering=0 tests/auth-load.php
```

All three commands passed locally on XAMPP PHP 8.2.12. The guard buffers module
output and verifies the real class's public static `register`, `login`, `logout`
and `settings` route methods through reflection. Its include-graph assertion
requires the controller to load without including other application files. It
does not construct an object or invoke an action, helper, password operation or
session operation. The `Authentication loading checks` workflow runs the two
lints and guard on PHP 8.2, 8.3 and 8.4; CI outcomes are recorded on the PR.

All 49 existing isolated cases also passed: installer 11, overview 13, search 10,
study controller 11 and study results 4. The existing Scheduler loading guard
passed. A separate shutdown assertion checked the actual include graphs of the
authentication guard and those five suites: none included the real Store,
LocalInstaller, application bootstrap or either database configuration file.
`git diff --check` passed.

This establishes controller loading and the existing synthetic test coverage;
it does not establish authentication correctness, real database persistence,
session middleware, full HTTP routing or application readiness. No private
configuration, database, session files, network request or browser was opened by
these checks. The required `php tests/run.php`, `php tests/http.php` and
`php tests/http.php --subdirectory` commands were attempted; each exited 1 because
its runner is missing. The incomplete Store, DeckController and LocalInstaller,
missing public runtime/assets and missing schema remain separate blockers. No
visual presentation or public deployment changes are included in this increment.
