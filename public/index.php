<?php

// Front controller. Symfony Runtime reads .env, boots the Kernel and sends the response.
// Run:  php -S localhost:8000 public/index.php

use App\Kernel;

require_once dirname(__DIR__) . '/vendor/autoload_runtime.php';

return static function (array $context) {
    return new Kernel($context['APP_ENV'], (bool) $context['APP_DEBUG']);
};
