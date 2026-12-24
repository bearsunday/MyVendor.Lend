<?php

declare(strict_types=1);

/** The entry of app-en.phar, which wasm/sw.js runs with php-cgi-wasm. */

require dirname(__DIR__) . '/vendor/autoload.php';

exit((require __DIR__ . '/wasm-demo.php')('prod-en-html-app', 'lend-en', dirname(__DIR__) . '/var/db/wasm-en.sqlite3', [
    'done' => 'The demo data is back to its first state',
    'noData' => 'The demo data could not be put back',
    'noSessions' => 'The demo data is back, but some sessions could not be deleted',
]));
