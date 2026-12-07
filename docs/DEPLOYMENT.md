# Running BrainLoop

## Local class setup

We use XAMPP for Apache and PHP, with MySQL Community Server for the database. The complete setup is in [README](../README.md). Copy the folder to C:\xampp\htdocs\BrainLoop and run START_LOCAL.cmd. The launcher prepares or starts the separate MySQL instance at C:\BrainLoop-MySQL, starts Apache if needed, and opens the website.

Local connection settings are 127.0.0.1, port 3306, database brainloop, user root and a blank database password. The server listens on loopback. The website opens at http://localhost/BrainLoop/index.php, and its sample login is demo@brainloop.local / BrainLoop123!. These are two different logins: the database login is used by PHP and phpMyAdmin, and the sample login is typed into the website.

For manual installation, import database/brainloop.sql through phpMyAdmin or MySQL Workbench. For browser installation, use the setup screen. Both methods create eight tables and the same three sample decks. Existing passwords and deck edits are preserved when starter data is imported again.

MySQL stores its live data outside the project folder. Copying the PHP folder does not copy existing accounts or history. Use phpMyAdmin Export and Import to transfer existing learning records.

## Local launch helpers

- START_LOCAL.cmd runs scripts/start-local.ps1.
- scripts/install-mysql.ps1 downloads the official server ZIP, checks its checksum and initializes a new local data directory. It stops rather than overwrite an existing data directory.
- scripts/check-server.php verifies the actual MySQL connection.
- scripts/configure-phpmyadmin.php adds the local MySQL connection to phpMyAdmin, preserving a backup of the previous configuration outside htdocs.
- scripts/diagnose.php checks PHP, PDO, the server version, UTC, utf8mb4 and the eight required InnoDB tables without printing learner data or credentials.

The helpers do not replace existing database server files or remove another server's password. If port 3306 is already occupied, identify the service before changing it.

## Configuration

The application reads defaults from app/config.php, optional settings from app/config.local.php and environment overrides. The environment values are:

| Variable | Local default |
| --- | --- |
| BRAINLOOP_DB_DRIVER | mysql |
| BRAINLOOP_DB_HOST | 127.0.0.1 |
| BRAINLOOP_DB_PORT | 3306 |
| BRAINLOOP_DB_NAME | brainloop |
| BRAINLOOP_DB_USER | root |
| BRAINLOOP_DB_PASSWORD | empty |
| BRAINLOOP_ENV | production unless overridden |
| BRAINLOOP_HTTPS | 0 locally |

No dotenv package is required; a .env file is not loaded automatically. MySQL 8.0.16 or newer is required. The schema uses InnoDB and utf8mb4. PHP sets connection timestamps to UTC.

## Apache paths

For htdocs, retain the root index.php and every .htaccess file. Routes, forms, redirects, cookies and assets retain the /BrainLoop installation path.

The root .htaccess refuses HTTP requests for app/, database/, docs/, scripts/, storage/, tests/ and .github/, direct public/ URLs, README.md, CONTRIBUTING.md, SECURITY.md, LICENSE and dot-files. Each of those folders also has its own .htaccess with `Require all denied`. Only the front controller and stylesheet/image files under /assets are served; every other request goes to index.php. The Apache fresh-copy test checks a sample of these private paths.

On a separate host, the preferred document root is public/. Keep other source and private settings outside that document root. Apache needs mod_rewrite and permission to use the supplied rewrite rules. The PHP development server is an optional development tool, not a public host.

## Backups

The Learn increment adds `learn_sessions` and `learn_session_items` alongside the existing six tables. Back up the full database before upgrading. Run `php scripts/setup.php` (on this PC, `& "C:\xampp\php\php.exe" scripts/setup.php`) against the intended application database to create missing tables without resetting accounts or learning content. The web entry also runs the idempotent schema migration. Keep the prior source and backup until login, decks, Learn results and the scheduled reviews under Flashcards have been verified. The original card IDs remain in Learn items if a card is deleted; the live foreign key becomes null so historical totals can be reported honestly.

Setup recognition accepts a valid earlier six-table installation and validates the new tables when present, including their column types, foreign keys and unique queue positions. The upgrade regression checks that every existing row survives additive migration; a malformed Learn table is rejected rather than treated as ready. Fresh eight-table import/setup also closes the installer correctly.

The 4 December 2026 interface refinement changed HTML templates, CSS and PHP files only. It did not change the schema, so an installation that already has the eight tables needs no database step for it; copy the updated files and keep the existing database.

Before changing data, select brainloop in phpMyAdmin and export its structure and data as SQL. Store backups outside htdocs and outside Git. To test recovery, restore into a separate database and check accounts, deck/card totals, Korean text and recorded reviews before replacing a working installation.

Keep the pre-update source and database backup until the new installation is checked. Use the starter import only for a fresh/sample setup; it is not a copy of somebody's live learning history.

## Public hosting

The password-free root login is a local classroom convenience. A public host should use a restricted application database account (only the rights the app needs on the brainloop database, not root), a private password, HTTPS, maintained PHP/MySQL versions, protected logs and backups, and an operator-reviewed privacy policy. Remove or restrict the sample account before offering a public service.

Behind HTTPS, set BRAINLOOP_HTTPS=1 (or make sure PHP sees the HTTPS server variable). The session cookie then gets the Secure flag, alongside its existing HttpOnly and SameSite=Lax settings, and the app sends a Strict-Transport-Security header.

GitHub hosts source code. GitHub Pages cannot execute PHP or host this MySQL database. No public deployment is included in this project.
