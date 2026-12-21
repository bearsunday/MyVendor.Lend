<?php

declare(strict_types=1);

namespace MyVendor\Lend\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use Qiq\Helper\Html\HtmlHelpers;

/** Qiq's HTML helpers plus the sentences of stories.md that more than one template shows. */
final class LendHelpers extends HtmlHelpers
{
    private const string LOAN_NOT_FOUND = 'その記録は見つかりません。';
    private const string BAD_INPUT = '物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。';

    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function loanNotFound(): string
    {
        return self::LOAN_NOT_FOUND;
    }

    public function badInput(): string
    {
        return self::BAD_INPUT;
    }
}
