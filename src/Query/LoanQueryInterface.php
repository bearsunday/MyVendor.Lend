<?php

declare(strict_types=1);

namespace MyVendor\Lend\Query;

use MyVendor\Lend\Entity\Loan;
use MyVendor\Lend\Factory\LoanFactory;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Annotation\Pager;
use Ray\MediaQuery\PagesInterface;

interface LoanQueryInterface
{
    #[DbQuery('loan_item', factory: LoanFactory::class)]
    public function item(string $loanId): Loan|null;

    /** Not returned first by the oldest lent date, then returned by the newest returned date. */
    #[DbQuery('loan_list')]
    #[Pager(perPage: 'perPage')]
    public function list(int $perPage = 20): PagesInterface;
}
