<?php

declare(strict_types=1);

namespace MyVendor\Lend\Query;

use Ray\MediaQuery\Annotation\DbQuery;

interface LoanCommandInterface
{
    #[DbQuery('loan_add')]
    public function add(string $loanId, string $itemName, string $borrowerName, string $lentOn): void;

    #[DbQuery('loan_update')]
    public function update(string $loanId, string $itemName, string $borrowerName, string $lentOn): void;

    /** Affects no row when the loan is already returned, so the first returned date stays. */
    #[DbQuery('loan_mark_returned')]
    public function markReturned(string $loanId, string $returnedOn): void;

    #[DbQuery('loan_unmark_returned')]
    public function unmarkReturned(string $loanId): void;

    #[DbQuery('loan_delete')]
    public function delete(string $loanId): void;
}
