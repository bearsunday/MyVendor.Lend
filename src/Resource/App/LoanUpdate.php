<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Lend\Input\LoanUpdateInput;
use MyVendor\Lend\Query\LoanCommandInterface;
use MyVendor\Lend\Query\LoanQueryInterface;
use MyVendor\Lend\Service\ClockInterface;
use Ray\InputQuery\Attribute\Input;

class LoanUpdate extends ResourceObject
{
    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly LoanCommandInterface $loanCmd,
        private readonly ClockInterface $clock,
    ) {
    }

    #[JsonSchema(params: 'loan_update.json')]
    public function onPut(#[Input]
    LoanUpdateInput $input,): static
    {
        $loan = $this->loan->item($input->loanId);
        if ($loan === null) {
            $this->code = Code::NOT_FOUND;
            $this->body = ['message' => 'Loan not found', 'loanId' => $input->loanId];

            return $this;
        }

        $lentOn = $input->lentOn ?? $loan->lentOn;
        if ($lentOn > $this->clock->now()->format('Y-m-d')) {
            $this->code = Code::BAD_REQUEST;
            $this->body = ['message' => 'Lent date is after today', 'lentOn' => $lentOn];

            return $this;
        }

        $this->loanCmd->update(
            $loan->loanId,
            $input->itemName ?? $loan->itemName,
            $input->borrowerName ?? $loan->borrowerName,
            $lentOn,
        );

        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/loan?loanId=' . $loan->loanId;
        $this->body = [];

        return $this;
    }
}
