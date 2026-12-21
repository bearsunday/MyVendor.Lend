<?php

declare(strict_types=1);

namespace MyVendor\Lend\Module;

use BEAR\Package\AbstractAppModule;
use BEAR\QiqModule\QiqErrorModule;
use BEAR\QiqModule\QiqModule;
use MyVendor\Lend\Provide\Representation\LendHelpers;
use Override;
use Qiq\Helpers;

final class HtmlModule extends AbstractAppModule
{
    #[Override]
    protected function configure(): void
    {
        $this->install(new QiqModule($this->appMeta->appDir . '/templates'));
        $this->install(new QiqErrorModule());
        $this->bind(Helpers::class)->to(LendHelpers::class);
    }
}
