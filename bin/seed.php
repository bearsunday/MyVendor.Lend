<?php

declare(strict_types=1);

/**
 * Fills the migrated loans table from the table FakeSqlQuery serves, var/fake/loan.jsonl or another one like it.
 *
 * Usage: php bin/seed.php [var/fake/en/loan.jsonl]
 */

use Doctrine\DBAL\Connection;

require dirname(__DIR__) . '/vendor/autoload.php';

$conn = require dirname(__DIR__) . '/migrations-db.php';
assert($conn instanceof Connection);

$table = $argv[1] ?? dirname(__DIR__) . '/var/fake/loan.jsonl';
$loans = array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($table, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);
foreach ($loans as $row) {
    $conn->insert('loans', [
        'id' => $row['loanId'],
        'item_name' => $row['itemName'],
        'borrower_name' => $row['borrowerName'],
        'lent_on' => $row['lentOn'],
        'returned_on' => $row['returnedOn'],
    ]);
}

fwrite(STDOUT, sprintf("Seeded %d loans.\n", count($loans)));
