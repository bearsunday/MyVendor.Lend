<?php

declare(strict_types=1);

namespace MyVendor\Lend\Service;

use PHPUnit\Framework\TestCase;

final class SystemClockTest extends TestCase
{
    public function testTodayIsTheDateInJapan(): void
    {
        $this->assertSame('Asia/Tokyo', (new SystemClock())->now()->getTimezone()->getName());
    }
}
