<?php

declare(strict_types=1);

namespace MyVendor\Lend\Entity;

final readonly class Loan
{
    public bool $returned;

    public function __construct(
        public string $loanId,
        public string $itemName,
        public string $borrowerName,
        public string $lentOn,
        public string|null $returnedOn,
    ) {
        $this->returned = $returnedOn !== null;
    }
}
