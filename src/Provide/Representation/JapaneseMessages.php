<?php

declare(strict_types=1);

namespace MyVendor\Lend\Provide\Representation;

use Override;

/** @SuppressWarnings("PHPMD.TooManyFields") */
final class JapaneseMessages extends Messages
{
    #[Override]
    public protected(set) string $language = 'ja';

    #[Override]
    public protected(set) string $appName = '貸した物の記録';

    #[Override]
    public protected(set) string $list = '一覧';

    #[Override]
    public protected(set) string $viewList = '一覧を見る';

    #[Override]
    public protected(set) string $backToList = '一覧に戻る';

    #[Override]
    public protected(set) string $previousPage = '前のページ';

    #[Override]
    public protected(set) string $nextPage = '次のページ';

    #[Override]
    public protected(set) string $loanList = '貸した物の一覧';

    #[Override]
    public protected(set) string $noLoan = 'まだ記録はありません。';

    #[Override]
    public protected(set) string $itemName = '物の名前';

    #[Override]
    public protected(set) string $borrowerName = '相手の名前';

    #[Override]
    public protected(set) string $borrower = '相手';

    #[Override]
    public protected(set) string $lentOn = '貸した日';

    #[Override]
    public protected(set) string $lentOnOrToday = '貸した日（空なら今日）';

    #[Override]
    public protected(set) string $whetherReturned = '返してもらったか';

    #[Override]
    public protected(set) string $returnedOn = '返してもらった日';

    #[Override]
    public protected(set) string $returned = '返してもらった';

    #[Override]
    public protected(set) string $notReturned = 'まだ';

    #[Override]
    public protected(set) string $createLoan = '貸したことを記録する';

    #[Override]
    public protected(set) string $openLoan = '記録を開く';

    #[Override]
    public protected(set) string $returnLoan = '返してもらった印をつける';

    #[Override]
    public protected(set) string $undoReturn = '印を外す';

    #[Override]
    public protected(set) string $updateLoan = '記録を直す';

    #[Override]
    public protected(set) string $deleteLoan = '記録を消す';

    #[Override]
    public protected(set) string $badInput = '物と相手の名前を 50 文字までで書き、貸した日は今日までの日付にしてください。';

    #[Override]
    public protected(set) string $loanNotFound = 'その記録は見つかりません。';

    #[Override]
    public protected(set) string $pageNotFound = 'そのページはありません。';

    #[Override]
    public protected(set) string $forbidden = 'この操作は受け付けられませんでした。画面を開き直してから、もう一度お試しください。';

    #[Override]
    public protected(set) string $serverError = 'うまくいきませんでした。しばらくしてから、もう一度お試しください。';
}
