# Security notes

BrainLoop is a local student project. Learner passwords are stored as hashes. PHP checks login sessions, CSRF tokens and resource ownership; SQL uses prepared statements. Due-review and practice ratings use a transaction, a lock on the card's progress row and a unique submission key, so a repeated form does not give duplicate credit. Learn and Quick review answers are saved in a transaction with a row lock and a revision check, so a stale or repeated answer earns no extra credit.

## Local sample setup

The documented root login with an empty database password is for the local MySQL instance listening on 127.0.0.1. The website's published sample account is demo@brainloop.local / BrainLoop123!. These are two separate logins: the sample account signs in to the BrainLoop website, and the root login is only for the local database server. Anyone using the sample account on that computer shares its sample decks and progress. Use a personal registered account for private material.

The launcher does not remove existing server passwords or replace existing data directories. Private settings and backups should stay out of Git. Source copies should not contain somebody's exported learning data.

## Public hosting

Before public hosting, use a restricted database account with a private password, enable HTTPS, keep PHP and MySQL updated, review the privacy policy and disable or restrict the sample account. Set the document root to public/ where possible.

The htdocs layout depends on the supplied root .htaccess to protect app, database, scripts, storage, tests and internal documents. Keep those rules and directory listing protection enabled. Session cookies use HttpOnly and SameSite; HTTPS enables Secure cookies.

No emailed password recovery or external authentication is implemented. No independent security audit is claimed.

## Reporting a problem

Report an issue privately to the project maintainer using a contact route provided by the actual repository owner. Include the affected page, reproduction with test accounts, expected result and observed result. Keep passwords, hashes, CSRF/session tokens and personal study data out of public issues.
