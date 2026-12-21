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
  {{= render('partial/Message', ['message' => loanNotFound()]) }}
<?php elseif (isset($loanId, $itemName, $borrowerName, $lentOn, $returned, $today)): ?>
{{ setBlock('title') ~}}{{h $itemName }} - 貸した物の記録{{ endBlock() }}
<article class="Loan">
  <span class="loanId" hidden>{{h $loanId }}</span>
  <h1 class="itemName">{{h $itemName }}</h1>
  <dl>
    <div><dt>相手の名前</dt><dd class="borrowerName">{{h $borrowerName }}</dd></div>
    <div><dt>貸した日</dt><dd><time class="lentOn" datetime="{{h $lentOn }}">{{h $lentOn }}</time></dd></div>
    <div><dt>返してもらったか</dt><dd><span class="returned" data-returned="{{h $returned ? 'true' : 'false' }}">{{h $returned ? '返してもらった' : 'まだ' }}</span></dd></div>
    <?php if (isset($returnedOn)): ?>
    <div><dt>返してもらった日</dt><dd><time class="returnedOn" datetime="{{h $returnedOn }}">{{h $returnedOn }}</time></dd></div>
    <?php endif ?>
  </dl>

  <?php if ($returned): ?>
  <form method="post" action="/loan-undo-return" class="doUndoReturn">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <button type="submit" title="印を外す">印を外す</button>
  </form>
  <?php else: ?>
  <form method="post" action="/loan-return" class="doReturnLoan">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <button type="submit" title="返してもらった印をつける">返してもらった印をつける</button>
  </form>
  <?php endif ?>

  <form method="post" action="/loan-update" class="doUpdateLoan">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <label>物の名前 <input type="text" name="itemName" value="{{h $itemName }}" class="itemName" maxlength="50" required></label>
    <label>相手の名前 <input type="text" name="borrowerName" value="{{h $borrowerName }}" class="borrowerName" maxlength="50" required></label>
    <label>貸した日 <input type="date" name="lentOn" value="{{h $lentOn }}" class="lentOn" max="{{h $today }}"></label>
    <button type="submit" title="記録を直す">記録を直す</button>
  </form>

  <form method="post" action="/loan-delete" class="doDeleteLoan">
    {{= csrfField() }}
    <input type="hidden" name="loanId" value="{{h $loanId }}" class="loanId">
    <button type="submit" title="記録を消す">記録を消す</button>
  </form>
</article>
<?php endif ?>
