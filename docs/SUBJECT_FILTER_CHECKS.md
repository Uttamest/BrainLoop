# Unicode subject filter checks

## December 8, 2026 (Asia/Seoul)

The current release at `939787959ece63100e10290d21a7093ebb410962` permits an 80-character deck subject, but the listing clipped its selected subject with a 100-byte `substr()`. An 80-character Korean subject occupies 240 UTF-8 bytes. Selecting it therefore passed an incomplete value to the exact-match store filter and could hide the matching deck.

Only subject normalization in the existing static `DeckController::listing()` changes. The filter now keeps up to 100 complete Unicode characters using PHP's built-in PCRE support. The static controller API, query validation, authenticated owner, store methods and templates are retained. Absent/nonstring values remain unfiltered; empty and ordinary whitespace values retain their exact-match behavior. Malformed UTF-8 and NUL-containing subjects are ignored rather than forwarding invalid text. No mbstring dependency is introduced.

The new focused regression exercises the real controller and real shared validators with an in-memory store and captured render calls:

```sh
php -l app/controllers/DeckController.php
php -l app/core/helpers.php
php -l tests/subject-filter.php
php -d output_buffering=0 tests/subject-filter.php
php -n tests/subject-filter.php --without-mbstring
php -n tests/run.php --unit-only
```

Before the production correction, the focused suite on the unchanged release failed four of nine cases, including the valid 80-character Korean subject and mixed Korean/emoji subjects; its exit code was 1. After correction, all nine cases passed on XAMPP PHP 8.2.12 both with mbstring enabled and with `-n` disabling it. Coverage also includes ASCII filters, the 100-character boundary, absent/nonstring/blank values, malformed text, unchanged independent query handling, and authentication stopping before store reads.

All three dependency lints passed. The existing unit-only runner passed 41 checks with extensions disabled. Before running it, its bootstrap/configuration path and early unit-only exit were inspected and the absence of `app/config.local.php` was confirmed. A temporary shutdown guard verified that no private configuration, real Store, Database or LocalInstaller module was included. The focused suite itself includes only the public helpers and Deck controller, with no application bootstrap or autoloader. `git diff --check` passed.

The existing Learn unit-only suite also passed all 32 checks. The demo unit-only suite passed eight checks and failed its exact generated-SQL byte comparison in the Windows checkout. Comparing the checked-in SQL and generated SQL after CRLF-to-LF normalization produced equality; neither sample content nor the generator is changed by this increment. The isolated Linux CI job runs the unmodified demo assertion and must pass before merging.

The new **Subject filter checks** workflow configures the dependency lints, focused extension-free regression and the three existing database-free suites on PHP 8.2, 8.3 and 8.4. A separate PHP 8.4 job runs all public-source syntax checks and the eight existing non-Apache database/HTTP commands against a disposable official MySQL 8.4 container. The test settings refer only to that ephemeral service; the job refuses a checkout containing private local settings. Container setup follows the [official MySQL image documentation](https://github.com/docker-library/docs/blob/master/mysql/README.md). This records configuration, not a claim that remote CI has run; actual outcomes must be checked on the PR.

No local database server, learner records, private configuration or application server was used or changed. The local machine has MariaDB rather than the genuine MySQL required by the current release, so database/HTTP verification is assigned to the isolated CI job. Store SQL, schema, learning behavior and presentation markup are unchanged. Apache-copy and manual browser suites are outside this check; these results do not establish every installation or accessibility conformance.
