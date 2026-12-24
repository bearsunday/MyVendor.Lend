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
{{ setBlock('title') ~}}{{h messages()->loanList }} - {{h messages()->appName }}{{ endBlock() }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => messages()->badInput]) }}
<?php elseif (isset($loans, $page, $lastPage, $today)): ?>
<section class="LoanIndex">
  <h1>{{h messages()->loanList }}</h1>
  <form method="post" action="/loans" class="doCreateLoan">
    {{= csrfField() }}
    <label>{{h messages()->itemName }} <input type="text" name="itemName" class="itemName" maxlength="50" required></label>
    <label>{{h messages()->borrowerName }} <input type="text" name="borrowerName" class="borrowerName" maxlength="50" required></label>
    <label>{{h messages()->lentOnOrToday }} <input type="date" name="lentOn" class="lentOn" max="{{h $today }}"></label>
    <button type="submit" title="{{h messages()->createLoan }}">{{h messages()->createLoan }}</button>
  </form>
  <?php if ($loans === []): ?>
  <p class="noLoan">{{h messages()->noLoan }}</p>
  <?php else: ?>
  <table>
    <thead>
      <tr><th>{{h messages()->itemName }}</th><th>{{h messages()->borrowerName }}</th><th>{{h messages()->lentOn }}</th><th>{{h messages()->whetherReturned }}</th><th>{{h messages()->returnedOn }}</th></tr>
    </thead>
    <tbody>
      <?php foreach ($loans as $loan): ?>
      <tr>
        <td><span class="loanId" hidden>{{h $loan['loanId'] }}</span><a href="/loan?loanId={{h $loan['loanId'] }}" class="goLoan" title="{{h messages()->openLoan }}"><span class="itemName">{{h $loan['itemName'] }}</span></a></td>
        <td class="borrowerName" data-label="{{h messages()->borrower }}">{{h $loan['borrowerName'] }}</td>
        <td data-label="{{h messages()->lentOn }}"><time class="lentOn" datetime="{{h $loan['lentOn'] }}">{{h $loan['lentOn'] }}</time></td>
        <td><span class="returned" data-returned="{{h $loan['returned'] ? 'true' : 'false' }}">{{h $loan['returned'] ? messages()->returned : messages()->notReturned }}</span></td>
        <td data-label="{{h messages()->returnedOn }}"><?php if ($loan['returnedOn'] !== null): ?><time class="returnedOn" datetime="{{h $loan['returnedOn'] }}">{{h $loan['returnedOn'] }}</time><?php endif ?></td>
      </tr>
      <?php endforeach ?>
    </tbody>
  </table>
  <?php endif ?>
  <nav>
    <?php if ($page > 1): ?>
    <a href="/loans?page={{h $page - 1 }}" class="goLoanIndex" title="{{h messages()->viewList }}">{{h messages()->previousPage }}</a>
    <?php endif ?>
    <span class="page">{{h $page }}</span> / <span class="lastPage">{{h $lastPage }}</span>
    <?php if ($page < $lastPage): ?>
    <a href="/loans?page={{h $page + 1 }}" class="goLoanIndex" title="{{h messages()->viewList }}">{{h messages()->nextPage }}</a>
    <?php endif ?>
  </nav>
</section>
<?php endif ?>
