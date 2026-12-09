# Find your cards on the right installation

If BrainLoop shows fewer cards than you expect, first check the website, account and current view. A study question or a filtered list can show only part of the collection.

## Check the website and account

1. Compare the address with the bookmark you used when creating or importing the cards. Check the hostname, port and installation folder. For example, `http://localhost/BrainLoop/` and `http://127.0.0.1:8000/` are different addresses; they may connect to the same database or to separate ones.
2. Open **Account settings** and check the signed-in profile without submitting changes. The shared sample account and a personal account have separate collections.
3. Open **My decks**. Select **Clear filters** if it is visible, or clear the search, choose **All subjects**, and select **Filter decks**. Then check the card count on each deck.
4. Open the intended deck and clear its card search if one is active. This checks the saved collection before starting a study session.

Your cards and review history belong to an account in the website's configured MySQL database. A separate installation can have the same email address with a different collection. Signing in with that email does not synchronize the two installations. Changing browsers may require signing in again; it does not move the database.

`localhost` and `127.0.0.1` refer to the computer where the browser is running. Opening a localhost bookmark on another computer does not open the first computer's BrainLoop database. A hosted website uses the database selected by that website's operator.

## Read the count for the current view

| Where you are | What you are seeing |
| --- | --- |
| **My decks**, with no filters | The signed-in account's deck collection and each deck's saved card count. |
| A deck with a card-search term | Matching questions or answers in that deck. Clear the search to see its other cards. |
| **Flashcards** / **Scheduled reviews** | The due-review count covers only cards currently due. Practice flashcards can include cards scheduled for later. |
| An active flashcard or Learn session | One current question at a time from the session's selected cards. One visible question does not mean the account contains only one card. |
| **Progress** and Learn results | Saved study activity. Importing cards does not create completed reviews or Learn sessions. |

## Keep transfers separate from troubleshooting

For a deliberate content transfer, use **Export CSV** on the original deck and **Import CSV** on a deck in the intended destination account. CSV contains questions, answers and explanations; it does not transfer account access, scheduled due dates, review history or Learn results. Import each file once and verify the destination count: importing the same file again appends more cards and can create duplicates. See the [optional study-pack import guidance](study-decks/README.md#add-to-your-own-workspace).

A source-code copy or GitHub commit does not copy the live MySQL database. The starter `database/brainloop.sql` file contains sample content, not a backup of your personal workspace. For a full installation move, have the operator follow the [backup and restore guidance](../README.md#back-up-upgrade-and-move-data) before changing database settings or replacing data.

## If setup appears unexpectedly

An unexpected setup page does not establish that the previous database was deleted. Ask the operator to confirm that the intended database server is available and the website still selects it before running setup or importing starter data. Keep the existing source, private settings and database backup available for recovery.

For help, describe which page you opened, the website hostname/port/installation folder and the expected versus visible deck/card counts through the maintainer's private support route. Omit query strings and tokens. Do not publish passwords, private configuration, account emails, exported personal cards or session/CSRF tokens. See the [security reporting notes](../SECURITY.md#reporting-a-problem).
