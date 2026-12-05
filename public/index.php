<?php

declare(strict_types=1);

// The only entry point. All it does is start the app.
// Run:  php -S localhost:8000 public/index.php

use App\Database\Database;
use App\Http\Request;
use App\Kernel;

require dirname(__DIR__) . '/vendor/autoload.php';

$pdo = Database::connect(getenv('DB_PATH') ?: dirname(__DIR__) . '/shop.sqlite');

(new Kernel($pdo))->handle(Request::fromGlobals())->send();
