<?php

declare(strict_types=1);

namespace voku\HtmlFormValidator\Rules;

use Respect\Validation\Rules\AbstractRule;

/**
 * The values from the form, compared as strings: for "in" from Respect\Validation, " 10" and "1e1" are the same as "10".
 */
class In extends AbstractRule
{
    /**
     * @var string[]
     */
    protected $haystack;

    /**
     * @param string[] $haystack
     */
    public function __construct(array $haystack)
    {
        $this->haystack = $haystack;
    }

    /**
     * @param mixed $input
     *
     * @return bool
     */
    public function validate($input): bool
    {
        return \is_scalar($input) && \in_array((string) $input, $this->haystack, true);
    }
}
