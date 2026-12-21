<?php

declare(strict_types=1);

namespace MyVendor\Lend\Resource;

use BEAR\Resource\Exception\JsonSchemaRequestException;
use BEAR\Resource\Exception\ParameterException;
use BEAR\Resource\ResourceInterface;
use MyVendor\Lend\Injector;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function str_repeat;

final class LoanInputRuleTest extends TestCase
{
    private const string LOAN_ID = 'bdabe9fc-4307-4fae-a022-38cd8c5067a3';

    private ResourceInterface $resource;

    protected function setUp(): void
    {
        $this->resource = Injector::getInstance('fake-hal-api-app')->getInstance(ResourceInterface::class);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function badNames(): array
    {
        return [
            'empty item name' => [['itemName' => '', 'borrowerName' => '佐藤さん']],
            'item name of spaces only' => [['itemName' => '   ', 'borrowerName' => '佐藤さん']],
            'item name of 51 characters' => [['itemName' => str_repeat('傘', 51), 'borrowerName' => '佐藤さん']],
            'borrower name of 51 characters' => [['itemName' => '傘', 'borrowerName' => str_repeat('佐', 51)]],
            'lent date not a date' => [['itemName' => '傘', 'borrowerName' => '佐藤さん', 'lentOn' => '12/15']],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('badNames')]
    public function testCreateRefusesBadInput(array $query): void
    {
        $this->expectException(JsonSchemaRequestException::class);
        $this->resource->post('app://self/loans', $query);
    }

    public function testCreateRefusesAMissingName(): void
    {
        $this->expectException(ParameterException::class);
        $this->resource->post('app://self/loans', ['itemName' => '傘']);
    }

    public function testCreateAcceptsNamesOf50Characters(): void
    {
        $ro = $this->resource->post('app://self/loans', ['itemName' => str_repeat('傘', 50), 'borrowerName' => str_repeat('佐', 50)]);
        $this->assertSame(201, $ro->code);
    }

    /** @return array<string, array{array<string, string>}> */
    public static function badCorrections(): array
    {
        return [
            'empty item name' => [['itemName' => '']],
            'borrower name of spaces only' => [['borrowerName' => '  ']],
            'item name of 51 characters' => [['itemName' => str_repeat('傘', 51)]],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('badCorrections')]
    public function testUpdateRefusesBadInput(array $query): void
    {
        $this->expectException(JsonSchemaRequestException::class);
        $this->resource->put('app://self/loan-update', ['loanId' => self::LOAN_ID] + $query);
    }

    public function testTomorrowIsRefusedAndTodayIsAccepted(): void
    {
        $tomorrow = ['itemName' => '傘', 'borrowerName' => '佐藤さん', 'lentOn' => '2026-12-16'];
        $this->assertSame(400, $this->resource->post('app://self/loans', $tomorrow)->code);
        $this->assertSame(400, $this->resource->put('app://self/loan-update', ['loanId' => self::LOAN_ID, 'lentOn' => '2026-12-16'])->code);

        $today = ['lentOn' => '2026-12-15'] + $tomorrow;
        $this->assertSame(201, $this->resource->post('app://self/loans', $today)->code);
        $this->assertSame(303, $this->resource->put('app://self/loan-update', ['loanId' => self::LOAN_ID, 'lentOn' => '2026-12-15'])->code);
    }

    public function testWritesToAMissingLoanAreNotFound(): void
    {
        $missing = '00000000-0000-4000-8000-999999999999';
        $this->assertSame(404, $this->resource->put('app://self/loan-update', ['loanId' => $missing, 'itemName' => '傘'])->code);
        $this->assertSame(404, $this->resource->put('app://self/loan-return', ['loanId' => $missing])->code);
        $this->assertSame(404, $this->resource->put('app://self/loan-undo-return', ['loanId' => $missing])->code);
        $this->assertSame(404, $this->resource->delete('app://self/loan-delete', ['loanId' => $missing])->code);
    }

    public function testOutOfRangePageShowsTheLastPage(): void
    {
        $body = (array) $this->resource->get('app://self/loans', ['page' => 9])->body;
        $this->assertSame(2, $body['page']);
    }
}
