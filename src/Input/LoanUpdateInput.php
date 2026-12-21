<?php

declare(strict_types=1);

namespace MyVendor\Lend\Input;

use Ray\InputQuery\Attribute\Input;

use function trim;

/** A null field was not sent and keeps its value. An empty lentOn also keeps it. */
final readonly class LoanUpdateInput
{
    public string|null $itemName;
    public string|null $borrowerName;
    public string|null $lentOn;

    public function __construct(
        #[Input]
        public string $loanId,
        #[Input]
        string|null $itemName = null,
        #[Input]
        string|null $borrowerName = null,
        #[Input]
        string|null $lentOn = null,
    ) {
        $this->itemName = $itemName === null ? null : trim($itemName);
        $this->borrowerName = $borrowerName === null ? null : trim($borrowerName);
        $this->lentOn = $lentOn === '' ? null : $lentOn;
    }
}
