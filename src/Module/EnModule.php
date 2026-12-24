<?php

declare(strict_types=1);

namespace MyVendor\Lend\Module;

use MyVendor\Lend\Provide\Representation\Messages;
use Override;
use Ray\Di\AbstractModule;

/** Pages in English: `en-html-app`. */
final class EnModule extends AbstractModule
{
    #[Override]
    protected function configure(): void
    {
        $this->bind(Messages::class);
    }
}
