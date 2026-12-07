<?php
declare(strict_types=1);
namespace App\Controllers;

/** Decks and flashcards: list, view, create, edit, delete, CSV export and CSV import. */
final class DeckController
{
    public static function listing(): void
    {
        $user = require_user();
        $query = self::query();
        // Keep complete UTF-8 characters so valid subjects still match their stored value.
        $rawSubject = $_GET['subject'] ?? null;
        $subject = '';
        if (is_string($rawSubject) && valid_text($rawSubject, 0, PHP_INT_MAX)) {
            preg_match('/\A.{0,100}/us', $rawSubject, $match);
            $subject = $match[0] ?? '';
        }
        render('decks', [
            'title' => 'My decks',
            'decks' => store()->decks((int) $user['id'], $query, $subject),
            'subjects' => store()->subjects((int) $user['id']),
            'query' => $query,
            'subject' => $subject
        ]);
    }

    // Ownership checks: the database query only finds the deck or card if it belongs
    // to the signed-in user. Otherwise a 404 page is shown, so other users' items stay hidden.
    public static function ownedDeck(int $id): array
    {
        return store()->deck($id, (int) require_user()['id']) ?? abort_request(404, 'This deck is unavailable.');
    }

    public static function ownedCard(int $id): array
    {
        return store()->card($id, (int) require_user()['id']) ?? abort_request(404, 'This flashcard is unavailable.');
    }

    public static function detail(int $id): void
    {
        $deck = self::ownedDeck($id);
        $query = self::query();
        render('deck_detail', compact('deck', 'query') + [
            'title' => $deck['title'],
            'cards' => store()->cards($id, (int) require_user()['id'], $query)
        ]);
    }

