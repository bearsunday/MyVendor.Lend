<?php

declare(strict_types=1);

/** The entry of app.phar, which wasm/sw.js runs with php-cgi-wasm. */

require dirname(__DIR__) . '/vendor/autoload.php';

exit((require __DIR__ . '/wasm-demo.php')('prod-html-app', 'lend', dirname(__DIR__) . '/var/db/wasm.sqlite3', [
    'done' => 'デモのデータを初めの状態に戻しました',
    'noData' => 'デモのデータを戻せませんでした',
    'noSessions' => 'デモのデータは戻しましたが、セッションを消しきれませんでした',
]));
