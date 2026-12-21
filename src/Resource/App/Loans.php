<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\App;

use BEAR\Resource\Annotation\JsonSchema;
use BEAR\Resource\Annotation\Link;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Lend\Entity\Loan;
use MyVendor\Lend\Factory\LoanFactory;
use MyVendor\Lend\Input\LoanCreateInput;
use MyVendor\Lend\Query\LoanCommandInterface;
use MyVendor\Lend\Query\LoanQueryInterface;
use MyVendor\Lend\Service\ClockInterface;
use MyVendor\Lend\Service\IdGeneratorInterface;
use Ray\AuraSqlModule\Pagerfanta\Page;
use Ray\InputQuery\Attribute\Input;

use function array_map;
use function assert;
use function ceil;
use function count;
use function max;
use function min;

class Loans extends ResourceObject
{
    private const int PER_PAGE = 20;

    public function __construct(
        private readonly LoanQueryInterface $loan,
        private readonly LoanCommandInterface $loanCmd,
        private readonly LoanFactory $loanFactory,
        private readonly IdGeneratorInterface $idGenerator,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Link(rel: 'goLoanIndex', href: 'app://self/loans{?page}')]
    #[Link(rel: 'goLoan', href: 'app://self/loan{?loanId}')]
    #[Link(rel: 'doCreateLoan', href: 'app://self/loans', method: 'post')]
    #[JsonSchema('loanIndex.json')]
    public function onGet(int $page = 1): static
    {
        $pages = $this->loan->list(self::PER_PAGE);
        $lastPage = max(1, (int) ceil(count($pages) / self::PER_PAGE));
        $page = min(max(1, $page), $lastPage);
        $loanPage = $pages[$page];
        assert($loanPage instanceof Page);
        /** @var list<array<string, mixed>> $rows */
        $rows = $loanPage->data;

        $this->body = [
            'page' => $page,
            'lastPage' => $lastPage,
            'loans' => array_map(static fn (Loan $loan): array => [
                'loanId' => $loan->loanId,
                'itemName' => $loan->itemName,
                'borrowerName' => $loan->borrowerName,
                'lentOn' => $loan->lentOn,
                'returned' => $loan->returned,
                'returnedOn' => $loan->returnedOn,
            ], $this->loanFactory->fromRows($rows)),
        ];

        return $this;
    }

    #[JsonSchema(schema: 'loanRef.json', params: 'loan_create.json')]
    public function onPost(#[Input]
    LoanCreateInput $input,): static
    {
        $today = $this->clock->now()->format('Y-m-d');
        $lentOn = $input->lentOn ?? $today;
        if ($lentOn > $today) {
            $this->code = Code::BAD_REQUEST;
            $this->body = ['message' => 'Lent date is after today', 'lentOn' => $lentOn];

            return $this;
        }

        $loanId = $this->idGenerator->next();
        $this->loanCmd->add($loanId, $input->itemName, $input->borrowerName, $lentOn);

        $this->code = Code::CREATED;
        $this->headers[ResponseHeader::LOCATION] = '/loan?loanId=' . $loanId;
        $this->body = ['loanId' => $loanId];

        return $this;
    }
}
