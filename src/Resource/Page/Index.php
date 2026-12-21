<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource\Page;

use BEAR\Resource\Code;
use BEAR\Resource\ResourceObject;
use Koriym\HttpConstants\ResponseHeader;

/** `/` opens the list of loans, the first page of the app. */
class Index extends ResourceObject
{
    public function onGet(): static
    {
        $this->code = Code::SEE_OTHER;
        $this->headers[ResponseHeader::LOCATION] = '/loans';
        $this->view = '';

        return $this;
    }
}
