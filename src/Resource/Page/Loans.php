<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\Page;

use BEAR\Csrf\Attribute\CsrfToken;
use BEAR\Csrf\Attribute\SameOrigin;
use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\Code;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;
use MyVendor\Lend\Service\ClockInterface;

class Loans extends ResourceObject
{
    public function __construct(
        private readonly ResourceInterface $resource,
        private readonly ClockInterface $clock,
    ) {
    }

    /** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameter fills the URI template of #[Embed]. */
    #[Embed(rel: '_self', src: 'app://self/loans{?page}')]
    public function onGet(int $page = 1): static
    {
        $this->body['today'] = $this->clock->now()->format('Y-m-d');

        return $this;
    }

    #[SameOrigin]
    #[CsrfToken]
    public function onPost(string $itemName, string $borrowerName, string $lentOn = ''): static
    {
        $app = $this->resource->post('app://self/loans', [
            'itemName' => $itemName,
            'borrowerName' => $borrowerName,
            'lentOn' => $lentOn,
        ]);
        if ($app->code === Code::CREATED) {
            $this->code = Code::SEE_OTHER;
            $this->headers[ResponseHeader::LOCATION] = $app->headers[ResponseHeader::LOCATION];

            return $this;
        }

        $this->code = $app->code;
        $this->body = $app->body;

        return $this;
    }
}
