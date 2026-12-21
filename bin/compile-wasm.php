<?php

declare(strict_types=1);

/**
 * Compiles prod-html-app and packs it into app.phar, the app wasm/ runs in the browser.
 *
 * Usage: composer sqlite:wasm && composer install --no-dev --no-scripts && composer compile:wasm
 */

use BEAR\Package\Compiler;

require dirname(__DIR__) . '/vendor/autoload.php';

if (! is_file(dirname(__DIR__) . '/var/db/wasm.sqlite3')) {
    fwrite(STDERR, "var/db/wasm.sqlite3 is missing. Run composer sqlite:wasm first.\n");
    exit(1);
}

// AppModule reads these while compiling: the database the browser keeps, and the origin the demo is served from.
// wasm/sw.js tells PHP whether a form came from the app's own page, so the origin is checked only without that.
putenv('LEND_DB_DSN=sqlite:/persist/lend.sqlite3');
putenv('LEND_ALLOWED_ORIGIN=https://bearsunday.github.io');

$compiler = new Compiler('MyVendor\Lend', 'prod-html-app', dirname(__DIR__));
$code = $compiler();
exit($code === 0 ? $compiler->phar('bin/wasm.php') : $code);
