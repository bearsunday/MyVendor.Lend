<?php

declare(strict_types=1);

namespace MyVendor\Lend\Language;

use PHPUnit\Framework\TestCase;

use function array_map;
use function dirname;
use function file_get_contents;
use function is_array;
use function json_decode;
use function preg_match_all;

use const JSON_THROW_ON_ERROR;

/** en/ is alps.json and tags.html in English: only what a person reads differs. */
final class EnglishAlpsTest extends TestCase
{
    private const string JAPANESE = '/[\p{Hiragana}\p{Katakana}\p{Han}]/u';
    private const string TAG = '/<[^>]+>/';

    public function testAlpsDiffersOnlyInTitlesAndDocs(): void
    {
        $this->assertSame($this->withoutText($this->alps('alps.json')), $this->withoutText($this->alps('en/alps.json')));
    }

    public function testTagsHtmlDiffersOnlyInTheText(): void
    {
        $japanese = $this->tags('tags.html');
        $japanese[1] = '<html lang="en">';

        $this->assertSame($japanese, $this->tags('en/tags.html'));
    }

    public function testNoJapaneseIsLeft(): void
    {
        $this->assertDoesNotMatchRegularExpression(self::JAPANESE, $this->read('en/alps.json'));
        $this->assertDoesNotMatchRegularExpression(self::JAPANESE, $this->read('en/tags.html'));
    }

    /** @return array<array-key, mixed> */
    private function alps(string $file): array
    {
        /** @var array<array-key, mixed> $alps */
        $alps = json_decode($this->read($file), true, 512, JSON_THROW_ON_ERROR);

        return $alps;
    }

    /**
     * Keeps which descriptors have a title and a doc.
     *
     * @param array<array-key, mixed> $node
     *
     * @return array<array-key, mixed>
     */
    private function withoutText(array $node): array
    {
        foreach (['title', 'doc'] as $key) {
            if (! isset($node[$key])) {
                continue;
            }

            $node[$key] = '';
        }

        return array_map(fn (mixed $child): mixed => is_array($child) ? $this->withoutText($child) : $child, $node);
    }

    /** @return list<string> */
    private function tags(string $file): array
    {
        preg_match_all(self::TAG, $this->read($file), $matches);

        return $matches[0];
    }

    private function read(string $file): string
    {
        return (string) file_get_contents(dirname(__DIR__, 2) . '/' . $file);
    }
}
