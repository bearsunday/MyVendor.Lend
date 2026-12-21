<?php
/** @var int $code */
$sentence = match ($code) {
    400 => $this->badInput(),
    403 => 'この操作は受け付けられませんでした。画面を開き直してから、もう一度お試しください。',
    404 => 'そのページはありません。',
    default => 'うまくいきませんでした。しばらくしてから、もう一度お試しください。',
};
?>
{{ setLayout('layout/Default') }}
{{= render('partial/Message', ['message' => $sentence]) }}
