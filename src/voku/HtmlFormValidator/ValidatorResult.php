<?php

declare(strict_types=1);

namespace voku\HtmlFormValidator;

use voku\helper\HtmlDomParser;
use voku\helper\SimpleHtmlDom;
use voku\helper\SimpleHtmlDomInterface;

class ValidatorResult
{
    /**
     * List of errors from validation
     *
     * @var string[][]
     */
    private $errors = [];

    /**
     * Error messages from the "data-error-message--*" attributes: they can contain html and the value is already escaped.
     *
     * @var array<string, array<string, true>>
     */
    private $errorsFromHtml = [];

    /**
     * @var array<mixed>
     */
    private $values = [];

    /**
     * @var HtmlDomParser
     */
    private $formDocument;

    /**
     * The XPath of every element with this name.
     *
     * @var string[][]
     */
    private $fieldPaths;

    /**
     * ValidatorResult constructor.
     *
     * @param HtmlDomParser $formDocument
     * @param string[][]    $fieldPaths
     */
    public function __construct($formDocument, array $fieldPaths)
    {
        $this->formDocument = clone $formDocument;
        $this->fieldPaths = $fieldPaths;
    }

    /**
     * @return int
     */
    public function countErrors(): int
    {
        return \count($this->errors);
    }

    /**
     * @return string[][]
     */
    public function getErrorMessages(): array
    {
        return $this->errors;
    }

    /**
     * @return string
     */
    public function getHtml(): string
    {
        return $this->formDocument->html();
    }

    /**
     * @return array<mixed>
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * @return bool
     */
    public function isSuccess(): bool
    {
        return $this->countErrors() === 0;
    }

    /**
     * @param string          $field
     * @param string          $fieldRule
     * @param string|string[] $errorMsg
     * @param mixed           $currentFieldValue
     *
     * @return self
     */
    public function setError(string $field, string $fieldRule, $errorMsg, $currentFieldValue): self
    {
        $inputTags = $this->getInputTags($field);
        if ($inputTags !== []) {
            $inputTags[0]->setAttribute('aria-invalid', 'true');

            // overwrite the error message if needed
            $fieldRule = (new ValidatorRulesManager())->getClassViaAlias($fieldRule)['class'];
            $errorMsgFromHtml = $this->getFirstAttribute($inputTags, 'data-error-message--' . \strtolower($fieldRule));
            if ($errorMsgFromHtml) {
                $errorMsg = \sprintf($errorMsgFromHtml, \is_array($currentFieldValue) ? '' : \htmlspecialchars((string) $currentFieldValue, \ENT_QUOTES));
                $this->errorsFromHtml[$field][$errorMsg] = true;
            }
        }

        // save the error message per field into this object
        if (\is_array($errorMsg) === false) {
            $errorMsg = [$errorMsg];
        }
        foreach ($errorMsg as &$errorMsgSingle) {
            if (
                isset($this->errors[$field])
                &&
                \in_array($errorMsgSingle, $this->errors[$field], true)
            ) {
                continue;
            }

            $this->errors[$field][] = $errorMsgSingle;
        }
        unset($errorMsgSingle);

        return $this;
    }

    /**
     * @param string $field
     * @param mixed  $value
     *
     * @return self
     */
    public function setValue(string $field, $value): self
    {
        foreach ($this->getInputTags($field) as $key => $inputTag) {
            if ($key === 0) {
                $inputTag->setAttribute('aria-invalid', 'false');
            }

            $inputType = \strtolower($inputTag->getAttribute('type'));
            if ($inputTag->tag === 'select' || $inputType === 'checkbox' || $inputType === 'radio') {
                // the value can belong to every element of the group, "val()" only compares strings
                if ($value !== null) {
                    if ($inputTag->tag !== 'select') {
                        // "val()" does not know e.g. "CheckBox"
                        $inputTag->setAttribute('type', $inputType);
                    }
                    $inputTag->val(\array_map('\strval', \array_filter((array) $value, '\is_scalar')));
                }

                continue;
            }

            if ($key !== 0) {
                continue;
            }

            $inputValue = $value;
            if (\is_string($inputValue)) {
                if ($inputTag->tag === 'textarea') {
                    // "val()" writes the text without escaping
                    $inputValue = $this->escapeText($inputValue);
                }

                // entities (e.g. from the "escape"-filter), percent-encoded chars and unicode escape sequences are
                // decoded again in the html output, if we do not preserve them
                $inputValue = HtmlDomParser::replaceToPreserveHtmlEntities($this->escapeUnicodeSequences($inputValue));
            }

            /** @noinspection UnusedFunctionResultInspection */
            $inputTag->val($inputValue);
        }

        return $this;
    }

