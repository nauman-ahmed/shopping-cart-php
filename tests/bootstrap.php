<?php

declare(strict_types=1);

// Runs once before all tests.
// It starts the real app with PHP's built-in web server on a free port,
// using a throw-away SQLite file, so the end-to-end tests can send real HTTP requests.

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$entry = getenv("APP_ENTRY") ?: (is_file("$root/public/index.php") ? "$root/public/index.php" : "$root/index.php");

$port = 8800 + random_int(0, 99);
$dbPath = sys_get_temp_dir() . "/shop-test-$port.sqlite";

$server = proc_open(
    // EGPCS: also put real env vars into $_ENV, where Symfony looks for them (php -S hides them otherwise)
    [PHP_BINARY, '-d', 'variables_order=EGPCS', '-S', "127.0.0.1:$port", $entry],
    [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']],
    $pipes,
    $root,
    ['DB_PATH' => $dbPath, 'APP_ENV' => 'test', 'APP_DEBUG' => '0'] + getenv(),
);

// wait until the server accepts connections (max 5 seconds)
for ($i = 0; $i < 50; $i++) {
    $socket = @fsockopen('127.0.0.1', $port);
    if ($socket) {
        fclose($socket);
        break;
    }
    usleep(100_000);
}

define('TEST_BASE_URL', "http://127.0.0.1:$port");
define('TEST_DB_PATH', $dbPath);

register_shutdown_function(static function () use ($server, $dbPath): void {
    proc_terminate($server);
    @unlink($dbPath);
});
