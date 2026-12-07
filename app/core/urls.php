<?php
declare(strict_types=1);

// URL helpers, so links still work when the app runs in a subfolder such as http://localhost/BrainLoop/.

/** Work out the installation folder (for example "/BrainLoop") from the script name. */
function detect_base_path(string $scriptName): string
{
    $scriptName = str_replace('\\', '/', $scriptName);
    // Only accept a normal ".../index.php" path without control characters, "?" or "#".
    if (!str_ends_with($scriptName, '/index.php') || preg_match('/[\x00-\x1f?#]/', $scriptName)) { return ''; }
    $directory = substr($scriptName, 0, -strlen('/index.php'));
    // Installed at the web root: no folder prefix is needed.
    if ($directory === '' || $directory === '/') { return ''; }
    $parts = explode('/', trim($directory, '/'));
    // Check each folder name and URL-encode it; give up on "." or ".." and on hidden slashes or control characters.
    foreach ($parts as &$part) {
        $part = rawurldecode($part);
        if ($part === '.' || $part === '..' || preg_match('/[\x00-\x1f\/\\\\]/', $part)) { return ''; }
        $part = rawurlencode($part);
    }
    // Remove the reference so later code cannot change the last folder name by accident.
    unset($part);
    return '/' . implode('/', $parts);
}

/** Return the folder prefix for links ("" when the app runs at the web root). */
function base_path(): string
{
    // The root index.php sets this constant before it loads public/index.php.
    if (defined('BRAINLOOP_BASE_PATH')) { return BRAINLOOP_BASE_PATH; }
    // PHP's built-in server serves the app from the root, so there is no prefix.
    if (PHP_SAPI === 'cli-server') { return ''; }
    return detect_base_path((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
}

/** Build a local application URL, including the folder it was copied into. */
function url(string $route = '/'): string
{
    // A link to a part of the same page ("#...") stays as it is.
    if (str_starts_with($route, '#')) { return $route; }
    // Only paths inside this app are allowed: no "//other-site", spaces, control characters or backslashes.
    if (!str_starts_with($route, '/') || str_starts_with($route, '//') || preg_match('/[\x00-\x20\\\\]/', $route)) {
        throw new InvalidArgumentException('Application URLs must be local absolute paths.');
    }
    return base_path() . $route;
}

/** Refresh local assets after a copied-folder update without a browser cache reset. */
function asset_url(string $path): string
{
    if (!str_starts_with($path, '/assets/') || str_contains($path, '..')) {
        throw new InvalidArgumentException('Expected a local asset path.');
    }
    $file = dirname(__DIR__, 2) . '/public' . $path;
    // The version number is the file's last change time, so the browser loads the new file after every change.
    return url($path . (is_file($file) ? '?v=' . filemtime($file) : ''));
}

/** Return a logical route without the installation folder or query string. */
function request_path(): string
{
    $path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    // A broken request address gets a special route name that matches no page.
    if (!is_string($path) || !str_starts_with($path, '/')) { return '/__invalid_request__'; }
    $base = base_path();
    // Remove the installation folder from the start of the path.
    if ($base !== '') {
        if ($path === $base) {
            $path = '/';
        } elseif (str_starts_with($path, $base . '/')) {
            $path = substr($path, strlen($base));
        } else {
            return '/__outside_installation__';
        }
    }
    // "/index.php" means the home page.
    return $path === '/index.php' ? '/' : $path;
}

// First-time setup is needed only when MySQL is used, this is not the test environment,
// the database user does not come from an environment variable, and LocalInstaller
// finds neither a config.local.php file nor a ready database.
function needs_installation(): bool
{
    return config()['database']['driver'] === 'mysql'
        && config()['env'] !== 'test'
        && getenv('BRAINLOOP_DB_USER') === false
        && App\Services\LocalInstaller::needsSetup();
}
