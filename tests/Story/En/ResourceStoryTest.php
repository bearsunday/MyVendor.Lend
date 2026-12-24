<?php

declare(strict_types=1);

namespace MyVendor\Lend\Story\En;

use BEAR\Dev\Story\AbstractStoryTest;
use BEAR\Dev\Story\Internal\GoldenFiles;
use BEAR\Dev\Story\StoryResource;
use BEAR\Resource\ResourceInterface;
use Override;
use PHPUnit\Framework\Attributes\DataProviderExternal;

/** Accept its trees with `composer story:accept:en`. */
final class ResourceStoryTest extends AbstractStoryTest
{
    #[Override]
    protected function newResource(): ResourceInterface
    {
        return StoryResource::create('MyVendor\Lend', 'fake-hal-api-app', [], new EnglishFakeModule());
    }

    /** The files have the names of the Japanese ones, so they are received apart from those. */
    #[Override]
    protected function goldenFiles(): GoldenFiles
    {
        return new GoldenFiles(__DIR__ . '/golden', $this->projectRoot() . '/var/tmp/story-received-en');
    }

    /** @param array<string, mixed> $body */
    #[DataProviderExternal(Stories::class, 'followable')]
    #[DataProviderExternal(Stories::class, 'apiOnly')]
    public function testStory(string $uri, int $code, string $path, array $body, mixed ...$meta): void
    {
        $this->assertStory($uri, $code, $path, $body);
    }
}
