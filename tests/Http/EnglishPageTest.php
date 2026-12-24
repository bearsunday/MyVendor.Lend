<?php

declare(strict_types=1);

namespace MyVendor\Lend\Http;

use Aura\Sql\ExtendedPdo;
use BEAR\Dev\Http\HttpResource;
use BEAR\Resource\ResourceInterface;
use BEAR\Resource\ResourceObject;
use MyVendor\Lend\Provide\Representation\Messages;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

use function copy;
use function file_put_contents;

/** The pages of `en-html-app` are in English, the ones the stories do not reach too. */
final class EnglishPageTest extends TestCase
{
    private const string DB_DIR = __DIR__ . '/../../var/db';
    private const string DB = self::DB_DIR . '/html-en.sqlite3';
    private const string JAPANESE = '/[\p{Hiragana}\p{Katakana}\p{Han}]/u';

    private ResourceInterface $resource;

    #[Override]
    protected function setUp(): void
    {
        copy(self::DB_DIR . '/test-en.sqlite3', self::DB);
        $this->resource = HttpResource::create(__DIR__ . '/en-html-index.php', __DIR__ . '/log/english-page.log', ['Sec-Fetch-Site' => 'same-origin']);
    }

    /** @return array<string, array{string, string, array<string, string>, int, string}> */
    public static function pages(): array
    {
        $words = new Messages();

        return [
            'list' => ['get', '/loans', [], 200, $words->loanList],
            'last page of the list' => ['get', '/loans', ['page' => '2'], 200, $words->previousPage],
            'loan not returned' => ['get', '/loan', ['loanId' => 'bdabe9fc-4307-4fae-a022-38cd8c5067a3'], 200, $words->returnLoan],
            'returned loan' => ['get', '/loan', ['loanId' => 'a7bd554a-467f-45f9-a7f6-3d5b55d8ace6'], 200, $words->undoReturn],
            'missing loan' => ['get', '/loan', ['loanId' => '00000000-0000-4000-8000-000000000999'], 404, $words->loanNotFound],
            'bad input' => ['get', '/loans', ['page' => 'abc'], 400, $words->badInput],
            'unknown page' => ['get', '/no-such-page', [], 404, $words->pageNotFound],
            'post without the token' => ['post', '/loan-delete', ['loanId' => 'bdabe9fc-4307-4fae-a022-38cd8c5067a3'], 403, $words->forbidden],
        ];
    }

    /** @param array<string, string> $query */
    #[DataProvider('pages')]
    public function testPage(string $method, string $path, array $query, int $code, string $sentence): void
    {
        $this->assertEnglishPage($method === 'post' ? $this->resource->post($path, $query) : $this->resource->get($path, $query), $code, $sentence);
    }

    public function testEmptyList(): void
    {
        (new ExtendedPdo('sqlite:' . self::DB))->exec('DELETE FROM loans');

        $this->assertEnglishPage($this->resource->get('/loans'), 200, (new Messages())->noLoan);
    }

    public function testServerError(): void
    {
        file_put_contents(self::DB, '');

        $this->assertEnglishPage($this->resource->get('/loans'), 503, (new Messages())->serverError);
    }

    private function assertEnglishPage(ResourceObject $ro, int $code, string $sentence): void
    {
        $view = (string) $ro->view;
        $this->assertSame($code, $ro->code);
        $this->assertStringContainsString('<html lang="en">', $view);
        $this->assertStringContainsString($sentence, $view);
        $this->assertDoesNotMatchRegularExpression(self::JAPANESE, $view);
    }
}
