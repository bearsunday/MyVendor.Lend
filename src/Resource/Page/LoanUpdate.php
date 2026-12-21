<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

use function array_filter;

/** The form of doUpdateLoan posts here; the app corrects with PUT on the same path. */
class LoanUpdate extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
    ) {
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(
        string $loanId,
        string|null $itemName = null,
        string|null $borrowerName = null,
        string|null $lentOn = null,
    ): static {
        $sent = array_filter(
            ['itemName' => $itemName, 'borrowerName' => $borrowerName, 'lentOn' => $lentOn],
            static fn (string|null $value): bool => $value !== null,
        );
        $app = $this->resource->put('app://self/loan-update', ['loanId' => $loanId] + $sent);
        $this->code = $app->code;
        $this->body = $app->body;
        if ($app->code === Code::SEE_OTHER) {
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];
        }

        return $this;
    }
}
