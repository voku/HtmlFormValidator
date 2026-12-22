<?php

declare(strict_types=1);

namespace voku\HtmlFormValidator;

use Respect\Validation\Exceptions\ComponentException;
use Respect\Validation\Exceptions\NestedValidationException;
use Respect\Validation\Exceptions\ValidationException;
use Respect\Validation\Factory;
use Respect\Validation\Rules\AbstractRule;
use Respect\Validation\Rules\Date;
use Respect\Validation\Rules\HexRgbColor;
use Respect\Validation\Rules\NumericVal;
use Respect\Validation\Rules\Phone;
use Respect\Validation\Rules\Url;
use voku\helper\HtmlDomParser;
use voku\helper\SimpleHtmlDomInterface;
use voku\helper\UTF8;
use voku\HtmlFormValidator\Exceptions\NoValidationRule;
use voku\HtmlFormValidator\Exceptions\UnknownFilter;
use voku\HtmlFormValidator\Exceptions\UnknownValidationRule;
use voku\HtmlFormValidator\Rules\In;

class Validator
{
    /**
     * @var HtmlDomParser
     */
    private $htmlElementDocument;

    /**
     * @var string[][]
     */
    private $rules = [];

    /**
     * @var string[][]
     */
    private $required_rules = [];

    /**
     * The same rules as in "$rules", but one by one: the values of an "<option>" and a "pattern" can contain a "|".
     *
     * @var string[][][]
     */
    private $rules_list = [];

    /**
     * @var bool[][]
     */
    private $file_fields = [];

    /**
     * Fields without "data-validator", see "parseInputForRules()".
     *
     * @var bool[][]
     */
    private $default_fields = [];

    /**
     * @var string[][]
     */
    private $rules_namespaces;

    /**
     * @var string[][]
     */
    private $filters = [];

    /**
     * @var callable[]
     */
    private $filters_custom = [];

    /**
     * @var callable|null
     */
    private $translator;

    /**
     * @var ValidatorRulesManager
     */
    private $validatorRulesManager;

    /**
     * @var string
     */
    private $selector;

    /**
     * @param string $html
     * @param string $selector
     */
    public function __construct($html, $selector = '')
    {
        $this->rules_namespaces['append'] = [];
        $this->rules_namespaces['prepend'] = [];
        $this->prependRulesNamespace('voku\\HtmlFormValidator\\Rules');

        $this->validatorRulesManager = new ValidatorRulesManager();

        $this->htmlElementDocument = HtmlDomParser::str_get_html($html);
        $this->selector = $selector;

        $this->parseHtmlDomForRules();
    }

    /**
     * @param string   $name   <p>A name for the "data-filter"-attribute in the dom.</p>
     * @param callable $filter <p>A custom filter.</p>
     *
     * @return void
     */
    public function addCustomFilter(string $name, callable $filter)
    {
        $this->filters_custom[$name] = $filter;
    }

    /**
     * @param string                     $name      <p>A name for the "data-validator"-attribute in the dom.</p>
     * @param AbstractRule|class-string<AbstractRule> $validator <p>A custom validation class.</p>
     *
     * @return void
     */
    public function addCustomRule(string $name, $validator)
    {
        $this->validatorRulesManager->addCustomRule($name, $validator);
    }