    /** Create a new deck, or edit an existing one when $id is given. */
    public static function deckForm(?int $id = null): void
    {
        $user = require_user();
        // When editing, make sure the deck belongs to the user before showing the form.
        $deck = $id ? self::ownedDeck($id) : null;
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (['title', 'description', 'subject', 'color'] as $key) { $old[$key] = input_text($key); }
            if (!valid_text($old['title'], 1, 120)) {
                $errors['title'] = 'Give your deck a title of 1–120 characters.';
            }
            if (!valid_text($old['description'], 0, 1500)) {
                $errors['description'] = 'Keep descriptions under 1,500 characters.';
            }
            if (!valid_text($old['subject'], 0, 80)) {
                $errors['subject'] = 'Keep subjects under 80 characters.';
            }
            // Only colors listed in the config file are accepted.
            if (!isset(config()['colors'][$old['color']])) {
                $errors['color'] = 'Choose one of the available colors.';
            }
            if (!$errors) {
                if ($id) {
                    store()->updateDeck($id, (int) $user['id'], $old);
                } else {
                    $id = store()->createDeck((int) $user['id'], $old);
                }
                // $deck is still null for a new deck, so this picks the right message.
                flash($deck ? 'Deck updated.' : 'A fresh space for new knowledge. Your deck is ready.');
                redirect('/decks/' . $id);
            }
        }
        render('deck_form', compact('deck', 'old', 'errors') + [
            'title' => $deck ? 'Edit deck' : 'Create a deck',
            'colors' => config()['colors']
        ]);
    }

    public static function deleteDeck(int $id): void
    {
        $deck = self::ownedDeck($id);
        // GET shows the confirmation page. POST deletes, but only with the confirmation field.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::confirmed();
            store()->deleteDeck($id, (int) require_user()['id']);
            flash('Deck and its cards and review records deleted.');
            redirect('/decks');
        }
        render('confirm', [
            'title' => 'Delete deck',
            'heading' => 'Delete “' . $deck['title'] . '”?',
            'message' => 'This permanently removes this deck, '
                . ((int) $deck['card_count'] === 1
                    ? 'its 1 flashcard'
                    : 'all ' . (int) $deck['card_count'] . ' of its flashcards')
                . ', and their review history. Your analytics will be recalculated.',
            'action' => '/decks/' . $id . '/delete',
            'cancel' => '/decks/' . $id
        ]);
    }

    /** Add a card to deck $id, or edit card $id when $editing is true. */
    public static function cardForm(int $id, bool $editing = false): void
    {
        // When editing, check the card first, then its deck. When adding, check the deck.
        $card = $editing ? self::ownedCard($id) : null;
        $deck = self::ownedDeck($card ? (int) $card['deck_id'] : $id);
        $errors = [];
        $old = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach (['question', 'answer', 'explanation'] as $key) { $old[$key] = input_text($key); }
            $errors = self::cardErrors($old);
            if (!$errors) {
                if ($editing) {
                    store()->updateCard($id, (int) require_user()['id'], $old);
                } else {
                    store()->createCard((int) $deck['id'], (int) require_user()['id'], $old);
                }
                flash($editing ? 'Flashcard updated.' : 'Flashcard added. One more idea, ready to stick.');
                redirect('/decks/' . $deck['id']);
            }
        }
        render('card_form', compact('card', 'deck', 'errors', 'old') + [
            'title' => $editing ? 'Edit flashcard' : 'Add a flashcard'
        ]);
    }

    /** Card rules used by the card form and by CSV import. */
    private static function cardErrors(array $data): array
    {
        $errors = [];
        // Question and answer need at least 1 character; the explanation may be empty.
        // The numbers are the maximum lengths in characters.
        foreach (['question' => 2000, 'answer' => 5000, 'explanation' => 5000] as $field => $max) {
            if (!valid_text($data[$field], $field === 'explanation' ? 0 : 1, $max)) {
                $errors[$field] = ucfirst($field) . ' must be '
                    . ($field === 'explanation' ? '0' : '1') . '–' . number_format($max)
                    . ' valid UTF-8 characters.';
            }
        }
        return $errors;
    }

    public static function deleteCard(int $id): void
    {
        $card = self::ownedCard($id);
        // Same pattern as deleteDeck(): GET asks for confirmation, POST deletes.
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            self::confirmed();
            store()->deleteCard($id, (int) require_user()['id']);
            flash('Flashcard and its review records deleted.');
            redirect('/decks/' . $card['deck_id']);
        }
        render('confirm', [
            'title' => 'Delete flashcard',
            'heading' => 'Delete this flashcard?',
            'message' => '“' . excerpt($card['question'], 180) . '” and its review history will be removed.',
            'action' => '/cards/' . $id . '/delete',
            'cancel' => '/decks/' . $card['deck_id']
        ]);
    }

    // A delete must come from the confirmation form, which sends confirm=yes.
    private static function confirmed(): void
    {
        if (input_text('confirm') !== 'yes') {
            abort_request(422, 'Please confirm this action using the confirmation form.');
        }
    }

    // Search text from the "q" URL parameter. It is trimmed,
    // and ignored if it is invalid or longer than 200 characters.
    public static function query(): string
    {
        $q = $_GET['q'] ?? '';
        return is_string($q) && valid_text(trim($q), 0, 200) ? trim($q) : '';
    }

    /** Download all cards of one deck as a CSV file. */
    public static function export(int $id): never
    {
        // Check ownership before anything is sent to the browser.
        self::ownedDeck($id);
        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="brainloop-deck-' . $id . '.csv"');
        $out = fopen('php://output', 'wb');
        // The UTF-8 byte order mark helps spreadsheet programs show special characters correctly.
        fwrite($out, "\xEF\xBB\xBF");
        // The empty escape character ('') means quotes inside a value are simply doubled, as in standard CSV.
        fputcsv($out, ['question', 'answer', 'explanation'], ',', '"', '');
        foreach (store()->cards($id, (int) require_user()['id']) as $card) {
            $row = [];
            foreach (['question', 'answer', 'explanation'] as $field) {
                $value = $card[$field];
                // CSV injection protection: a value that starts with =, +, -, @, a tab or a carriage return
                // (after any leading whitespace) gets an apostrophe in front,
                // so a spreadsheet will not run it as a formula.
                $row[] = preg_match('/^[\s\x{FEFF}]*[=+\-@\t\r]/u', $value) ? "'" . $value : $value;
            }
            fputcsv($out, $row, ',', '"', '');
        }
        fclose($out);
        exit;
    }

    /** Add flashcards to a deck from an uploaded CSV file. */
    public static function import(int $id): void
    {
        $deck = self::ownedDeck($id);
        $errors = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $file = $_FILES['csv'] ?? null;
            // The upload must exist, have no upload error and really be a file uploaded through this form.
            if (
                !is_array($file)
                || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
                || !is_string($file['tmp_name'])
                || !is_uploaded_file($file['tmp_name'])
            ) {
                $errors['csv'] = 'Choose a valid CSV file to upload (maximum 1 MB).';
            } elseif (filesize($file['tmp_name']) > 1024 * 1024 || filesize($file['tmp_name']) === 0) {
                // Reject empty files and files larger than 1 MB.
                $errors['csv'] = 'Use a nonempty CSV file of at most 1 MB.';
            } else {
                $handle = fopen($file['tmp_name'], 'rb');
                $header = fgetcsv($handle, 0, ',', '"', '');
                // Clean the header row: remove a UTF-8 byte order mark from the first cell,
                // then trim and lower-case every column name.
                if (is_array($header)) {
                    $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $header[0]);
                    $header = array_map(static fn($v) => strtolower(trim((string) $v)), $header);
                }
                // Only two header layouts are allowed; the explanation column is optional.
                if ($header !== ['question', 'answer'] && $header !== ['question', 'answer', 'explanation']) {
                    $errors['csv'] = 'The header must be question,answer or question,answer,explanation.';
                }
                // $line counts CSV records (the header is record 1) so errors can name the bad record.
                $rows = [];
                $line = 1;
                // Read the records one by one and stop at the first error.
                while (!$errors && ($row = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                    $line++;
                    // Skip blank lines.
                    if ($row === [null] || $row === ['']) { continue; }
                    if (count($row) !== count($header)) {
                        $errors['csv'] = 'CSV record ' . $line . ' has an unexpected number of columns.';
                        break;
                    }
                    $data = [
                        'question' => trim((string) $row[0]),
                        'answer' => trim((string) $row[1]),
                        'explanation' => trim((string) ($row[2] ?? ''))
                    ];
                    // Each record must pass the same rules as the card form.
                    $rowErrors = self::cardErrors($data);
                    if ($rowErrors) {
                        $errors['csv'] = 'CSV record ' . $line . ': ' . reset($rowErrors);
                        break;
                    }
                    $rows[] = $data;
                    // Limit of 500 cards per file. Setting the error also ends the while loop.
                    if (count($rows) > 500) {
                        $errors['csv'] = 'Import at most 500 flashcards per file.';
                    }
                }
                fclose($handle);
                if (!$rows && !$errors) {
                    $errors['csv'] = 'This CSV contains no flashcards.';
                }
                // Nothing is saved unless the whole file is valid.
                // importCards() then adds all cards inside one database transaction.
                if (!$errors) {
                    $count = store()->importCards($id, (int) require_user()['id'], $rows);
                    flash($count . ' flashcards imported successfully.');
                    redirect('/decks/' . $id);
                }
            }
        }
        render('import', compact('deck', 'errors') + ['title' => 'Import flashcards']);
    }
}
