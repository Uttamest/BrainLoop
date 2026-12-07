<?php
declare(strict_types=1);

// Router script for PHP's built-in server (php -S ... -t public public/router.php).
// Existing asset files are served directly; every other request goes to the front controller.
$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath(__DIR__ . $path);
$assets = realpath(__DIR__ . '/assets');
// Send a file directly only if it really exists inside public/assets and has an allowed file type.
// realpath() resolves "../" first, so a request cannot climb out of the assets folder.
if (
    $file
    && $assets
    && str_starts_with($file, $assets . DIRECTORY_SEPARATOR)
    && is_file($file)
    && in_array(
        strtolower(pathinfo($file, PATHINFO_EXTENSION)),
        ['css', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'ico'],
        true
    )
) {
    // Returning false tells the built-in server to send the requested file as it is.
    return false;
}
require __DIR__ . '/index.php';
