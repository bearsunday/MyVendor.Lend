<?php
/** @var int $code */
$sentence = match ($code) {
    400 => $this->messages()->badInput,
    403 => $this->messages()->forbidden,
    404 => $this->messages()->pageNotFound,
    default => $this->messages()->serverError,
};
?>
{{ setLayout('layout/Default') }}
{{= render('partial/Message', ['message' => $sentence]) }}
