<?php

declare(strict_types=1);

namespace voku\HtmlFormValidator;

use voku\helper\HtmlDomParser;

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
     * ValidatorResult constructor.
     *
     * @param HtmlDomParser $formDocument
     */
    public function __construct($formDocument)
    {
        $this->formDocument = clone $formDocument;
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
        $inputTag = $this->formDocument->findOneOrFalse('[name=\'' . $field . '\']');
        if ($inputTag) {
            $inputTag->setAttribute('aria-invalid', 'true');

            // overwrite the error message if needed
            $fieldRule = (new ValidatorRulesManager())->getClassViaAlias($fieldRule)['class'];
            $errorMsgFromHtml = $inputTag->getAttribute('data-error-message--' . \strtolower($fieldRule));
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
        $inputTag = $this->formDocument->findOneOrFalse('[name=\'' . $field . '\']');
        if ($inputTag) {
            $inputTag->setAttribute('aria-invalid', 'false');

            if ($inputTag->tag === 'textarea' && \is_string($value)) {
                // "val()" writes the text without escaping, and entities (e.g. from the "escape"-filter) and
                // percent-encoded chars are decoded again in the html output, if we do not preserve them
                $value = HtmlDomParser::replaceToPreserveHtmlEntities($this->escapeText($value));
            }

            /** @noinspection UnusedFunctionResultInspection */
            $inputTag->val($value);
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
            $inputTag = $this->formDocument->findOneOrFalse('[name=\'' . $field . '\']');
            if ($inputTag) {
                $errorMsgTemplateSelector = $inputTag->getAttribute('data-error-template-selector');
                if ($errorMsgTemplateSelector) {
                    $errorMsgTemplate = $this->formDocument->findOneOrFalse($errorMsgTemplateSelector);
                    if ($errorMsgTemplate) {
                        foreach ($errors as $error) {
                            // the default error messages contain the value from the user
                            if (!isset($this->errorsFromHtml[$field][$error])) {
                                $error = $this->escapeText((string) $error);
                            }

                            $errorMsgTemplate->innertext .= ' ' . $error;
                        }
                    }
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
}
