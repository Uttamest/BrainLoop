<?php
// Main layout: wraps every page with the <head>, navigation, flash messages and footer.
// $content holds the HTML of the page that was rendered first.

// These pages always use the public website layout, even for a signed-in user
$publicPages = ['home','features','how','about','privacy','terms','login','register','install','error'];
// The app layout (sidebar and top bar) is only for a signed-in user on an app page
$isApp = $user !== null && !in_array($page, $publicPages, true);
// Login, register and setup pages get the auth style and a short footer
$isAuth = in_array($page, ['login','register','install'], true);
$currentPath = $path ?? request_path();
// Main app links: [path, icon name, label]
$navItems = [
    ['/dashboard', 'dashboard', 'Dashboard'],
    ['/decks', 'decks', 'My decks'],
    ['/learn', 'sparkles', 'Learn'],
    ['/study', 'cards', 'Flashcards'],
    ['/analytics', 'analytics', 'Progress'],
    ['/search', 'search', 'Search'],
];
// Pick the menu link to highlight from the current URL (deck and card pages both belong to "My decks")
$activeSection = match (true) {
    $currentPath === '/dashboard' => '/dashboard',
    str_starts_with($currentPath, '/decks'), str_starts_with($currentPath, '/cards/') => '/decks',
    str_starts_with($currentPath, '/study') => '/study',
    str_starts_with($currentPath, '/learn') => '/learn',
    $currentPath === '/analytics' => '/analytics',
    $currentPath === '/search' => '/search',
    default => '',
};
// Short page names for the top bar trail; other pages use their normal title
$workspaceTitles = [
    'dashboard' => 'Dashboard',
    'decks' => 'My decks',
    'study_start' => 'Flashcards',
    'study' => 'Flashcard session',
    'results' => 'Flashcard results',
    'learn_start' => 'Learn',
    'learn' => 'Learn session',
    'learn_results' => 'Learn results',
    'analytics' => 'Progress',
    'search' => 'Search',
    'settings' => 'Account settings',
    'deck_form' => 'Deck editor',
    'card_form' => 'Flashcard editor',
    'deck_detail' => 'Deck details',
    'import' => 'Import flashcards'
];
$workspaceTitle = $workspaceTitles[$page] ?? $title;
// The shared demo account is labelled "Sample account" in the sidebar
$isSampleAccount = $user !== null && strtolower($user['email'] ?? '') === 'demo@brainloop.local';
// Map each menu path to its label, e.g. '/decks' => 'My decks'
$sectionLabels = array_column($navItems, 2, 0);
$sectionLabel = $sectionLabels[$activeSection] ?? null;
// A page that renders its own breadcrumb (escaped output cannot fake this attribute) skips the topbar trail.
$pageHasBreadcrumb = isset($content) && str_contains($content, 'aria-label="Breadcrumb"');
// Study and Learn sessions add a body class for their focused screen style
$isFocusSession = in_array($page, ['study','learn'], true);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="BrainLoop helps you create flashcards, practice active recall, and build a regular study habit. Learn smarter. Remember longer.">
  <meta name="theme-color" content="#6C5CE7">
  <title><?= e($title) ?><?= $page === 'home' ? '' : ' · BrainLoop' ?></title>
  <link rel="icon" href="<?= e(asset_url('/assets/icons/favicon.svg')) ?>" type="image/svg+xml">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/styles.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/responsive.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/polish.css')) ?>">
  <link rel="stylesheet" href="<?= e(asset_url('/assets/css/learn-entry.css')) ?>">
  <?php if (in_array($page, ['learn_start','learn','learn_results'], true)): ?><link rel="stylesheet" href="<?= e(asset_url('/assets/css/learn.css')) ?>"><?php endif; ?>
