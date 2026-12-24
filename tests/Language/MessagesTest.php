<?php

declare(strict_types=1);

namespace MyVendor\Lend\Language;

use MyVendor\Lend\Provide\Representation\JapaneseMessages;
use MyVendor\Lend\Provide\Representation\Messages;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;

use function dirname;
use function file_get_contents;
use function get_object_vars;
use function json_decode;

use const JSON_THROW_ON_ERROR;

/** The pages say the same things in both languages, with the terms of the ALPS profile. */
final class MessagesTest extends TestCase
{
    /** ALPS id => property of Messages */
    private const array TERMS = [
        'itemName' => 'itemName',
        'borrowerName' => 'borrowerName',
        'lentOn' => 'lentOn',
        'returned' => 'whetherReturned',
        'returnedOn' => 'returnedOn',
        'LoanIndex' => 'loanList',
        'goLoanIndex' => 'viewList',
        'goLoan' => 'openLoan',
        'doCreateLoan' => 'createLoan',
        'doUpdateLoan' => 'updateLoan',
        'doReturnLoan' => 'returnLoan',
        'doUndoReturn' => 'undoReturn',
        'doDeleteLoan' => 'deleteLoan',
    ];

    public function testJapaneseMessagesOverridesEveryMessage(): void
    {
        foreach ((new ReflectionClass(Messages::class))->getProperties() as $property) {
            $japanese = new ReflectionProperty(JapaneseMessages::class, $property->name);
            $this->assertSame(JapaneseMessages::class, $japanese->class, $property->name . ' has no Japanese');
        }
    }

    /** @return array<string, array{Messages, string}> */
    public static function languages(): array
    {
        return [
            'English' => [new Messages(), 'en/alps.json'],
            'Japanese' => [new JapaneseMessages(), 'alps.json'],
        ];
    }

    #[DataProvider('languages')]
    public function testTermsAreTheAlpsTitles(Messages $messages, string $alps): void
    {
        /** @var array{alps: array{title: string, descriptor: list<array{id: string, title: string}>}} $profile */
        $profile = json_decode((string) file_get_contents(dirname(__DIR__, 2) . '/' . $alps), true, 512, JSON_THROW_ON_ERROR);
        $titles = [];
        foreach ($profile['alps']['descriptor'] as $descriptor) {
            $titles[$descriptor['id']] = $descriptor['title'];
        }

        $terms = [];
        $expected = ['appName' => $profile['alps']['title']];
        $words = get_object_vars($messages);
        foreach (self::TERMS as $id => $property) {
            $expected[$property] = $titles[$id];
        }

        foreach ($expected as $property => $title) {
            $terms[$property] = $words[$property];
        }

        $this->assertSame($expected, $terms);
    }
}
