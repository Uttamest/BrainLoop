# Core service recovery checks

## December 7, 2026 (Asia/Seoul)

This recovery starts from main `3b68686`. It restores the complete Store and LocalInstaller classes from the repository's public history rather than replacing unrelated team source or reading private configuration or archives.

- Store is recovered from `cc35fcd`, the last complete version with its PHP opening position corrected. The newer team's locking card lookup is retained through a small private `fetchCard()` helper. Public `card()` remains an ordinary owner-scoped read; `review()` requests a current `FOR UPDATE` read inside its existing transaction and progress-row lock. The current dashboard heading is retained.
- LocalInstaller retains every byte of the current `90df21d` prefix, including its constants, local-only checks and storage/link validation. Only its missing tail is restored from `90df21d^`: validation, provisioning, dedicated application identity, complete private-settings writes and cleanup/unlock behavior.
- The matching MySQL schema, private database-directory rule and isolated `DatabaseSandbox` are recovered from `5fce571` to test actual persistence. They contain no application data or local settings.

Before recovery, the current Store did not define its class and the current LocalInstaller failed `php -l` with an unclosed brace. Syntax checks alone cannot establish that a required class exists, so the focused loading check validates both real class files and their expected public interfaces. It buffers dependency output and creates no class instances or setup requests.

```sh
php -d output_buffering=0 tests/core-load.php
```

The integration runner requires explicitly selected test-server settings. It creates a new randomly named schema and scoped test identity through `DatabaseSandbox`, applies the real checked-in MySQL schema, and exercises the real Store and Scheduler with synthetic records. It directly loads only the sandbox, helpers, Database, Scheduler and Store. It does not load application configuration, bootstrap, LocalInstaller or private settings.

```powershell
$env:BRAINLOOP_TEST_DB_HOST = '127.0.0.1'
$env:BRAINLOOP_TEST_DB_PORT = 'YOUR_DISPOSABLE_TEST_SERVER_PORT'
$env:BRAINLOOP_TEST_DB_USER = 'YOUR_TEST_ADMINISTRATOR'
# Supply BRAINLOOP_TEST_DB_PASSWORD privately if the disposable server requires it.
php tests/store-integration.php
```

Local XAMPP PHP 8.2.12 passed the loading guard, all nine core/dependency syntax checks, and all 11 real Store integration cases against a fresh dedicated loopback MariaDB 10.4 instance. The cases cover persisted account/deck/card reads; owner isolation; scheduled review and history; duplicate credit prevention; future-card rejection; practice scheduling preservation; invalid review rejection; rollback after a history-write failure; caller-owned transaction rollback; a current locking read after an older repeatable-read snapshot; and owner-only analytics/literal search.

The snapshot case is a regression for the retained locking lookup on local MariaDB 10.4: temporarily replacing it with the ordinary `card()` read made that case fail after the first nine cases passed. Temporarily substituting the previous incomplete Store was rejected by the loading guard without printing dependency contents. Exact corrected production bytes were restored after both probes, and the final checks were rerun. No probe artifact is part of this change.

All 49 existing isolated controller/view cases also passed locally: installer 11, overview 13, search 10, study 11 and results 4, along with the existing Scheduler loading guard. Those suites retain their synthetic collaborator boundaries; the new Store runner separately adds actual MySQL evidence. `git diff --check` passed.

The separate `php tests/installer-integration.php` process passed three real provisioning cases against the same disposable server. It copies only the public LocalInstaller, Database, helpers and schema into its own randomly named temporary source fixture. It verifies that nonlocal setup returns 403 without creating settings; local setup creates all six tables and working randomly generated application credentials; and repeated setup returns 409 while preserving exact generated settings bytes and records. It reads only the settings created in that fixture, removes the generated application identity and sandbox database/account, and explicitly deletes only its own tracked fixture files and empty directories. Existing configuration and application databases are never selected.

The `Core persistence checks` workflow runs these real-class syntax/loading, Store and installer checks on PHP 8.2, 8.3 and 8.4 with MariaDB installed inside the disposable runner. Its credentials are test-service settings only. The first container-based matrix passed Store checks but rejected installer-created localhost accounts because the database saw a Docker bridge client address. The workflow now uses a native loopback connection, retaining the production installer's local account restrictions. Actual CI outcomes must be read from the resulting workflow run.

The first native-runner matrix installed MariaDB 11.8.6 and passed installation, syntax, loading and the first nine Store cases. Its deliberately older repeatable-read snapshot was rejected at the progress-row lock with native database error 1020 instead of the later application-level due-date rejection observed on local MariaDB 10.4. The snapshot test now accepts only that specific PDO native error as an alternate rejection; all other PDO errors remain fatal. After rolling back the older transaction, it asserts exact committed progress and history are unchanged and the scheduled review total is still one. All 11 Store and three installer cases were rerun successfully on the local disposable MariaDB 10.4 server after this test-only portability correction. A fresh CI run is required to verify MariaDB 11.8.6; production code is unchanged by this correction.

This focused branch does not restore the application entry points/assets or broader `tests/run.php` and `tests/http.php` runners. Their required commands remain unavailable here. It does not establish browser rendering, full routing/authentication, installer HTTP behavior or every provisioning failure path, XAMPP Apache behavior, database-version breadth, or accessibility conformance. Full runtime integration must be verified separately before claiming a complete application is ready.
