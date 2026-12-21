<?php

declare(strict_types=1);

namespace MyVendor\Lend\Story;

use Aura\Sql\ExtendedPdo;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function dirname;
use function is_file;

/**
 * Follows every story on the SQL of var/db/sql, inside a transaction that is rolled back.
 *
 * Needs var/db/test.sqlite3 (`composer sqlite:test`). The tree is not compared: tests/Story/golden is the Fake run.
 */
final class PersistedStoryTest extends AbstractStoryTest
{
    private ExtendedPdo|null $pdo = null;

    #[Override]
    protected function setUp(): void
    {
        $db = dirname(__DIR__, 2) . '/var/db/test.sqlite3';
        if (! is_file($db)) {
            $this->fail('No var/db/test.sqlite3. Run `composer sqlite:test`.');
        }

        $this->pdo = new ExtendedPdo('sqlite:' . $db);
        $this->pdo->beginTransaction();
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->pdo?->rollBack();
        $this->pdo = null;
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        $this->assertNotNull($this->pdo);

        return StoryResource::create('MyVendor\Lend', 'hal-api-app', [], new PersistedModule($this->pdo));
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        $this->assertEnd($this->resource()->get($uri), $code, $path, $body);
    }

    public function testMarkingAgainKeepsTheFirstReturnedDate(): void
    {
        $resource = $this->resource();
        $loanId = 'a7bd554a-467f-45f9-a7f6-3d5b55d8ace6';
        $this->assertSame(303, $resource->put('app://self/loan-return', ['loanId' => $loanId])->code);

        $this->assertSame('2026-12-12', $this->pdo?->fetchValue('SELECT returned_on FROM loans WHERE id = :id', ['id' => $loanId]));
    }
}
