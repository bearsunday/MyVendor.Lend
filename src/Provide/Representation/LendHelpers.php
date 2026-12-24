<?php

declare(strict_types=1);

namespace MyVendor\Lend\Provide\Representation;

use BEAR\Csrf\Html\CsrfHiddenInput;
use Qiq\Helper\Html\HtmlHelpers;

/** Qiq's HTML helpers, the CSRF field of the forms, and the words of the pages. */
final class LendHelpers extends HtmlHelpers
{
    public function __construct(
        private readonly CsrfHiddenInput $csrfHiddenInput,
        private readonly Messages $messages,
    ) {
        parent::__construct();
    }

    /** Already escaped: emit it raw, as `{{= csrfField() }}`. */
    public function csrfField(): string
    {
        return ($this->csrfHiddenInput)();
    }

    public function messages(): Messages
    {
        return $this->messages;
    }
}
