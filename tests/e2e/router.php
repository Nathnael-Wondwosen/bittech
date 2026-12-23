<?php

/**
 * Router for the throwaway E2E server (php -S … tests/e2e/router.php).
 *
 * The app's storage lives in a temporary folder (LARAVEL_STORAGE_PATH), so uploads, cache,
 * sessions and logs never touch the real storage/. public/storage is a symlink into the real
 * storage, so /storage/* is served here from the temporary folder instead.
 */
$storage = getenv('LARAVEL_STORAGE_PATH');

if (! $storage || ! is_dir($storage)) {
    http_response_code(500);
    echo 'E2E router: LARAVEL_STORAGE_PATH is not set.';

    return true;
}

$_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = $storage;

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// "?via-app" lets the app itself answer, as on a host without the public/storage link.
if (str_starts_with($uri, '/storage/') && ! isset($_GET['via-app'])) {
    $root = realpath($storage.'/app/public');
    $file = $root ? realpath($root.'/'.substr($uri, 9)) : false;

    if ($file && str_starts_with($file, $root) && is_file($file)) {
        header('Content-Type: '.(mime_content_type($file) ?: 'application/octet-stream'));
        header('Content-Length: '.filesize($file));
        readfile($file);
    } else {
        http_response_code(404);
    }

    return true;
}

// Laravel's server script finds index.php through the current folder.
chdir(dirname(__DIR__, 2).'/public');

if (isset($_GET['via-app'])) {
    $_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = getcwd().'/index.php';

    return require 'index.php';
}

return require dirname(__DIR__, 2).'/vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php';
