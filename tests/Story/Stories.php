<?php

declare(strict_types=1);

namespace MyVendor\Lend\Story;

use function http_build_query;

/**
 * @psalm-type Story = array{
 *     uri: string,
 *     code: int,
 *     path: string,
 *     body: array<string, mixed>,
 *     description?: string,
 *     flow?: string|list<string>,
 *     notes?: array<string, string>
 * }
 */
final class Stories
{
    private const string TAKOYAKI = 'bdabe9fc-4307-4fae-a022-38cd8c5067a3';
    private const string DRILL = 'd21c8423-da0c-449f-bf46-26ba6cf2cc55';
    private const string BICYCLE = 'a7bd554a-467f-45f9-a7f6-3d5b55d8ace6';

    /** @return array<string, Story> */
    public static function followable(): array
    {
        return [
            'User keeps what was lent and to whom' => [
                'uri' => 'app://self/loans#link=self:doCreateLoan?'
                    . http_build_query(['itemName' => '折りたたみ傘', 'borrowerName' => '佐藤さん', 'lentOn' => '']),
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'itemName' => '折りたたみ傘',
                    'borrowerName' => '佐藤さん',
                    'lentOn' => '2026-12-15',
                    'returned' => false,
                    'returnedOn' => null,
                ],
                'description' => 'From the list, the user records an umbrella lent to Sato with the lent date left empty. The record is kept with today as the lent date and not returned.',
                'flow' => 'flow-user-keep-loan',
            ],
            'User keeps a loan lent on a past day' => [
                'uri' => 'app://self/loans#link=self:doCreateLoan?'
                    . http_build_query(['itemName' => '  電子レンジ  ', 'borrowerName' => '鈴木さん', 'lentOn' => '2026-11-01']),
                'code' => 200,
                'path' => '/loan',
                'body' => ['itemName' => '電子レンジ', 'lentOn' => '2026-11-01', 'returned' => false],
                'description' => 'The user records a loan made on a past day. The past date is kept, and the spaces around the item name are dropped.',
                'flow' => 'flow-user-keep-loan',
            ],
            'User cannot keep a loan lent on a future day' => [
                'uri' => 'app://self/loans#link=self:doCreateLoan?'
                    . http_build_query(['itemName' => '電子レンジ', 'borrowerName' => '鈴木さん', 'lentOn' => '2099-12-31']),
                'code' => 400,
                'path' => '/loans',
                'body' => ['message' => 'Lent date is after today'],
                'description' => 'A lent date after today is refused with the rule text.',
                'flow' => 'flow-user-keep-loan',
            ],
            'User keeps the same item lent to the same person twice' => [
                'uri' => 'app://self/loans#link=self:doCreateLoan?'
                    . http_build_query(['itemName' => 'ホットプレート', 'borrowerName' => '高橋さん', 'lentOn' => '2026-12-10'])
                    . ',self:goLoanIndex,self:doCreateLoan?'
                    . http_build_query(['itemName' => 'ホットプレート', 'borrowerName' => '高橋さん', 'lentOn' => '2026-12-10'])
                    . ',self:goLoanIndex',
                'code' => 200,
                'path' => '/loans',
                'body' => [
                    'loans.17.itemName' => 'ホットプレート',
                    'loans.17.borrowerName' => '高橋さん',
                    'loans.17.lentOn' => '2026-12-10',
                    'loans.18.itemName' => 'ホットプレート',
                    'loans.18.borrowerName' => '高橋さん',
                    'loans.18.lentOn' => '2026-12-10',
                ],
                'description' => 'The user records the same item lent to the same person on the same day twice. Both records are kept side by side.',
                'flow' => 'flow-user-keep-loan',
            ],
            'User sees the loans not returned first, the oldest first' => [
                'uri' => 'app://self/loans#link=self:goLoanIndex',
                'code' => 200,
                'path' => '/loans',
                'body' => [
                    'page' => 1,
                    'lastPage' => 2,
                    'loans.0.itemName' => 'たこ焼き器',
                    'loans.0.lentOn' => '2026-08-22',
                    'loans.0.returned' => false,
                    'loans.1.lentOn' => '2026-08-26',
                    'loans.17.lentOn' => '2026-12-15',
                    'loans.17.returned' => false,
                    'loans.18.returned' => true,
                    'loans.18.returnedOn' => '2026-12-15',
                    'loans.19.returnedOn' => '2026-12-12',
                ],
                'description' => 'The user opens the list. Loans not returned come first from the oldest lent date, and returned loans follow from the newest returned date. A page shows 20 loans.',
                'flow' => 'flow-user-chase-unreturned',
            ],
            'User sees the rest on the next page' => [
                'uri' => 'app://self/loans#link=self:goLoanIndex?page=2',
                'code' => 200,
                'path' => '/loans',
                'body' => [
                    'page' => 2,
                    'lastPage' => 2,
                    'loans.0.returnedOn' => '2026-11-25',
                    'loans.5.itemName' => '傘',
                    'loans.5.returnedOn' => '2026-08-17',
                ],
                'description' => 'The 6 loans after the first 20 are on the second page, still from the newest returned date.',
                'flow' => 'flow-user-chase-unreturned',
            ],
            'User marks a loan as returned' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doReturnLoan',
                'code' => 200,
                'path' => '/loan',
                'body' => ['itemName' => 'たこ焼き器', 'returned' => true, 'returnedOn' => '2026-12-15'],
                'description' => 'The user opens the oldest loan and marks it as returned. Today, in Japan time, is kept as the returned date.',
                'flow' => 'flow-user-mark-returned',
            ],
            'A loan marked as returned moves behind the loans not returned' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doReturnLoan,self:goLoanIndex',
                'code' => 200,
                'path' => '/loans',
                'body' => [
                    'loans.0.itemName' => '漫画 1〜5 巻',
                    'loans.16.returned' => false,
                    'loans.17.itemName' => 'たこ焼き器',
                    'loans.17.returnedOn' => '2026-12-15',
                ],
                'description' => 'After the mark, the loan leaves the top of the list and comes among the returned loans.',
                'flow' => 'flow-user-mark-returned',
            ],
            'User removes a mark put by mistake' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::BICYCLE . ',self:doUndoReturn',
                'code' => 200,
                'path' => '/loan',
                'body' => ['itemName' => '折りたたみ自転車', 'returned' => false, 'returnedOn' => null],
                'description' => 'The user removes the mark of a returned loan. The returned date is gone and the loan is not returned again.',
                'flow' => 'flow-user-undo-returned',
            ],
            'User corrects the borrower name and the other fields stay' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doUpdateLoan?'
                    . http_build_query(['borrowerName' => '田中 一郎さん']),
                'code' => 200,
                'path' => '/loan',
                'body' => [
                    'itemName' => 'たこ焼き器',
                    'borrowerName' => '田中 一郎さん',
                    'lentOn' => '2026-08-22',
                    'returned' => false,
                ],
                'description' => 'The user corrects only the borrower name. The item name and the lent date that were not sent stay.',
                'flow' => 'flow-user-correct-loan',
            ],
            'User corrects all the fields of a loan' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doUpdateLoan?'
                    . http_build_query(['itemName' => 'たこ焼きプレート', 'borrowerName' => '田中さん', 'lentOn' => '2026-08-20']),
                'code' => 200,
                'path' => '/loan',
                'body' => ['itemName' => 'たこ焼きプレート', 'borrowerName' => '田中さん', 'lentOn' => '2026-08-20'],
                'description' => 'The user corrects the item name and the lent date.',
                'flow' => 'flow-user-correct-loan',
            ],
            'Correcting a returned loan keeps it returned' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::BICYCLE . ',self:doUpdateLoan?'
                    . http_build_query(['itemName' => '自転車']),
                'code' => 200,
                'path' => '/loan',
                'body' => ['itemName' => '自転車', 'returned' => true, 'returnedOn' => '2026-12-12'],
                'description' => 'Correcting a returned loan does not change whether it was returned, nor its returned date.',
                'flow' => 'flow-user-correct-loan',
            ],
            'User cannot correct the lent date to a future day' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doUpdateLoan?'
                    . http_build_query(['lentOn' => '2099-12-31']),
                'code' => 400,
                'path' => '/loan-update',
                'body' => ['message' => 'Lent date is after today'],
                'description' => 'Correcting the lent date to a future day is refused with the same rule text as recording.',
                'flow' => 'flow-user-correct-loan',
            ],
            'User deletes a loan not returned yet' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doDeleteLoan',
                'code' => 200,
                'path' => '/loans',
                'body' => ['loans.0.itemName' => '漫画 1〜5 巻', 'loans.0.lentOn' => '2026-08-26'],
                'description' => 'The user deletes a loan not returned yet and goes back to the list. The loan is gone and the next one comes first.',
                'flow' => 'flow-user-remove-loan',
            ],
            'User deletes a returned loan' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::DRILL . ',self:doDeleteLoan',
                'code' => 200,
                'path' => '/loans',
                'body' => ['loans.18.itemName' => '折りたたみ自転車', 'loans.18.returnedOn' => '2026-12-12'],
                'description' => 'The user deletes a returned loan. The next returned loan takes its place.',
                'flow' => 'flow-user-remove-loan',
            ],
            'User cannot open a deleted loan' => [
                'uri' => 'app://self/loans#link=self:goLoan?loanId=' . self::TAKOYAKI . ',self:doDeleteLoan,self:goLoan?loanId=' . self::TAKOYAKI,
                'code' => 404,
                'path' => '/loan',
                'body' => ['message' => 'Loan not found'],
                'description' => 'A deleted loan cannot be brought back. Opening it again shows that the record is not found.',
                'flow' => 'flow-user-remove-loan',
            ],
        ];
    }

    /**
     * Stories of a link the pages do not offer: a page shows doReturnLoan only on a loan not returned,
     * and doUndoReturn only on a returned loan.
     *
     * @return array<string, Story>
     */
    public static function apiOnly(): array
    {
        return [
            'User marks a loan that is already returned' => [
                'uri' => 'app://self/loan?loanId=' . self::BICYCLE . '#link=self:doReturnLoan',
                'code' => 200,
                'path' => '/loan',
                'body' => ['returned' => true, 'returnedOn' => '2026-12-12'],
                'description' => 'Marking a returned loan again changes nothing. The returned date stays the first one.',
                'flow' => 'flow-user-mark-returned',
            ],
            'User removes the mark of a loan not returned' => [
                'uri' => 'app://self/loan?loanId=' . self::TAKOYAKI . '#link=self:doUndoReturn',
                'code' => 200,
                'path' => '/loan',
                'body' => ['returned' => false, 'returnedOn' => null],
                'description' => 'Removing the mark of a loan not returned changes nothing.',
                'flow' => 'flow-user-undo-returned',
            ],
        ];
    }
}