    /**
     * @param mixed  $currentFieldData
     * @param string $fieldFilter
     *
     * @throws UnknownFilter
     *
     * @return mixed|string|null
     */
    private function applyFilter($currentFieldData, string $fieldFilter)
    {
        if ($currentFieldData === null) {
            return null;
        }

        // filter every element on its own, otherwise the other elements would be arguments of the filter
        if (\is_array($currentFieldData)) {
            foreach ($currentFieldData as $key => $value) {
                $currentFieldData[$key] = $this->applyFilter($value, $fieldFilter);
            }

            return $currentFieldData;
        }

        //
        // fixed filters
        //

        switch ($fieldFilter) {
            case 'escape':
                return \htmlentities($currentFieldData, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
        }

        //
        // get arguments
        //

        [$fieldFilter, $fieldFilterArgs] = ValidatorHelpers::getArgsFromString($fieldFilter);
        \assert(\is_string($fieldFilter));
        \assert(\is_array($fieldFilterArgs));

        \array_unshift($fieldFilterArgs, $currentFieldData);

        //
        // custom filters
        //

        if (isset($this->filters_custom[$fieldFilter])) {
            return \call_user_func_array($this->filters_custom[$fieldFilter], $fieldFilterArgs);
        }

        //
        // dynamic filters
        //

        if (\method_exists(UTF8::class, $fieldFilter)) {
            $currentFieldData = \call_user_func_array([UTF8::class, $fieldFilter], $fieldFilterArgs);
        } else {
            throw new UnknownFilter(
                'No filter available for "' . $fieldFilter . '"'
            );
        }

        return $currentFieldData;
    }

    /**
     * @param string $type
     *
     * @return string|null
     */
    public function autoSelectRuleByInputType(string $type)
    {
        $matchingArray = [
            'email'  => \voku\HtmlFormValidator\Rules\Email::class,
            'url'    => Url::class,
            'color'  => HexRgbColor::class,
            'number' => NumericVal::class,
            'range'  => NumericVal::class,
            'tel'    => Phone::class,
            'date'   => Date::class,
            // -> this need localisation e.g. for german / us / etc.
            //'time'   => Time::class,
            //'month'  => Month::class,
            //'week'   => Week::class,
        ];

        return $matchingArray[$type] ?? null;
    }

    /**
     * @param string $phpNamespace
     *
     * @return string
     */
    private function filterRulesNamespace(string $phpNamespace): string
    {
        $namespaceSeparator = '\\';
        $rulePrefix = \rtrim($phpNamespace, $namespaceSeparator);

        return $rulePrefix . $namespaceSeparator;
    }

    /**
     * Get the filters that will be applied.
     *
     * @return string[][]
     */
    public function getAllFilters(): array
    {
        return $this->filters;
    }

    /**
     * Get the rules that will be applied.
     *
     * @return string[][]
     */
    public function getAllRules(): array
    {
        return $this->rules;
    }

    /**
     * @param array<mixed> $htmlElementValues
     * @param string $field
     *
     * @return mixed|null
     */
    private function getCurrentFieldValue(array $htmlElementValues, string $field)
    {
        // "foo[bar][]" -> "foo", "bar", ""
        $keys = [$field];
        if (\preg_match('/^([^\[]+)\[(.*)]$/Ds', $field, $matches)) {
            $keys = \array_merge([$matches[1]], \explode('][', $matches[2]));
        }

        $values = [$htmlElementValues];
        foreach ($keys as $key) {
            $valuesInner = [];
            foreach ($values as $value) {
                if ($key !== '') {
                    $valuesInner[] = $value[$key] ?? null;
                } elseif (\is_array($value)) {
                    \array_push($valuesInner, ...\array_values($value));
                } elseif ($value !== null) {
                    $valuesInner[] = $value;
                }
            }
            $values = $valuesInner;
        }

        if (\in_array('', $keys, true)) {
            return $values === [] ? null : $values;
        }

        return $values[0];
    }

    /**
     * @return string
     */
    public function getHtml(): string
    {
        return $this->htmlElementDocument->html();
    }

    /**
     * Get the required rules that will be applied.
     *
     * @return string[][]
     */
    public function getRequiredRules(): array
    {
        return $this->required_rules;
    }

    /**
     * Find the first html-element on page or via css-selector, and parse <input>-elements.
     *
     * @return bool
     */
    public function parseHtmlDomForRules(): bool
    {
        // init
        $this->rules = [];
        $this->rules_list = [];
        $this->file_fields = [];
        $this->default_fields = [];

        if ($this->selector) {
            $htmlElement = $this->htmlElementDocument->findOneOrFalse($this->selector);
        } else {
            $htmlElement = $this->htmlElementDocument->findOneOrFalse('form');
        }

        if (!$htmlElement) {
            return false;
        }

        // get the "<form>"-id
        if ($htmlElement->id) {
            $htmlElementHelperId = $htmlElement->id;
        } elseif ($this->selector) {
            $htmlElementHelperId = 'html-element-validator-tmp-' . $this->selector;
        } else {
            $cssClassesTmp = \str_replace(
                ' ',
                '.',
                $htmlElement->getAttribute('class')
            );
            $nodePath = $htmlElement->getNode()->getNodePath();
            if (\strpos($nodePath, '/simplevokuwrapper/') !== false) {
                $nodePath = \str_replace('/simplevokuwrapper', '', $nodePath);
            }
            $fakeCssSelector = $nodePath . '/' . $cssClassesTmp;

            $htmlElementHelperId = 'html-element-validator-tmp-' . $fakeCssSelector;
        }

        $htmlElementTagSelector = 'input, textarea, select';

        // get the <input>-elements from the htmlElement
        $inputFields = [];
        foreach ($htmlElement->find($htmlElementTagSelector) as $inputField) {
            $inputFields[] = $inputField;
        }

        // get the <input>-elements with a matching form="id"
        if (\strpos($htmlElementHelperId, 'html-element-validator-tmp') !== 0) {
            foreach ($this->htmlElementDocument->find($htmlElementTagSelector) as $inputField) {
                if ($inputField->getAttribute('form') === $htmlElementHelperId) {
                    $inputFields[] = $inputField;
                }
            }
        }

        // get the values that the browser can send for checkboxes, radios and select boxes
        $selectableValues = [];
        foreach ($inputFields as $inputField) {
            $inputName = $inputField->getAttribute('name');

            if ($inputField->tag !== 'select') {
                $value = $inputField->hasAttribute('value') ? $inputField->getAttribute('value') : 'on';
                $value = \html_entity_decode($value, \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
                $selectableValues[$inputName][$value] = $value;

                continue;
            }

            foreach ($inputField->getElementsByTagName('option') as $option) {
                if ($option->hasAttribute('value')) {
                    $value = \html_entity_decode($option->getAttribute('value'), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
                } else {
                    $value = \html_entity_decode($option->text(), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
                    $value = \trim((string) \preg_replace('/[ \t\n\f\r]+/', ' ', $value), ' ');
                }

                // e.g. "<option value="">Please choose</option>"
                if ($value === '' && $inputField->hasAttribute('required')) {
                    continue;
                }

                $selectableValues[$inputName][$value] = $value;
            }
        }

        foreach ($inputFields as $inputField) {
            $this->parseInputForRules($inputField, $htmlElementHelperId, $selectableValues[$inputField->getAttribute('name')] ?? []);
            $this->parseInputForFilter($inputField, $htmlElementHelperId);
        }

        return true;
    }

    /**
     * Determine if element has filter attributes, and save the given filter.
     *
     * @param SimpleHtmlDomInterface $inputField
     * @param string        $htmlElementHelperId
     *
     * @return void
     */
    private function parseInputForFilter(SimpleHtmlDomInterface $inputField, string $htmlElementHelperId)
    {
        if (!$inputField->hasAttribute('data-filter')) {
            return;
        }

        $inputName = $inputField->getAttribute('name');
        $inputFilter = $inputField->getAttribute('data-filter');

        if (!$inputFilter) {
            $inputFilter = 'htmlentities';
        }

        $this->filters[$htmlElementHelperId][$inputName] = $inputFilter;
    }

    /**
     * Determine if element has validator attributes, and save the given rule.
     *
     * @param SimpleHtmlDomInterface $htmlElementField
     * @param string                 $htmlElementHelperId
     * @param string[]               $selectableValues    <p>The values from all elements with the same name.</p>
     *
     * @return void
     */
    private function parseInputForRules(
        SimpleHtmlDomInterface $htmlElementField,
        string $htmlElementHelperId,
        array $selectableValues
    ) {
        $inputName = $htmlElementField->getAttribute('name');
        $inputType = \strtolower($htmlElementField->getAttribute('type'));
        $inputRule = $htmlElementField->getAttribute('data-validator');
        $isSelectable = $htmlElementField->tag === 'select' || $inputType === 'checkbox' || $inputType === 'radio';

        if (!$htmlElementField->hasAttribute('data-validator')) {
            // the values of checkboxes, radios and select boxes are always checked
            if (!$isSelectable || $inputName === '') {
                return;
            }

            // keep the rules from another element of the group
            if (isset($this->rules[$htmlElementHelperId][$inputName])) {
                if ($htmlElementField->hasAttribute('required')) {
                    $this->required_rules[$htmlElementHelperId][$inputName] = $this->rules[$htmlElementHelperId][$inputName];
                }

                return;
            }

            $this->default_fields[$htmlElementHelperId][$inputName] = true;
        } else {
            unset($this->default_fields[$htmlElementHelperId][$inputName]);
        }

        $inputRules = \preg_split("/\|+(?![^(?:]*\))/", $inputRule, -1, \PREG_SPLIT_NO_EMPTY) ?: [];

        if (\stripos($inputRule, 'auto') !== false) {
            //
            // select default rule by input-type
            //

            if ($inputType) {
                $selectedRule = $this->autoSelectRuleByInputType($inputType);
                if ($selectedRule) {
                    $inputRules[] = $selectedRule;
                }
            }

            //
            // html5 pattern to regex
            //

            $inputPattern = \html_entity_decode($htmlElementField->getAttribute('pattern'), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
            if ($inputPattern !== '') {
                // The regex needs the "u"-modifier, but then "\d" and "\w" would match more than in the browser.
                $asciiClasses = [
                    '\d' => '0-9',
                    '\D' => '\x00-\x2f\x3a-\x{10ffff}',
                    '\w' => '0-9A-Z_a-z',
                    '\W' => '\x00-\x2f\x3a-\x40\x5b-\x5e\x60\x7b-\x{10ffff}',
                ];
                $isInBrackets = false;
                $inputPattern = \preg_replace_callback(
                    '/\\\\.|[\[\]\/]/s',
                    static function (array $match) use ($asciiClasses, &$isInBrackets): string {
                        if (isset($asciiClasses[$match[0]])) {
                            return $isInBrackets ? $asciiClasses[$match[0]] : '[' . $asciiClasses[$match[0]] . ']';
                        }

                        if ($match[0] === '[' || $match[0] === ']') {
                            $isInBrackets = $match[0] === '[';
                        }

                        return $match[0] === '/' ? '\/' : $match[0];
                    },
                    $inputPattern
                );

                // the browser compares the pattern with the complete value
                $inputRules[] = 'regex(' . \serialize('/^(?:' . $inputPattern . ')$/Du') . ')';
            }

            //
            // min- / max values
            //

            $inputMinLength = $htmlElementField->getAttribute('minlength');
            if ($inputMinLength) {
                $inputRules[] = 'minLength(' . \serialize($inputMinLength) . ')';
            }

            $inputMaxLength = $htmlElementField->getAttribute('maxlength');
            if ($inputMaxLength) {
                $inputRules[] = 'maxLength(' . \serialize($inputMaxLength) . ')';
            }

            $inputMin = $htmlElementField->getAttribute('min');
            if ($inputMin) {
                $inputRules[] = 'min(' . \serialize($inputMin) . ')';
            }

            $inputMax = $htmlElementField->getAttribute('max');
            if ($inputMax) {
                $inputRules[] = 'max(' . \serialize($inputMax) . ')';
            }
        }

        if (
            $isSelectable
            &&
            \stripos($inputRule, 'NonStrict') === false
            &&
            \stripos($inputRule, 'non-strict') === false
        ) {
            $selectableValues = \array_values($selectableValues);
            $inRule = 'in(' . \serialize($selectableValues) . ')';
            $this->validatorRulesManager->addCustomRule($inRule, new In($selectableValues));
            $inputRules[] = $inRule;
        }

        $this->rules_list[$htmlElementHelperId][$inputName] = $inputRules;
        $this->rules[$htmlElementHelperId][$inputName] = \implode('|', $inputRules);

        if ($htmlElementField->hasAttribute('required')) {
            $this->required_rules[$htmlElementHelperId][$inputName] = $this->rules[$htmlElementHelperId][$inputName];
        }

        if ($inputType === 'file') {
            $this->file_fields[$htmlElementHelperId][$inputName] = true;
        }
    }

    /**
     * @param string $phpNamespace <p>e.g.: "voku\\HtmlFormValidator\\Rules"</p>
     *
     * @return $this
     */
    public function appendRulesNamespace(string $phpNamespace): self
    {
        $this->rules_namespaces['append'][] = $this->filterRulesNamespace($phpNamespace);

        return $this;
    }

    /**
     * @param string $phpNamespace <p>e.g.: "voku\\HtmlFormValidator\\Rules"</p>
     *
     * @return $this
     */
    public function prependRulesNamespace(string $phpNamespace): self
    {
        \array_unshift($this->rules_namespaces['prepend'], $this->filterRulesNamespace($phpNamespace));

        return $this;
    }

    /**
     * @return callable|null
     */
    public function getTranslator()
    {
        return $this->translator;
    }

    /**
     * @param callable $translator
     *
     * @return Validator
     */
    public function setTranslator(callable $translator): self
    {
        $this->translator = $translator;

        return $this;
    }

    /**
     * Loop the htmlElement data through htmlElement rules.
     *
     * @param array<mixed> $htmlElementValues
     * @param bool  $useNoValidationRuleException
     *
     * @throws UnknownValidationRule
     *
     * @return ValidatorResult
     */
    public function validate(array $htmlElementValues, $useNoValidationRuleException = false): ValidatorResult
    {
        if (
            $useNoValidationRuleException === true
            &&
            \count($this->rules) === 0
        ) {
            throw new NoValidationRule(
                'No rules defined in the html.'
            );
        }

        // init
        $validatorResult = new ValidatorResult($this->htmlElementDocument);

        foreach ($this->rules_list as $htmlElementHelperId => $htmlElementFields) {
            foreach ($htmlElementFields as $field => $fieldRules) {
                // "$_FILES" contains an array for every file, also without "[]" in the name
                $isFile = isset($this->file_fields[$htmlElementHelperId][$field]);

                $currentFieldValue = $this->getCurrentFieldValue($htmlElementValues, $isFile ? \str_replace('[]', '', $field) : $field);
                $submittedValue = $currentFieldValue;

                //
                // use the filter
                //

                if (isset($this->filters[$htmlElementHelperId][$field])) {
                    $filtersOuter = $this->filters[$htmlElementHelperId][$field];
                    $fieldFilters = \preg_split("/\|+(?![^(]*\))/", $filtersOuter);

                    if ($fieldFilters !== false) {
                        foreach ($fieldFilters as $fieldFilter) {
                            if (!$fieldFilter) {
                                continue;
                            }

                            $currentFieldValue = $this->applyFilter($currentFieldValue, $fieldFilter);
                        }
                    }
                }

                //
                // save the new values into the result-object
                //

                $validatorResult->saveValue($field, $currentFieldValue);

                //
                // skip validation, if there was no value and validation is not required
                //

                $isRequired = isset($this->required_rules[$htmlElementHelperId][$field]);

                if ($currentFieldValue === null && !$isRequired) {
                    continue;
                }

                //
                // use the validation rules from the dom
                //

                // check every value of e.g. "foo[]" on its own
                $currentFieldValues = [$currentFieldValue];
                $submittedValues = [$submittedValue];
                if (!$isFile && \is_array($currentFieldValue) && \strpos($field, '[]') !== false) {
                    $currentFieldValues = $currentFieldValue;
                    $submittedValues = $submittedValue;
                }

                // The browser never sends an array here, and rules like "notEmpty" or "maxLength" would accept it.
                if (!$isFile && \array_filter($submittedValues, '\is_array') !== []) {
                    $fieldRules = ['scalarVal'];
                }

                $hasPassed = true;
                foreach ($fieldRules as $fieldRule) {
                    if (!$fieldRule) {
                        continue;
                    }

                    $validationClassArray = $this->validatorRulesManager->getClassViaAlias($fieldRule);

                    if ($validationClassArray['object']) {
                        $validationClass = $validationClassArray['object'];
                    } elseif ($validationClassArray['class']) {
                        $validationClass = $validationClassArray['class'];
                    } else {
                        $validationClass = null;
                    }

                    $validationClassArgs = $validationClassArray['classArgs'] ?? null;

                    if ($validationClass instanceof AbstractRule) {
                        $respectValidator = $validationClass;
                    } else {
                        $respectValidatorFactory = new Factory();
                        foreach ($this->rules_namespaces['prepend'] as $rules_namespace) {
                            $respectValidatorFactory = $respectValidatorFactory->withRuleNamespace($rules_namespace);
                        }
                        foreach ($this->rules_namespaces['append'] as $rules_namespace) {
                            $respectValidatorFactory = $respectValidatorFactory->withRuleNamespace($rules_namespace);
                        }
                        $translator = $this->getTranslator();
                        if ($translator) {
                            Factory::setDefaultInstance(
                                $respectValidatorFactory->withTranslator('gettext')
                            );
                        }

                        try {
                            if ($validationClassArgs !== null) {
                                $respectValidator = $respectValidatorFactory->rule($validationClass, $validationClassArgs);
                            } else {
                                $respectValidator = $respectValidatorFactory->rule($validationClass);
                            }
                        } catch (ComponentException $componentException) {
                            throw new UnknownValidationRule(
                                'No rule defined for: ' . $field . ' (rule: ' . $fieldRule . ' | class: ' . $validationClass . ')',
                                500,
                                $componentException
                            );
                        }
                    }

                    foreach ($currentFieldValues as $key => $value) {
                        if ($value === null && !$isRequired) {
                            continue;
                        }

                        // a filter like "escape" can change a value from the form
                        if ($respectValidator instanceof In && $respectValidator->validate($submittedValues[$key])) {
                            continue;
                        }

                        // one message per rule is enough, a request can contain thousands of wrong values
                        try {
                            $respectValidator->assert($value);
                        } catch (NestedValidationException $nestedValidationException) {
                            $validatorResult->setError($field, $fieldRule, $nestedValidationException->getFullMessage(), $value);
                            $hasPassed = false;

                            break;
                        } catch (ValidationException $validationException) {
                            $validatorResult->setError($field, $fieldRule, $validationException->getMessage(), $value);
                            $hasPassed = false;

                            break;
                        }
                    }
                }

                // do not write into the html without "data-validator": e.g. the first field can be a hidden field for a checkbox
                if ($hasPassed === true && !isset($this->default_fields[$htmlElementHelperId][$field])) {
                    $validatorResult->setValue($field, $currentFieldValue);
                }
            }
        }

        $validatorResult->writeErrorsIntoTheDom();

        return $validatorResult;
    }
}
