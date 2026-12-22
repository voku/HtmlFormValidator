<?php

declare(strict_types=1);

namespace voku\HtmlFormValidator\Rules;

use Respect\Validation\Rules\AbstractRule;

/**
 * The values from the form, compared as strings: for "in" from Respect\Validation, " 10" and "1e1" are the same as "10".
 * The browser sends every line break as "\r\n", so the kind of the line break is ignored.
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
        $this->haystack = \str_replace(["\r\n", "\r"], "\n", $haystack);
    }

    /**
     * @param mixed $input
     *
     * @return bool
     */
    public function validate($input): bool
    {
        return \is_scalar($input) && \in_array(\str_replace(["\r\n", "\r"], "\n", (string) $input), $this->haystack, true);
    }
}
