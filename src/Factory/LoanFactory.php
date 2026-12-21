<?php

declare(strict_types=1);

namespace MyVendor\Lend\Factory;

use MyVendor\Lend\Entity\Loan;

use function array_map;

final readonly class LoanFactory
{
    public function factory(
        string $id,
        string $itemName,
        string $borrowerName,
        string $lentOn,
        string|null $returnedOn,
    ): Loan {
        return new Loan($id, $itemName, $borrowerName, $lentOn, $returnedOn);
    }

    /**
     * @param list<array<string, mixed>> $rows Rows of the loans table
     *
     * @return list<Loan>
     */
    public function fromRows(array $rows): array
    {
        return array_map(fn (array $row): Loan => $this->factory(
            (string) $row['id'],
            (string) $row['item_name'],
            (string) $row['borrower_name'],
            (string) $row['lent_on'],
            $row['returned_on'] === null ? null : (string) $row['returned_on'],
        ), $rows);
    }
}