</head>
<body class="<?= $isApp ? 'app-body' : ($isAuth ? 'auth-body' : 'public-body') ?><?= $isApp && $isFocusSession ? ' is-focus-session' : '' ?>">
<a class="skip-link" href="#main-content">Skip to content</a>
<?php
// Signed-in app layout: sidebar, top bar and the main workspace
if ($isApp): ?>
  <aside class="app-sidebar">
    <a class="brand" href="<?= e(url('/dashboard')) ?>" aria-label="BrainLoop dashboard"><?= brand_mark() ?><span>BrainLoop</span></a>
    <span class="sidebar-caption">YOUR LEARNING SPACE</span>
    <nav class="app-nav" aria-label="Main application">
      <?php foreach ($navItems as [$navPath,$navIcon,$navLabel]): $active = $activeSection === $navPath; ?>
        <a href="<?= e(url($navPath)) ?>" class="<?= $active ? 'active' : '' ?>"<?= $active ? ' aria-current="page"' : '' ?>><?= icon($navIcon) ?><span><?= e($navLabel) ?></span></a>
      <?php endforeach; ?>
    </nav>
    <div class="sidebar-note"><span class="sidebar-note-icon"><?= icon('book',24) ?></span><strong>Choose your study goal</strong><p>Use Learn for guided recall, or review flashcards on your schedule.</p><a href="<?= e(url('/how-it-works')) ?>">Read the study guide</a></div>
    <div class="sidebar-bottom">
      <a class="sidebar-settings <?= $currentPath === '/settings' ? 'active' : '' ?>" href="<?= e(url('/settings')) ?>"<?= $currentPath === '/settings' ? ' aria-current="page"' : '' ?>><?= icon('settings') ?> Account settings</a>
      <div class="sidebar-profile"><span class="avatar"><?= e(avatar_initial($user['full_name'])) ?></span><span class="profile-name"><strong><?= e($user['full_name']) ?></strong><small><?= $isSampleAccount ? 'Sample account' : 'Personal workspace' ?></small></span><form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button class="icon-button" title="Log out" aria-label="Log out"><?= icon('logout',19) ?></button></form></div>
    </div>
  </aside>
  <div class="app-workspace">
    <header class="app-topbar">
      <?php if (!$pageHasBreadcrumb): ?><nav class="workspace-breadcrumb" aria-label="Workspace location"><?php if ($sectionLabel !== null && $sectionLabel !== $workspaceTitle): ?><a href="<?= e(url($activeSection)) ?>"><?= e($sectionLabel) ?></a><span aria-hidden="true">/</span><?php endif; ?><span aria-current="page"><?= e($workspaceTitle) ?></span></nav><?php endif; ?>
      <a class="topbar-search" aria-label="Search decks and cards" href="<?= e(url('/search')) ?>"><?= icon('search',17) ?><span>Search decks and cards</span></a>
      <a class="topbar-help" aria-label="Study guide" href="<?= e(url('/how-it-works')) ?>"><?= icon('book',17) ?><span>Study guide</span></a>
      <a class="mobile-brand brand" href="<?= e(url('/dashboard')) ?>"><?= brand_mark(30) ?><span>BrainLoop</span></a>
      <a class="topbar-account" href="<?= e(url('/settings')) ?>" aria-label="Account settings"<?= $currentPath === '/settings' ? ' aria-current="page"' : '' ?>><span class="avatar avatar-small"><?= e(avatar_initial($user['full_name'])) ?></span></a>
      <details class="app-mobile-menu">
        <summary><?= icon('menu',22) ?><span class="menu-label-open">Menu</span><span class="menu-label-close">Close</span></summary>
        <nav aria-label="All application pages">
          <span class="mobile-menu-heading">YOUR LEARNING SPACE</span>
          <?php foreach ($navItems as [$navPath,$navIcon,$navLabel]): ?>
            <a href="<?= e(url($navPath)) ?>"<?= $activeSection === $navPath ? ' aria-current="page"' : '' ?>><?= icon($navIcon,19) ?><span><?= e($navLabel) ?></span></a>
          <?php endforeach; ?>
          <div class="mobile-menu-divider"></div>
          <a href="<?= e(url('/settings')) ?>"<?= $currentPath === '/settings' ? ' aria-current="page"' : '' ?>><?= icon('settings',19) ?><span>Account settings</span></a>
          <a href="<?= e(url('/how-it-works')) ?>"><?= icon('book',19) ?><span>Study guide</span></a>
          <form action="<?= e(url('/logout')) ?>" method="post"><?= csrf_field() ?><button type="submit"><?= icon('logout',19) ?><span>Log out</span></button></form>
        </nav>
      </details>
    </header>
    <main id="main-content" class="app-main">
