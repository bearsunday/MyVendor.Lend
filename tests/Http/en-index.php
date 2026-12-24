<?php

declare(strict_types=1);

use MyVendor\Lend\Bootstrap;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

putenv('LEND_DB_DSN=sqlite:' . dirname(__DIR__, 2) . '/var/db/http-en.sqlite3');
exit((new Bootstrap())('hal-api-app', $GLOBALS, $_SERVER));
