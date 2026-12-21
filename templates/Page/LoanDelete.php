<?php
/** @var string|null $message */
?>
{{ setLayout('layout/Default') }}
<?php if (isset($message)): ?>
  {{= render('partial/Message', ['message' => loanNotFound()]) }}
<?php endif ?>
