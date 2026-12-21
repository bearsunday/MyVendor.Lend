<?php

declare(strict_types=1);

namespace MyVendor\Lend\Module;

use BEAR\Csrf\CsrfModule;
use BEAR\Package\AbstractAppModule;
use BEAR\Package\PackageModule;
use BEAR\Resource\Module\JsonSchemaModule;
use MyVendor\Lend\Factory\LoanFactory;
use MyVendor\Lend\Service\ClockInterface;
use MyVendor\Lend\Service\IdGeneratorInterface;
use MyVendor\Lend\Service\SystemClock;
use MyVendor\Lend\Service\UuidGenerator;
use Override;
use Ray\AuraSqlModule\AuraSqlModule;
use Ray\Di\Scope;
use Ray\MediaQuery\MediaQuerySqlModule;

use function getenv;
use function is_string;

final class AppModule extends AbstractAppModule
{
    /** @SuppressWarnings("PHPMD.StaticAccess") */
    #[Override]
    protected function configure(): void
    {
        $appDir = $this->appMeta->appDir;
        $this->install(new PackageModule());
        $envDsn = getenv('LEND_DB_DSN');
        $dsn = is_string($envDsn) && $envDsn !== '' ? $envDsn : 'sqlite:' . $appDir . '/var/db/lend.sqlite3';
        $this->install(new AuraSqlModule($dsn));
        $this->install(new MediaQuerySqlModule($appDir . '/src/Query', $appDir . '/var/db/sql'));
        $this->install(new JsonSchemaModule($appDir . '/var/json_schema', $appDir . '/var/json_validate'));
        $allowedOrigin = (string) getenv('LEND_ALLOWED_ORIGIN');
        $this->install($allowedOrigin === '' ? CsrfModule::withoutSameOriginCheck() : CsrfModule::withSameOriginCheck($allowedOrigin));
        $this->bind(LoanFactory::class)->in(Scope::SINGLETON);
        $this->bind(ClockInterface::class)->to(SystemClock::class);
        $this->bind(IdGeneratorInterface::class)->to(UuidGenerator::class);
    }
}
