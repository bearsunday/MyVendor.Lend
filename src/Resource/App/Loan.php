<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use MyVendor\Lend\Query\LoanQueryInterface;

class Loan extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
    ) {
    }

    #[Link(rel: 'goLoanIndex', href: 'app://self/loans')]
    #[Link(rel: 'doUpdateLoan', href: 'app://self/loan-update{?loanId}', method: 'put')]
    #[Link(rel: 'doReturnLoan', href: 'app://self/loan-return{?loanId}', method: 'put')]
    #[Link(rel: 'doUndoReturn', href: 'app://self/loan-undo-return{?loanId}', method: 'put')]
    #[Link(rel: 'doDeleteLoan', href: 'app://self/loan-delete{?loanId}', method: 'delete')]
    #[JsonSchema('loan.json')]
    public function onGet(string $loanId): static
    {
        $loan = $this->loan->item($loanId);
        if ($loan === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Loan not found', 'loanId' => $loanId];

            return $this;
        }

        $this->body = [
            'loanId' => $loan->loanId,
            'itemName' => $loan->itemName,
            'borrowerName' => $loan->borrowerName,
            'lentOn' => $loan->lentOn,
            'returned' => $loan->returned,
            'returnedOn' => $loan->returnedOn,
        ];

        return $this;
    }
}
