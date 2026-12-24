<?php

declare(strict_types=1);

namespace MyVendor\Lend\Story\En;

use MyVendor\Lend\Story\Stories as JapaneseStories;
use RuntimeException;

use function array_keys;
use function array_map;
use function dirname;
use function file_get_contents;
use function is_string;
use function json_decode;
use function preg_match;
use function strtr;
use function urldecode;
use function urlencode;

use const JSON_THROW_ON_ERROR;

/**
 * The stories of MyVendor\Lend\Story\Stories with the English names of var/fake/en/names.json.
 *
 * @psalm-import-type Story from JapaneseStories
 */
final class Stories
{
    private const string JAPANESE = '/[\p{Hiragana}\p{Katakana}\p{Han}]/u';

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return self::inEnglish(JapaneseStories::followable());
    }

    /** @return array<string, Story> */
    public static function apiOnly(): array
    {
        return self::inEnglish(JapaneseStories::apiOnly());
    }

    /**
     * @param array<string, Story> $stories
     *
     * @return array<string, Story>
     */
    private static function inEnglish(array $stories): array
    {
        $names = self::names();
        $encodedNames = [];
        foreach ($names as $japanese => $english) {
            $encodedNames[urlencode($japanese)] = urlencode($english);
        }

        return array_map(static function (array $story) use ($names, $encodedNames): array {
            $story['uri'] = strtr($story['uri'], $encodedNames);
            self::assertEnglish(urldecode($story['uri']));
            foreach (array_keys($story['body']) as $key) {
                $value = $story['body'][$key];
                if (! is_string($value)) {
                    continue;
                }

                $story['body'][$key] = $names[$value] ?? $value;
                self::assertEnglish($story['body'][$key]);
            }

            return $story;
        }, $stories);
    }

    /** @return array<string, string> */
    private static function names(): array
    {
        /** @var array<string, string> $names */
        $names = json_decode((string) file_get_contents(dirname(__DIR__, 3) . '/var/fake/en/names.json'), true, 512, JSON_THROW_ON_ERROR);

        return $names;
    }

    private static function assertEnglish(string $text): void
    {
        if (preg_match(self::JAPANESE, $text) === 1) {
            throw new RuntimeException("A name in \"{$text}\" is not in var/fake/en/names.json");
        }
    }
}
