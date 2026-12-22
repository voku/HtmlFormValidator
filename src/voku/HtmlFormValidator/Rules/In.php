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
     * @var string|string[]
     */
    protected $haystack;

    /**
     * @var bool
     */
    protected $compareIdentical;

    /**
     * @param string|string[] $haystack         <p>All valid values, or a text that must contain the value.</p>
     * @param bool            $compareIdentical <p>Case-sensitive, only used if $haystack is a text.</p>
     */
    public function __construct($haystack, bool $compareIdentical = false)
    {
        $this->haystack = \is_array($haystack) ? \str_replace(["\r\n", "\r"], "\n", $haystack) : $haystack;
        $this->compareIdentical = $compareIdentical;
    }

    /**
     * @param mixed $input
     *
     * @return bool
     */
    public function validate($input): bool
    {
        if (!\is_array($this->haystack)) {
            return (new \Respect\Validation\Rules\In($this->haystack, $this->compareIdentical))->validate($input);
        }

        return \is_scalar($input) && \in_array(\str_replace(["\r\n", "\r"], "\n", (string) $input), $this->haystack, true);
    }
}