    /**
     * Write the error messages into the dom, if needed.
     *
     * @return self
     */
    public function writeErrorsIntoTheDom(): self
    {
        foreach ($this->errors as $field => $errors) {
            $errorMsgTemplateSelector = $this->getFirstAttribute($this->getInputTags((string) $field), 'data-error-template-selector');
            if (!$errorMsgTemplateSelector) {
                continue;
            }

            $errorMsgTemplate = $this->formDocument->findOneOrFalse($errorMsgTemplateSelector);
            if (!$errorMsgTemplate) {
                continue;
            }

            $errorMsgNode = $errorMsgTemplate->getNode();
            foreach ($errors as $error) {
                // the default error messages contain the value from the user
                if (!isset($this->errorsFromHtml[$field][$error])) {
                    $error = $this->escapeText($error);
                }

                // "innertext" does not accept html that the parser changes, e.g. single quotes around an attribute
                $errorDocument = HtmlDomParser::str_get_html('<div>' . $this->escapeUnicodeSequences($error) . '</div>')->getDocument();
                if ($errorMsgNode->hasChildNodes()) {
                    $errorMsgNode->appendChild($this->formDocument->getDocument()->createTextNode(' '));
                }
                foreach ($errorDocument->getElementsByTagName('div')->item(0)->childNodes ?? [] as $node) {
                    $errorMsgNode->appendChild($this->formDocument->getDocument()->importNode($node, true));
                }
            }
        }

        return $this;
    }

    /**
     * @param string $field
     * @param mixed  $value
     *
     * @return self
     */
    public function saveValue(string $field, $value): self
    {
        $this->values[$field] = $value;

        return $this;
    }

    /**
     * Get all elements with this name from the form, hidden fields last: e.g. the hidden field in front of a checkbox.
     *
     * @param string $field
     *
     * @return SimpleHtmlDomInterface[]
     */
    private function getInputTags(string $field): array
    {
        $xPath = new \DOMXPath($this->formDocument->getDocument());
        $inputTags = [];
        $hiddenInputTags = [];
        foreach ($this->fieldPaths[$field] ?? [] as $path) {
            $nodes = $xPath->query($path);
            $node = $nodes ? $nodes->item(0) : null;
            if (!$node instanceof \DOMElement) {
                continue;
            }

            $inputTag = new SimpleHtmlDom($node, $this->formDocument);
            if (\strtolower($inputTag->getAttribute('type')) === 'hidden') {
                $hiddenInputTags[] = $inputTag;
            } else {
                $inputTags[] = $inputTag;
            }
        }

        return \array_merge($inputTags, $hiddenInputTags);
    }

    /**
     * @param SimpleHtmlDomInterface[] $inputTags
     * @param string                   $attribute
     *
     * @return string <p>The value from the first element with this attribute.</p>
     */
    private function getFirstAttribute(array $inputTags, string $attribute): string
    {
        foreach ($inputTags as $inputTag) {
            if ($inputTag->hasAttribute($attribute)) {
                return $inputTag->getAttribute($attribute);
            }
        }

        return '';
    }

    /**
     * Escape a text for the content of an html element, already existing entities are kept.
     *
     * @param string $text
     *
     * @return string
     */
    private function escapeText(string $text): string
    {
        return \htmlspecialchars($text, \ENT_NOQUOTES | \ENT_SUBSTITUTE | \ENT_HTML5, 'UTF-8', false);
    }

    /**
     * Keep e.g. "\u0041" as it is, otherwise the html output contains the char itself.
     *
     * @param string $html
     *
     * @return string
     */
    private function escapeUnicodeSequences(string $html): string
    {
        return \str_replace('\\u', '&#92;u', $html);
    }
}
