<?php

declare(strict_types=1);

namespace MyVendor\Lend\Service;

interface IdGeneratorInterface
{
    /** @return string A new UUID */
    public function next(): string;
}
