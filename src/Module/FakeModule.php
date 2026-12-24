<?php

declare(strict_types=1);

namespace MyVendor\Lend\Module;

use MyVendor\Lend\Fake\FakeClock;
use MyVendor\Lend\Fake\FakeIdGenerator;
use MyVendor\Lend\Fake\FakeSqlQuery;
use MyVendor\Lend\Service\ClockInterface;
use MyVendor\Lend\Service\IdGeneratorInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;
use Ray\MediaQuery\SqlQueryInterface;

use function dirname;

/** The `fake` context: var/fake/loan.jsonl in memory, a fixed clock and sequential ids. */
final class FakeModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind()->annotatedWith('fake_dir')->toInstance(dirname(__DIR__, 2) . '/var/fake');
        $this->bind(SqlQueryInterface::class)->to(FakeSqlQuery::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
        $this->bind(IdGeneratorInterface::class)->to(FakeIdGenerator::class)->in(Scope::SINGLETON);
    }
}
