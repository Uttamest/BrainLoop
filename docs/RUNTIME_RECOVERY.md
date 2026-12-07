# Runtime recovery and presentation checks

## December 7, 2026 (Asia/Seoul)

The source checkout lacked its public front controller, router, stylesheets,
database schema and HTTP runners. Selected missing runtime files were recovered
from public repository commit `5fce571`, without merging that old branch. The
current team's authentication, page, study and scheduling implementations remain
in place. The recovered search route now calls the current PageController
instance method. The repaired Deck, Store and LocalInstaller definitions are
covered separately in their focused verification records.

Recovered files include the public router/front controller and CSS/favicon,
schema, setup/diagnostic/sample scripts, isolated HTTP harness and mount fixture.
The combined `tests/run.php` runs each suite in a separate PHP process so its
synthetic collaborators cannot affect another suite. Missing required suites
fail explicitly. Local settings are excluded from fresh Git source checkouts;
existing working-copy settings are retained. README setup commands and links
now describe files that actually exist rather than older packaged helpers.

### Checks actually performed

Tests used XAMPP PHP 8.2.12 and a separate loopback MariaDB 10.4.32 instance with
a new data directory. A clean application source copy excluded existing local
settings, archives and storage. DatabaseSandbox creates random test schemas and
scoped accounts and removes only the resources it created. No installed
application database or another contributor's records were used.

- All 66 public-source PHP files passed syntax checks.
- `php tests/run.php` passed all 13 separate suites, including the real Store
  persistence checks and real installer provisioning in its own temporary source
  fixture. The restored deterministic Scheduler suite passed all nine cases.
- `php tests/http.php` passed 87 checks at the hostname root.
- `php tests/http.php --subdirectory` passed 90 checks through `/BrainLoop/`.

The HTTP checks exercise actual registration/login, sessions, deck/card CRUD,
owner isolation, study/reveal/rating/results, practice scheduling preservation,
analytics, search, CSV upload/export, profile/password changes, deletion
confirmation and linked assets. They crawl 23 rendered pages and 34 internal
targets and check mounted navigation/redirects. Optional synthetic sample
content is checked for idempotence and absence of fabricated review history.

### Browser checks actually performed

A separate browser session used a disposable synthetic account and database.
Registration reached the empty dashboard. Creating a deck with a whitespace
title returned its field error with `aria-invalid="true"` and
`aria-describedby="title-error"`; correcting it created the deck. A whitespace
card answer returned its linked hint/error; correcting it saved the card. A due
session kept the answer hidden until Show answer, accepted Good and displayed
one completed review in the result summary.

Deck editing and card creation were checked at 375, 768, 1024 and 1440 pixels.
Their document widths did not exceed the viewport, and form controls remained
visible. Screenshots were inspected at mobile and desktop sizes. Keyboard Tab
moved from the card question to its answer with a visible focus indicator.
These are focused usability checks, not a formal WCAG audit.

### Remaining limits

These checks use PHP's development server, not XAMPP Apache or a public host.
They establish the tested synthetic flows, not every possible browser, database
version or concurrent request. The Application checks CI matrix is configured
for PHP 8.2, 8.3 and 8.4 with MariaDB on a disposable runner; its actual outcome
is recorded by GitHub on the pull request. No production deployment or recurring
work was created. The local QA preview is temporary and is stopped after testing.
