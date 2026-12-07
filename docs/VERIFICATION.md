# Verification

## Current runtime verification — December 7, 2026 (Asia/Seoul)

The public runtime, styles, schema and full HTTP checks have been recovered while
preserving the team's newer controllers and Scheduler. See
[runtime recovery evidence](RUNTIME_RECOVERY.md) for the exact source provenance,
66 passing PHP syntax checks, 13 passing suites, 87 root HTTP checks, 90 mounted
HTTP checks and the actual browser/responsive flow inspected with disposable data.
Earlier entries below describe the historical checkout tested at that time;
their missing-runtime limitations are superseded by this dated recovery.
CI outcomes remain attached to the corresponding GitHub pull requests.

## Installer controller checks — November 27, 2026 (Asia/Seoul)

The installer controller was refactored in `f8f4ac1`. This increment adds independent regressions on top of main `211569d`, preserving that controller and the updated team license. PR #3 was closed without merging, so its runtime restoration and other checks are absent from this branch.

Run the available suite with PHP 8.2 or newer.

```sh
php tests/install-controller.php
```

Local XAMPP PHP 8.2.12 passed all 11 cases. They cover a fresh local form, an absent request method, local-only request rejection, normalized retained fields, unchanged password bytes, malformed/missing inputs, supported and fallback error statuses, successful registration redirect, unexpected-error propagation, and the complete shared layout's single escaped alert and empty password field.

The tests execute the real `InstallController`, shared input helpers, installation view and layout. A synthetic `LocalInstaller` records calls and returns configured outcomes. Render/redirect/abort signals are captured so no provisioning service, application bootstrap, private configuration, database, session files or browser server is opened. The full-view case uses the actual shared renderer with an explicit anonymous user and synthetic in-memory session data.

All seven installer/test dependency syntax checks passed, and `git diff --check` passed. The `Installer checks` workflow runs these same scoped checks on PHP 8.2, 8.3 and 8.4. CI outcomes are recorded separately on the pull request. Production PHP and presentation files are unchanged by this increment.

The [first CI matrix](https://github.com/Uttamest/BrainLoop/actions/runs/45855225114) passed PHP 8.2 and exposed a runner-output issue on PHP 8.3/8.4. Earlier PASS messages had already sent output before the real renderer set its response code. The runner now prints its report after all cases and also asserts the rendered 422 status. All 11 cases pass locally with output buffering disabled. The follow-up commit receives a fresh matrix run.

## Remaining application checks

A separate syntax scan of 44 existing public-source PHP files found one existing failure in `app/controllers/DeckController.php`. The current main source also lacks the `public/` entry point/assets, database schema and broader `tests/run.php`/`tests/http.php` runners referenced in README. Full application syntax, HTTP/database integration and browser flows therefore remain blocked. The controller suite does not establish actual database provisioning, request middleware, sessions, routing or accessibility conformance.

The earlier runtime restoration remains available in closed PR #3 for maintainer review. A future runtime change can restore a runnable main and verify those flows with disposable data. This increment records the available installer evidence without repeating that earlier proposal.

## Scheduler loading and guard — December 7, 2026 (Asia/Seoul)

The Scheduler rewrite in `25f1456` contains a leading blank line before its PHP opening tag. Direct `php -l app/services/Scheduler.php` exited 255 with `strict_types declaration must be the very first statement in the script` on line 4. The file is otherwise a complete class-only definition using core date/exception types, with no constructor or top-level external work. The production correction removes only that initial blank line; all scheduling methods and calculations are retained.

The corrected real file passes lint. The new `php -d output_buffering=0 tests/scheduler-load.php` guard buffers dependency output, verifies the actual class and public `schedule()` interface through reflection, and instantiates nothing. It passed locally on PHP 8.2.12. A harmless invalid-replacement probe was rejected by the guard; exact corrected Scheduler bytes were restored afterward. No invalid artifact is committed.

The existing Study matrix now lints five dependencies including the real Scheduler and the load guard, then runs the guard and current study suite on PHP 8.2, 8.3 and 8.4. Local checks passed all five scoped lints, the load guard and all 49 existing cases: installer 11, overview 13, search 10, study 11 and results 4. Include-graph inspection and shutdown checks confirmed that these runs did not include the real Store, LocalInstaller, application bootstrap or private configuration. `git diff --check` passed. CI outcomes are recorded separately on the pull request.

This establishes module loading, not algorithm correctness or real scheduling/persistence behavior: no Scheduler instance was created and `schedule()` was not called. No database, files, network request or scheduled work was created by the module. Existing suites use synthetic collaborators and do not establish full-app readiness.

The incomplete Store and failing LocalInstaller source remain separate maintainer blockers and are unchanged by this increment. Current public entry/assets, schema and full/HTTP runners are still absent. The required `php tests/run.php`, `php tests/http.php` and `php tests/http.php --subdirectory` commands were attempted; each exited 1 because its runner is absent. No model/installer reconstruction, private/archive access, full SQL/HTTP/browser check or accessibility claim is included.
