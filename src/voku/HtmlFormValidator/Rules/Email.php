<?php

namespace voku\HtmlFormValidator\Rules;

class Email extends \Respect\Validation\Rules\AbstractRule
{
    public function validate($input): bool
    {
        // "EmailCheck" accepts e.g. a line break at the end and invisible chars
        if (!\is_string($input) || \preg_match('/\p{C}/u', $input) !== 0) {
            return false;
        }

        return \voku\helper\EmailCheck::isValid($input);
    }
}
