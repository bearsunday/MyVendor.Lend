<?php

declare(strict_types=1);

namespace MyVendor\Lend\Story\En;

use Override;
use Ray\Di\AbstractModule;

use function dirname;

/** The `fake` context on var/fake/en/loan.jsonl. */
final class EnglishFakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind()->annotatedWith('fake_dir')->toInstance(dirname(__DIR__, 3) . '/var/fake/en');
    }
}
