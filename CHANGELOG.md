# Changelog

### Unreleased

- **breaking:** the values of `<select>`, checkboxes and radios are now also checked without `data-validator`, as described
  in the README: only the values from the form are valid. If you add options with JavaScript, use
  `data-validator="non-strict"`. These fields are now also part of `getValues()`, `getAllRules()` and `getRequiredRules()`.
  They are not checked, if a text field has the same name (e.g. `foo[other]` for `foo[]`), and `required` is ignored for
  disabled fields
- **breaking:** a field without `[]` in its name no longer accepts an array (except `type="file"`), e.g. "notEmpty" and
  "maxLength" accepted it. The message is from the rule "scalarVal"
- fix: fields like `foo[]` or `foo[][bar]` and fields with more than four levels were never checked, and with `required`
  they were always invalid. Every value is checked on its own now, `getValues()` returns an array
- fix: the check for the values from the form
  - `-` and `_` were removed from the options: with the option "guest-user", "guestuser" and "user" were valid, but
    "guest-user" was not. With umlauts, parts of an option were valid
  - it used the text of an `<option>` instead of its `value`
  - it did not work with e.g. `&`, `|`, `\` or line breaks in an option, for a checkbox without `value` and for radios and
    checkboxes outside of the `<form>` (`form="id"`)
  - numbers were compared as numbers, e.g. "1e1" was valid for the option "10"
  - the placeholder of a required `<select>` (the first option, if it is empty) is not valid
- fix: `pattern` (with `data-validator="auto"`) must match the complete value like in the browser, before it was enough if
  a part of the value matched. Patterns with `-`, `_`, `,`, `/` or `\d` work now, and `\d`, `\w`, `\s`, `\b`
  and `.` match the same chars as in the browser. The rule in `getAllRules()` and in the
  default error message is now e.g. `/^(?:[a-z]+)$/Du`
- fix: if an array was submitted, its other values were used as arguments of the filter, e.g. "strip_tags" could keep tags.
  Every value is filtered on its own now
- fix: `data-validator="non-strict"` from the README ended in an `UnknownValidationRule` exception on a case-sensitive file
  system, only "NonStrict" worked
- fix: arguments of rules can contain `-`, `_` and `\`, e.g. `data-validator="regex(/^[a-z-]+\d$/)"`
- fix: the default error messages contain the submitted value and were written into the html
  (`data-error-template-selector`) without escaping. They are escaped now, `getErrorMessages()` still returns the
  messages unescaped. Your own messages (`data-error-message--*`) can still contain html, but html in the message
  template of a custom rule or in a translation is escaped now
- fix: single quotes in the submitted value are escaped, too, if it is used in your own message
  (e.g. `data-error-message--email="<a title='%s'>...</a>"`)
- fix: the submitted value of a `<textarea>` was written into the html without escaping, also with the filter "escape"
- fix: a `<textarea>` value with a single `&` was lost (with a PHP warning) and `%50` was changed into `P`

### 3.1.0 (2026-12-17)

- require PHP `^7.4 || ^8.0` (was `^7.3 || ^8.0`)
- require "voku/simple_html_dom" `^5.1.1` (was `~4.7`): with libxml2 >= 2.14 (e.g. ubuntu-26.04), 5.1.0 leaks its internal `<?xml encoding="UTF-8" ?>` hack as a comment, which makes setting `innertext` fail with "Not valid HTML fragment!" on PHP < 8.0 (`ValidatorTest::testWithPost` on PHP 7.4)
- allow "voku/portable-utf8" `^7.0` next to `~6.0` (7.0 requires "voku/portable-ascii" `^3.0`); the tests pass with both
- fix: a `<form>` without an `id` keeps the same rule key (`html-element-validator-tmp-...`) with simple_html_dom 5.1, whose node path then contains its internal `simplevokuwrapper` element (e.g. when the HTML starts with text)
- CI moved from Travis CI to GitHub Actions; the tests run on PHPUnit `^9.6`

### 3.0.1 (2021-12-08)

- update "portable-utf8" from v5 -> v6

### 3.0.0 (2021-01-04)
- update "respect/validation" from v1 -> v2
- min. PHP 7.3 is required
- fix bugs reported by PHPStan

### 2.1.0 (2020-04-07)
- update vendor libs
- add simple "Email"-Rule

### 2.0.1 (2019-10-21)
- update vendor libs
- fix errors reported by phpstan (level 7)

### 2.0.0 (2018-12-31)
- add support for error messages and classes from the dom

### 1.2.1 (2018-12-29)
- update vendor libs
- use phpcs fixer

### 1.2.0 (2017-12-19)
- use the "Validator"-class also without a form-tag

### 1.1.0 (2017-12-18)
- add the ability to add custom namespaces for new rules

-> via "Validator->prependRulesNamespace(string)" / "Validator->appendRulesNamespace(string)"

### 1.0.0 (2017-12-18)
- initial commit
