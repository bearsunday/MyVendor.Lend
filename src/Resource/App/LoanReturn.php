<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\App;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Lend\Query\LoanCommandInterface;
use MyVendor\Lend\Query\LoanQueryInterface;
use MyVendor\Lend\Service\ClockInterface;

class LoanReturn extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly LoanCommandInterface $loanCmd,
        private readonly ClockInterface $clock,
    ) {
    }

    public function onPut(string $loanId): static
    {
        if ($this->loan->item($loanId) === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Loan not found', 'loanId' => $loanId];

            return $this;
        }

        $this->loanCmd->markReturned($loanId, $this->clock->now()->format('Y-m-d'));
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/loan?loanId=' . $loanId;
        $this->body = [];

        return $this;
    }
}
