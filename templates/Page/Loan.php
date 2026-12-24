<?php
/**
 * @var string $loanId
 * @var string $itemName
 * @var string $borrowerName
 * @var string $lentOn
 * @var bool $returned
 * @var string|null $returnedOn
 * @var string $today
 * @var string|null $message
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => messages()->loanNotFound]) }}
<?php elseif (isset($loanId, $itemName, $borrowerName, $lentOn, $returned, $today)): ?>
{{ setBlock('title') ~}}{{h $itemName }} - {{h messages()->appName }}{{ endBlock() }}
<article class="Loan">
  <span class="loanId" hidden>{{h $loanId }}</span>
  <h1 class="itemName">{{h $itemName }}</h1>
  <dl>
    <div><dt>{{h messages()->borrowerName }}</dt><dd class="borrowerName">{{h $borrowerName }}</dd></div>
    <div><dt>{{h messages()->lentOn }}</dt><dd><time class="lentOn" datetime="{{h $lentOn }}">{{h $lentOn }}</time></dd></div>
    <div><dt>{{h messages()->whetherReturned }}</dt><dd><span class="returned" data-returned="{{h $returned ? 'true' : 'false' }}">{{h $returned ? messages()->returned : messages()->notReturned }}</span></dd></div>
    <?php if (isset($returnedOn)): ?>
    <div><dt>{{h messages()->returnedOn }}</dt><dd><time class="returnedOn" datetime="{{h $returnedOn }}">{{h $returnedOn }}</time></dd></div>
    <?php endif ?>
  </dl>

  <?php if ($returned): ?>
  <form method="post" action="/loan-undo-return" class="doUndoReturn">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <button type="submit" title="{{h messages()->undoReturn }}">{{h messages()->undoReturn }}</button>
  </form>
  <?php else: ?>
  <form method="post" action="/loan-return" class="doReturnLoan">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <button type="submit" title="{{h messages()->returnLoan }}">{{h messages()->returnLoan }}</button>
  </form>
  <?php endif ?>

  <form method="post" action="/loan-update" class="doUpdateLoan">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <label>{{h messages()->itemName }} <input type="text" name="itemName" value="{{h $itemName }}" class="itemName" maxlength="50" required></label>
    <label>{{h messages()->borrowerName }} <input type="text" name="borrowerName" value="{{h $borrowerName }}" class="borrowerName" maxlength="50" required></label>
    <label>{{h messages()->lentOn }} <input type="date" name="lentOn" value="{{h $lentOn }}" class="lentOn" max="{{h $today }}"></label>
    <button type="submit" title="{{h messages()->updateLoan }}">{{h messages()->updateLoan }}</button>
  </form>

  <form method="post" action="/loan-delete" class="doDeleteLoan">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <button type="submit" title="{{h messages()->deleteLoan }}">{{h messages()->deleteLoan }}</button>
  </form>
</article>
<?php endif ?>
