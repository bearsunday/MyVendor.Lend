<?php

declare(strict_types=1);

use MyVendor\Lend\Bootstrap;

require dirname(__DIR__) . '/autoload.php';
exit((new Bootstrap())(getenv('BEAR_CONTEXT') ?: (PHP_SAPI === 'cli-server' ? 'html-app' : 'prod-html-app'), $GLOBALS, $_SERVER));
