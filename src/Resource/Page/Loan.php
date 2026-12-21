<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\Page;

use BEAR\Resource\Annotation\Embed;
use BEAR\Resource\ResourceObject;
use MyVendor\Lend\Service\ClockInterface;

class Loan extends ResourceObject
{
    public function __construct(
        private readonly ClockInterface $clock,
    ) {
    }

    /** @SuppressWarnings("PHPMD.UnusedFormalParameter") The parameter fills the URI template of #[Embed]. */
    #[Embed(rel: '_self', src: 'app://self/loan{?loanId}')]
    public function onGet(string $loanId): static
    {
        $this->body['today'] = $this->clock->now()->format('Y-m-d');

        return $this;
    }
}
