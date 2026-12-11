# BrainLoop

**Learn smarter. Remember longer.**

BrainLoop is a flashcard website we built for our Software Engineering course. You create private decks, practice with guided Learn or a Quick review, and review flashcards when they are due. It runs on XAMPP (Apache and PHP 8.2) with a separate, genuine Oracle MySQL Community Server 8.4. Pages are HTML and CSS rendered by PHP. There is no JavaScript, and you do not need Node.js or Composer.

Checked on this PC on 4 December 2026: Windows 11, XAMPP Apache 2.4.58, PHP 8.2.12, MySQL Community Server 8.4.13 and (optional) phpMyAdmin 5.2.1.

**Contents:** [Problem](#the-problem-we-wanted-to-solve) · [Objectives](#objectives) · [Features](#features) · [Technologies](#technologies) · [Project structure](#project-structure) · [Architecture](#architecture) · [Database structure](#database-structure) · [Quick start](#quick-start-on-this-pc) · [Installation](#set-up-on-another-windows-pc) · [Usage](#choose-how-to-study) · [Testing and results](#development-checks) · [Limitations](#known-limitations) · [Future improvements](#future-improvements) · [Conclusion](#conclusion) · [References](#references)

## The problem we wanted to solve

Students often keep revision notes in many places: notebooks, documents and files on different devices. The easiest habit is to reread the answer, which feels like studying but does not test memory. It is also hard to know which material needs another try. BrainLoop keeps the cards in private decks, hides the answer until the learner tries to recall it, and shows what is due or still unfinished.

## Objectives

- Give every learner an account and a private workspace.
- Let learners create, edit, search, import, export and delete decks and flashcards.
- Ask for recall before showing the answer.
- Offer guided Learn, a one-pass Quick review, scheduled due reviews and free practice, with clear rules for each.
- Save due dates, ratings and Learn results in MySQL, and show honest progress from those records.
- Run locally by copying one folder into XAMPP, with no JavaScript, framework or build step.

## Features

- **Accounts:** register, log in, change name, email or password, and log out.
- **Decks and cards:** create, edit and delete decks and cards; search decks and cards; import a CSV file (up to 1 MB and 500 cards) and export a deck as CSV.
- **Learn:** mixed multiple-choice and typed questions; missed cards come back; a card is "learned this session" after two correct answers, one of them typed.
- **Quick review:** one try per card with honest correct and missed results.
- **Due flashcards:** reveal the answer, rate Again, Hard, Good or Easy, and see when the card will come back. The scheduler sets the next due date.
- **Practice flashcards:** rate any card at any time without moving its due date.
- **Dashboard and Progress:** due counts, streaks, daily activity, rating distribution and deck progress.
- **Setup and samples:** a first-time setup page (only from this PC) and a sample account with three decks of ten cards.
- **Interface:** the same six navigation labels on computer and phone, visible keyboard focus and no JavaScript.

## Technologies

| Part | Technology |
| --- | --- |
| Pages | HTML5 and CSS3, rendered by PHP templates (no JavaScript) |
| Server code | PHP 8.2 with PDO, sessions, `password_hash()` and CSV functions |
| Web server | Apache HTTP Server 2.4 from XAMPP, with `.htaccess` rewrite rules |
| Database | Oracle MySQL Community Server 8.4 (InnoDB tables, utf8mb4) |
| Tools | phpMyAdmin (optional), PowerShell launcher scripts, plain PHP test scripts |

## Project structure

```text
BrainLoop/
├── index.php             Entry point: finds the base path, then loads public/index.php
├── .htaccess             Blocks private folders, serves /assets, sends other requests to index.php
├── START_LOCAL.cmd       Starts MySQL and Apache, then opens the website
├── app/
│   ├── bootstrap.php     Settings, class autoloader, session and security headers
│   ├── config.php        Database defaults (config.local.php or BRAINLOOP_DB_* can override them)
│   ├── controllers/      Auth, Deck, Study, Learn, Page and Install controllers
│   ├── core/             Database connection, helper functions and URL functions
│   ├── models/           Store.php and the LearnStore trait: all learner-data SQL
│   ├── services/         Scheduler, LearnSession, setup and sample content
│   └── views/            One layout, 26 page templates and shared partials
├── public/
│   ├── index.php         Front controller: method and CSRF checks, then routing
│   └── assets/           css/ (five style sheets), icons/ and images/
├── database/             schema.mysql.sql (tables) and brainloop.sql (import with sample content)
├── scripts/              Launcher, MySQL installer, setup and diagnostic scripts
├── tests/                Seven test scripts (nine suite runs) and a database sandbox helper
├── docs/                 Report, presentation, UML diagrams, guides and screenshots
└── storage/              Private folder; the setup page keeps its install.lock file here
```

## Architecture

BrainLoop is a layered, server-rendered client-server application with an MVC-inspired structure:

1. The **browser** sends normal HTML forms and links.
2. **Apache** and the root `.htaccess` file block private folders, serve `/assets` files directly and send every other request to `index.php`.
3. The **front controller** (`public/index.php`) allows only GET, POST and HEAD, checks the CSRF token on every POST, and calls a controller method for the path.
4. **Controllers** handle the request, use the **services** for rules (`Scheduler`, `LearnSession`) and the **Store** for data, then render a view or answer with a 303 redirect.
5. The **Store** and its `LearnStore` trait run every learner-data query as a PDO prepared statement against **MySQL**. Only the setup code and the schema step run their own SQL.
6. **Views** escape all output with `e()` before it reaches the browser.

The report explains the four architectural views and the patterns in section 5, and [docs/uml](docs/uml) has the diagrams.

## Database structure

| Table | What it stores |
| --- | --- |
| users | Accounts: name, unique email and password hash |
| decks | Decks owned by a user |
| flashcards | Question, answer and optional explanation of each card in a deck |
| card_progress | One schedule row per card: state, due date, interval and ease factor |
| review_history | Every due or practice rating, with a unique submission key |
| login_attempts | Hashed email and IP identifiers for sign-in limits (no foreign keys) |
| learn_sessions | Learn and Quick review sessions with their totals and revision number |
| learn_session_items | One row per card in a Learn or Quick review session |

Foreign keys use `ON DELETE CASCADE` for owned data. Two use `ON DELETE SET NULL` (a session's deck and an item's card), so saved Learn results stay after a deck or card is deleted. CHECK constraints and unique keys protect the values. The full data dictionary is in Appendix B of the [project report](docs/PROJECT_REPORT.md), and the ER diagram is [docs/uml/database-erd.svg](docs/uml/database-erd.svg).

## Quick start on this PC

Everything is already installed here: XAMPP in C:\xampp, MySQL in C:\BrainLoop-MySQL and the brainloop database.

1. Double-click **START_LOCAL.cmd** in C:\xampp\htdocs\BrainLoop. It starts MySQL and Apache if they are not running, then opens the website.
2. If no browser window opens, go to <http://localhost/BrainLoop/index.php>.
3. Sign in with the sample account below, or register your own account.

The BrainLoop MySQL server runs as a background program, not a Windows service. After restarting Windows, run START_LOCAL.cmd again.

We edit a working copy on the Desktop and keep it synchronized with the served copy in C:\xampp\htdocs\BrainLoop (we compare the file lists and SHA-256 hashes). Apache serves only the htdocs copy. Both copies use the same MySQL database.

## Sample account

| Website login | Value |
| --- | --- |
| Email address | **demo@brainloop.local** |
| Password | **BrainLoop123!** |

The account has three decks with ten cards each:

- **Korean Basics:** greetings and basic vocabulary, with meanings and short explanations.
- **General Knowledge:** simple facts about the world, science and everyday life.
- **Computer Basics:** beginner questions about computers, the web and databases.

All 30 cards start as new cards that are due now. There is no review or Learn history until somebody studies them. Use your own registered account for private material; anyone with these credentials can open the sample account on this installation.

## Two different logins

BrainLoop uses two separate logins. Changing one does not change the other.

| | Website login | Local database login |
| --- | --- | --- |
| Who uses it | People signing in to BrainLoop | BrainLoop's PHP code, the setup form, phpMyAdmin and MySQL Workbench |
| Username | demo@brainloop.local or your registered email | root |
| Password | BrainLoop123! or your own password | blank (leave the field empty) |
| Stored in | The users table, as a password hash | The MySQL server's own accounts |

Do not type the website password into the setup form or phpMyAdmin, and do not use root to sign in to the website.

**Why a blank database password is acceptable here, and only here.** The MySQL server that START_LOCAL.cmd installs listens on 127.0.0.1 (loopback) only, so other computers on the network cannot reach port 3306. Programs on this PC can still log in as root, so we use this setup only on a personal class computer. A shared computer or any network-reachable server needs a root password, a restricted database user for BrainLoop and HTTPS. See [deployment notes](docs/DEPLOYMENT.md).

## Set up on another Windows PC

### 1. Install XAMPP

Install XAMPP with PHP 8.2 or newer in **C:\xampp** (the default folder). BrainLoop uses XAMPP's Apache and PHP. phpMyAdmin is optional. Do not use XAMPP's database module for BrainLoop (see step 3).

### 2. Copy the BrainLoop folder

Copy the whole **BrainLoop** folder directly into **C:\xampp\htdocs**, including the .htaccess files. Check that this file exists:

    C:\xampp\htdocs\BrainLoop\index.php

Extracting a ZIP often creates a nested folder such as C:\xampp\htdocs\BrainLoop\BrainLoop\index.php. If you see that, move the inner folder up so there is only one BrainLoop level.

### 3. Start Apache and MySQL

Double-click **C:\xampp\htdocs\BrainLoop\START_LOCAL.cmd**. It runs scripts\start-local.ps1, which:

1. Uses an existing MySQL server if one is already running on 127.0.0.1:3306. It must be genuine MySQL 8.0.16 or newer.
2. Otherwise, the first time only, downloads the official MySQL Community Server 8.4.13 ZIP from dev.mysql.com (about 270 MB) and checks its MD5 checksum. It unpacks the server into **C:\BrainLoop-MySQL** and initializes a new data folder with a blank root password. The server is bound to 127.0.0.1, port 3306.
3. Starts that MySQL server in the background.
4. Adds a **BrainLoop MySQL** connection to XAMPP's phpMyAdmin, if phpMyAdmin is installed. The previous phpMyAdmin settings are backed up in C:\BrainLoop-MySQL first.
5. Starts XAMPP Apache on port 80 if nothing is listening there yet.
6. Checks that <http://localhost/BrainLoop/index.php> loads, then opens it in your browser.

Only the first run needs internet access. The website itself does not. If a step fails, the window stays open with a message, and servers that were already running are left unchanged. MySQL may need the Microsoft Visual C++ 2019/2022 x64 runtime on a fresh Windows installation.

> **Do not press Start next to "MySQL" in the XAMPP Control Panel.** XAMPP bundles MariaDB, not Oracle MySQL, and it also uses port 3306. Only one server can use that port, and BrainLoop refuses to run on MariaDB. If you start Apache by hand, use only the **Apache** button.

The MySQL items above (1 to 3) use the default connection: root, blank password, port 3306. If app\config.local.php points to another server (step 5), the launcher does not install or start MySQL. It only checks that server, then starts Apache.

### 4. Create the database

Choose one method. Both create the same database, eight tables and sample content.

**Method A: browser setup (simplest)**

On a fresh PC, START_LOCAL.cmd opens the setup page, **Set up your study workspace**. The page only opens from this computer. Keep the default values and select **Set up BrainLoop**:

| Setup field | Value |
| --- | --- |
| Database host | 127.0.0.1 |
| MySQL port | 3306 |
| Database name | brainloop |
| MySQL username | root |
| MySQL password | leave blank |

Setup creates the database, the eight tables and the sample account with its three decks. With these default values it does not need a settings file.

**Method B: import database\brainloop.sql**

Use this instead of the setup form if you prefer phpMyAdmin or MySQL Workbench.

- **phpMyAdmin:** open <http://localhost/phpmyadmin/>. If a server list appears, choose **BrainLoop MySQL**. Select **Import**, choose C:\xampp\htdocs\BrainLoop\database\brainloop.sql, then select **Import** (**Go** in older versions).
- **MySQL Workbench:** connect to 127.0.0.1, port 3306, user root, no password. Open the same file with **File > Open SQL Script** and execute it.

The file creates the brainloop database, the eight tables (users, decks, flashcards, card_progress, review_history, login_attempts, learn_sessions, learn_session_items), the sample account and three decks with ten cards each. It adds no study history. It does not create MySQL users, change any password or drop tables. Importing it again does not reset a changed sample password or duplicate the sample decks. After the import, reload the website; the setup page no longer appears.

### 5. Check the database connection settings

On a fresh installation from step 3, BrainLoop connects to 127.0.0.1:3306, database brainloop, as root with a blank password. These are the built-in defaults in app\config.php, so you do not need a settings file.

You need **app\config.local.php** only if BrainLoop should use a MySQL server that was already on the PC and uses another password, user or port. Without the file, START_LOCAL.cmd expects root with a blank password on port 3306. It stops with "Start the MySQL server selected in your connection settings" if a server on that port needs a password. You have two options:

- Start Apache from the XAMPP Control Panel and use Method A. Type the server's port, username and password into the setup form. Setup saves them in app\config.local.php for you.
- Or copy app\config.local.example.php to app\config.local.php and change the port, user and password to match your server. The example file contains:

```php
<?php
declare(strict_types=1);

// Copy to config.local.php and enter your credentials, or run setup-xampp.php.
// Environment variables take precedence. Never commit the real private file.
return [
    'env' => 'development',
    'https' => false,
    'database' => [
        'driver' => 'mysql',
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'brainloop',
        'user' => 'brainloop',
        'password' => 'ENTER_YOUR_DATABASE_PASSWORD',
    ],
];
```

When app\config.local.php exists, the browser setup page is skipped. Create the database with Method B, or run this from the BrainLoop folder (it creates the database, the tables and the sample content):

```powershell
& "C:\xampp\php\php.exe" scripts\setup.php --create-database
```

The file is private. Git ignores it and Apache blocks the app folder. Environment variables that start with BRAINLOOP_DB_ override both config files.

Before staging local work, inspect the [.gitignore](.gitignore) rules with `git check-ignore -v --no-index -- app/config.local.php storage/install.lock tests/artifacts/report.txt`. This checks path rules without opening or creating private files. Review `git diff --cached --name-only` before committing.

Ignore rules do not remove already tracked files or scan their contents for credentials. Keep personal exports and database backups outside the repository, and report suspected disclosures privately under [SECURITY.md](SECURITY.md#reporting-a-problem).

### 6. Sign in

Open <http://localhost/BrainLoop/index.php> and sign in with **demo@brainloop.local** / **BrainLoop123!**. This is the website login, not the database login. You can also select **Get started** to register your own account.

Always use the localhost address. Opening index.php from File Explorer does not run PHP.

## Choose how to study

The main navigation has **Dashboard**, **My decks**, **Learn**, **Flashcards**, **Progress** and **Search**.

| Mode | Start from | What happens | What is saved |
| --- | --- | --- | --- |
| **Learn** | Deck page: **Learn this deck**, or **Learn** in the navigation | Mixed multiple-choice and written questions. Unfinished and missed cards come back. A card counts as learned in that session after two correct answers in total, including at least one written answer. This is a session goal, not proof of long-term memory. | The session and per-card results (learn_sessions, learn_session_items) |
| **Quick review** | Deck page: **Quick review**, or **Learn** in the navigation | One accepted answer per selected card, with honest correct/missed results. It never marks cards as learned. | The same two Learn tables |
| **Due flashcards** | **Flashcards**: **Review all due cards**, or deck page: **Review due cards** | Reveal the answer, then rate your recall. The scheduler sets the card's next due date. | Rating history (review_history) and the next due date (card_progress) |
| **Practice flashcards** | Deck page: **Practice flashcards**, or **Flashcards**: **Practice all cards** | Reveal and rate any card at any time. | Rating history marked as practice; due dates stay unchanged |

Learn and Quick review write only to their own two tables. They never change card_progress or review_history, so they do not move due dates.

**Learn or Quick review**

1. Open **My decks**, choose a deck and select **Learn this deck**. You can also open **Learn** in the navigation and pick one deck or **All my decks**.
2. Choose **Learn** or **Quick review**, then **Start session**. The **Quick review** button on a deck page starts straight away.
3. Select an answer or type it, then choose **Check answer**. Read the feedback and choose **Continue**.
4. To stop, choose **Finish early**, then **Finish and see results**. Your submitted answers are saved as a partial result. Saved results are listed on the Learn page under **Your recent sessions**.

Written answers ignore letter case and extra spaces. Wording and punctuation must match the answer on the card. Multiple-choice options come from the selected deck, or from all your decks. When a set has too few different answers, Learn uses written questions instead.

**Flashcards (due review and practice)**

1. Open **Flashcards**. The page heading is **Scheduled reviews**. Choose **Review all due cards**, or pick one deck.
2. Try to recall the answer, then choose **Show answer**.
3. Rate your recall: **Again**, **Hard**, **Good** or **Easy**. In a due review, each button shows when the card comes back (for example "Next review in 10 minutes" for Again). Practice says that the card's due date will not change.
4. Choose **Finish session** to see your results. Cards you did not rate stay due.

**Progress** shows flashcard ratings. Learn and Quick review results are saved separately on the Learn page.

## Back up, upgrade and move data

The BrainLoop folder holds the code and the starter import, not your live data. Live data is in MySQL (C:\BrainLoop-MySQL\data for the launcher's server). Back up with an SQL export rather than copying the data folder.

**Back up**

- **phpMyAdmin:** select **brainloop**, then **Export**, **Quick**, **SQL** and **Export**.
- **Command line** (PowerShell, MySQL running):

```powershell
& "C:\BrainLoop-MySQL\server\bin\mysqldump.exe" -h 127.0.0.1 -P 3306 -u root --single-transaction --databases brainloop --result-file="$env:USERPROFILE\Documents\brainloop-backup.sql"
```

--single-transaction gives a consistent copy of the InnoDB tables while the site keeps running. --databases adds the CREATE DATABASE and USE statements, so the file can recreate brainloop on its own. --result-file avoids PowerShell changing the file's encoding.

Store backups outside htdocs and outside Git. A backup contains every account's email address and password hash, so keep it private.

**Upgrade to a newer BrainLoop release**

1. Back up the database and keep a copy of the old BrainLoop folder outside htdocs.
2. Replace the files in C:\xampp\htdocs\BrainLoop with the new release. Keep app\config.local.php if you have one.
3. Keep the database. Do not run the browser setup or the starter import again.
4. Open the website. BrainLoop creates any missing tables. For an older six-table installation, that means the two Learn tables (learn_sessions and learn_session_items). The change is additive: accounts, passwords, decks, cards, due dates and review history stay in place. The optional command-line migration in [DEPLOYMENT.md](docs/DEPLOYMENT.md) is also additive.

**Move to another PC**

1. On the old PC, make a backup as above.
2. On the new PC, follow setup steps 1 to 3. Do not submit the setup page and do not import brainloop.sql.
3. Import your backup with phpMyAdmin (**Import**) or MySQL Workbench. A mysqldump file with --databases creates brainloop itself. For a phpMyAdmin Quick export, first create an empty database named brainloop (utf8mb4_unicode_ci), select it, then import.
4. Reload the website and sign in with your existing account.

Importing a backup into a server that already has a brainloop database can replace its tables. Back up the destination first.

## Troubleshooting

| Problem | What to check |
| --- | --- |
| START_LOCAL.cmd asks you to copy the complete folder, or the browser shows a file list or Not Found | The folder is probably nested (C:\xampp\htdocs\BrainLoop\BrainLoop). Move the inner folder up so C:\xampp\htdocs\BrainLoop\index.php exists. |
| Browser cannot connect | Start Apache. If it uses port 8080, open http://localhost:8080/BrainLoop/index.php. |
| Apache cannot use port 80 | Another program is listening on port 80. Find it with `Get-NetTCPConnection -LocalPort 80 -State Listen`, then `Get-Process -Id <OwningProcess>`. Stop that program, or change Apache's Listen port in C:\xampp\apache\conf\httpd.conf. The launcher only checks port 80, so with another port start Apache from the XAMPP Control Panel and open the address yourself. |
| MySQL cannot start | Check which program owns port 3306 (`Get-NetTCPConnection -LocalPort 3306 -State Listen`) before changing anything. Two servers cannot use the same port. Read C:\BrainLoop-MySQL\mysql-error.log. |
| MariaDB started instead of MySQL (the launcher warns about the XAMPP database button, or setup says BrainLoop "requires a genuine MySQL server") | Stop MySQL in the XAMPP Control Panel (it is MariaDB), then run START_LOCAL.cmd again. |
| MySQL reports a missing runtime | Install the Microsoft Visual C++ 2019/2022 x64 runtime from Microsoft and retry. |
| Page titled "Something needs attention" (error 500) | BrainLoop could not reach MySQL; usually it is not running. Run START_LOCAL.cmd, then reload. If you use app\config.local.php, check its port, user and password. |
| The setup page appears on a copy that was already set up | With the default settings this also means MySQL is not reachable. Run START_LOCAL.cmd and reload before submitting anything. Your data is still in MySQL. |
| Database connection fails | Start MySQL, check app\config.local.php, and confirm the SQL import completed. |
| Wrong server in phpMyAdmin | Choose the **BrainLoop MySQL** connection (MySQL Community Server, not MariaDB). |
| Pages appear without styles | Copy the complete folder, including the root .htaccess and public\assets, then refresh with Ctrl+F5. Use the localhost address, not a file path. |
| A private path returns 403 | Expected protection. Apache blocks app, database, docs, scripts, storage, tests and README over HTTP. Open documents from the folder instead. |
| Sample login does not work | Somebody may have changed its password. Importing again does not reset it. Register a separate account if needed. |
| Only one card appears, or expected decks are missing | Check the website address and signed-in account, clear deck/card filters, and distinguish a single study question or due queue from the saved collection. Follow [Find your cards on the right installation](docs/FINDING_YOUR_CARDS.md) before importing or changing setup. |
| Setup reports an unrelated database | Choose a new database name or review the existing database. BrainLoop does not change other applications' tables. |

For a read-only connection check, run this from the BrainLoop folder. It prints the PHP and server versions and checks that all eight tables exist:

```powershell
& "C:\xampp\php\php.exe" scripts\diagnose.php
```

## Development checks

Run these from the BrainLoop folder in PowerShell with MySQL running. tests/apache-copy.php also needs XAMPP Apache on port 80.

```powershell
& "C:\xampp\php\php.exe" tests/run.php
& "C:\xampp\php\php.exe" tests/demo.php
& "C:\xampp\php\php.exe" tests/http.php
& "C:\xampp\php\php.exe" tests/http.php --subdirectory
& "C:\xampp\php\php.exe" tests/apache-copy.php
& "C:\xampp\php\php.exe" tests/learn.php
& "C:\xampp\php\php.exe" tests/learn-store.php
& "C:\xampp\php\php.exe" tests/learn-http.php
& "C:\xampp\php\php.exe" tests/learn-http.php --subdirectory
```

PHP syntax check for all project files:

```powershell
Get-ChildItem -Recurse -File -Filter *.php | ForEach-Object { & "C:\xampp\php\php.exe" -l $_.FullName }
```

Final local results on 4 December 2026, after the interface refinement pass:

| Suite | Assertions passed |
| --- | --- |
| tests/run.php (model and scheduler) | 95 |
| tests/demo.php (sample content and SQL import) | 26 |
| tests/http.php (site root) | 92 |
| tests/http.php --subdirectory (mounted at /BrainLoop) | 95 |
| tests/apache-copy.php (real Apache, fresh copy) | 34 |
| tests/learn.php (Learn engine) | 45 |
| tests/learn-store.php (Learn persistence) | 28 |
| tests/learn-http.php (Learn, site root) | 39 |
| tests/learn-http.php --subdirectory (Learn, mounted) | 39 |
| **Total** | **493 passed, 0 failed** |

All 70 PHP files passed the syntax check. Before the refinement pass the same suites passed 477 assertions; the 16 new ones cover the renamed navigation, new labels and feedback messages. Browser checks are recorded separately in [VERIFICATION.md](docs/VERIFICATION.md). We do not claim a formal accessibility audit, a usability study, load testing or a hosted CI run of this full gate.

Each suite creates and removes its own temporary MySQL schema and account, so the normal brainloop database is not used. The Apache suite also creates and removes a temporary folder in htdocs. The test administrator defaults to root with a blank password on 127.0.0.1:3306. For another development server, set BRAINLOOP_TEST_DB_HOST, BRAINLOOP_TEST_DB_PORT, BRAINLOOP_TEST_DB_USER and, if needed, BRAINLOOP_TEST_DB_PASSWORD, for example `$env:BRAINLOOP_TEST_DB_PORT = "3307"`. The Apache suite always connects to 127.0.0.1 and reads BRAINLOOP_TEST_XAMPP_PATH if XAMPP is not in C:\xampp. `tests/run.php --unit-only`, `tests/demo.php --unit-only` and `tests/learn.php --unit-only` run only the checks that need no database; they do not replace the full suites.

## Project documentation

Open these from the folder. Apache blocks the docs folder over HTTP.

- [Project report (PDF)](docs/BrainLoop_Project_Report.pdf) and its [Markdown source](docs/PROJECT_REPORT.md)
- [Concise project documentation (PDF)](docs/BrainLoop_Project_Documentation_Concise.pdf) and its [Markdown source](docs/PROJECT_DOCUMENTATION_CONCISE.md): the professor's template answered briefly, section by section
- [Presentation V2 (PowerPoint)](docs/Presentation_V2.pptx) and [PDF copy](docs/Presentation_V2.pdf): 22 slides for the planned 8 December 2026 presentation, 20 minutes, five minutes per member
- [Speaker notes (PDF)](docs/Presentation_V2_Speaker_Notes.pdf): one page per slide with what to say, key points, transitions and timings
- [Possible questions and answers (PDF)](docs/Professor_Possible_QnA.pdf): 66 likely questions with answers checked against the code
- [Presentation guide](docs/PRESENTATION_GUIDE.md): speakers, timings and the Learn demo
- [UML diagram gallery](docs/UML_DIAGRAMS.html): 13 diagrams from docs/uml
- [Professor's template alignment](docs/PROFESSOR_ALIGNMENT.md): the eight required sections
- [Team contributions](docs/TEAM_CONTRIBUTIONS.md)
- [Testing guide](docs/TESTING.md) and [verification record](docs/VERIFICATION.md)
- [Deployment notes](docs/DEPLOYMENT.md)
- [Engineering handoff](docs/ENGINEERING_HANDOFF.md): architecture, licenses and maintenance
- [Lecture mapping](docs/LECTURE_MAPPING.md)
- [Planned schedule](docs/PROJECT_PLAN.md): 15 September to 8 December 2026
- [GitHub evidence](docs/GITHUB_EVIDENCE.md): an older public snapshot verified on 2 December 2026. The public repository was not updated in the 4 December pass.

## Known limitations

- BrainLoop is a local, single-PC installation. The MySQL root account has a blank password, which is acceptable only because the server listens on 127.0.0.1 (see [Two different logins](#two-different-logins)).
- The application sends no email, so there is no password reset or email verification. Learners cannot delete their own account from the settings page.
- There is no deck sharing, no paging for very long deck lists (search shows at most 100 cards) and no mobile app.
- Typed Learn answers must match the card apart from letter case and spaces; other wordings are not accepted.
- Streak days are counted in UTC, and the schema check runs on every request.
- We have not done load testing, a usability study with learners or a formal accessibility audit.

## Future improvements

- Hosting with HTTPS, a restricted database user and protected backups ([deployment notes](docs/DEPLOYMENT.md)).
- Password reset by email, email verification and account deletion.
- Accepted alternative answers for typed questions, and a time zone per learner for streaks.
- Paging or index changes, but only after measuring a stated dataset.
- A failing check recorded before each defect fix, and the full test gate in hosted CI.

## Conclusion

BrainLoop gives a learner one private place for revision cards and four clear ways to practise them. It stays inside the HTML, CSS, PHP and MySQL stack of our course, keeps the method and CSRF checks in one entry point and all learner-data SQL in one model layer, and is backed by 493 passing automated checks from 4 December 2026. The limitations above are the honest edges of a local class project, and the future improvements are the next steps if it were hosted for real users.

## References

- Software Engineering Project Documentation template, course 502098-002/3, Department of Intelligence Computing (the structure of our report).
- Course lecture handouts L01-L09, based on I. Sommerville, *Software Engineering*, 10th edition, Pearson, 2016 (mapped in [LECTURE_MAPPING.md](docs/LECTURE_MAPPING.md) and Appendix E of the report).
- PHP Manual: PDO, sessions and password hashing, <https://www.php.net/manual/>.
- MySQL 8.4 Reference Manual, <https://dev.mysql.com/doc/refman/8.4/en/>.
- Apache HTTP Server 2.4 documentation (mod_rewrite), <https://httpd.apache.org/docs/2.4/>.

## Our team

Software Engineering – 502098-002/3, Professor Hamdi Ahmed, Department of Intelligence Computing. Roles follow our final handoff allocation of 3 December 2026. The presentation and submission on 8 December 2026 are planned.

| Role | Student Name | Student ID | Industry Equivalent Responsibility |
| --- | --- | --- | --- |
| Product Owner / Analyst | THAPA MANISHA | 20244114 | Requirements elicitation, user stories, stakeholder communication |
| ScrumMaster / Developer | B K SURAJ | 20244108 | Agile process management, unblocking team, backend coding |
| Lead Architect / Developer | SHRESTHA UTTAM | 20244110 | Architectural views, pattern selection, database design |
| QA Lead / Developer | KHAND THAKURI SHRADDHA | 20244122 | Test-first development, configuration management, CI/CD pipeline |

Uttam is our team leader. Our main contribution areas: Uttam mainly backend, MySQL, integration, GitHub and documentation, while taking part across the project; Manisha mainly CSS, visual design and responsive layouts; Suraj mainly frontend templates, forms and navigation; Shraddha mainly testing, validation and regression checks. See [team contributions](docs/TEAM_CONTRIBUTIONS.md).

BrainLoop uses the [MIT License](LICENSE).
