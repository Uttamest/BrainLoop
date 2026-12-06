# BrainLoop

**Learn smarter. Remember longer.**

BrainLoop is a digital flashcard application built around **active recall** and **spaced repetition**. Create private decks, write question-and-answer cards, review cards when they are due, and track your learning through recorded review history.

Built with **HTML5, CSS3, PHP 8.2+, and MySQL/MariaDB using PDO**. BrainLoop is designed for local XAMPP hosting and does not require JavaScript, a frontend framework, external APIs, Composer packages, or a build step.

> The homepage illustration uses clearly labeled sample data. Once you sign in, your dashboard uses your own database records. Optional sample decks do not contain fabricated review history.

## Contents

- [Features](#features)
- [Requirements](#requirements)
- [Quick start with XAMPP](#quick-start-with-xampp)
- [Alternative setup methods](#alternative-setup-methods)
- [Configuration](#configuration)
- [How reviewing works](#how-reviewing-works)
- [Testing and verification](#testing-and-verification)
- [Backup, restore, and updates](#backup-restore-and-updates)
- [Troubleshooting](#troubleshooting)
- [Project structure](#project-structure)
- [Deployment and security](#deployment-and-security)
- [Documentation](#documentation)
- [Publish to GitHub](#publish-to-github)
- [Project team](#project-team)
- [License](#license)

## Features

- **Account management:** Register, sign in and out, edit your profile, and change your password.
- **Private study materials:** Create, organize, search, edit, and delete your own decks and flashcards.
- **Due reviews:** Reveal answers through server-rendered forms and rate recall with **Again**, **Hard**, **Good**, or **Easy**.
- **Practice mode:** Review cards that are not yet due without changing their scheduled review dates.
- **Progress tracking:** See deck totals, due cards, review activity, recall ratings, and study streaks based on saved records.
- **CSV support:** Import UTF-8 flashcards and export your decks with spreadsheet-formula protection.
- **Accessible interface:** Use the application without JavaScript, on desktop or mobile, and with keyboard navigation.
- **Public information pages:** Read the Features, How It Works, About, Privacy, and Terms pages.

## Requirements

| Component | Requirement |
| --- | --- |
| PHP | 8.2 or newer; use a maintained security release for deployment |
| PHP extensions | PDO and `pdo_mysql`; DOM is also required by the rendered-link test suite |
| Database | MySQL 8.0.16+ or MariaDB 10.4+, using InnoDB and `utf8mb4` |
| Browser | A modern browser with CSS Grid and Flexbox support; JavaScript is not required |
| Local server | XAMPP/Apache, or PHP's built-in development server |
| Production server | PHP-capable Apache or Nginx hosting |

No institution, course, instructor, or academic affiliation is implied by this project.

## Quick start with XAMPP

These steps are for a fresh Windows installation using the supplied `BrainLoop-XAMPP.zip` package. The clean package intentionally excludes private database credentials and runtime data so that each installation can create its own configuration.

1. **Extract and copy the project.** Extract the ZIP and copy the complete `BrainLoop` folder to `C:\xampp\htdocs\BrainLoop`. The project root must contain `index.php`, `.htaccess`, `app`, and `public`. Do not create an extra nested `BrainLoop` folder.
2. **Start the services.** Open the XAMPP Control Panel and start **Apache** and **MySQL**. Depending on the XAMPP version, its MySQL service may run MariaDB; BrainLoop supports both.
3. **Open BrainLoop.** Visit [http://localhost/BrainLoop/](http://localhost/BrainLoop/).
4. **Configure the database.** On the fresh-install **Set up BrainLoop** screen, use `127.0.0.1` as the host, `3306` as the port unless you changed it, and choose a new database name such as `brainloop`.
5. **Enter local administrator credentials.** An unchanged XAMPP installation commonly uses the MySQL account `root` with an empty password. Leave the password blank only when that is genuinely how your local database is configured.
6. **Run setup.** BrainLoop creates its six application tables and a dedicated database account with a randomly generated password. Only the application's credentials are saved in the private configuration file; the administrator password is not stored.
7. **Create your account.** Select **Get Started**, register your own BrainLoop account, create a deck, add flashcards, and start a due review.

The root-level `index.php` is the entry point for this XAMPP layout. PHP must run through Apache; opening the file directly in Windows Explorer will not run the application. BrainLoop automatically retains the `/BrainLoop` path in navigation, forms, assets, redirects, and session cookies.

### Protect an existing installation

Database records are stored by MySQL/MariaDB, not in the source folder. Copying the project folder does **not** copy the database.

- Preserve the ignored `app/config.local.php` when updating an existing installation.
- Do not overwrite private configuration or runtime files unless you have confirmed what they contain.
- Back up the database before replacing project files.
- Use the [backup and restore procedure](#backup-restore-and-updates) when moving an installation or transferring study data to another computer.

## Alternative setup methods

### Command-line setup

The browser installer is intended for a fresh local installation. The XAMPP CLI provisioning script creates the database and a dedicated database account, generates a random password, and writes the private configuration without printing the password. It does not create a BrainLoop login account.

Run these commands in PowerShell from the project folder:

```powershell
cd "C:\xampp\htdocs\BrainLoop"
$env:Path = "C:\xampp\php;" + $env:Path
php -v
php --ini
php -m
php scripts/setup-xampp.php
php scripts/setup.php
```

Keep Apache and MySQL running while using [http://localhost/BrainLoop/](http://localhost/BrainLoop/). This layout does not require a virtual host, a hosts-file edit, moving the project into `public/`, or starting a separate development server.

If PowerShell cannot find `php`, add the XAMPP PHP directory to the current session's `PATH`:

```powershell
$env:Path = "C:\xampp\php;" + $env:Path
php -v
```

Alternatively, call the executable directly:

```powershell
& "C:\xampp\php\php.exe" scripts/setup.php
```

The XAMPP provisioning script uses the local database administrator connection, which is commonly `root` with an empty password on an unchanged installation. If your administrator credentials differ, provide `BRAINLOOP_ADMIN_DB_USER` and `BRAINLOOP_ADMIN_DB_PASSWORD` privately before running the script. The script preserves an existing local configuration. The application itself uses its dedicated database account, not the administrator account.

### PHP development server

For local development, you can use PHP's built-in server instead of Apache. Run this from the project folder with MySQL running:

```powershell
& "C:\xampp\php\php.exe" -S localhost:8000 -t public public/router.php
```

Then open [http://localhost:8000](http://localhost:8000). Stop the server with **Ctrl+C**. PHP's built-in server is for development only and should not be used as a production web server.

### Manual database setup with phpMyAdmin

Use this method when you prefer to create the database and application account yourself.

1. Start Apache and MySQL, then open [phpMyAdmin](http://localhost/phpmyadmin/).
2. Create a new database named `brainloop` with the `utf8mb4_unicode_ci` collation. If a database with that name already contains data, preserve it and choose a different name instead of replacing its tables.
3. Select the new database, open **Import**, choose `database/schema.mysql.sql`, and run the import. The schema creates `users`, `decks`, `flashcards`, `card_progress`, `review_history`, and `login_attempts`.
4. Create a separate database account, such as `brainloop_app` at host `127.0.0.1`, with a strong password. Grant database-specific privileges on this database only: `SELECT`, `INSERT`, `UPDATE`, `DELETE`, `CREATE`, `INDEX`, and `REFERENCES`. Do not use the database administrator account for normal application access.
5. Create the ignored `app/config.local.php` file using the example in [MySQL connection settings](#mysql-connection-settings). Enter your actual database name, account, and password. Do not replace an existing private configuration without checking which database it uses.
6. Run `php scripts/diagnose.php`, open [http://localhost/BrainLoop/](http://localhost/BrainLoop/), and register your BrainLoop account. Replace `BrainLoop` in the URL if you used a different folder name.

Both setup methods use the same schema. Neither creates a default learning account or fabricated review history.

### Optional Apache virtual host

The optional `scripts/setup-apache.ps1` script configures a separate [http://brainloop.localhost](http://brainloop.localhost) virtual host pointing to `public/`. It is not needed for the normal `/BrainLoop/` XAMPP installation.

The script defaults to `C:\xampp` (override with `-XamppPath`), backs up the virtual-host configuration, validates its changes, and rolls back if validation fails. See [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) before using it.

### Enabling the PHP MySQL extension on Windows

Find the active CLI configuration file with:

```powershell
php --ini
```

If no `php.ini` exists, copy the PHP distribution's `php.ini-development` file to `php.ini` next to `php.exe`. Set `extension_dir` to the distribution's `ext` folder and enable the MySQL PDO driver:

```ini
extension_dir = "ext"
extension=pdo_mysql
```

PDO itself is normally compiled into PHP. Confirm that the MySQL driver is available:

```powershell
php -r "var_export(PDO::getAvailableDrivers());"
```

The output must include `mysql`. Restart Apache and any running PHP development server after editing `php.ini`. XAMPP Apache and the command-line PHP executable may load different configuration files, so check each one if the extension works in one environment but not the other. Do not place `php.ini`, downloaded runtimes, or private configuration files inside `public/`.

## Configuration

BrainLoop reads actual process environment variables and the optional ignored `app/config.local.php` file. **Environment variables take precedence** over local file settings. `.env.example` documents the available variables; a `.env` file is not loaded automatically.

| Variable | Purpose | Default |
| --- | --- | --- |
| `BRAINLOOP_DB_DRIVER` | Database backend; must be `mysql` | `mysql` |
| `BRAINLOOP_DB_HOST` | MySQL/MariaDB hostname | `127.0.0.1` |
| `BRAINLOOP_DB_PORT` | MySQL/MariaDB port | `3306` |
| `BRAINLOOP_DB_NAME` | Application database name | `brainloop` |
| `BRAINLOOP_DB_USER` | Application database account | `brainloop` |
| `BRAINLOOP_DB_PASSWORD` | Application database password | Empty unless supplied privately |
| `BRAINLOOP_ENV` | Environment identifier | `production` |
| `BRAINLOOP_HTTPS` | Set to `1` to require Secure session cookies behind trusted HTTPS termination | Detected from the server HTTPS setting |

Leave `BRAINLOOP_HTTPS` unset during ordinary local HTTP development. Secure cookies cannot be used over plain HTTP. Do not trust unvalidated forwarded request headers to determine whether a request uses HTTPS.

The base database configuration uses `127.0.0.1:3306` and a database named `brainloop`. The provisioning script creates a dedicated application account and saves its generated credentials in private configuration.

For manual configuration, create a scoped database account and add an ignored `app/config.local.php` file that returns an array:

```php
<?php
return [
    'database' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'brainloop',
        'user' => 'brainloop',
        'password' => 'YOUR_LOCAL_DATABASE_PASSWORD',
    ],
];
```

Replace the example password with your own local credential. No fixed database password is committed to the project. You can use the `BRAINLOOP_DB_*` environment variables instead. If the database does not exist yet, an identity with permission to create it can initialize it with `php scripts/setup.php --create-database`; use the scoped application identity for normal operation.

Legacy local data files from earlier versions are preserved, but this version does not read them or automatically migrate them into MySQL. MySQL data is managed by the database server, not stored in the source folder.

## How reviewing works

1. New flashcards are due immediately.
2. Start a **due review** and try to recall the answer.
3. Select **Show Answer** to reveal it.
4. Rate your recall: **Again**, **Hard**, **Good**, or **Easy**.

The answer is not included in the initial study HTML. PHP reveals it only after the answer-reveal form is submitted.

BrainLoop uses a **simplified SM-2-inspired scheduling algorithm**, not the official SM-2 implementation. An **Again** response schedules a ten-minute relearning step. Successful ratings use explicit early intervals, then increase the interval based on previous performance. The exact formulas, edge cases, and examples are documented in [docs/SCHEDULING.md](docs/SCHEDULING.md).

### Review and practice behavior

- Due-only sessions exclude cards scheduled for the future and select no more than 200 cards at a time.
- Each selected card is reviewed once per session.
- A card rated **Again** becomes eligible again after ten minutes in a later due-review session.
- Practice mode includes cards that are not due. Practice reviews are recorded, but all scheduling fields remain unchanged.

### Progress and analytics

- Stored timestamps and displayed analytics use **UTC**.
- A study streak counts distinct UTC dates with saved review history, including deliberate practice. Multiple reviews on one date count as one streak day. A current streak can continue from yesterday until today ends; a missed full day breaks it.
- **Cards reviewed today** counts distinct cards. Review totals count review events.
- The dashboard's current review snapshot compares cards scheduled into the future by a scheduled review today with those cards plus cards still due now. These groups do not overlap. Practice does not increase the scheduled count, and the snapshot changes as more cards become due.
- Deck progress is an operational indicator, not a measurement or guarantee of memory. A card is counted as established when it is in the `review` state with an interval of at least 21 days.
- Deleting a card or deck also deletes its associated review history, so analytics are recalculated from the remaining records.

## Testing and verification

Check [docs/VERIFICATION.md](docs/VERIFICATION.md) for the latest dated test results, the exact checkout tested, and any environment limitations. Only report checks as passing when they have actually been run successfully.

### Checks available in the current checkout

The focused installer checks run without a database and require PHP 8.2 or newer:

```powershell
php tests/install-controller.php
```

They exercise the current installation controller and shared form layout with synthetic provisioning dependencies. The **Installer checks** workflow is configured to run this suite and dependency syntax checks on PHP 8.2, 8.3, and 8.4.

The current study-controller checks can also be run without a database:

```powershell
php -d output_buffering=0 tests/study-controller.php
```

These checks cover lifecycle and POST/deck request flow using synthetic collaborators. They do not replace database or HTTP integration tests. See [docs/STUDY_CONTROLLER_CHECKS.md](docs/STUDY_CONTROLLER_CHECKS.md) for the December 2 evidence and limitations.

### Additional test commands

The broader database and HTTP test runners described below may not be present in the current main source. Check the current checkout and `docs/VERIFICATION.md` before relying on them.

When those runners are available, the dependency-free scheduler, database, model, analytics, and security-helper tests can be invoked with:

```powershell
php tests/run.php
php tests/http.php
```

The tests use MySQL/MariaDB and require the database server to be running. Configure a test administrator that is permitted to create and drop isolated test databases and temporary database accounts:

```powershell
$env:BRAINLOOP_TEST_DB_HOST = "127.0.0.1"
$env:BRAINLOOP_TEST_DB_PORT = "3306"
$env:BRAINLOOP_TEST_DB_USER = "root"
# Set this only when the test administrator has a password.
$env:BRAINLOOP_TEST_DB_PASSWORD = "YOUR_TEST_ADMIN_PASSWORD"
php tests/run.php
php tests/http.php
php tests/http.php --subdirectory
```

The MySQL tests create randomly named `brainloop_test_...` databases and scoped test users, then remove only the resources they created. They do not use the configured `brainloop` application database. The test administrator needs permission to create and drop test databases and users; the normal application account does not.

The HTTP suite starts and stops its own localhost PHP server and requires CLI `proc_open`, `allow_url_fopen`, and DOM. The `--subdirectory` option exercises the same forms and study workflow through the root entry point mounted at `/BrainLoop/`, including path-aware links and redirects. A nonzero exit code indicates failure.

To run only deterministic scheduling, input/output, and URL unit checks without a database, use:

```powershell
php tests/run.php --unit-only
```

A passing unit-only run means only that the selected unit checks passed; it does not mean database or HTTP integration tests passed.

For an optional test against real XAMPP Apache and MySQL, start both services first and run the following **when `tests/apache-copy.php` is available**:

```powershell
php tests/apache-copy.php
```

This test creates a disposable project copy under XAMPP `htdocs`, exercises browser-based database setup and the study workflow over HTTP, then removes the copy, test database, and generated test user. It is designed to preserve existing installed data. The default XAMPP path is `C:\xampp`; override it with `BRAINLOOP_TEST_XAMPP_PATH` when needed. The test uses `BRAINLOOP_TEST_DB_USER`, `BRAINLOOP_TEST_DB_PASSWORD`, and `BRAINLOOP_TEST_DB_PORT` for local database administrator settings. It requires a running XAMPP Apache/MySQL installation and is not part of GitHub CI.

To lint the PHP source files from PowerShell:

```powershell
php -l index.php
if ($LASTEXITCODE -ne 0) { throw "Root entry point syntax check failed." }

Get-ChildItem app, public, scripts, tests -Recurse -Filter *.php | ForEach-Object {
    php -l $_.FullName
    if ($LASTEXITCODE -ne 0) { throw "PHP syntax check failed: $($_.FullName)" }
}
```

The GitHub Actions workflow is configured to check extensions, PHP syntax, and MySQL/MariaDB tests on PHP 8.2, 8.3, and 8.4, at both the hostname root and a mounted `/BrainLoop/` path using an isolated MariaDB service. Check the actual workflow run for its result. See [docs/TESTING.md](docs/TESTING.md) for functional and responsive QA and screenshot instructions. Local interface screenshots are stored in `docs/screenshots/` when included in the checkout.

## Backup, restore, and updates

Back up both the MySQL database and the private connection configuration before updating or moving an installed copy. Store backups outside `htdocs`, the public web root, and Git. Copying the source folder is **not** a database backup.

### Create a database backup

The following PowerShell example uses XAMPP's `mysqldump.exe`. The `-p` option prompts for the password instead of placing it in the command or shell history:

```powershell
$backupFolder = Join-Path $env:USERPROFILE "BrainLoopBackups"
New-Item -ItemType Directory -Path $backupFolder -Force | Out-Null
$backupFile = Join-Path $backupFolder ("brainloop-" + (Get-Date -Format "yyyyMMdd-HHmmss") + ".sql")

& "C:\xampp\mysql\bin\mysqldump.exe" `
    -h 127.0.0.1 -P 3306 -u root -p `
    --single-transaction `
    --default-character-set=utf8mb4 `
    --skip-triggers `
    brainloop "--result-file=$backupFile"

if ($LASTEXITCODE -ne 0) {
    throw "Database backup failed; keep existing backups and inspect the server log."
}
```

Use the actual database name, port, and an authorized backup account. Do not append the password to `-p` or place it in shell history. The application has no triggers or stored procedures, so this command backs up its tables and data without adding unrelated server objects.

### Verify a restore

1. Create a **new** database, such as `brainloop_restore`, in phpMyAdmin.
2. Import the SQL backup into that new database.
3. Point a separate test copy of BrainLoop at it using a scoped database account.
4. Verify login, deck and card ownership, review history, due dates, and analytics.
5. Keep the original installation unchanged until the restore has been verified.

When updating source files, preserve the installed `app/config.local.php` and private storage files. Do not replace user data with demo content. For production, enable HTTPS, restrict the application account to its own database, keep private paths inaccessible, and follow [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md).

## Optional sample flashcards

To add sample content, first register an account through the website. Then run the script with the same database configuration and the email address of that existing account:

```powershell
php scripts/seed-demo.php your-existing-account@example.com
```

The script adds five clearly labeled **Sample** decks: Computer Science, Mathematics, Biology, English Vocabulary, and General Knowledge. It creates 15 factual flashcards with immediately due schedules. It does not create an account, password, or review history. Running it again skips sample decks with the same titles. You can edit or delete these decks like your other decks.

## Troubleshooting

Run the read-only diagnostic from the project folder:

```powershell
php scripts/diagnose.php
```

It reports PHP/PDO availability, the database server version, UTC/`utf8mb4` connection settings, and whether the six required InnoDB tables exist. It does not print passwords, learning material, or user records, and it does not modify the server.

| Symptom | What to check |
| --- | --- |
| MySQL is stopped or the connection fails | Start **MySQL** in XAMPP. Check its log if the service stops immediately. Verify the configured host, database account, password, and port. |
| `could not find driver` or PDO MySQL is missing | Enable `extension=pdo_mysql` in the PHP configuration used by Apache, restart Apache, and verify the CLI configuration with `php --ini` and `php -m`. |
| Apache cannot start or port 80 is occupied | Check the XAMPP Apache log and identify the service using that port. If Apache is intentionally configured for port 8080, open `http://localhost:8080/BrainLoop/`. Do not stop unrelated services without identifying them. |
| MySQL uses a different port | Set the actual port in first-run setup or `app/config.local.php`. Apache's web-server port and MySQL's database port are separate. |
| HTTP 403 | Keep the project-root `.htaccess` file and enable Apache `mod_rewrite` and overrides. Open `/BrainLoop/`, not a private path such as `/BrainLoop/app/` or `/BrainLoop/public/`. Private paths should remain blocked. |
| HTTP 404 or broken links/assets | Confirm `C:\xampp\htdocs\BrainLoop\index.php` exists and that the folder is not nested twice. Use the actual folder name in the URL. BrainLoop detects its application path automatically. |
| HTTP 500 | Check the XAMPP Apache/PHP logs privately and run `scripts/diagnose.php`. Verify that MySQL is running, credentials are valid, all six tables exist, and the database version is supported. Do not publish credentials or complete private logs. |
| Setup appears again after copying | The copied installation needs its own private configuration. Preserve `app/config.local.php` when updating the same installation; a fresh source archive intentionally contains no real database password. |

If MySQL logs report storage-engine or checksum corruption, preserve a backup and ask a database administrator to investigate. The application installer cannot repair MySQL system tables. Deleting the MySQL data directory can destroy existing databases.

## Project structure

```text
BrainLoop/
├── index.php                # XAMPP /BrainLoop/ entry point
├── .htaccess                # Subdirectory routing and private-path protection
├── public/                  # Public assets and optional document root
│   ├── index.php            # Front controller and route dispatch
│   ├── router.php            # PHP development-server router
│   ├── .htaccess             # Apache front-controller rewrites
│   └── assets/               # Local CSS and original SVG assets
├── app/
│   ├── bootstrap.php         # Autoloading, sessions, and response safeguards
│   ├── config.php            # Environment-backed configuration
│   ├── core/                 # Database connection and shared helpers
│   ├── controllers/          # Request validation and page actions
│   ├── models/               # Prepared SQL, ownership checks, and analytics
│   ├── services/             # Deterministic review scheduling
│   └── views/                # Shared layout, partials, and page templates
├── storage/                  # Private local files; ignored by Git
├── database/                 # MySQL schema definition
├── scripts/                  # Setup and optional sample content
├── tests/                    # PHP test runners
├── docs/                     # Scheduling, deployment, and manual QA
├── .github/workflows/ci.yml  # GitHub Actions workflow
├── .env.example               # Environment-variable reference; not auto-loaded
├── CONTRIBUTING.md
├── SECURITY.md
└── LICENSE
```

Application data access is kept out of view templates. The `Store` model applies ownership predicates and database transactions. The scheduling service has no HTTP or database dependencies.

## Deployment and security

For the XAMPP `/BrainLoop/` layout, keep the supplied root `.htaccess` file enabled. It routes application requests and blocks private application, configuration, and storage paths.

For a dedicated production host:

- Prefer setting the document root to `public/`, keeping private source files outside the web root.
- Use HTTPS and secure session-cookie settings behind trusted HTTPS termination.
- Give the application database account access only to its own database.
- Disable public PHP error display and configure private production error logging.
- Keep PHP and the database server on maintained security releases.
- Use Apache with `mod_rewrite` and the supplied `public/.htaccess`, or configure Nginx to send application routes to `public/index.php`.

Security safeguards include password hashing, login throttling, session regeneration, HttpOnly/SameSite cookies, CSRF tokens, prepared SQL statements, output escaping, ownership checks, POST-only mutation, and duplicate-review prevention. See [SECURITY.md](SECURITY.md) for responsible vulnerability reporting and [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md) for server configuration, database privileges, backups, HTTPS termination, and portability limitations.

BrainLoop does not currently provide email delivery, email verification, or password-reset emails.

## Documentation

The project documentation includes implementation details and materials prepared for the December 2026 class presentation and submission.

The planned project timeline runs from **15 September to 8 December 2026**. The presentation and submission date is **8 December 2026**. These dates describe the plan; they are not a completed activity log.

- [Detailed project report (PDF)](docs/BrainLoop_Project_Report.pdf) · [Editable report source](docs/PROJECT_REPORT.md) — requirements, use cases, architecture, MySQL data dictionary, workflows, security, testing, traceability, risks, installation, and presentation plan.
- [Project plan](docs/PROJECT_PLAN.md) — timeline, milestones, rehearsal week, and presentation date.
- [Team contributions](docs/TEAM_CONTRIBUTIONS.md) — contribution areas confirmed by the team.
- [Lecture mapping](docs/LECTURE_MAPPING.md) — implementation and plan references to the nine supplied lecture PDFs.
- [Verification record](docs/VERIFICATION.md) — dated test results and environment limitations.
- [MySQL recovery note](docs/MYSQL_RECOVERY_NOTE.md) — local database recovery guidance.
- [Testing guide](docs/TESTING.md) — functional, responsive, and screenshot QA.
- [Scheduling details](docs/SCHEDULING.md) — review intervals, rules, and examples.
- [Deployment guide](docs/DEPLOYMENT.md) — XAMPP, Apache/Nginx, HTTPS, and hosting guidance.

These internal project documents are opened from the project folder. Apache deliberately blocks `/docs/` requests so that internal documentation is not served as part of the public website.

## Publish to GitHub

Create an empty repository in your GitHub account, then run the following commands from the BrainLoop project folder. Review the staged files before committing; database files, credentials, logs, sessions, local tools, and environment files must remain excluded.

```powershell
cd "C:\path\to\BrainLoop"
git init
git add .
git status --short
git commit -m "Build BrainLoop PHP flashcard application"
git branch -M main
```

Copy the remote URL from the repository you created and use it in place of `YOUR_REPOSITORY_URL`:

```powershell
git remote add origin YOUR_REPOSITORY_URL
git push -u origin main
```

No repository URL is assumed, and these commands do not create a remote repository automatically. GitHub hosts the source code and collaboration workflow; **GitHub Pages cannot execute PHP**. Running BrainLoop requires PHP-capable hosting. No public deployment URL is claimed by this repository.

## Project team

| Team member | Role | Contribution area |
| --- | --- | --- |
| **SHRESTHA UTTAM** | Team Leader | Project leadership, backend integration, GitHub, and documentation |
| **THAPA MANISHA** | Team Member | CSS and visual design |
| **B K SURAJ** | Team Member | Frontend implementation |
| **KHAND THAKURI SHRADDHA** | Team Member | Testing |

Student IDs are intentionally not listed in this public README. The team's mission is **to make studying more structured, engaging, and consistent through accessible learning tools**.

## License

Released under the [MIT License](LICENSE). Contributions are welcome; please read [CONTRIBUTING.md](CONTRIBUTING.md) before submitting changes.
