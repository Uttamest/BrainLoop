<?php
declare(strict_types=1);
namespace App\Controllers;

/** Dashboard, analytics and search pages for the signed-in user. */
final class PageController
{
    // The dashboard and the analytics page use the same data; $analytics picks which page is shown.
    public static function overview(bool $analytics = false): void
    {
        $id = (int) require_user()['id'];
        render($analytics ? 'analytics' : 'dashboard', [
            'title' => $analytics ? 'Your learning, in focus' : 'Dashboard',
            'stats' => store()->stats($id),
            'decks' => store()->decks($id),
            'daily' => store()->daily($id),
            'ratings' => store()->ratings($id),
            'activity' => store()->activity($id)
        ]);
    }

    public static function search(): void
    {
        $id = (int) require_user()['id'];
        $query = DeckController::query();
        // Decks are only searched when there is a search term.
        // searchCards() also returns an empty list for an empty search.
        render('search', [
            'title' => 'Find your next idea',
            'query' => $query,
            'deckResults' => $query !== '' ? store()->decks($id, $query) : [],
            'cardResults' => store()->searchCards($id, $query)
        ]);
    }
}
