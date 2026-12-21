<?php

declare(strict_types=1);

use Doctrine\DBAL\DriverManager;

// The same LEND_DB_DSN AppModule reads, as a DBAL connection for doctrine-migrations and bin/seed.php
$dsn = (string) (getenv('LEND_DB_DSN') ?: 'sqlite:' . __DIR__ . '/var/db/lend.sqlite3');

return DriverManager::getConnection(['driver' => 'pdo_sqlite', 'path' => substr($dsn, strlen('sqlite:'))]);
