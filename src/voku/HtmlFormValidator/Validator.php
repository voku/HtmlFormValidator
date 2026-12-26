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
use Respect\Validation\Validatable;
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
     * Methods of "UTF8" that are no filter: they read files or other input, call a function or print something.
     */
    private const NOT_ALLOWED_FILTERS = [
        'callback',
        'chr_map',
        'file_get_contents',
        'file_has_bom',
        'filter_input',
        'filter_input_array',
        'is_binary_file',
        'showsupport',
    ];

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
     * The keys from "$rules_list" of the rules that check every address of an <input type="email" multiple> on its own.
     *
     * @var bool[][][]
     */
    private $email_list_rules = [];

    /**
     * Fields without "data-validator", see "parseInputForRules()".
     *
     * @var bool[][]
     */
    private $default_fields = [];

    /**
     * The values that only a hidden field in front of a checkbox, radio or select box can send, e.g. the "0" in
     * <input type="hidden" name="foo" value="0"><input type="checkbox" name="foo" value="1">
     *
     * @var In[]
     */
    private $hidden_values = [];

    /**
     * The XPath of every element with this name.
     *
     * @var string[][]
     */
    private $field_paths = [];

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
                if (\is_scalar($currentFieldData)) {
                    $currentFieldData = (string) $currentFieldData;
                }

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

        if (
            !\is_callable([UTF8::class, $fieldFilter])
            ||
            \in_array(\strtolower($fieldFilter), self::NOT_ALLOWED_FILTERS, true)
        ) {
            throw new UnknownFilter(
                'No filter available for "' . $fieldFilter . '"'
            );
        }

        // The reflection ignores the "strict_types" of this file: the value can be a number, e.g. from JSON,
        // and the arguments from the html are strings.
        return (new \ReflectionMethod(UTF8::class, $fieldFilter))->invokeArgs(null, $fieldFilterArgs);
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
        $name = $field;
        $keys = [];
        if (\preg_match('/^([^\[]+)((?:\[[^]]*])+)/', $field, $matches)) {
            $name = $matches[1];
            $keys = \explode('][', \substr($matches[2], 1, -1));
        }

        // PHP changes the name in "$_POST": "foo.bar" and "foo bar" -> "foo_bar"
        $values = [$htmlElementValues[$name] ?? $htmlElementValues[\strtr(\ltrim($name, ' '), ' .[', '___')] ?? null];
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
        $this->email_list_rules = [];
        $this->default_fields = [];
        $this->hidden_values = [];
        $this->field_paths = [];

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

        $htmlElementTagSelector = 'input, textarea, select, button';

        // get the <input>-elements from the htmlElement
        $inputFields = [];
        foreach ($htmlElement->find($htmlElementTagSelector) as $inputField) {
            // the browser does not send fields that belong to another form
            if (
                $htmlElement->tag === 'form'
                &&
                $inputField->hasAttribute('form')
                &&
                $inputField->getAttribute('form') !== $htmlElement->id
                &&
                !$inputField->hasAttribute('data-validator')
            ) {
                continue;
            }

            $inputFields[(string) $inputField->getNode()->getNodePath()] = $inputField;
        }

        // get the <input>-elements with a matching form="id", in the order of the document: this is also the order of the request
        if (\strpos($htmlElementHelperId, 'html-element-validator-tmp') !== 0) {
            $innerFields = $inputFields;
            $inputFields = [];
            foreach ($this->htmlElementDocument->find($htmlElementTagSelector) as $inputField) {
                $path = (string) $inputField->getNode()->getNodePath();
                if (isset($innerFields[$path]) || $inputField->getAttribute('form') === $htmlElementHelperId) {
                    $inputFields[$path] = $inputField;
                }
            }
        }

        // get the values that the browser can send for checkboxes, radios and select boxes
        $selectableValues = [];
        $textFields = [];
        $subKeys = [];
        $visibleValues = [];
        $hiddenValues = [];
        $hiddenValuesInFront = [];
        $decodeValue = static function (string $value): string {
            // "html_entity_decode()" ignores the entity of a carriage return
            $value = \html_entity_decode((string) \preg_replace('/&#(?:0*13|x0*d);/i', "\r", $value), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

            // the kind of the line break is ignored, see "Rules\In"
            return \str_replace(["\r\n", "\r"], "\n", $value);
        };
        foreach ($inputFields as $path => $inputField) {
            $inputName = $inputField->getAttribute('name');
            $inputType = \strtolower($inputField->getAttribute('type'));

            if ($inputField->tag !== 'button') {
                $this->field_paths[$inputName][] = $path;
            }

            // PHP uses the last value, so only the value of a hidden field in front can be replaced
            if ($inputField->tag === 'select' || $inputType === 'checkbox' || $inputType === 'radio') {
                $hiddenValuesInFront[$inputName] = $hiddenValues[\preg_replace('/\[]$/D', '', $inputName)] ?? [];
            }

            // "foo[bar][]" is also a part of "foo[bar]" and "foo"
            $parentName = $inputName;
            while (($subKeyPos = \strrpos($parentName, '[')) !== false) {
                $subKey = \substr($parentName, $subKeyPos);
                $parentName = \substr($parentName, 0, $subKeyPos);
                $subKeys[$parentName][$subKey] = true;
            }

            if ($inputField->tag !== 'select') {
                if (
                    $inputField->tag !== 'button'
                    &&
                    !\in_array($inputType, ['checkbox', 'radio', 'hidden', 'submit', 'button', 'reset', 'image'], true)
                ) {
                    $textFields[$inputName] = true;
                }

                $defaultValue = $inputType === 'checkbox' || $inputType === 'radio' ? 'on' : '';
                $value = $inputField->hasAttribute('value') ? $inputField->getAttribute('value') : $defaultValue;
                $value = $decodeValue($value);
                $selectableValues[$inputName][$value] = $value;
                if ($inputType === 'hidden') {
                    $hiddenValues[$inputName][$value] = $value;
                } else {
                    $visibleValues[$inputName][$value] = $value;
                }

                continue;
            }

            $isFirstOption = true;
            foreach ($inputField->getElementsByTagName('option') as $option) {
                if ($option->hasAttribute('value')) {
                    $value = $decodeValue($option->getAttribute('value'));
                } else {
                    $value = \trim((string) \preg_replace('/[ \t\n\f\r]+/', ' ', $decodeValue($option->text())), ' ');
                }

                // e.g. "<option value="">Please choose</option>", the browser does not accept it for a required field
                $isPlaceholder = $isFirstOption
                                 && $value === ''
                                 && $inputField->hasAttribute('required')
                                 && !$inputField->hasAttribute('multiple')
                                 && (int) $inputField->getAttribute('size') <= 1
                                 && $option->getNode()->parentNode->nodeName === 'select';
                $isFirstOption = false;
                if ($isPlaceholder) {
                    continue;
                }

                $selectableValues[$inputName][$value] = $value;
                $visibleValues[$inputName][$value] = $value;
            }
        }

        foreach ($inputFields as $inputField) {
            if ($inputField->tag === 'button') {
                continue;
            }

            $inputName = $inputField->getAttribute('name');
            $inputValues = $selectableValues[$inputName] ?? [];
            $inputHiddenValues = $hiddenValuesInFront[$inputName] ?? [];
            // other fields can also send a value for this name, e.g. a text field "foo[bar]" for the checkboxes "foo[]"
            $isMixed = isset($textFields[$inputName]) || isset($subKeys[$inputName]);

            if (\substr($inputName, -2) === '[]') {
                $parentName = \substr($inputName, 0, -2);
                // e.g. "<input type="hidden" name="foo" value="">" for a "<select name="foo[]" multiple>"
                $inputValues += $selectableValues[$parentName] ?? [];
                $inputHiddenValues += $hiddenValues[$inputName] ?? [];
                $isMixed = $isMixed || isset($textFields[$parentName]) || \count($subKeys[$parentName] ?? []) > 1;
            }

            $inputHiddenValues = \array_diff_key($inputHiddenValues, $visibleValues[$inputName] ?? []);
            if (!$isMixed && $inputHiddenValues !== []) {
                $this->hidden_values[$inputName] = new In($inputHiddenValues);
            }

            if (!$isMixed || $inputField->hasAttribute('data-validator')) {
                $this->parseInputForRules($inputField, $htmlElementHelperId, $inputValues);
            }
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
        $isRequired = $htmlElementField->hasAttribute('required');

        if (!$htmlElementField->hasAttribute('data-validator')) {
            // the values of checkboxes, radios and select boxes are always checked
            if (!$isSelectable || $inputName === '') {
                return;
            }

            // The browser does not send disabled fields: "disabled" or "<fieldset disabled>", except for its first "<legend>".
            $node = $htmlElementField->getNode();
            if (
                $isRequired
                &&
                $node->ownerDocument !== null
                &&
                (new \DOMXPath($node->ownerDocument))->evaluate(
                    '@disabled or count(ancestor::fieldset[@disabled])'
                    . ' > count(ancestor::legend[not(preceding-sibling::legend)]/parent::fieldset[@disabled])',
                    $node
                )
            ) {
                $isRequired = false;
            }

            // keep the rules from another element of the group
            if (isset($this->rules[$htmlElementHelperId][$inputName])) {
                if ($isRequired) {
                    $this->required_rules[$htmlElementHelperId][$inputName] = $this->rules[$htmlElementHelperId][$inputName];
                }

                return;
            }

            $this->default_fields[$htmlElementHelperId][$inputName] = true;
        } else {
            unset($this->default_fields[$htmlElementHelperId][$inputName]);
        }

        $inputRules = \preg_split("/\|+(?![^(?:]*\))/", $inputRule, -1, \PREG_SPLIT_NO_EMPTY) ?: [];
        $isEmailList = $inputType === 'email' && $htmlElementField->hasAttribute('multiple');
        $emailListRules = [];

        if (\stripos($inputRule, 'auto') !== false) {
            //
            // select default rule by input-type
            //

            if ($inputType) {
                $selectedRule = $this->autoSelectRuleByInputType($inputType);
                if ($selectedRule) {
                    if ($isEmailList) {
                        $emailListRules[\count($inputRules)] = true;
                    }
                    $inputRules[] = $selectedRule;
                }
            }

            //
            // html5 pattern to regex
            //

            $inputPattern = \html_entity_decode($htmlElementField->getAttribute('pattern'), \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
            if ($inputPattern !== '') {
                // The regex needs the "u"-modifier, but then e.g. "\d" and "\w" would match more than in the browser.
                $classes = [
                    '\d' => '0-9',
                    '\D' => '\x00-\x2f\x3a-\x{10ffff}',
                    '\w' => '0-9A-Z_a-z',
                    '\W' => '\x00-\x2f\x3a-\x40\x5b-\x5e\x60\x7b-\x{10ffff}',
                    '\s' => '\x09-\x0d\x20\x{a0}\x{1680}\x{2000}-\x{200a}\x{2028}\x{2029}\x{202f}\x{205f}\x{3000}\x{feff}',
                    '\S' => '\x00-\x08\x0e-\x1f\x21-\x{9f}\x{a1}-\x{167f}\x{1681}-\x{1fff}\x{200b}-\x{2027}\x{202a}-\x{202e}'
                            . '\x{2030}-\x{205e}\x{2060}-\x{2fff}\x{3001}-\x{fefe}\x{ff00}-\x{10ffff}',
                ];
                $notInBrackets = [
                    '.'  => '[^\n\r\x{2028}\x{2029}]',
                    '\b' => '(?:(?<=[0-9A-Z_a-z])(?![0-9A-Z_a-z])|(?<![0-9A-Z_a-z])(?=[0-9A-Z_a-z]))',
                    '\B' => '(?:(?<=[0-9A-Z_a-z])(?=[0-9A-Z_a-z])|(?<![0-9A-Z_a-z])(?![0-9A-Z_a-z]))',
                ];
                $isInBrackets = false;
                $inputPattern = \preg_replace_callback(
                    '/\\\\.|[\[\]\/.]/s',
                    static function (array $match) use ($classes, $notInBrackets, &$isInBrackets): string {
                        if (isset($classes[$match[0]])) {
                            return $isInBrackets ? $classes[$match[0]] : '[' . $classes[$match[0]] . ']';
                        }

                        if (!$isInBrackets && isset($notInBrackets[$match[0]])) {
                            return $notInBrackets[$match[0]];
                        }

                        if ($match[0] === '[' || $match[0] === ']') {
                            $isInBrackets = $match[0] === '[';
                        }

                        return $match[0] === '/' ? '\/' : $match[0];
                    },
                    $inputPattern
                );

                // the browser compares the pattern with the complete value, or with every address of a list
                if ($isEmailList) {
                    $emailListRules[\count($inputRules)] = true;
                }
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
        $this->email_list_rules[$htmlElementHelperId][$inputName] = $emailListRules;
        $this->rules[$htmlElementHelperId][$inputName] = \implode('|', $inputRules);

        // another element of the group can be required
        if ($isRequired || isset($this->required_rules[$htmlElementHelperId][$inputName])) {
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
        $validatorResult = new ValidatorResult($this->htmlElementDocument, $this->field_paths);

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
                    $submittedValues = (array) $submittedValue;
                }

                // e.g. the "0" of a hidden field, because the checkbox was not checked: this is no answer for a required field
                if ($isRequired && isset($this->hidden_values[$field])) {
                    $isAnswer = function ($value) use ($field): bool {
                        return !$this->hidden_values[$field]->validate($value);
                    };
                    if (\array_filter($submittedValues, $isAnswer) === [] || \array_filter($currentFieldValues, $isAnswer) === []) {
                        $currentFieldValues = [null];
                        $submittedValues = [null];
                    }
                }

                // The browser never sends an array here, and rules like "notEmpty" or "maxLength" would accept it.
                if (!$isFile && \array_filter($submittedValues, '\is_array') !== []) {
                    $fieldRules = ['scalarVal'];
                }

                $hasPassed = true;
                foreach ($fieldRules as $ruleKey => $fieldRule) {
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
                            // the factory always uses the rules from "Respect\\Validation" first
                            $respectValidator = null;
                            foreach ($this->rules_namespaces['prepend'] as $rules_namespace) {
                                $ruleClass = $rules_namespace . $validationClass;
                                if (
                                    \is_subclass_of($ruleClass, Validatable::class)
                                    &&
                                    ($ruleReflection = new \ReflectionClass($ruleClass))->isInstantiable()
                                ) {
                                    $respectValidator = $ruleReflection->newInstanceArgs($validationClassArgs ?? []);

                                    break;
                                }
                            }

                            if ($respectValidator === null) {
                                $respectValidator = $respectValidatorFactory->rule($validationClass, $validationClassArgs ?? []);
                            }
                        } catch (ComponentException | \ReflectionException $componentException) {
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

                        // a filter like "escape" can change a value from the form, but e.g. "in(foo)" checks the filtered value
                        if (
                            $validationClassArray['object']
                            &&
                            $respectValidator instanceof In
                            &&
                            $respectValidator->validate($submittedValues[$key])
                        ) {
                            continue;
                        }

                        // one message per rule is enough, a request can contain thousands of wrong values
                        try {
                            if (\is_string($value) && isset($this->email_list_rules[$htmlElementHelperId][$field][$ruleKey])) {
                                foreach (\explode(',', $value) as $email) {
                                    // only spaces: a line break or a tab is never valid
                                    if (!$respectValidator->validate(\trim($email, ' '))) {
                                        throw $respectValidator->reportError($value);
                                    }
                                }
                            } else {
                                $respectValidator->assert($value);
                            }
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

                // do not write into the html without "data-validator"
                if ($hasPassed === true && !isset($this->default_fields[$htmlElementHelperId][$field])) {
                    $validatorResult->setValue($field, $currentFieldValue);
                }
            }
        }

        $validatorResult->writeErrorsIntoTheDom();

        return $validatorResult;
    }
}
