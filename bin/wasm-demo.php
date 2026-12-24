<?php

declare(strict_types=1);

use MyVendor\Lend\Bootstrap;

/**
 * Runs one request of a browser demo, for bin/wasm.php and bin/wasm-en.php.
 *
 * The browser keeps /persist in IndexedDB. The first visit and a reset start the database from the sample data ($seed).
 * Demos on the same origin share /persist, so the database, the sessions and the cookie carry $name.
 *
 * @param array{done: string, noData: string, noSessions: string} $reset the sentences /?reset answers
 */
return static function (string $context, string $name, string $seed, array $reset): int {
    $database = "/persist/{$name}.sqlite3";
    // The CSRF token lives in the session. php-cgi-wasm starts PHP again after a non-zero exit or a service worker
    // restart, which empties /tmp.
    $sessions = "/persist/{$name}-sessions";

    // Before Bootstrap, so a reset also recovers a broken database.
    if (($_SERVER['REQUEST_URI'] ?? '') === '/?reset') {
        header('Content-Type: text/plain; charset=UTF-8');
        if (! copy($seed, $database)) {
            http_response_code(500);
            echo $reset['noData'], "\n";

            return 0;
        }

        $kept = array_filter(glob($sessions . '/*') ?: [], static fn (string $session): bool => ! unlink($session));
        if ($kept !== []) {
            http_response_code(500);
            echo $reset['noSessions'], "\n";

            return 0;
        }

        echo $reset['done'], "\n";

        return 0;
    }

    // /?level=2 (wireframe) and /?level=3 (finished) pick the stylesheet of every page.
    $levelCookie = "{$name}_level";
    $levelRequest = '#^/\?level=([123])$#';
    // Only the layout's tag: the page escapes its data, so no data can make a <link> tag.
    $stylesheet = '#<link rel="stylesheet" href="/css/level[123]\.css">#';
    if (preg_match($levelRequest, $_SERVER['REQUEST_URI'] ?? '', $match) === 1) {
        setcookie($levelCookie, $match[1], ['path' => '/']);
        header('Location: /', true, 303);

        return 0;
    }

    $level = $_COOKIE[$levelCookie] ?? null;
    if (in_array($level, ['1', '2', '3'], true)) {
        ob_start(static function (string $output) use ($stylesheet, $level): string {
            $isPage = preg_grep('#^Content-Type:(?! *text/html)#i', headers_list()) === [];

            return $isPage ? (string) preg_replace($stylesheet, "<link rel=\"stylesheet\" href=\"/css/level{$level}.css\">", $output, 1) : $output;
        });
    }

    if (! is_file($database)) {
        copy($seed, $database);
    }

    if (! is_dir($sessions)) {
        mkdir($sessions);
    }

    ini_set('session.save_path', $sessions);

    return (new Bootstrap())($context, $GLOBALS, $_SERVER);
};
