<?php

declare(strict_types=1);

namespace MyVendor\Lend\Http;

use BEAR\Csrf\CsrfTokenInterface;
use MyVendor\Lend\Fake\FakeClock;
use MyVendor\Lend\Fake\FakeCsrfToken;
use MyVendor\Lend\Service\ClockInterface;
use Override;
use Ray\Di\AbstractModule;
use Ray\Di\Scope;

/** What tests/Http/html-index.php changes on `html-app`: one CSRF token across processes, and the day of the Fake data as today. */
final class HtmlEntryModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(CsrfTokenInterface::class)->to(FakeCsrfToken::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(FakeClock::class);
    }
}
