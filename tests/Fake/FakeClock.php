<?php

declare(strict_types=1);

namespace MyVendor\Lend\Fake;

use DateTimeImmutable;
use MyVendor\Lend\Service\ClockInterface;
use Override;

/** The "today" of bin/gen-fake.php. */
final class FakeClock implements ClockInterface
{
    public const string NOW = '2026-12-15T10:00:00+09:00';

    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable(self::NOW);
    }
}
