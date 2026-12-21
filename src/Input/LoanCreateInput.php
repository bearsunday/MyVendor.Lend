<?php

declare(strict_types=1);

namespace MyVendor\Lend\Input;

use Ray\InputQuery\Attribute\Input;

use function trim;

final readonly class LoanCreateInput
{
    public string $itemName;
    public string $borrowerName;
    public string|null $lentOn;

    /** An empty lentOn, which an HTML form sends for a blank field, means today. */
    public function __construct(
        #[Input]
        string $itemName,
        #[Input]
        string $borrowerName,
        #[Input]
        string|null $lentOn = null,
    ) {
        $this->itemName = trim($itemName);
        $this->borrowerName = trim($borrowerName);
        $this->lentOn = $lentOn === '' ? null : $lentOn;
    }
}
