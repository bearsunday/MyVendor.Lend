<?php
/**
 * @var int $page
 * @var int $lastPage
 * @var string $today
 * @var list<array{loanId: string, itemName: string, borrowerName: string, lentOn: string, returned: bool, returnedOn: string|null}> $loans
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
{{ setBlock('title') ~}}貸した物の一覧 - 貸した物の記録{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => badInput()]) }}
<?php elseif (isset($loans, $page, $lastPage, $today)): ?>
<section class="LoanIndex">
  <h1>貸した物の一覧</h1>
  <form method="post" action="/loans" class="doCreateLoan">
    {{= csrfField() }}
    <label>物の名前 <input type="text" name="itemName" class="itemName" maxlength="50" required></label>
    <label>相手の名前 <input type="text" name="borrowerName" class="borrowerName" maxlength="50" required></label>
    <label>貸した日（空なら今日） <input type="date" name="lentOn" class="lentOn" max="{{h $today }}"></label>
    <button type="submit" title="貸したことを記録する">貸したことを記録する</button>
  </form>
  <?php if ($loans === []): ?>
  <p class="noLoan">まだ記録はありません。</p>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>物の名前</th><th>相手の名前</th><th>貸した日</th><th>返してもらったか</th><th>返してもらった日</th></tr>
    </thead>
    <tbody>
      <?php foreach ($loans as $loan): ?>
      <tr>
        <td><span class="loanId" hidden>{{h $loan['loanId'] }}</span><a href="/loan?loanId={{h $loan['loanId'] }}" class="goLoan" title="記録を開く"><span class="itemName">{{h $loan['itemName'] }}</span></a></td>
        <td class="borrowerName" data-label="相手">{{h $loan['borrowerName'] }}</td>
        <td data-label="貸した日"><time class="lentOn" datetime="{{h $loan['lentOn'] }}">{{h $loan['lentOn'] }}</time></td>
        <td><span class="returned" data-returned="{{h $loan['returned'] ? 'true' : 'false' }}">{{h $loan['returned'] ? '返してもらった' : 'まだ' }}</span></td>
        <td data-label="返してもらった日"><?php if ($loan['returnedOn'] !== null): ?><time class="returnedOn" datetime="{{h $loan['returnedOn'] }}">{{h $loan['returnedOn'] }}</time><?php endif ?></td>
      </tr>
      <?php endforeach ?>
    </tbody>
  </table>
  <?php endif ?>
  <nav>
    <?php if ($page > 1): ?>
    <a href="/loans?page={{h $page - 1 }}" class="goLoanIndex" title="一覧を見る">前のページ</a>
    <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page < $lastPage): ?>
    <a href="/loans?page={{h $page + 1 }}" class="goLoanIndex" title="一覧を見る">次のページ</a>
    <?php endif ?>
  </nav>
</section>
<?php endif ?>
