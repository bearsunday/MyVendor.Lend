<?php

declare(strict_types=1);

/**
 * Observes var/fake/ (table loan.jsonl) and writes one response schema per ALPS state to var/json_schema/.
 * String lengths come from the data; format and nullability are declared here.
 */

$fake = dirname(__DIR__) . '/var/fake';
$out = dirname(__DIR__) . '/var/json_schema';
@mkdir($out, 0755, true);

const DRAFT = 'https://json-schema.org/draft/2020-12/schema';
const UUID = '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$';
const PER_PAGE = 20;

function ceilToNice(int $n): int
{
    foreach ([50, 100, 200, 500, 1000] as $boundary) {
        if ($n <= $boundary) {
            return $boundary;
        }
    }

    return (int) (ceil($n * 1.5 / 1000) * 1000);
}

/** @return list<int> */
function lengths(array $rows, string $key): array
{
    $values = array_filter(array_column($rows, $key), static fn ($v): bool => $v !== null);

    return array_map(static fn ($v): int => mb_strlen((string) $v), array_values($values));
}

function nulls(array $rows, string $key): int
{
    return count(array_filter($rows, static fn (array $r): bool => $r[$key] === null));
}

function str(array $rows, string $key, string $description): array
{
    $lengths = lengths($rows, $key);

    return [
        'type' => nulls($rows, $key) > 0 ? ['string', 'null'] : 'string',
        'description' => $description,
        // The input schema allows one character, whatever the shortest value seen
        'minLength' => min(1, min($lengths)),
        'maxLength' => ceilToNice(max($lengths)),
    ];
}

$loans = array_map(
    static fn (string $line) => json_decode($line, true, 512, JSON_THROW_ON_ERROR),
    file($fake . '/loan.jsonl', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
);

$loanId = ['type' => 'string', 'description' => 'Loan ID', 'pattern' => UUID];
$properties = [
    'loanId' => $loanId,
    'itemName' => str($loans, 'itemName', 'What was lent'),
    'borrowerName' => str($loans, 'borrowerName', 'Who borrowed it'),
    'lentOn' => ['type' => 'string', 'description' => 'Day it was lent', 'format' => 'date'],
    'returned' => ['type' => 'boolean', 'description' => 'True when returnedOn is set'],
    'returnedOn' => ['type' => ['string', 'null'], 'description' => 'Day it was marked returned (Asia/Tokyo); null until then', 'format' => 'date'],
];
$required = array_keys($properties);

$schemas = [
    'loanIndex.json' => [
        '$schema' => DRAFT,
        'title' => 'LoanIndex',
        'description' => 'Loans not returned first by lentOn, then returned ones by returnedOn, newest first.',
        'type' => 'object',
        'required' => ['page', 'lastPage', 'loans'],
        'properties' => [
            'page' => ['type' => 'integer', 'description' => 'Page number', 'minimum' => 1],
            'lastPage' => ['type' => 'integer', 'description' => 'Last page number; 1 when there are no loans', 'minimum' => 1],
            'loans' => [
                'type' => 'array',
                'maxItems' => PER_PAGE,
                'items' => ['type' => 'object', 'required' => $required, 'properties' => $properties],
            ],
        ],
    ],
    'loan.json' => [
        '$schema' => DRAFT,
        'title' => 'Loan',
        'type' => 'object',
        'required' => $required,
        'properties' => $properties,
    ],
    'loanRef.json' => [
        '$schema' => DRAFT,
        'title' => 'LoanRef',
        'description' => 'The loan a write made. Read its state with goLoan.',
        'type' => 'object',
        'required' => ['loanId'],
        'properties' => ['loanId' => $loanId],
    ],
];

foreach ($schemas as $name => $schema) {
    file_put_contents($out . '/' . $name, json_encode($schema, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
    echo "$name\n";
}

$obs = "# Fake data observations\n\n## loan (" . count($loans) . " rows)\n";
foreach (['itemName', 'borrowerName', 'lentOn', 'returnedOn'] as $key) {
    $l = lengths($loans, $key);
    $obs .= sprintf("- `%s`: min_len=%d max_len=%d nulls=%d\n", $key, min($l), max($l), nulls($loans, $key));
}

file_put_contents($fake . '/observations.md', $obs);
