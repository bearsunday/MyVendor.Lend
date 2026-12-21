<?php
/**
 * @var string|null $message
 * @var string|null $lentOn
 */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => isset($lentOn) ? badInput() : loanNotFound()]) }}
<?php endif ?>
