<?php

/**
 * Looks inside the throwaway E2E app, so the browser tests can check what really happened
 * (rows written, notifications logged). Reads PHP code from stdin and prints its return
 * value as JSON. Refuses to run unless the app points at the E2E database and storage.
 *
 *   echo 'return App\Models\Booking::count();' | php tests/e2e/probe.php
 */
$_ENV['LARAVEL_STORAGE_PATH'] = $_SERVER['LARAVEL_STORAGE_PATH'] = getenv('LARAVEL_STORAGE_PATH') ?: '';

require dirname(__DIR__, 2).'/vendor/autoload.php';

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$expectedDb = getenv('E2E_DATABASE');

if (! $expectedDb || config('database.default') !== 'sqlite' || realpath(config('database.connections.sqlite.database')) !== realpath($expectedDb)
    || realpath(storage_path()) !== realpath(getenv('LARAVEL_STORAGE_PATH'))) {
    fwrite(STDERR, "probe: not pointed at the E2E database/storage, refusing.\n");
    exit(2);
}

if (in_array('--check', $argv, true)) {
    echo json_encode([
        'db' => config('database.default'),
        'storage' => storage_path(),
        'cache' => config('cache.default'),
        'session' => config('session.driver'),
        'queue' => config('queue.default'),
        'mail' => config('mail.default'),
        'url' => config('app.url'),
    ]);
    exit(0);
}

try {
    $result = eval(stream_get_contents(STDIN));
} catch (Throwable $e) {
    echo json_encode(['__error' => get_class($e).': '.$e->getMessage().' @ '.basename($e->getFile()).':'.$e->getLine()]);
    exit(0);
}

echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
