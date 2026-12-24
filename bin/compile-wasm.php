<?php

declare(strict_types=1);

/**
 * Compiles a demo wasm/ runs in the browser: prod-html-app into app.phar, or with `en` prod-en-html-app into app-en.phar.
 *
 * Usage: composer sqlite:wasm && composer install --no-dev --no-scripts && composer compile:wasm
 */

use BEAR\Package\Compiler;

require dirname(__DIR__) . '/vendor/autoload.php';

$appDir = dirname(__DIR__);
[$context, $name, $entry, $seed, $phar] = match ($argv[1] ?? 'ja') {
    'ja' => ['prod-html-app', 'lend', 'bin/wasm.php', 'var/db/wasm.sqlite3', 'app.phar'],
    'en' => ['prod-en-html-app', 'lend-en', 'bin/wasm-en.php', 'var/db/wasm-en.sqlite3', 'app-en.phar'],
};

if (! is_file("{$appDir}/{$seed}")) {
    fwrite(STDERR, "{$seed} is missing. Run composer sqlite:wasm first.\n");
    exit(1);
}

// AppModule reads these while compiling: the database the browser keeps, and the origin the demo is served from.
// wasm/sw.js tells PHP whether a form came from the app's own page, so the origin is checked only without that.
putenv("LEND_DB_DSN=sqlite:/persist/{$name}.sqlite3");
putenv('LEND_ALLOWED_ORIGIN=https://bearsunday.github.io');

$compiler = new Compiler('MyVendor\Lend', $context, $appDir);
$code = $compiler();
$code = $code === 0 ? $compiler->phar($entry) : $code;
// The compiler always writes app.phar.
if ($code === 0 && $phar !== 'app.phar' && ! rename("{$appDir}/app.phar", "{$appDir}/{$phar}")) {
    $code = 1;
}

exit($code);
