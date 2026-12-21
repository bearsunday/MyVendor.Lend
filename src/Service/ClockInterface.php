<?php

declare(strict_types=1);

namespace MyVendor\Lend\Service;

use DateTimeImmutable;

interface ClockInterface
{
    /** @return DateTimeImmutable The current time in Japan time (Asia/Tokyo) */
    public function now(): DateTimeImmutable;
}
