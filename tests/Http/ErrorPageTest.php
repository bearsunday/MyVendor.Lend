<?php

declare(strict_types=1);

namespace MyVendor\Lend\Http;

use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use MyVendor\Lend\Fake\FakeCsrfToken;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function copy;
use function dirname;
use function is_dir;
use function mkdir;
use function str_repeat;

/** Every refused request shows a sentence of stories.md and a link to the list, and nothing of the server. */
final class ErrorPageTest extends TestCase
{
    private const string BAD_INPUT = '物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。';
    private const string LOAN_NOT_FOUND = 'その記録は見つかりません。';
    private const string PAGE_NOT_FOUND = 'そのページはありません。';
    private const string FORBIDDEN = 'この操作は受け付けられませんでした。';
    private const string NO_SUCH_LOAN = '00000000-0000-4000-8000-000000000999';
    private const string TAKOYAKI = 'bdabe9fc-4307-4fae-a022-38cd8c5067a3';
    private const string SERVER_DETAIL = '#\.php|/vendor/|vnd\.error#';

    private static ResourceInterface $resource;

    public static function setUpBeforeClass(): void
    {
        $dbDir = dirname(__DIR__, 2) . '/var/db';
        copy($dbDir . '/test.sqlite3', $dbDir . '/html.sqlite3');
        $logDir = __DIR__ . '/log';
        if (! is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }

        self::$resource = HttpResource::create(__DIR__ . '/html-index.php', $logDir . '/error-page.log', ['Sec-Fetch-Site' => 'same-origin']);
    }

    /** @return array<string, array{string, string, array<string, string>, int, string}> */
    public static function refusals(): array
    {
        $token = ['_csrf_token' => FakeCsrfToken::TOKEN];
        $loan = ['itemName' => '傘', 'borrowerName' => '佐藤さん'] + $token;

        return [
            'empty item name' => ['post', '/loans', ['itemName' => ''] + $loan, 400, self::BAD_INPUT],
            'item name of spaces' => ['post', '/loans', ['itemName' => '   '] + $loan, 400, self::BAD_INPUT],
            'borrower name of 51 characters' => ['post', '/loans', ['borrowerName' => str_repeat('あ', 51)] + $loan, 400, self::BAD_INPUT],
            'lent date tomorrow' => ['post', '/loans', ['lentOn' => '2026-12-16'] + $loan, 400, self::BAD_INPUT],
            'lent date in another form' => ['post', '/loans', ['lentOn' => '12/15'] + $loan, 400, self::BAD_INPUT],
            'no names' => ['post', '/loans', $token, 400, self::BAD_INPUT],
            'correct to an empty name' => ['post', '/loan-update', ['loanId' => self::TAKOYAKI, 'itemName' => ''] + $token, 400, self::BAD_INPUT],
            'correct the lent date to tomorrow' => ['post', '/loan-update', ['loanId' => self::TAKOYAKI, 'lentOn' => '2026-12-16'] + $token, 400, self::BAD_INPUT],
            'open a missing loan' => ['get', '/loan', ['loanId' => self::NO_SUCH_LOAN], 404, self::LOAN_NOT_FOUND],
            'correct a missing loan' => ['post', '/loan-update', ['loanId' => self::NO_SUCH_LOAN, 'itemName' => '傘'] + $token, 404, self::LOAN_NOT_FOUND],
            'mark a missing loan returned' => ['post', '/loan-return', ['loanId' => self::NO_SUCH_LOAN] + $token, 404, self::LOAN_NOT_FOUND],
            'remove the mark of a missing loan' => ['post', '/loan-undo-return', ['loanId' => self::NO_SUCH_LOAN] + $token, 404, self::LOAN_NOT_FOUND],
            'delete a missing loan' => ['post', '/loan-delete', ['loanId' => self::NO_SUCH_LOAN] + $token, 404, self::LOAN_NOT_FOUND],
            'open a loan without its id' => ['get', '/loan', [], 400, self::BAD_INPUT],
            'page in letters' => ['get', '/loans', ['page' => 'abc'], 400, self::BAD_INPUT],
            'unknown page' => ['get', '/no-such-page', [], 404, self::PAGE_NOT_FOUND],
            'post without the token' => ['post', '/loan-delete', ['loanId' => self::TAKOYAKI], 403, self::FORBIDDEN],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('refusals')]
    public function testRefusalShowsSentenceAndListLink(string $method, string $path, array $query, int $code, string $sentence): void
    {
        $ro = $method === 'post' ? self::$resource->post($path, $query) : self::$resource->get($path, $query);

        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString($sentence, (string) $ro->view);
        $this->assertStringContainsString('href="/loans"', (string) $ro->view);
        $this->assertDoesNotMatchRegularExpression(self::SERVER_DETAIL, (string) $ro->view);
    }

    public function testRootOpensTheList(): void
    {
        $ro = self::$resource->get('/');

        $this->assertSame(303, $ro->code);
        $this->assertSame('/loans', $ro->headers['Location'] ?? null);
    }
}
