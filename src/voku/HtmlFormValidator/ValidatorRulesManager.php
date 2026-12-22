<?php

namespace voku\HtmlFormValidator;

use Respect\Validation\Rules\AbstractRule;

class ValidatorRulesManager
{
    /**
     * @var AbstractRule[]|class-string<AbstractRule>[]
     */
    private $rules = [];

    /**
     * @param string                     $name
     * @param AbstractRule|class-string<AbstractRule> $validatorClassName
     *
     * @return void
     */
    public function addCustomRule(string $name, $validatorClassName)
    {
        $this->rules[$name] = $validatorClassName;
    }

    /**
     * @param string $rule
     *
     * @return array{
     *     class: null|string,
     *     classArgs: null|array<array-key, mixed>,
     *     object: null|AbstractRule
     * }
     */
    public function getClassViaAlias(string $rule): array
    {
        if (!$rule) {
            return [
                'class'     => null,
                'classArgs' => null,
                'object'    => null,
            ];
        }

        if (isset($this->rules[$rule])) {
            $classWithNamespace = $this->rules[$rule];
        } else {
            $classWithNamespace = $rule;
        }

        if ($classWithNamespace instanceof AbstractRule) {
            return [
                'class'     => null,
                'classArgs' => null,
                'object'    => $classWithNamespace,
            ];
        }

        // the arguments first: they can contain every char
        [$class, $classArgs] = ValidatorHelpers::getArgsFromString(\trim($classWithNamespace));
        \assert(\is_string($class));

        // remove the namespace
        if (\strpos($class, '\\') !== false) {
            $class = \substr((string) \strrchr($class, '\\'), 1);
        }

        $class = \ucfirst(\trim(\str_replace(['-', '_'], '', $class)));

        // "non-strict" -> "NonStrict", otherwise the autoloader does not find the file on a case-sensitive file system
        if (\strtolower($class) === 'nonstrict') {
            $class = 'NonStrict';
        }

        /** @noinspection UnnecessaryEmptinessCheckInspection */
        return [
            'class'     => $class,
            'classArgs' => (\is_array($classArgs) && \count($classArgs) !== 0 ? $classArgs : null),
            'object'    => null,
        ];
    }
}
