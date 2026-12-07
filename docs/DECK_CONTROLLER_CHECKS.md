# Deck controller checks

## CSV import recovery — December 7, 2026 (Asia/Seoul)

Starting from main `3b68686`, `app/controllers/DeckController.php` could not load: its upload-size condition contained a malformed operator and its CSV parser ended partway through the header check. Direct lint exited 255. This change restores only the condition and complete parser tail from the previously reviewed source at `5fce571313d8dc857cb218cc03c67ba422dbc4de`. The current constructor, private query extractor, instance methods and other controller behavior are retained.

Run the focused checks with PHP 8.2 or newer:

```sh
php -l app/controllers/DeckController.php
php -l app/core/helpers.php
php -l tests/deck-controller.php
php -d output_buffering=0 tests/deck-controller.php
```

All three dependency syntax checks and all nine controller cases passed locally on XAMPP PHP 8.2.12. The cases exercise the actual public `import()` method and real shared text validators with a synthetic authenticated owner and injected store. Temporary registered CSV fixtures stand in for uploaded files. Coverage includes:

- A fresh GET form without persistence.
- Two-column data with trimmed fields and blank records.
- UTF-8 BOM/case-normalized headers, commas, multiline cells and escaped quotes.
- Unsupported headers and header-only/empty content.
- Complete rejection when a later row has mismatched columns, empty required data, invalid UTF-8/NUL content or an overlong question; no prefix is sent to persistence.
- The 500/501-record boundary.
- Missing, failed and unregistered upload fixtures.
- Empty and larger-than-1-MB upload files.
- An unavailable deck stopping before import or rendering.

Each temporary file is closed and its removal checked. The runner checks its include graph to reject accidental loading of the real Store, LocalInstaller, Database, bootstrap or private configuration. No database, application server or private study records were used.

All 49 existing scoped cases also passed (installer 11, overview 13, search 10, study 11, results 4), as did the existing Scheduler load guard. `git diff --check` passed. The new **Deck checks** workflow runs the three dependency lints and focused suite on PHP 8.2, 8.3 and 8.4; workflow configuration is not a claim about a completed remote run.

The required `php tests/run.php`, `php tests/http.php` and `php tests/http.php --subdirectory` commands were each attempted and exited 1 because those runners are absent in this checkout. The public runtime/assets and schema are also absent, while the Store and LocalInstaller source remain separate repair work. These scoped cases do not verify genuine multipart uploads, SQL transactions, HTTP middleware or a runnable full application. Existing production view markup is unchanged; no browser or accessibility conformance claim is made.