<?php
// Public website layout: site header with the desktop and mobile menus
else: ?>
  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="<?= e(url('/')) ?>" aria-label="BrainLoop home"><?= brand_mark() ?><span>BrainLoop</span></a>
      <nav class="desktop-nav" aria-label="Main"><a href="<?= e(url('/features')) ?>"<?= $page === 'features' ? ' aria-current="page"' : '' ?>>Features</a><a href="<?= e(url('/how-it-works')) ?>"<?= $page === 'how' ? ' aria-current="page"' : '' ?>>How it works</a><a href="<?= e(url('/about')) ?>"<?= $page === 'about' ? ' aria-current="page"' : '' ?>>About</a></nav>
      <div class="header-actions"><?php if ($user): ?><a class="btn btn-primary btn-small" href="<?= e(url('/dashboard')) ?>">Dashboard</a><?php else: ?><a class="login-link" href="<?= e(url('/login')) ?>">Log in</a><a class="btn btn-primary btn-small" href="<?= e(url('/register')) ?>">Get started</a><?php endif; ?></div>
      <details class="mobile-menu">
        <summary><?= icon('menu',22) ?><span class="menu-label-open">Menu</span><span class="menu-label-close">Close</span></summary>
        <nav aria-label="Mobile site navigation">
          <a href="<?= e(url('/features')) ?>"<?= $page === 'features' ? ' aria-current="page"' : '' ?>>Features</a>
          <a href="<?= e(url('/how-it-works')) ?>"<?= $page === 'how' ? ' aria-current="page"' : '' ?>>How it works</a>
          <a href="<?= e(url('/about')) ?>"<?= $page === 'about' ? ' aria-current="page"' : '' ?>>About BrainLoop</a>
          <div class="mobile-menu-divider"></div>
          <?php if ($user): ?><?php foreach ($navItems as [$navPath,$navIcon,$navLabel]): ?><a href="<?= e(url($navPath)) ?>"><?= e($navLabel) ?></a><?php endforeach; ?><a href="<?= e(url('/settings')) ?>">Account settings</a><?php else: ?><a href="<?= e(url('/login')) ?>">Log in</a><a href="<?= e(url('/register')) ?>">Create an account</a><?php endif; ?>
        </nav>
      </details>
    </div>
  </header>
  <main id="main-content">
<?php endif; ?>
<?php
// One-time flash messages from the previous request, then any form-level errors
if (!empty($flashes)): ?><div class="flash-container<?= !$isApp ? ' container' : '' ?>"><?php foreach ($flashes as $flash): ?><div class="notice notice-<?= e($flash['type']) ?>" role="status"><?= icon($flash['type'] === 'success' ? 'check' : 'info') ?><span><?= e($flash['message']) ?></span></div><?php endforeach; ?></div><?php endif; ?>
<?php if (!empty($errors['_form'])): ?><div class="notice notice-error<?= !$isApp ? ' container' : '' ?>" role="alert"><?= icon('info') ?><span><?= e($errors['_form']) ?></span></div><?php endif; ?>
<?php if (!empty($errors['action'])): ?><div class="notice notice-error<?= !$isApp ? ' container' : '' ?>" role="alert"><?= icon('info') ?><span><?= e($errors['action']) ?></span></div><?php endif; ?>
<?= $content ?>
</main>
<?php
// App footer, plus the bottom menu bar used on small screens
if ($isApp): ?>
    <footer class="app-footer"><span>&copy; <?= date('Y') ?> BrainLoop</span><nav class="app-footer-links" aria-label="Footer"><a href="<?= e(url('/how-it-works')) ?>">Study guide</a><a href="<?= e(url('/about')) ?>">About</a><a href="<?= e(url('/privacy')) ?>">Privacy</a><a href="<?= e(url('/terms')) ?>">Terms</a></nav></footer>
  </div>
  <nav class="mobile-app-nav" aria-label="Main application navigation">
    <?php foreach ($navItems as [$navPath,$navIcon,$navLabel]): ?>
      <a href="<?= e(url($navPath)) ?>"<?= $activeSection === $navPath ? ' aria-current="page"' : '' ?>><?= icon($navIcon) ?><span><?= e($navLabel) ?></span></a>
    <?php endforeach; ?>
  </nav>
<?php
// Public pages get the full site footer; login, register and setup get a short one
elseif (!$isAuth):
    require __DIR__ . '/../partials/footer.php';
else: ?>
  <footer class="auth-footer">&copy; <?= date('Y') ?> BrainLoop <span>·</span><a href="<?= e(url('/how-it-works')) ?>">Study guide</a><span>·</span><a href="<?= e(url('/privacy')) ?>">Privacy</a><span>·</span><a href="<?= e(url('/terms')) ?>">Terms</a></footer>
<?php endif; ?>
</body>
</html>
