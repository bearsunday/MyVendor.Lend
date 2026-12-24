<?php

declare(strict_types=1);

namespace MyVendor\Lend\Story\En;

use BEAR\Dev\Http\HttpResource;
use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

use function copy;
use function dirname;
use function is_file;

/**
 * Follows every story over the English pages: `<a>` with GET, `<form>` with POST.
 *
 * Each story starts from a copy of var/db/test-en.sqlite3 (`composer sqlite:test`), which tests/Http/en-html-index.php serves.
 */
final class HtmlStoryTest extends AbstractStoryTest
{
    #[Override]
    protected function setUp(): void
    {
        $dbDir = dirname(__DIR__, 3) . '/var/db';
        if (! is_file($dbDir . '/test-en.sqlite3')) {
            $this->fail('No var/db/test-en.sqlite3. Run `composer sqlite:test`.');
        }

        copy($dbDir . '/test-en.sqlite3', $dbDir . '/html-en.sqlite3');
    }

    #[Override]
    protected function newResource(): ResourceInterface
    {
        return HttpResource::create(
            dirname(__DIR__, 2) . '/Http/en-html-index.php',
            $this->storyLog(dirname(__DIR__, 2) . '/Http/log/en/html'),
            ['Sec-Fetch-Site' => 'same-origin'],
        );
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        unset($body);
        $this->assertStory($uri, $code, $path);
    }
}
