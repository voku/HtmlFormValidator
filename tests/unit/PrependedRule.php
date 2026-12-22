<?php

namespace voku\HtmlFormValidator\tests\Rules;

use Respect\Validation\Rules\AbstractRule;

/**
 * The same name as a rule from Respect\Validation.
 */
class Length extends AbstractRule
{
    /**
     * @var string
     */
    private $length;

    /**
     * @param string $length
     */
    public function __construct($length)
    {
        $this->length = $length;
    }

    /**
     * @param mixed $input
     *
     * @return bool
     */
    public function validate($input): bool
    {
        return $input === 'length ' . $this->length;
    }
}
