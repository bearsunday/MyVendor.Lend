<?php

declare(strict_types=1);

namespace MyVendor\Lend\Fake;

use MyVendor\Lend\Entity\Loan;
use MyVendor\Lend\Factory\LoanFactory;
use Override;
use Ray\Di\Di\Named;
use Ray\MediaQuery\Exception\LogicException;
use Ray\MediaQuery\FetchInterface;
use Ray\MediaQuery\PagesInterface;
use Ray\MediaQuery\Result\AffectedRows;
use Ray\MediaQuery\Result\PostQueryInterface;
use Ray\MediaQuery\SqlQueryInterface;

use function array_filter;
use function array_is_list;
use function array_map;
use function array_values;
use function count;
use function file;
use function in_array;
use function is_array;
use function json_decode;
use function usort;

use const FILE_IGNORE_NEW_LINES;
use const FILE_SKIP_EMPTY_LINES;
use const JSON_THROW_ON_ERROR;

/**
 * loan.jsonl of var/fake as an in-memory table, answering each SQL id of var/db/sql.
 *
 * @psalm-type LoanRow = array{loanId: string, itemName: string, borrowerName: string, lentOn: string, returnedOn: string|null}
 */
final class FakeSqlQuery implements SqlQueryInterface
{
    private const array WRITE_SQL_IDS = [
        'loan_add',
        'loan_update',
        'loan_mark_returned',
        'loan_unmark_returned',
        'loan_delete',
    ];

    /** @var list<LoanRow> */
    private array $loans;

    public function __construct(
        private readonly LoanFactory $loanFactory,
        #[Named('fake_dir')]
        string $fakeDir,
    ) {
        $path = $fakeDir . '/loan.jsonl';
        /** @var list<LoanRow> $loans */
        $loans = array_map(
            static function (string $line) use ($path): array {
                $row = json_decode($line, true, 512, JSON_THROW_ON_ERROR);
                if (! is_array($row) || array_is_list($row)) {
                    throw new LogicException("FakeSqlQuery: a line of {$path} is not a JSON object: {$line}");
                }

                return $row;
            },
            file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES),
        );
        $this->loans = $loans;
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRow(string $sqlId, array $values = [], FetchInterface|null $fetch = null): Loan|null
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return null;
        }

        return match ($sqlId) {
            'loan_item' => $this->findLoan((string) $values['loanId']),
            default => throw new LogicException("FakeSqlQuery: unknown row sqlId '{$sqlId}'"),
        };
    }

    /** {@inheritDoc} */
    #[Override]
    public function getRowList(string $sqlId, array $values = [], FetchInterface|null $fetch = null): array
    {
        if (in_array($sqlId, self::WRITE_SQL_IDS, true)) {
            $this->mutate($sqlId, $values);

            return [];
        }

        throw new LogicException("FakeSqlQuery: unknown row list sqlId '{$sqlId}'");
    }

    /** {@inheritDoc} */
    #[Override]
    public function exec(string $sqlId, array $values = [], FetchInterface|null $fetch = null): void
    {
        $this->mutate($sqlId, $values);
    }

    /** {@inheritDoc} */
    #[Override]
    public function execPostQuery(string $sqlId, array $values, string $postQueryClass, FetchInterface|null $fetch = null): PostQueryInterface
    {
        if ($postQueryClass !== AffectedRows::class) {
            throw new LogicException("FakeSqlQuery: unknown post query class '{$postQueryClass}'");
        }

        return new AffectedRows($this->mutate($sqlId, $values));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getCount(string $sqlId, array $values): int
    {
        return count($this->loanRows($sqlId));
    }

    /** {@inheritDoc} */
    #[Override]
    public function getPages(string $sqlId, array $values, int $perPage, string $queryTemplate = '/{?page}', string|null $entity = null): PagesInterface
    {
        return new FakePages($this->loanRows($sqlId), $perPage, $queryTemplate);
    }

    /**
     * @param array<string, mixed> $values
     *
     * @return int The number of affected rows
     */
    private function mutate(string $sqlId, array $values): int
    {
        $loanId = (string) $values['loanId'];
        $matches = static fn (array $l): bool => $l['loanId'] === $loanId;

        switch ($sqlId) {
            case 'loan_add':
                $this->loans[] = [
                    'loanId' => $loanId,
                    'itemName' => (string) $values['itemName'],
                    'borrowerName' => (string) $values['borrowerName'],
                    'lentOn' => (string) $values['lentOn'],
                    'returnedOn' => null,
                ];

                return 1;

            case 'loan_update':
                return $this->updateLoans($matches, static fn (array $l): array => [
                    'itemName' => (string) $values['itemName'],
                    'borrowerName' => (string) $values['borrowerName'],
                    'lentOn' => (string) $values['lentOn'],
                ] + $l);

            case 'loan_mark_returned':
                return $this->updateLoans(
                    static fn (array $l): bool => $matches($l) && $l['returnedOn'] === null,
                    static fn (array $l): array => ['returnedOn' => (string) $values['returnedOn']] + $l,
                );

            case 'loan_unmark_returned':
                return $this->updateLoans($matches, static fn (array $l): array => ['returnedOn' => null] + $l);

            case 'loan_delete':
                $before = count($this->loans);
                $this->loans = array_values(array_filter($this->loans, static fn (array $l): bool => ! $matches($l)));

                return $before - count($this->loans);

            default:
                throw new LogicException("FakeSqlQuery: unknown write sqlId '{$sqlId}'");
        }
    }

    private function findLoan(string $loanId): Loan|null
    {
        foreach ($this->loans as $l) {
            if ($l['loanId'] === $loanId) {
                return $this->loanFactory->factory($l['loanId'], $l['itemName'], $l['borrowerName'], $l['lentOn'], $l['returnedOn']);
            }
        }

        return null;
    }

    /**
     * The rows loan_list.sql returns, with the column names of the loans table.
     *
     * @return list<array<string, mixed>>
     */
    private function loanRows(string $sqlId): array
    {
        if ($sqlId !== 'loan_list') {
            throw new LogicException("FakeSqlQuery: unknown pages sqlId '{$sqlId}'");
        }

        $loans = $this->loans;
        usort($loans, static function (array $a, array $b): int {
            $aReturned = $a['returnedOn'] !== null;
            $bReturned = $b['returnedOn'] !== null;
            if ($aReturned !== $bReturned) {
                return $aReturned <=> $bReturned;
            }

            $byDate = $aReturned ? $b['returnedOn'] <=> $a['returnedOn'] : $a['lentOn'] <=> $b['lentOn'];

            return $byDate !== 0 ? $byDate : $a['loanId'] <=> $b['loanId'];
        });

        return array_map(static fn (array $l): array => [
            'id' => $l['loanId'],
            'item_name' => $l['itemName'],
            'borrower_name' => $l['borrowerName'],
            'lent_on' => $l['lentOn'],
            'returned_on' => $l['returnedOn'],
        ], $loans);
    }

    /**
     * @param callable(LoanRow): bool    $matches
     * @param callable(LoanRow): LoanRow $change
     */
    private function updateLoans(callable $matches, callable $change): int
    {
        $affected = 0;
        foreach ($this->loans as $i => $loan) {
            if (! $matches($loan)) {
                continue;
            }

            $this->loans[$i] = $change($loan);
            $affected++;
        }

        return $affected;
    }
}
