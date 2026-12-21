<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\App;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Lend\Query\LoanCommandInterface;
use MyVendor\Lend\Query\LoanQueryInterface;

class LoanUndoReturn extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly LoanCommandInterface $loanCmd,
    ) {
    }

    public function onPut(string $loanId): static
    {
        if ($this->loan->item($loanId) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Loan not found', 'loanId' => $loanId];

            return $this;
        }

        $this->loanCmd->unmarkReturned($loanId);
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/loan?loanId=' . $loanId;
        $this->body = [];

        return $this;
    }
}
