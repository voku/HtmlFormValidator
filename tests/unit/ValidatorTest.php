<?php

use Respect\Validation\Validator as v;
use voku\HtmlFormValidator\Exceptions\UnknownFilter;
use voku\HtmlFormValidator\Exceptions\UnknownValidationRule;
use voku\HtmlFormValidator\Rules\MaxLength;
use voku\HtmlFormValidator\Rules\NonStrict;
use voku\HtmlFormValidator\Validator;
use voku\HtmlFormValidator\ValidatorRulesManager;

/**
 * @internal
 */
final class ValidatorTest extends \PHPUnit\Framework\TestCase
{
    protected function getBasicCheckboxFormStrict()
    {
        return '
        <form id="food"> 
          <h3>Kreuzen Sie die gewünschten Zutaten an:</h3> 
          <fieldset>
            <ul>
              <li> 
                <label>
                  <input  type="checkbox" 
                          name="zutat" 
                          data-validator="strict" 
                          value="salami"
                  >
                  Salami
                </label>
              </li>
              <li> 
                <label>
                   <input   type="checkbox" 
                            name="zutat" 
                            data-validator="strict" 
                            value="schinken"
                   >
                   Schinken
                </label>
              </li>
              <li>  
                <label>
                  <input  type="checkbox" 
                          name="zutat" 
                          data-validator="strict" 
                          value="sardellen"
                  >
                  Sardellen
                </label>
              </li>
            </ul> 
          </fieldset> 
        </form>
        ';
    }

    protected function getBasicRadioFormStrict()
    {
        return '
        <form id="billing">
          <p>Geben Sie Ihre Zahlungsweise an:</p>
          <fieldset>
            <input  type="radio" 
                    id="mc" 
                    data-validator="strict" 
                    name="Zahlmethode" 
                    value="Mastercard"
            >
            <label for="mc"> Mastercard</label> 
            
            <input  type="radio" 
                    id="vi" 
                    data-validator="strict" 
                    name="Zahlmethode" 
                    value="Visa"
            >
            <label for="vi"> Visa</label>
            
            <input  type="radio" 
                    id="ae" 
                    data-validator="strict" 
                    name="Zahlmethode" 
                    value="AmericanExpress"
            >
            <label for="ae"> American Express</label> 
            
          </fieldset>
        </form>
        ';
    }

    protected function getBasicSelectFormStrict()
    {
        return '
        <form action="%s" id="music">
          <label>Künstler(in):
            <select name="top5"
                    required
                    data-validator="strict|maxLength(10)|minLength(1)"   
            >
              <option>Heino</option>
              <option>Michael Jackson</option>
              <option>Tom Waits</option>
              <option>Nina Hagen</option>
              <option>Marianne Rosenberg</option>
            </select>
          </label>
        </form>
        ';
    }

    protected function getBasicSelectFormNonStrict()
    {
        return '
        <form action="%s" id="music">
          <label>Künstler(in):
            <select name="top5"
                    required
                    data-validator="' . NonStrict::class . '|' . MaxLength::class . '(10)|minLength(1)"   
            >
              <option>Heino</option>
              <option>Michael Jackson</option>
              <option>Tom Waits</option>
              <option>Nina Hagen</option>
              <option>Marianne Rosenberg</option>
            </select>
          </label>
        </form>
        ';
    }

    protected function getBasicValidForm()
    {
        return '
        <form action="%s" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="email"
                value=""
                data-validator="email|maxLength(20)"
                required="required"
            />
            <input type="submit"/>
        </form>
        ';
    }

    protected function getBasicValidFormCustom()
    {
        return '
        <form action="%s" id="foo" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="email"
                value=""
                data-validator="email"
                required="required"
            />
            <input
                type="text"
                id="lall"
                name="lall"
                value=""
                data-validator="foobar"
            />
            <button type="submit">submit</button>
        </form>
        ';
    }

    protected function getBasicValidFormCustomFilter()
    {
        return '
        <form action="%s" id="foo" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="email"
                value=""
                data-validator="email"
                required="required"
            />
            <input
                type="text"
                id="lall"
                name="lall"
                value=""
                data-validator="notEmpty"
                data-filter="append_lall"
            />
            <button type="submit">submit</button>
        </form>
        ';
    }

    protected function getBasicValidFormWithArrayData()
    {
        return '
        <form action="%s" id="user-register" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="user[1][email]"
                value=""
                data-validator="auto|maxLength(200)"
                required="required"
            />
            
            <div>
                <label for="username">Name:</label>
                <input
                    type="text"
                    form="register"
                    id="username"
                    name="user[2][name]"
                    value=""
                    data-validator="notEmpty"
                    data-filter="strip_tags|trim|escape"
                    required="required"
                />
            </div>
            
            <input type="submit"/>
        </form>
        ';
    }

    protected function getBasicValidFormWithSimpleArrayData()
    {
        return '
        <form action="%s" id="register" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="user[email]"
                value=""
                data-validator="email"
                data-filter="trim"
                required="required"
            />
            
            <label for="username">Name:</label>
            <input
                type="text"
                id="username"
                name="user[name]"
                value=""
                data-validator="notEmpty|stringType"
                data-filter="strip_tags|trim|escape"
                required="required"
            />
            
            <input type="submit"/>
        </form>
        ';
    }

    protected function getBasicValidFromWithPattern()
    {
        return '
        <form id="food">
          <label for="choose">Would you prefer a banana or a cherry?</label>
          <input  id="choose" 
                  name="i_like" 
                  required 
                  data-validator="auto"
                  pattern="banana|cherry">
          <button>Submit</button>
        </form>
        ';
    }

    protected function getBasicValidFromWithoutId()
    {
        return '
        <form>
          <label for="choose">Would you prefer a banana or a cherry?</label>
          <input  id="choose" 
                  name="i_like" 
                  required 
                  data-validator="auto"
                  pattern="banana|cherry">
          <button>Submit</button>
        </form>
        ';
    }

    protected function getFilterValidForm()
    {
        return '
        <form action="%s" id="lall-form" method="post">
            <label for="lall">Lall:</label>
            <input
                type="text"
                id="lall"
                name="lall"
                value=""
                data-filter
            />
            <input type="submit"/>
        </form>
        ';
    }

    protected function getFormWithAdditionalInputValidForm()
    {
        return '
        <form action="%s" id="register" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="email"
                value=""
                data-validator="email|notEmpty"
                data-filter="trim"
                required="required"
            />
            <input type="submit"/>
        </form>
        
        <div>
            <label for="username">Name:</label>
            <input
                type="text"
                form="register"
                id="username"
                name="username"
                value=""
                data-validator="notEmpty"
                data-filter="strip_tags(<p>)|trim|escape"
                required="required"
            />
        </div>
        ';
    }

    protected function getFormWithUnknownRule()
    {
        return '
        <form action="%s" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="email"
                value=""
                data-validator="unknown"
                required="required"
            />
            <input type="submit"/>
        </form>
        ';
    }

    protected function getInputsWithoutFormTag()
    {
        return '
        <div>
          <foo class="input_data input_data--1 input_data--2">
            <textarea name="your_text_input"
                      required
                      data-validator="minLength(1)|maxLength(20)"  
            ></textarea>
            
            <input  name="your_age"
                    min="18"
                    data-validator="auto"
            >
          </foo>
        </div>';
    }

    protected function getTwoFormsInputValidAndInvalidForm()
    {
        return '
        <form action="%s" id="foo" method="post">
            <label for="email">Test:</label>
            <input
                type="text"
                name="foo"
                value=""
                data-validator="bar"
                required="required"
            />
            <input type="submit"/>
        </form>
        
        <form action="%s" id="register" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="email"
                value=""
                data-validator="auto"
                required="required"
            />
            <input type="submit"/>
        </form>
        ';
    }

    public function testItCanUseArrayDataForValidations()
    {
        $formHTML = $this->getBasicValidFormWithArrayData();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'user-register' => [
                    'user[1][email]' => 'auto|maxLength(200)|voku\HtmlFormValidator\Rules\Email',
                    'user[2][name]'  => 'notEmpty',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['user-register']);

        // --- valid

        $formData = [
            'user' => [
                '1' => ['email' => 'foo@isanemail.com'],
                '2' => ['name' => 'bar'],
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'user' => [
                '1' => ['email' => 'foo@isanemail'],
                '2' => ['name' => 'bar'],
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'user[1][email]' => [
                    0 => '"foo@isanemail" must be valid email',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseAutoFiler()
    {
        $formHTML = $this->getFilterValidForm();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [],
            $rules
        );

        // --- filter

        $filter = $formValidator->getAllFilters();
        static::assertSame(
            [
                'lall-form' => [
                    'lall' => 'htmlentities',
                ],
            ],
            $filter
        );
        static::assertCount(1, $filter['lall-form']);

        // --- valid

        $formData = [
            'user' => [
                '1' => ['name' => 'bar'],
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());
    }

    public function testItCanUseCustomErrorMessages()
    {
        $formHTML = $this->getBasicValidFormWithSimpleArrayData();

        $formValidator = new Validator($formHTML);
        $formValidator->setTranslator(
            function ($text) {
                return 'Error: ' . $text;
            }
        );

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'register' => [
                    'user[email]' => 'email',
                    'user[name]'  => 'notEmpty|stringType',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['register']);

        // --- valid

        $formData = [
            'user' => [
                'email' => 'foo@isanemail.com',
                'name'  => 'bar',
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'user' => [
                'email' => 'foo@isanemail',
                'name'  => 'bar',
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'user[email]' => [
                    0 => '"foo@isanemail" must be valid email',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseCustomFilter()
    {
        $formHTML = $this->getBasicValidFormCustomFilter();

        $formValidator = new Validator($formHTML);
        $formValidator->addCustomFilter(
            'append_lall',
            function ($input) {
                return $input . 'lall';
            }
        );

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'foo' => [
                    'email' => 'email',
                    'lall'  => 'notEmpty',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['foo']);

        // --- valid

        $formData = [
            'email' => 'foo@isanemail.com',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- valid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => '',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'email' => 'foo@isanemail.com',
                'lall'  => 'lall',
            ],
            $formValidatorResult->getValues()
        );
        static::assertSame(
            [],
            $formValidatorResult->getErrorMessages()
        );

        // --- valid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'foobar',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());
    }

    public function testItCanUseCustomValidations()
    {
        $formHTML = $this->getBasicValidFormCustom();

        $formValidator = new Validator($formHTML);
        $formValidator->addCustomRule('foobar', \Respect\Validation\Rules\CustomRule::class);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'foo' => [
                    'email' => 'email',
                    'lall'  => 'foobar',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['foo']);

        // --- valid

        $formData = [
            'email' => 'foo@isanemail.com',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'noop',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'lall' => [
                    0 => 'Invalid input... \'foobar\' is only allowed here... ',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // --- valid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'foobar',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());
    }

    public function testItCanUseCustomValidationsInline()
    {
        $formHTML = $this->getBasicValidFormCustom();

        $formValidator = new Validator($formHTML);
        $formValidator->addCustomRule(
            'foobar',
            v::allOf(
                v::intVal(),
                v::positive()
            )
        );

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'foo' => [
                    'email' => 'email',
                    'lall'  => 'foobar',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['foo']);

        // --- valid

        $formData = [
            'email' => 'foo@isanemail.com',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'noop',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'lall' => [
                    0 => '- All of the required rules must pass for "noop"
  - "noop" must be an integer number
  - "noop" must be positive',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // --- invalid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'foobar',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'lall' => [
                    0 => '- All of the required rules must pass for "foobar"
  - "foobar" must be an integer number
  - "foobar" must be positive',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtml5MinAlsoWithoutFormTag()
    {
        $formHTML = $this->getInputsWithoutFormTag();

        $formValidator = new Validator($formHTML, 'foo.input_data');
        $formValidator->addCustomRule('foobar', \Respect\Validation\Rules\CustomRule::class);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'html-element-validator-tmp-foo.input_data' => [
                    'your_text_input' => 'minLength(1)|maxLength(20)',
                    'your_age'        => 'auto|min(s:2:"18";)',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['html-element-validator-tmp-foo.input_data']);

        // get all required fields

        static::assertSame(
            [
                'html-element-validator-tmp-foo.input_data' => [
                    'your_text_input' => 'minLength(1)|maxLength(20)',
                ],
            ],
            $formValidator->getRequiredRules()
        );

        // --- invalid -> missing required field

        $formData = [];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertNotSame([], $formValidatorResult->getErrorMessages());
        static::assertSame(
            [
                'your_text_input' => [
                    0 => '`NULL` is to short.',
                    1 => '`NULL` is to long.',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // --- invalid

        $formData = [
            'your_text_input' => 'foooo',
            'your_age'        => '16',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'your_age' => [
                    0 => '"16" must be greater than or equal to "18"',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // valid

        $formData = [
            'your_text_input' => 'foooo',
            'your_age'        => '18',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtml5Pattern()
    {
        $formHTML = $this->getBasicValidFromWithPattern();

        $formValidator = new Validator($formHTML);
        $formValidator->addCustomRule('foobar', \Respect\Validation\Rules\CustomRule::class);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'food' => [
                    'i_like' => 'auto|regex(' . \serialize('/^(?:banana|cherry)$/Du') . ')',
                ],
            ],
            $rules
        );
        static::assertCount(1, $rules['food']);

        // --- valid

        $formData = [
            'i_like' => 'banana',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'noop',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'i_like' => [
                    0 => '`NULL` must validate against "/^(?:banana|cherry)$/Du"',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtml5PatternWithoutFormId()
    {
        $formHTML = $this->getBasicValidFromWithoutId();

        $formValidator = new Validator($formHTML);
        $formValidator->addCustomRule('foobar', \Respect\Validation\Rules\CustomRule::class);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'html-element-validator-tmp-/html/body/form/' => [
                    'i_like' => 'auto|regex(' . \serialize('/^(?:banana|cherry)$/Du') . ')',
                ],
            ],
            $rules
        );
        static::assertCount(1, $rules['html-element-validator-tmp-/html/body/form/']);

        // --- valid

        $formData = [
            'i_like' => 'banana',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'email' => 'foo@isanemail.com',
            'lall'  => 'noop',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'i_like' => [
                    0 => '`NULL` must validate against "/^(?:banana|cherry)$/Du"',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtmlCheckboxStrict()
    {
        $formHTML = $this->getBasicCheckboxFormStrict();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'food' => [
                    'zutat' => 'strict|in(' . \serialize(['salami', 'schinken', 'sardellen']) . ')',
                ],
            ],
            $rules
        );
        static::assertCount(1, $rules['food']);

        // --- valid

        $formData = [
            'zutat' => 'salami',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'zutat' => 'fooooo',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'zutat' => [
                    0 => '"fooooo" must be in `{ "salami", "schinken", "sardellen" }`',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtmlRadioStrict()
    {
        $formHTML = $this->getBasicRadioFormStrict();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'billing' => [
                    'Zahlmethode' => 'strict|in(' . \serialize(['Mastercard', 'Visa', 'AmericanExpress']) . ')',
                ],
            ],
            $rules
        );
        static::assertCount(1, $rules['billing']);

        // --- valid

        $formData = [
            'Zahlmethode' => 'Mastercard',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'Zahlmethode' => 'fooooo',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'Zahlmethode' => [
                    0 => '"fooooo" must be in `{ "Mastercard", "Visa", "AmericanExpress" }`',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtmlSelectStrict()
    {
        $formHTML = $this->getBasicSelectFormStrict();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'music' => [
                    'top5' => 'strict|maxLength(10)|minLength(1)|in(' . \serialize(
                        [
                            'Heino',
                            'Michael Jackson',
                            'Tom Waits',
                            'Nina Hagen',
                            'Marianne Rosenberg',
                        ]
                    ) . ')',
                ],
            ],
            $rules
        );
        static::assertCount(1, $rules['music']);

        // --- valid

        $formData = [
            'top5' => 'Heino',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'top5' => 'Michael Jackson',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'top5' => [
                    0 => '"Michael Jackson" is to long.',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // --- invalid

        $formData = [
            'top5' => 'fooooo',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'top5' => [
                    '"fooooo" must be in `{ "Heino", "Michael Jackson", "Tom Waits", "Nina Hagen", "Marianne Rosenberg" }`',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseHtmlSelectNonStrict()
    {
        $formHTML = $this->getBasicSelectFormNonStrict();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'music' => [
                    'top5' => 'voku\HtmlFormValidator\Rules\NonStrict|voku\HtmlFormValidator\Rules\MaxLength(10)|minLength(1)',
                ],
            ],
            $rules
        );
        static::assertCount(1, $rules['music']);

        // --- valid

        $formData = [
            'top5' => 'Heino',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'top5' => 'Michael Jackson',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'top5' => [
                    0 => '"Michael Jackson" is to long.',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // --- still valid, because we use non-strict

        $formData = [
            'top5' => 'fooooo',
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItCanUseSimpleArrayDataForValidations()
    {
        $formHTML = $this->getBasicValidFormWithSimpleArrayData();

        $formValidator = new Validator($formHTML);

        $rules = $formValidator->getAllRules();
        static::assertSame(
            [
                'register' => [
                    'user[email]' => 'email',
                    'user[name]'  => 'notEmpty|stringType',
                ],
            ],
            $rules
        );
        static::assertCount(2, $rules['register']);

        // --- valid

        $formData = [
            'user' => [
                'email' => 'foo@isanemail.com',
                'name'  => 'bar',
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame([], $formValidatorResult->getErrorMessages());

        // --- invalid

        $formData = [
            'user' => [
                'email' => 'foo@isanemail',
                'name'  => 'bar',
            ],
        ];
        $formValidatorResult = $formValidator->validate($formData);
        static::assertSame(
            [
                'user[email]' => [
                    0 => '"foo@isanemail" must be valid email',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );
    }

    public function testItLooksForValidationRulesInFormInputDataAttributes()
    {
        $formHTML = $this->getBasicValidForm();

        $formValidator = new Validator($formHTML);

        static::assertCount(1, $formValidator->getAllRules());
    }

    public function testItReturnsFalseIfFormRulesDoNotPass()
    {
        $formHTML = $this->getBasicValidForm();
        $formData = [
            'email' => 'foo@notanemail',
        ];
        $expectedValidatorResult = [
            'email' => [
                0 => '"foo@notanemail" must be valid email',
            ],
        ];

        $formValidator = new Validator($formHTML);
        $formValidatorResult = $formValidator->validate($formData);

        static::assertFalse($formValidatorResult->isSuccess());
        static::assertStringContainsString(
            '<input type="email" id="email" name="email" value="" data-validator="email|maxLength(20)" required="required">',
            $formValidator->getHtml()
        );
        static::assertStringContainsString(
            '<input type="email" id="email" name="email" value="" data-validator="email|maxLength(20)" required="required" aria-invalid="true">',
            $formValidatorResult->getHtml()
        );
        static::assertSame($expectedValidatorResult, $formValidatorResult->getErrorMessages());
    }

    public function testItReturnsFalseIfFormRulesDoNotPassAgain()
    {
        $formHTML = $this->getBasicValidForm();
        $formData = [
            'email' => 'foo@mailmailmailmailmailmail.com',
        ];
        $expectedValidatorResult = [
            'email' => [
                0 => '"foo@mailmailmailmailmailmail.com" is to long.',
            ],
        ];

        $formValidator = new Validator($formHTML);
        $formValidatorResult = $formValidator->validate($formData);

        static::assertFalse($formValidatorResult->isSuccess());
        static::assertStringContainsString(
            '<input type="email" id="email" name="email" value="" data-validator="email|maxLength(20)" required="required">',
            $formValidator->getHtml()
        );
        static::assertStringContainsString(
            '<input type="email" id="email" name="email" value="" data-validator="email|maxLength(20)" required="required" aria-invalid="true">',
            $formValidatorResult->getHtml()
        );
        static::assertSame($expectedValidatorResult, $formValidatorResult->getErrorMessages());
    }

    public function testItReturnsParsedHtml()
    {
        $formHTML = $this->getBasicValidForm();

        $formValidator = new Validator($formHTML);

        static::assertStringContainsString(
            '<input type="email" id="email" name="email" value="" data-validator="email|maxLength(20)" required="required">',
            $formValidator->getHtml()
        );

        static::assertStringContainsString(
            '<input type="submit">',
            $formValidator->getHtml()
        );
    }

    public function testItReturnsTrueIfFormRulesPass()
    {
        $formHTML = $this->getBasicValidForm();
        $formData = [
            'email' => 'foo@isanemail.com',
        ];

        $formValidatorResult = (new Validator($formHTML))->validate($formData);

        static::assertTrue(true, $formValidatorResult->isSuccess());
    }

    public function testItReturnsTrueIfTheGivenInputMatchesBothFormsRules()
    {
        $formHTML = $this->getFormWithAdditionalInputValidForm();
        $formData = [
            'email'    => 'foo@example.com',
            'username' => ' <p onclick="alert(\'hacked\')">lall</p> ',
        ];

        $formValidator = new Validator($formHTML);
        $formValidatorResult = $formValidator->validate($formData);

        static::assertSame(
            [
                'email'    => 'foo@example.com',
                'username' => '&lt;p onclick&equals;&quot;alert&lpar;&apos;hacked&apos;&rpar;&quot;&gt;lall&lt;&sol;p&gt;',
            ],
            $formValidatorResult->getValues()
        );
        static::assertSame(
            [
                'register' => [
                    'email'    => 'email|notEmpty',
                    'username' => 'notEmpty',
                ],
            ],
            $formValidator->getAllRules()
        );
        static::assertTrue($formValidatorResult->isSuccess());
    }

    public function testItReturnsTrueIfTheGivenInputMatchesFormRules()
    {
        $formHTML = $this->getBasicValidForm();
        $formData = [
            'email' => 'foo@example.com',
        ];

        $formValidatorResult = (new Validator($formHTML))->validate($formData);

        static::assertTrue($formValidatorResult->isSuccess());
    }

    public function testItSelectHtmlFromViaSelector()
    {
        $formHTML = $this->getTwoFormsInputValidAndInvalidForm();
        $formData = [
            'email' => 'foo@example.com',
        ];

        $formValidator = new Validator($formHTML, '#register');
        $formValidatorResult = $formValidator->validate($formData);

        static::assertSame(
            [
                'register' => [
                    'email' => 'auto|voku\HtmlFormValidator\Rules\Email',
                ],
            ],
            $formValidator->getAllRules()
        );
        static::assertTrue($formValidatorResult->isSuccess());
    }

    public function testItSelectHtmlFromViaSelectorWithoutFormData()
    {
        $formHTML = $this->getTwoFormsInputValidAndInvalidForm();
        $formData = [];

        $formValidator = new Validator($formHTML, '#register');
        $formValidatorResult = $formValidator->validate($formData);

        static::assertSame(
            [
                'register' => [
                    'email' => 'auto|voku\HtmlFormValidator\Rules\Email',
                ],
            ],
            $formValidator->getAllRules()
        );
        static::assertFalse($formValidatorResult->isSuccess());
    }

    public function testItThowsAnExceptionIfAGivenRuleIsUnknown()
    {
        $this->expectException(\voku\HtmlFormValidator\Exceptions\UnknownValidationRule::class);

        $formHTML = $this->getFormWithUnknownRule();
        $formData = [
            'unknown' => '???',
        ];

        (new Validator($formHTML))->validate($formData);
    }

    public function testItThowsAnExceptionIfNoRules()
    {
        $this->expectException(\voku\HtmlFormValidator\Exceptions\NoValidationRule::class);

        $formHTML = '';
        $formData = [
            'foo' => 'bar',
        ];

        (new Validator($formHTML))->validate($formData, true);
    }

    public function testShortTestForATweet()
    {
        $h = '<input 
          type="email"
          name="user[email]"
          data-validator="auto"
          data-filter="trim"
          required
    >';

        // invalid
        $v = (new Validator($h, 'input'))->validate(['user' => ['email' => 'foo@nomail']]);
        static::assertFalse($v->isSuccess());

        // valid
        $v = (new Validator($h, 'input'))->validate(['user' => ['email' => 'foo@ismail.com']]);
        static::assertTrue($v->isSuccess());

        // valid but only with trim (data-filter)
        $v = (new Validator($h, 'input'))->validate(['user' => ['email' => '   foo@ismail.com']]);
        static::assertTrue($v->isSuccess());
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function provideTextareaValues(): array
    {
        return [
            'plain text'          => ['foo bar', 'foo bar'],
            'empty'               => ['', ''],
            'zero'                => ['0', '0'],
            'quotes'              => ['"foo" \'bar\'', '"foo" \'bar\''],
            'lines and unicode'   => ["ä\n€\n\n中", "ä\n€\n\n中"],
            'ampersand'           => ['a & b &c; &', 'a &amp; b &amp;c; &amp;'],
            'less than'           => ['1 < 2 > 1', '1 &lt; 2 &gt; 1'],
            'tag'                 => ['<b>foo</b>', '&lt;b&gt;foo&lt;/b&gt;'],
            'end tag'             => ['</textarea><b>foo</b>', '&lt;/textarea&gt;&lt;b&gt;foo&lt;/b&gt;'],
            'entities'            => ['&lt;/textarea&gt;&#60;b&#x3e;', '&lt;/textarea&gt;&#60;b&#x3e;'],
            'entity, no ";"'      => ['&lt/textarea&gt<b>', '&amp;lt/textarea&amp;gt&lt;b&gt;'],
            'double encoded'      => ['&amp;lt;b&amp;gt;', '&amp;lt;b&amp;gt;'],
            'percent encoded'     => ['%3C/textarea%3E%3Cb%3E', '%3C/textarea%3E%3Cb%3E'],
            'percent and entity'  => ['%26lt;b%26gt;', '%26lt;b%26gt;'],
            'invalid utf-8'       => ["foo \xff <b>", "foo \u{FFFD} &lt;b&gt;"],
            'percent, plus, etc.' => ['100% + 1 | @ {{foo}} [bar]', '100% + 1 | @ {{foo}} [bar]'],
        ];
    }

    /**
     * @dataProvider provideTextareaValues
     *
     * @param string $value
     * @param string $expected
     */
    public function testTextareaValueIsEscapedInTheHtml(string $value, string $expected)
    {
        $formValidator = new Validator(
            '<form id="foo"><textarea name="bar" data-validator="stringType">old</textarea></form>'
        );

        $result = $formValidator->validate(['bar' => $value]);

        static::assertTrue($result->isSuccess());
        static::assertSame(['bar' => $value], $result->getValues());
        static::assertSame(
            '<form id="foo"><textarea name="bar" data-validator="stringType" aria-invalid="false">' . $expected . '</textarea></form>',
            $result->getHtml()
        );
    }

    public function testTextareaValueWithEscapeFilter()
    {
        $formValidator = new Validator(
            '<form id="foo"><textarea name="bar" data-validator="notEmpty" data-filter="trim|escape"></textarea></form>'
        );

        $result = $formValidator->validate(['bar' => ' </textarea><b title="1">&lt; ']);

        static::assertSame(['bar' => '&lt;&sol;textarea&gt;&lt;b title&equals;&quot;1&quot;&gt;&amp;lt&semi;'], $result->getValues());
        static::assertStringContainsString(
            '>&lt;&sol;textarea&gt;&lt;b title&equals;&quot;1&quot;&gt;&amp;lt&semi;</textarea></form>',
            $result->getHtml()
        );
    }

    /**
     * @return array<string, array{string, string}>
     */
    public function provideValuesForErrorMessages(): array
    {
        return [
            'plain text'      => ['foo bar', '"foo bar"'],
            'quotes'          => ['it\'s', '"it\'s"'],
            'ampersand'       => ['a & b', '"a &amp; b"'],
            'tag'             => ['<b>foo</b>', '"&lt;b&gt;foo&lt;/b&gt;"'],
            'broken tag'      => ['<b title=\'1\'>foo', '"&lt;b title=\'1\'&gt;foo"'],
            'end tag'         => ['</span><b>', '"&lt;/span&gt;&lt;b&gt;"'],
            'entities'        => ['&lt;b&gt;', '"&lt;b&gt;"'],
            'percent encoded' => ['%3Cb%3E', '"%3Cb%3E"'],
        ];
    }

    /**
     * @dataProvider provideValuesForErrorMessages
     *
     * @param string $value
     * @param string $expected
     */
    public function testDefaultErrorMessageIsEscapedInTheHtml(string $value, string $expected)
    {
        $formValidator = new Validator(
            '<form id="foo"><input type="text" name="bar" data-validator="email" data-error-template-selector="#error"><span id="error"></span></form>'
        );

        $result = $formValidator->validate(['bar' => $value]);

        static::assertFalse($result->isSuccess());
        static::assertStringContainsString(
            '<span id="error">' . $expected . ' must be valid email</span>',
            $result->getHtml()
        );

        // only the html is escaped
        static::assertSame(['bar' => ['"' . $value . '" must be valid email']], $result->getErrorMessages());
    }

    public function testValueInAnAttributeOfACustomErrorMessageIsEscaped()
    {
        $formValidator = new Validator(
            '<form id="foo">
                <input
                    type="text"
                    name="bar"
                    data-validator="email"
                    data-error-message--email="<strong title=\'[%s]\'>wrong</strong>"
                >
            </form>'
        );

        $result = $formValidator->validate(['bar' => 'x\' lang=\'y']);

        static::assertSame(
            ['bar' => ["<strong title='[x&#039; lang=&#039;y]'>wrong</strong>"]],
            $result->getErrorMessages()
        );
    }

    public function testCustomErrorMessageCanContainHtml()
    {
        $formValidator = new Validator(
            '<form id="foo">
                <input
                    type="text"
                    name="bar"
                    data-validator="email|maxLength(3)"
                    data-error-message--email="<strong>[%s]</strong> is wrong."
                    data-error-template-selector="#error"
                >
                <span id="error"></span>
            </form>'
        );

        $result = $formValidator->validate(['bar' => '<b>foo</b>']);

        // the own message is html and only its value is escaped, the default message is escaped completely
        static::assertStringContainsString(
            '<span id="error"><strong>[&lt;b&gt;foo&lt;/b&gt;]</strong> is wrong. "&lt;b&gt;foo&lt;/b&gt;" is to long.</span>',
            $result->getHtml()
        );
    }

    /**
     * @return array<string, array{string, mixed, bool}>
     */
    public function provideListValues(): array
    {
        $select = '<select name="x" data-validator="strict"><option>%s</option><option>other</option></select>';
        $germany = '<select name="x" data-validator="strict"><option value="de">Germany</option></select>';
        $required = '<select name="x" required><option value="">Please choose</option><option>a</option></select>';

        return [
            'minus'                          => [\sprintf($select, 'guest-user'), 'guest-user', true],
            'without the minus'              => [\sprintf($select, 'guest-user'), 'guestuser', false],
            'part behind the minus'          => [\sprintf($select, 'guest-user'), 'user', false],
            'underscore'                     => [\sprintf($select, 'guest_user'), 'guest_user', true],
            'without the underscore'         => [\sprintf($select, 'guest_user'), 'guestuser', false],
            'umlaut'                         => [\sprintf($select, 'Köln'), 'Köln', true],
            'part of an umlaut option'       => [\sprintf($select, 'Köln'), 'öl', false],
            'part of the serialized options' => [\sprintf($select, 'Köln'), 's:5', false],
            'pipe'                           => [\sprintf($select, 'a|b:c'), 'a|b:c', true],
            'part before the pipe'           => [\sprintf($select, 'a|b:c'), 'a', false],
            'backslash'                      => [\sprintf($select, 'a\\b'), 'a\\b', true],
            'parentheses'                    => [\sprintf($select, 'a) (b'), 'a) (b', true],
            'entity'                         => [\sprintf($select, 'A &amp; B &lt;'), 'A & B <', true],
            'quotes as entities'             => [\sprintf($select, '&quot;a&apos;'), '"a\'', true],
            'line break'                     => ['<select name="x"><option value="a&#10;b">c</option></select>', "a\r\nb", true],
            'line break, not normalized'     => ['<select name="x"><option value="a&#10;b">c</option></select>', "a\nb", true],
            'line break, missing'            => ['<select name="x"><option value="a&#10;b">c</option></select>', 'ab', false],
            'carriage return'                => ['<input type="checkbox" name="x" value="a&#13;b&#xD;&#10;c">', "a\r\nb\r\nc", true],
            'carriage return as text'        => ['<input type="checkbox" name="x" value="a&amp;#13;b">', 'a&#13;b', true],
            'white space'                    => [\sprintf($select, "\n  a\n\t b "), 'a b', true],
            'number'                         => [\sprintf($select, '10'), '10', true],
            'number as int'                  => [\sprintf($select, '10'), 10, true],
            'same number, other string'      => [\sprintf($select, '10'), '1e1', false],
            'number with a space'            => [\sprintf($select, '10'), ' 10', false],
            'true'                           => [\sprintf($select, 'a'), true, false],
            'array'                          => [\sprintf($select, 'a'), ['a'], false],
            'value attribute'                => [$germany, 'de', true],
            'text instead of the value'      => [$germany, 'Germany', false],
            'entity in the value attribute'  => ['<select name="x"><option value="&quot;a&apos; &amp; b">c</option></select>', '"a\' & b', true],
            'entity in the value of a radio' => ['<input type="radio" name="x" value="&quot;a&apos; &amp; b">', '"a\' & b', true],
            'empty option'                   => ['<select name="x"><option value="">Please choose</option></select>', '', true],
            'empty option, required'         => [$required, '', false],
            'other option, required'         => [$required, 'a', true],
            'missing, required'              => [$required, null, false],
            'empty option, multiple'         => ['<select name="x" required multiple><option value=""></option></select>', '', true],
            'empty option, size 2'           => ['<select name="x" required size="2"><option value=""></option></select>', '', true],
            'empty option, size 1'           => ['<select name="x" required size="1"><option value=""></option></select>', '', false],
            'empty option is not the first'  => ['<select name="x" required><option>a</option><option value=""></option></select>', '', true],
            'empty option in a group'        => ['<select name="x" required><optgroup><option value=""></option></optgroup></select>', '', true],
            'disabled'                       => ['<select name="x" required disabled><option>a</option></select>', null, true],
            'disabled, other value'          => ['<select name="x" required disabled><option>a</option></select>', 'b', false],
            'disabled, with validator'       => ['<select name="x" required disabled data-validator="strict"><option>a</option></select>', null, false],
            'disabled and enabled radio'     => ['<input type="radio" name="x" value="a" disabled required><input type="radio" name="x" value="b" required>', null, false],
            'only disabled radios'           => ['<input type="radio" name="x" value="a" disabled required><input type="radio" name="x" value="b" disabled required>', null, true],
            'fieldset'                       => ['<fieldset><select name="x" required><option>a</option></select></fieldset>', null, false],
            'disabled fieldset'              => ['<fieldset disabled><div><select name="x" required><option>a</option></select></div></fieldset>', null, true],
            'disabled fieldset, legend'      => ['<fieldset disabled><legend><b><select name="x" required><option>a</option></select></b></legend></fieldset>', null, false],
            'disabled fieldset, 2nd legend'  => ['<fieldset disabled><legend></legend><legend><select name="x" required><option>a</option></select></legend></fieldset>', null, true],
            'disabled fieldset, 2x'          => ['<fieldset disabled><legend><fieldset disabled><input type="radio" name="x" required></fieldset></legend></fieldset>', null, true],
            'other form'                     => ['<select form="bar" name="x" required><option>a</option></select>', null, true],
            'other form, with validator'     => ['<select form="bar" name="x" required data-validator="strict"><option>a</option></select>', null, false],
            'value from another form'        => ['<select name="x"><option>a</option></select><select form="bar" name="x"><option>b</option></select>', 'b', false],
            'same form'                      => ['<select form="foo" name="x" required><option>a</option></select>', null, false],
            'text field with the same name'  => ['<select name="x"><option>a</option></select><input name="x">', 'b', true],
            'textarea with the same name'    => ['<textarea name="x"></textarea><select name="x"><option>a</option></select>', 'b', true],
            'text field, strict'             => ['<select name="x" data-validator="strict"><option>a</option></select><input name="x">', 'b', false],
            'button with the same name'      => ['<select name="x"><option>a</option></select><button name="x" value="b">c</button>', 'b', true],
            'button, text'                   => ['<select name="x"><option>a</option></select><button name="x" value="b">c</button>', 'c', false],
            'submit with the same name'      => ['<select name="x"><option>a</option></select><input type="submit" name="x" value="b">', 'b', true],
            'hidden field without a value'   => ['<select name="x"><option>a</option></select><input type="hidden" name="x">', '', true],
            'missing, empty radio, required' => ['<input type="radio" name="x" value="" required>', null, false],
            'missing'                        => ['<select name="x"><option>a</option></select>', null, true],
            'select'                         => ['<select name="x"><option>a</option></select>', 'a', true],
            'select, other value'            => ['<select name="x"><option>a</option></select>', 'b', false],
            'select without options'         => ['<select name="x"></select>', 'b', false],
            'select, non-strict'             => ['<select name="x" data-validator="non-strict"><option>a</option></select>', 'b', true],
            'radio'                          => ['<input type="radio" name="x" value="a"><input type="radio" name="x" value="b">', 'b', true],
            'radio, other value'             => ['<input type="radio" name="x" value="a"><input type="radio" name="x" value="b">', 'c', false],
            'radio, only the last required'  => ['<input type="radio" name="x" value="a"><input type="radio" name="x" value="b" required>', null, false],
            'checkbox'                       => ['<input type="checkbox" name="x" value="a">', 'a', true],
            'checkbox, other value'          => ['<input type="CheckBox" name="x" value="a">', 'b', false],
            'checkbox, no value'             => ['<input type="checkbox" name="x">', 'on', true],
            'checkbox, no value, wrong'      => ['<input type="checkbox" name="x">', '', false],
            'checkbox with hidden field'     => ['<input type="hidden" name="x" value="0"><input type="checkbox" name="x" value="1">', '0', true],
            'rule only at the first radio'   => ['<input type="radio" name="x" value="a" data-validator="maxLength(1)"><input type="radio" name="x" value="bb">', 'bb', false],
            'non-strict at the last radio'   => ['<input type="radio" name="x" value="a"><input type="radio" name="x" value="b" data-validator="non-strict">', 'c', true],
            'outside of the form'            => ['</form><input form="foo" type="radio" name="x" value="a"><form>', 'a', true],
            'outside of the form, wrong'     => ['</form><input form="foo" type="radio" name="x" value="a"><form>', 'b', false],
            'filter that changes the option' => ['<select name="x" data-filter="escape"><option>Köln</option></select>', 'Köln', true],
            'filter and other value'         => ['<select name="x" data-filter="escape"><option>Köln</option></select>', 'Bönn', false],
            'filter that creates the option' => ['<select name="x" data-filter="trim"><option>a</option></select>', ' a ', true],
            'own list'                       => ['<input name="x" data-validator=\'in(' . \serialize(['a-b', 'ö']) . ')\'>', 'a-b', true],
            'own list, other value'          => ['<input name="x" data-validator=\'in(' . \serialize(['a-b', 'ö']) . ')\'>', 'ab', false],
        ];
    }

    /**
     * @dataProvider provideListValues
     *
     * @param string $fields
     * @param mixed  $value
     * @param bool   $isValid
     */
    public function testOnlyValuesFromTheFormAreValid(string $fields, $value, bool $isValid)
    {
        $formValidator = new Validator('<form id="foo">' . $fields . '</form>');
        $formValidatorResult = $formValidator->validate($value === null ? [] : ['x' => $value]);

        static::assertSame($isValid, $formValidatorResult->isSuccess());
        static::assertSame($isValid ? [] : ['x'], \array_keys($formValidatorResult->getErrorMessages()));
    }

    public function testSelectWithoutValidatorFromTheReadme()
    {
        $options = ['Heino', 'Michael Jackson', 'Tom Waits', 'Nina Hagen', 'Marianne Rosenberg'];
        $formValidator = new Validator(
            '<form id="music" method="post">
                <input type="text" name="without_rules">
                <select><option>without a name</option></select>
                <select name="top5" required="required"><option>' . \implode('</option><option>', $options) . '</option></select>
            </form>'
        );

        $rules = ['music' => ['top5' => 'in(' . \serialize($options) . ')']];
        static::assertSame($rules, $formValidator->getAllRules());
        static::assertSame($rules, $formValidator->getRequiredRules());

        $formValidatorResult = $formValidator->validate(['top5' => 'Heino']);
        static::assertSame([], $formValidatorResult->getErrorMessages());
        static::assertSame(['top5' => 'Heino'], $formValidatorResult->getValues());

        static::assertSame(
            ['top5' => ['"fooooo" must be in `{ "Heino", "Michael Jackson", "Tom Waits", "Nina Hagen", "Marianne Rosenberg" }`']],
            $formValidator->validate(['top5' => 'fooooo'])->getErrorMessages()
        );
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public function providePatterns(): array
    {
        return [
            'complete value'              => ['banana|cherry', 'cherry', true],
            'text before'                 => ['banana|cherry', 'x cherry', false],
            'text behind'                 => ['banana|cherry', 'banana x', false],
            'line feed at the end'        => ['banana|cherry', "banana\n", false],
            'range'                       => ['[a-z]+', 'abc', true],
            'range, tag'                  => ['[a-z]+', 'a<b>', false],
            'minus and underscore'        => ['a_b-c', 'a_b-c', true],
            'comma'                       => ['[0-9]{1,3}', '123', true],
            'comma, too long'             => ['[0-9]{1,3}', '1234', false],
            'pipe and colon'              => ['a|b:c|d', 'b:c', true],
            'digits'                      => ['\d{5}', '12345', true],
            'digits, not ascii'           => ['\d{5}', '１２３４５', false],
            'white space'                 => ['a\s+b', "a \u{a0}\u{feff}b", true],
            'white space, control char'   => ['a\s+b', "a\u{85}b", false],
            'white space in brackets'     => ['a[\s-]+b', "a\u{feff}-b", true],
            'no white space'              => ['\S+[\S]', "a\u{85}ä", true],
            'no white space, space'       => ['\S+[\S]', "a\u{feff}", false],
            'word boundary'               => ['.*\b', 'a', true],
            'word boundary, umlaut'       => ['.*\b', 'ä', false],
            'no word boundary, umlaut'    => ['.*\B', 'ä', true],
            'no word boundary'            => ['.*\B', 'a', false],
            'dot'                         => ['a.b', "a\rb", false],
            'dot in brackets'             => ['[.]+', '.', true],
            'dot in brackets, other char' => ['[.]+', 'a', false],
            'digits in brackets'          => ['[\d.]+', '1.2', true],
            'digits in brackets, comma'   => ['[\d.]+', '1,2', false],
            'no digits'                   => ['\D+[\D]', 'aä１', true],
            'no digits, digit'            => ['\D+[\D]', 'a1b', false],
            'word chars'                  => ['\w+[\w-]', 'a_1-', true],
            'word chars, umlaut'          => ['\w+', 'Müller', false],
            'no word chars'               => ['\W+[\W]', ' ü-', true],
            'no word chars, underscore'   => ['\W+[\W]', ' _-', false],
            'brackets are closed'         => ['[a]\d', 'a1', true],
            'backslash'                   => ['\\\\d', '\d', true],
            'chars instead of bytes'      => ['.{3}', 'äöü', true],
            'umlauts'                     => ['[A-ZÄÖÜ][a-zäöü]+', 'Österreich', true],
            'slash'                       => ['https?://.+', 'https://foo', true],
            'escaped slash'               => ['https?:\/\/.+', 'https://foo', true],
            'entity'                      => ['[a-z&amp;&quot;&apos;]+', 'a&"\'b', true],
            'entity, other char'          => ['[a-z&amp;]+', 'a;b', false],
            'zero'                        => ['0', '1', false],
            'invalid utf-8'               => ['.+', "\xff", false],
        ];
    }

    /**
     * @dataProvider providePatterns
     */
    public function testPatternMustMatchTheCompleteValue(string $pattern, string $value, bool $isValid)
    {
        $formValidator = new Validator('<form><input name="x" data-validator="auto" pattern="' . $pattern . '"></form>');

        static::assertSame($isValid, $formValidator->validate(['x' => $value])->isSuccess());
    }

    public function testOwnRegex()
    {
        $formValidator = new Validator('<form><input name="x" data-validator="regex(/^[a-z-]+_\d$/) | notEmpty"></form>');

        static::assertTrue($formValidator->validate(['x' => 'a-b_1'])->isSuccess());
        static::assertFalse($formValidator->validate(['x' => 'ab1'])->isSuccess());
    }

    /**
     * @return array<string, array{string, array<mixed>, mixed, bool}>
     */
    public function provideFieldsWithManyValues(): array
    {
        $select = '<select multiple name="x[]"><option>a</option><option>b</option></select>';
        $required = '<select multiple required name="x[]"><option>a</option><option>b</option></select>';
        $email = '<input name="%s" data-validator="email">';

        return [
            'select'                        => [$select, ['x' => ['a', 'b']], ['a', 'b'], true],
            'select, one other value'       => [$select, ['x' => ['a', 'c']], ['a', 'c'], false],
            'select, missing'               => [$select, [], null, true],
            'select, required'              => [$required, ['x' => ['b']], ['b'], true],
            'select, required, missing'     => [$required, [], null, false],
            'select, required, empty array' => [$required, ['x' => []], null, false],
            'select, required, null'        => [$required, ['x' => ['a', null]], ['a', null], false],
            'select, null'                  => [$select, ['x' => ['a', null]], ['a', null], true],
            'select, filter'                => ['<select name="x[]" data-filter="escape"><option>ä</option><option>ö</option></select>', ['x' => ['ä', 'ö']], ['&auml;', '&ouml;'], true],
            'other keys'                    => [$select, ['x' => ['foo' => 'a', 7 => 'b']], ['a', 'b'], true],
            'text instead of an array'      => [$select, ['x' => 'a'], ['a'], true],
            'wrong text instead of array'   => [$select, ['x' => 'c'], ['c'], false],
            'array in the array'            => ['<input name="x[]" data-validator="maxLength(3)">', ['x' => ['a', ['long text']]], ['a', ['long text']], false],
            'checkboxes'                    => ['<input type="checkbox" name="x[]" value="a"><input type="checkbox" name="x[]" value="b">', ['x' => ['b']], ['b'], true],
            'checkboxes, other value'       => ['<input type="checkbox" name="x[]" value="a"><input type="checkbox" name="x[]" value="b">', ['x' => ['c']], ['c'], false],
            'hidden field without []'       => ['<input type="hidden" name="x" value="">' . $select, ['x' => ''], [''], true],
            'hidden field, other value'     => ['<input type="hidden" name="x" value="">' . $select, ['x' => 'c'], ['c'], false],
            'two selects'                   => ['<select name="x[]"><option>a</option></select><select name="x[]"><option>b</option></select>', ['x' => ['a', 'b']], ['a', 'b'], true],
            'inputs'                        => [\sprintf($email, 'x[]'), ['x' => ['a@isanemail.com', 'b@isanemail.com']], ['a@isanemail.com', 'b@isanemail.com'], true],
            'inputs, second is wrong'       => [\sprintf($email, 'x[]'), ['x' => ['a@isanemail.com', 'b']], ['a@isanemail.com', 'b'], false],
            'x[a][]'                        => [\sprintf($email, 'x[a][]'), ['x' => ['a' => ['b']]], ['b'], false],
            'x[][a]'                        => [\sprintf($email, 'x[][a]'), ['x' => [['b' => 'c'], ['a' => 'b']]], [null, 'b'], false],
            'x[][a], other key'             => [\sprintf($email, 'x[][a]'), ['x' => [['b' => 'c']]], [null], true],
            'six levels'                    => [\sprintf($email, 'x[a][b][c][d][e]'), ['x' => ['a' => ['b' => ['c' => ['d' => ['e' => 'f']]]]]], 'f', false],
        ];
    }

    /**
     * @dataProvider provideFieldsWithManyValues
     *
     * @param string       $fields
     * @param array<mixed> $data
     * @param mixed        $expected
     * @param bool         $isValid
     */
    public function testEveryValueOfAFieldIsChecked(string $fields, array $data, $expected, bool $isValid)
    {
        $formValidatorResult = (new Validator('<form>' . $fields . '</form>'))->validate($data);

        static::assertSame($isValid, $formValidatorResult->isSuccess());
        static::assertSame([$expected], \array_values($formValidatorResult->getValues()));
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public function provideFieldsWithRelatedNames(): array
    {
        return [
            'text field x[other]' => ['<input type="checkbox" name="x[]" value="a"><input name="x[other]">', true],
            'text field x'        => ['<input type="checkbox" name="x[]" value="a"><input name="x">', true],
            'text field xx[b]'    => ['<input type="checkbox" name="x[]" value="a"><input name="xx[b]">', false],
            'strict'              => ['<input type="checkbox" name="x[]" value="a" data-validator="strict"><input name="x[other]">', false],
            'hidden field x[]'    => ['<select name="x"><option>a</option></select><input type="hidden" name="x[]" value="a">', true],
        ];
    }

    /**
     * @dataProvider provideFieldsWithRelatedNames
     */
    public function testTheDefaultCheckNeedsAllPossibleValues(string $fields, bool $isValid)
    {
        $formValidator = new Validator('<form>' . $fields . '</form>');

        static::assertSame($isValid, $formValidator->validate(['x' => ['a', 'other' => 'b']])->isSuccess());
    }

    public function testNonStrictIsTheNameOfTheClass()
    {
        // the name must match the file name, "class_exists()" is not enough here: another test can already have loaded the class
        foreach (['non-strict', 'NonStrict', 'nonStrict', ' non-strict ', NonStrict::class] as $rule) {
            static::assertSame('NonStrict', (new ValidatorRulesManager())->getClassViaAlias($rule)['class']);
        }
    }

    public function testRequiredRulesOfAGroup()
    {
        $formValidator = new Validator(
            '<form id="foo"><input type="radio" name="x" value="a" required><input type="radio" name="x" value="b" data-validator="non-strict"></form>'
        );

        static::assertSame(['foo' => ['x' => 'non-strict']], $formValidator->getAllRules());
        static::assertSame(['foo' => ['x' => 'non-strict']], $formValidator->getRequiredRules());
    }

    public function testOnlyOneErrorPerRuleForManyWrongValues()
    {
        $formValidator = new Validator('<form><input name="x[]" data-validator="maxLength(3)|email"></form>');

        static::assertSame(
            ['x[]' => ['"bbbb" is to long.', '"a" must be valid email']],
            $formValidator->validate(['x' => ['a', 'bbbb', 'cccc']])->getErrorMessages()
        );
        static::assertSame(
            ['x[]' => ['"b" must be valid email']],
            $formValidator->validate(['x' => ['a@b.de' => null, 'b', 'c']])->getErrorMessages()
        );
    }

    public function testOnlyOneErrorForManyWrongValuesWithAnOwnRule()
    {
        $formValidator = new Validator('<form><input name="x[]" data-validator="foobar"></form>');
        $formValidator->addCustomRule(
            'foobar',
            \Respect\Validation\Validator::allOf(\Respect\Validation\Validator::intVal(), \Respect\Validation\Validator::positive())
        );

        static::assertTrue($formValidator->validate(['x' => ['1', '2']])->isSuccess());

        $errors = $formValidator->validate(['x' => ['1', '-2', '-3']])->getErrorMessages();
        static::assertCount(1, $errors['x[]']);
        static::assertStringContainsString('"-2"', $errors['x[]'][0]);
    }

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public function provideFieldsWithoutValidator(): array
    {
        return [
            'hidden field and checkbox' => ['<input type="hidden" name="x" value="0"><input type="checkbox" name="x" value="1">', ['x' => '1']],
            'radio'                     => ['<input type="radio" name="x" value="a" checked><input type="radio" name="x" value="b">', ['x' => 'b']],
            'select'                    => ['<select name="x"><option>a</option><option selected>b</option></select>', ['x' => 'b']],
        ];
    }

    /**
     * @dataProvider provideFieldsWithoutValidator
     *
     * @param string                $fields
     * @param array<string, string> $data
     */
    public function testHtmlOfValidFieldsWithoutValidatorIsNotChanged(string $fields, array $data)
    {
        $formValidatorResult = (new Validator('<form>' . $fields . '</form>'))->validate($data);

        static::assertTrue($formValidatorResult->isSuccess());
        static::assertSame($data, $formValidatorResult->getValues());
        static::assertSame('<form>' . $fields . '</form>', $formValidatorResult->getHtml());
    }

    public function testHtmlOfFieldsWithValidator()
    {
        $html = '<form><input type="radio" name="x" value="a"><input type="radio" name="x" value="b" data-validator="strict"></form>';

        static::assertStringContainsString('aria-invalid="false"', (new Validator($html))->validate(['x' => 'b'])->getHtml());
    }

    public function testErrorOfAFieldWithoutValidatorIsWrittenIntoTheHtml()
    {
        $formValidator = new Validator(
            '<form><select name="x" data-error-template-selector="#error"><option>a</option></select><span id="error"></span></form>'
        );

        static::assertSame(
            '<form><select name="x" data-error-template-selector="#error" aria-invalid="true"><option>a</option></select>'
            . '<span id="error">"&lt;i&gt;" must be in `{ "a" }`</span></form>',
            $formValidator->validate(['x' => '<i>'])->getHtml()
        );
    }

    /**
     * @return array<string, array{string, mixed, mixed, bool}>
     */
    public function provideFilters(): array
    {
        return [
            'text'                     => ['name="x" data-filter="strip_tags"', '<b>a</b>', 'a', true],
            'text, argument'           => ['name="x" data-filter="strip_tags(<b>)"', '<b><i>a</i></b>', '<b>a</b>', true],
            'array'                    => ['name="x" data-filter="strip_tags"', ['<b>a</b>', '<b>'], ['a', ''], false],
            'array, two filters'       => ['name="x" data-filter="trim|escape"', [' <b> ', ['b ']], ['&lt;b&gt;', ['b']], false],
            'many values'              => ['name="x[]" data-filter="strip_tags"', ['<b>a</b>', '<b>b</b>'], ['a', 'b'], true],
            'many values, own filter'  => ['name="x[]" data-filter="own(1)"', ['a', 'b'], ['a1', 'b1'], true],
            'filter creates an array'  => ['name="x" data-filter="split"', 'a,b', ['a', 'b'], true],
            'array without filter'     => ['name="x"', ['a'], ['a'], false],
            'empty array'              => ['name="x"', [], [], false],
            'file'                     => ['name="x" type="file"', ['name' => 'a.txt', 'size' => 1], ['name' => 'a.txt', 'size' => 1], true],
            'files'                    => ['name="x[]" type="file"', ['name' => ['a.txt'], 'size' => [1]], ['name' => ['a.txt'], 'size' => [1]], true],
        ];
    }

    /**
     * @dataProvider provideFilters
     *
     * @param string $attributes
     * @param mixed  $value
     * @param mixed  $expected
     * @param bool   $isValid
     */
    public function testArraysAreNotUsedAsArgumentsOfAFilter(string $attributes, $value, $expected, bool $isValid)
    {
        $formValidator = new Validator('<form><input ' . $attributes . ' data-validator="notEmpty|maxLength(20)"></form>');
        $formValidator->addCustomFilter('own', static function (string $value, string $argument): string {
            return $value . $argument;
        });
        $formValidator->addCustomFilter('split', static function (string $value): array {
            return \explode(',', $value);
        });
        $formValidatorResult = $formValidator->validate(['x' => $value]);

        static::assertSame([$expected], \array_values($formValidatorResult->getValues()));
        static::assertSame($isValid, $formValidatorResult->isSuccess());
    }

    public function testOwnErrorMessageForAnArray()
    {
        $formValidator = new Validator('<form><input name="x" data-validator="auto" data-error-message--scalarVal="wrong [%s]"></form>');

        static::assertSame(['x' => ['wrong []']], $formValidator->validate(['x' => ['a']])->getErrorMessages());
    }

    /**
     * @return array<string, array{string}>
     */
    public function provideFieldNames(): array
    {
        $names = [
            'foo', 'foo.bar', 'foo bar', 'foo..bar', '.foo', ' foo', 'foo ', 'foo.bar[a.b c]', 'foo.bar[]', 'foo[a][]',
            'foo[a][b.c][]', 'foo[][a]', 'foo[a', 'foo[a]b', 'foo[a]b[c]', 'foo[a][b', 'foo[a[b]', 'foo]', 'foo-bar', 'ä.ö', "foo'bar",
        ];

        return \array_combine($names, \array_map(static function (string $name): array {
            return [$name];
        }, $names));
    }

    /**
     * @dataProvider provideFieldNames
     *
     * @param string $name
     */
    public function testNameIsChangedLikeInPhp(string $name)
    {
        $formValidator = new Validator('<form><input name="' . $name . '" value="" data-validator="email"></form>');

        // the same function as for "$_POST"
        \parse_str(\rawurlencode($name) . '=wrong', $data);
        $formValidatorResult = $formValidator->validate($data);
        static::assertSame([$name => ['"wrong" must be valid email']], $formValidatorResult->getErrorMessages());
        static::assertStringContainsString('aria-invalid="true"', $formValidatorResult->getHtml());

        \parse_str(\rawurlencode($name) . '=foo@example.com', $data);
        $formValidatorResult = $formValidator->validate($data);
        static::assertTrue($formValidatorResult->isSuccess());
        static::assertSame([$name => \substr($name, -2) === '[]' || $name === 'foo[][a]' ? ['foo@example.com'] : 'foo@example.com'], $formValidatorResult->getValues());
    }

    public function testNameIsNotChangedForOtherData()
    {
        $formValidator = new Validator('<form><input name="foo.bar" data-validator="email"></form>');

        // e.g. from JSON
        static::assertFalse($formValidator->validate(['foo.bar' => 'wrong'])->isSuccess());
        static::assertFalse($formValidator->validate(['foo.bar' => null, 'foo_bar' => 'wrong'])->isSuccess());
        static::assertFalse($formValidator->validate(['foo.bar' => 'wrong', 'foo_bar' => 'foo@example.com'])->isSuccess());
        static::assertTrue($formValidator->validate(['foo.bar' => 'foo@example.com'])->isSuccess());
        static::assertTrue($formValidator->validate(['bar' => 'wrong'])->isSuccess());
    }

    /**
     * @return array<string, array{string, mixed, bool}>
     */
    public function provideHiddenFields(): array
    {
        $checkbox = '<input type="hidden" name="x" value="0"><input type="checkbox" name="x" value="1" %s>';
        $yesOrNo = '<input type="hidden" name="x" value="no"><input type="checkbox" name="x" value="yes" required data-validator="non-strict|notEmpty" %s>';
        $checkboxes = '<input type="hidden" name="x[]" value=""><input type="checkbox" name="x[]" value="1" required><input type="checkbox" name="x[]" value="2">';
        $select = '<input type="hidden" name="x" value=""><select name="x[]" multiple required><option>a</option></select>';

        return [
            'checked'                     => [\sprintf($checkbox, 'required'), '1', true],
            'not checked'                 => [\sprintf($checkbox, 'required'), '0', false],
            'not checked, number'         => [\sprintf($checkbox, 'required'), 0, false],
            'not checked, filter'         => [\sprintf($checkbox, 'required data-filter="trim"'), ' 0 ', false],
            'not checked, strict'         => [\sprintf($checkbox, 'required data-validator="strict"'), '0', false],
            'checked, non-strict'         => [\sprintf($yesOrNo, ''), 'yes', true],
            'other value, non-strict'     => [\sprintf($yesOrNo, ''), 'other', true],
            'not checked, non-strict'     => [\sprintf($yesOrNo, ''), 'no', false],
            'not checked, other filter'   => [\sprintf($yesOrNo, 'data-filter="strtoupper"'), 'no', false],
            'not checked, not required'   => [\sprintf($checkbox, ''), '0', true],
            'not checked, disabled'       => [\sprintf($checkbox, 'required disabled'), '0', true],
            'checkboxes, checked'         => [$checkboxes, ['', '2'], true],
            'checkboxes, not checked'     => [$checkboxes, [''], false],
            'checkboxes, hidden is last'  => ['<input type="checkbox" name="x[]" value="1" required><input type="hidden" name="x[]" value="">', [''], false],
            'radio'                       => ['<input type="hidden" name="x" value=""><input type="radio" name="x" value="1" required>', '', false],
            'select'                      => [$select, ['a'], true],
            'select, nothing selected'    => [$select, '', false],
            'same value'                  => ['<input type="hidden" name="x" value="1"><input type="checkbox" name="x" value="1" required>', '1', true],
            'same value, line breaks'     => ['<input type="hidden" name="x" value="a&#10;b"><input type="checkbox" name="x" value="a&#13;&#10;b" required>', "a\r\nb", true],
            'hidden field is always sent' => ['<input type="checkbox" name="x" value="1" required><input type="hidden" name="x" value="0">', '0', true],
            'text field, non-strict'      => [\sprintf($yesOrNo, '') . '<input name="x">', 'no', true],
            'text field'                  => ['<input type="hidden" name="x" value="0"><input type="checkbox" name="x" value="1" required><input name="x">', '0', true],
        ];
    }

    /**
     * @dataProvider provideHiddenFields
     *
     * @param string $fields
     * @param mixed  $value
     * @param bool   $isValid
     */
    public function testHiddenFieldIsNoAnswerForARequiredField(string $fields, $value, bool $isValid)
    {
        $formValidatorResult = (new Validator('<form>' . $fields . '</form>'))->validate(['x' => $value]);

        static::assertSame($isValid, $formValidatorResult->isSuccess());
    }

    public function testHiddenFieldInFrontOfTheForm()
    {
        $hidden = '<input type="hidden" name="x" value="0" form="foo">';
        $form = '<form id="foo"><input type="checkbox" name="x" value="1" required></form>';

        static::assertFalse((new Validator($hidden . $form))->validate(['x' => '0'])->isSuccess());
        static::assertTrue((new Validator($hidden . $form))->validate(['x' => '1'])->isSuccess());
        static::assertTrue((new Validator($form . $hidden))->validate(['x' => '0'])->isSuccess());
    }

    /**
     * @return array<string, array{string, string, string}>
     */
    public function provideOwnErrorMessages(): array
    {
        return [
            'text'                     => ['wrong [%s]', 'foo', 'wrong [foo]'],
            'double quotes'            => ['<b class="a">[%s]</b>', 'foo', '<b class="a">[foo]</b>'],
            'single quotes'            => ["<b class='a'>[%s]</b>", 'foo', '<b class="a">[foo]</b>'],
            'no quotes'                => ['<b class=a>[%s]</b>', 'foo', '<b class="a">[foo]</b>'],
            'value in an attribute'    => ["<b title='%s'>wrong</b>", '" \' <', '<b title="&quot; &#039; &lt;">wrong</b>'],
            'text around a block'      => ['a <p>b</p> c', 'foo', 'a <p>b</p> c'],
            'missing end tag'          => ['<b>[%s]', 'foo', '<b>[foo]</b>'],
            'link'                     => ["<a href='/a?b=1&amp;c=2'>[%s]</a>", '&amp;', '<a href="/a?b=1&amp;c=2">[&amp;amp;]</a>'],
            'control char'             => ['[%s]', "a\x01b", '[ab]'],
            'unicode escape sequence'  => ['[%s]', 'a \u0041', '[a &#92;u0041]'],
            'sequence in an attribute' => ["<b title='%s'>wrong</b>", '\u0041', '<b title="&#92;u0041">wrong</b>'],
        ];
    }

    /**
     * @dataProvider provideOwnErrorMessages
     *
     * @param string $message
     * @param string $value
     * @param string $expected
     */
    public function testOwnErrorMessageInTheHtml(string $message, string $value, string $expected)
    {
        $quote = \strpos($message, '"') === false ? '"' : "'";
        $formValidator = new Validator(
            '<form><input name="x" data-validator="email" data-error-message--email=' . $quote . $message . $quote
            . ' data-error-template-selector="#error"><span id="error"></span></form>'
        );

        // libxml >= 2.14 keeps control chars, older versions remove them
        static::assertStringContainsString(
            '<span id="error">' . $expected . '</span></form>',
            \str_replace("\x01", '', $formValidator->validate(['x' => $value])->getHtml())
        );
    }

    public function testErrorMessagesOfManyFields()
    {
        $formValidator = new Validator(
            '<form><input name="x" data-validator="email"><input name="y" data-validator="email" data-error-template-selector="#foo">'
            . '<input name="z" data-validator="email" data-error-template-selector="b"><b></b></form>'
        );

        static::assertStringContainsString(
            '<b>"3" must be valid email</b></form>',
            $formValidator->validate(['x' => '1', 'y' => '2', 'z' => '3'])->getHtml()
        );
    }

    public function testErrorMessagesAreAppended()
    {
        $formValidator = new Validator(
            '<form><input name="x" data-validator="email|maxLength(1)" data-error-message--email="<i>1</i>" data-error-message--maxlength="2"'
            . ' data-error-template-selector="#error"><span id="error"><b class=\'a\'>Error:</b></span></form>'
        );

        static::assertStringContainsString(
            '<span id="error"><b class="a">Error:</b> <i>1</i> 2</span></form>',
            $formValidator->validate(['x' => "a\0b"])->getHtml()
        );
    }

    /**
     * @return array<string, array{string}>
     */
    public function provideFieldsForAText(): array
    {
        return [
            'input'         => ['<input name="x" data-validator="stringType">'],
            'textarea'      => ['<textarea name="x" data-validator="stringType"></textarea>'],
            'error message' => ['<input name="x" data-validator="email" data-error-template-selector="#error"><span id="error"></span>'],
        ];
    }

    /**
     * @dataProvider provideFieldsForAText
     *
     * @param string $field
     */
    public function testUnicodeEscapeSequencesAreNotDecodedInTheHtml(string $field)
    {
        $html = (new Validator('<form>' . $field . '</form>'))->validate(['x' => 'a \u0041 \u00e4 \\\\u0042'])->getHtml();

        static::assertStringContainsString('&#92;u0041', $html);
        static::assertStringContainsString('&#92;u00e4', $html);
        static::assertStringContainsString('&#92;u0042', $html);
        static::assertStringNotContainsString('A', $html);
        static::assertStringNotContainsString('B', $html);
    }

    /**
     * @return array<string, array{string, mixed, string}>
     */
    public function provideGroups(): array
    {
        $hidden = '<input type="Hidden" name="x" value="0">';
        $radio = '<input type="radio" name="x" value="a" data-validator="strict"%s><input type="radio" name="x" value="b"%s>';
        $checkboxes = '<input type="checkbox" name="x[]" value="1" data-validator="strict"%s><input type="checkbox" name="x[]" value="2"%s>';

        return [
            'hidden field and checkbox'    => [
                $hidden . '<input type="checkbox" name="x" value="1" data-validator="strict">',
                '1',
                $hidden . '<input type="checkbox" name="x" value="1" data-validator="strict" aria-invalid="false" checked>',
            ],
            'checkbox, not checked'        => [
                $hidden . '<input type="checkbox" name="x" value="1" data-validator="strict" checked>',
                '0',
                $hidden . '<input type="checkbox" name="x" value="1" data-validator="strict" aria-invalid="false">',
            ],
            'checkbox, number'             => [
                $hidden . '<input type="checkbox" name="x" value="1" data-validator="strict">',
                1,
                $hidden . '<input type="checkbox" name="x" value="1" data-validator="strict" aria-invalid="false" checked>',
            ],
            'radio'                        => [\sprintf($radio, ' checked', ''), 'b', \sprintf($radio, ' aria-invalid="false"', ' checked')],
            'checkboxes'                   => [\sprintf($checkboxes, ' checked', ''), ['2'], \sprintf($checkboxes, ' aria-invalid="false"', ' checked')],
            'upper case type'              => [
                \str_replace(['checkbox', 'type="'], ['CheckBox', 'TYPE="'], \sprintf($checkboxes, '', '')),
                ['2'],
                \sprintf($checkboxes, ' aria-invalid="false"', ' checked'),
            ],
            'text field and select'        => [
                '<input name="x" data-validator="auto"><select name="x"><option value="a\user">a</option></select>',
                'a\user',
                '<input name="x" data-validator="auto" aria-invalid="false" value="a&#92;user"><select name="x"><option value="a\user" selected>a</option></select>',
            ],
            'hidden field and text field'  => [
                $hidden . '<input type="text" name="x" data-validator="auto">',
                'a',
                $hidden . '<input type="text" name="x" data-validator="auto" aria-invalid="false" value="a">',
            ],
            'only a hidden field'          => [
                '<input type="hidden" name="x" value="0" data-validator="auto">',
                '1',
                '<input type="hidden" name="x" value="1" data-validator="auto" aria-invalid="false">',
            ],
            'error attributes'             => [
                $hidden . '<input type="checkbox" name="x" value="1" data-error-message--in="wrong" data-error-template-selector="b"><b></b>',
                'a',
                $hidden . '<input type="checkbox" name="x" value="1" data-error-message--in="wrong" data-error-template-selector="b" aria-invalid="true"><b>wrong</b>',
            ],
            'error attributes, 2nd radio'  => [
                '<input type="radio" name="x" value="1"><input type="radio" name="x" value="2" data-error-message--in="wrong" data-error-template-selector="b"><b></b>',
                'a',
                '<input type="radio" name="x" value="1" aria-invalid="true">'
                . '<input type="radio" name="x" value="2" data-error-message--in="wrong" data-error-template-selector="b"><b>wrong</b>',
            ],
        ];
    }

    /**
     * @dataProvider provideGroups
     *
     * @param string $fields
     * @param mixed  $value
     * @param string $expected
     */
    public function testValueIsWrittenIntoTheRightField(string $fields, $value, string $expected)
    {
        static::assertSame(
            '<form>' . $expected . '</form>',
            (new Validator('<form>' . $fields . '</form>'))->validate(['x' => $value])->getHtml()
        );
    }

    public function testValueIsWrittenIntoTheRightForm()
    {
        $html = '<form id="a"><input name="x" value="1"></form><form id="b"><input name="x" value="2" data-validator="auto"%s></form>';

        static::assertSame(
            \str_replace('value="2"', 'value="3"', \sprintf($html, ' aria-invalid="false"')),
            (new Validator(\sprintf($html, ''), '#b'))->validate(['x' => '3'])->getHtml()
        );
    }

    public function testPrependRulesNamespace()
    {
        $formValidator = new Validator('<form><input name="x" data-validator="length(20)"></form>');
        static::assertFalse($formValidator->validate(['x' => 'length 20'])->isSuccess());
        static::assertTrue($formValidator->validate(['x' => \str_repeat('a', 20)])->isSuccess());

        // "append" does not replace a rule
        $formValidator->appendRulesNamespace('voku\HtmlFormValidator\tests\Rules');
        static::assertFalse($formValidator->validate(['x' => 'length 20'])->isSuccess());

        $formValidator->prependRulesNamespace('voku\HtmlFormValidator\tests\Rules');
        static::assertTrue($formValidator->validate(['x' => 'length 20'])->isSuccess());
        static::assertFalse($formValidator->validate(['x' => \str_repeat('a', 20)])->isSuccess());

        // the last one is the first
        $formValidator->prependRulesNamespace('Respect\Validation\Rules');
        static::assertFalse($formValidator->validate(['x' => 'length 20'])->isSuccess());

        $this->expectException(UnknownValidationRule::class);
        (new Validator('<form><input name="x" data-validator="strict(1)"></form>'))->validate(['x' => '1']);
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public function provideEmails(): array
    {
        return [
            'simple'                 => ['foo@example.com', true],
            'umlauts'                => ['FÖö@exämple.de', true],
            'no domain'              => ['foo@bar', false],
            'line break at the end'  => ["foo@example.com\n", false],
            'line break'             => ["foo\n@example.com", false],
            'control char in quotes' => ["\"a \x01\"@example.com", false],
            'invisible char'         => ["foo\u{200B}@example.com", false],
            'invalid utf-8'          => ["foo\xff@example.com", false],
        ];
    }

    /**
     * @dataProvider provideEmails
     *
     * @param string $email
     * @param bool   $isValid
     */
    public function testEmail(string $email, bool $isValid)
    {
        foreach (['data-validator="email"', 'type="email" data-validator="auto"'] as $attributes) {
            $formValidator = new Validator('<form><input name="x" ' . $attributes . '></form>');

            static::assertSame($isValid, $formValidator->validate(['x' => $email])->isSuccess());
        }
    }

    /**
     * @return array<string, array{string, string, bool}>
     */
    public function provideEmailLists(): array
    {
        $auto = 'type="email" multiple data-validator="auto"';
        $pattern = $auto . ' pattern=".+@example\.com"';

        return [
            'one address'                 => [$auto, 'a@example.com', true],
            'list'                        => [$auto, 'a@example.com,b@example.com', true],
            'list with a space'           => [$auto, 'a@example.com, b@example.com', true],
            'spaces around an address'    => [$auto, ' a@example.com ', true],
            'required'                    => [$auto . ' required', 'a@example.com, b@example.com', true],
            'wrong address'               => [$auto, 'a@example.com, nope', false],
            'wrong address first'         => [$auto, 'nope, a@example.com', false],
            'empty address'               => [$auto, 'a@example.com,', false],
            'only a comma'                => [$auto, ',', false],
            'empty'                       => [$auto, '', false],
            'line break'                  => [$auto, "a@example.com,\nb@example.com", false],
            'line break at the end'       => [$auto, "a@example.com, b@example.com\r\n", false],
            'tab'                         => [$auto, "a@example.com,\tb@example.com", false],
            'other separator'             => [$auto, 'a@example.com; b@example.com', false],
            'pattern'                     => [$pattern, 'a@example.com, b@example.com', true],
            'pattern, first is wrong'     => [$pattern, 'x@other.com, b@example.com', false],
            'pattern, last is wrong'      => [$pattern, 'a@example.com, x@other.com', false],
            'maxlength of the whole list' => [$auto . ' maxlength="27"', 'a@example.com,b@example.com', true],
            'maxlength, list is too long' => [$auto . ' maxlength="26"', 'a@example.com,b@example.com', false],
            'without multiple'            => ['type="email" data-validator="auto"', 'a@example.com, b@example.com', false],
            'rule "email"'                => ['type="email" multiple data-validator="email"', 'a@example.com, b@example.com', false],
            'rules "auto" and "email"'    => ['type="email" multiple data-validator="auto|email"', 'a@example.com, b@example.com', false],
        ];
    }

    /**
     * @dataProvider provideEmailLists
     */
    public function testEmailList(string $attributes, string $value, bool $isValid)
    {
        $result = (new Validator('<form><input name="to" ' . $attributes . '></form>'))->validate(['to' => $value]);

        static::assertSame($isValid, $result->isSuccess());
        static::assertSame(['to' => $value], $result->getValues());
    }

    public function testErrorMessageOfAnEmailList()
    {
        $html = '<form><input type="email" multiple name="to" data-validator="auto"%s></form>';
        $values = ['to' => 'a@example.com, nope'];

        static::assertSame(
            ['to' => ['"a@example.com, nope" must be valid email']],
            (new Validator(\sprintf($html, '')))->validate($values)->getErrorMessages()
        );
        static::assertSame(
            ['to' => ['Wrong: a@example.com, nope']],
            (new Validator(\sprintf($html, ' data-error-message--email="Wrong: %s"')))->validate($values)->getErrorMessages()
        );
    }

    public function testInChecksTheFilteredValue()
    {
        $formValidator = new Validator('<form><input name="x" data-validator="in(abc)" data-filter="own"></form>');
        $formValidator->addCustomFilter('own', static function (string $value): string {
            return $value === 'd' ? 'a' : 'd';
        });

        static::assertFalse($formValidator->validate(['x' => 'a'])->isSuccess());
        static::assertTrue($formValidator->validate(['x' => 'd'])->isSuccess());
    }

    public function testInWithAText()
    {
        foreach (['abc' => true, 'abc,false' => true, 'abc,true' => false] as $arguments => $isValid) {
            $formValidator = new Validator('<form><input name="x" data-validator="in(' . $arguments . ')"></form>');

            static::assertTrue($formValidator->validate(['x' => 'bc'])->isSuccess());
            static::assertSame($isValid, $formValidator->validate(['x' => 'BC'])->isSuccess());
            static::assertFalse($formValidator->validate(['x' => 'd'])->isSuccess());
        }
    }

    /**
     * @return array<string, array{string, array<mixed>}>
     */
    public function provideArguments(): array
    {
        return [
            'booleans and null'     => ['true,false, null ,1', [true, false, null, '1']],
            'empty'                 => ['', ['']],
            'one char'              => ['a', ['a']],
            'serialized false'      => [\serialize(false), [false]],
            'serialized array'      => [\serialize(['a', 1, null]), [['a', 1, null]]],
            'serialized text'       => [\serialize('a,"b";'), ['a,"b";']],
            'serialized null'       => [\serialize(null), [null]],
            'serialized lines'      => [\serialize("a,\nb"), ["a,\nb"]],
            'invalid serialized'    => ['s:5:"a";', ['s:5:"a";']],
            'text after the value'  => ['s:1:"a";b', ['s:1:"a";b']],
            'line break after it'   => ["N;\n", ['N;']],
            'something like that'   => ['a:b', ['a:b']],
        ];
    }

    /**
     * @dataProvider provideArguments
     *
     * @param string       $arguments
     * @param array<mixed> $expected
     */
    public function testArguments(string $arguments, array $expected)
    {
        $formValidator = new Validator("<form><input name='x' data-validator='auto' data-filter='own(" . $arguments . ")'></form>");
        $formValidator->addCustomFilter('own', static function (string $value, ...$filterArguments): array {
            return $filterArguments;
        });

        static::assertSame(['x' => $expected], $formValidator->validate(['x' => 'a'])->getValues());
    }

    /**
     * @dataProvider provideObjects
     *
     * @param string $arguments
     */
    public function testObjectsAreNotUnserialized(string $arguments)
    {
        $formValidator = new Validator("<form><input name='x' data-validator='in(" . $arguments . ")'></form>");

        $classes = [];
        $autoloader = static function (string $class) use (&$classes) {
            $classes[] = $class;
        };
        \spl_autoload_register($autoloader);
        try {
            $formValidator->validate(['x' => 'a']);
            static::fail();
        } catch (\InvalidArgumentException $invalidArgumentException) {
            static::assertNotContains('FooBar', $classes);
        } finally {
            \spl_autoload_unregister($autoloader);
        }
    }

    /**
     * @return array<string, array{string}>
     */
    public function provideObjects(): array
    {
        return [
            'object'             => ['O:6:"FooBar":0:{}'],
            'object in an array' => ['a:2:{i:0;s:1:"a";i:1;a:1:{i:0;O:6:"FooBar":0:{}}}'],
        ];
    }

    /**
     * @return array<string, array{string, mixed, mixed}>
     */
    public function provideFiltersForNumbers(): array
    {
        return [
            'trim'                    => ['trim', 5, '5'],
            'trim, float'             => ['trim', 1.5, '1.5'],
            'trim, bool'              => ['trim', true, '1'],
            'escape'                  => ['escape', 5, '5'],
            'escape, bool'            => ['escape', false, ''],
            'two filters'             => ['to_int|trim', '5', '5'],
            'filter with a number'    => ['int_to_hex', 255, 'U+00ff'],
            'argument'                => ['str_limit(4)', 'foo bar', 'foo…'],
            'every value of an array' => ['trim', [' a', 1], ['a', '1']],
        ];
    }

    /**
     * @dataProvider provideFiltersForNumbers
     *
     * @param string $filter
     * @param mixed  $value
     * @param mixed  $expected
     */
    public function testFiltersForNumbers(string $filter, $value, $expected)
    {
        $formValidator = new Validator('<form><input name="x" data-validator="auto" data-filter="' . $filter . '"></form>');

        static::assertSame(['x' => $expected], $formValidator->validate(['x' => $value])->getValues());
    }

    /**
     * @dataProvider provideFunctionsThatAreNoFilter
     *
     * @param string $filter
     */
    public function testFunctionsThatAreNoFilter(string $filter)
    {
        $formValidator = new Validator('<form><input name="x" data-validator="auto" data-filter="' . $filter . '"></form>');

        $this->expectException(UnknownFilter::class);
        $formValidator->validate(['x' => __FILE__]);
    }

    /**
     * @return array<string, array{string}>
     */
    public function provideFunctionsThatAreNoFilter(): array
    {
        return [
            'read a file'           => ['file_get_contents'],
            'upper case'            => ['File_Get_Contents'],
            'read a file, bom'      => ['file_has_bom'],
            'read a file, binary'   => ['is_binary_file'],
            'call a function'       => ['callback(a)'],
            'call a function, map'  => ['chr_map(a)'],
            'other input'           => ['filter_input(a)'],
            'other input, array'    => ['filter_input_array'],
            'print something'       => ['showSupport'],
            'does not exist'        => ['foo'],
        ];
    }

    public function testWithPost()
    {
        $html = '
        <form id="register" method="post">
            <label for="email">Email:</label>
            <input
                type="email"
                id="email"
                name="user[email]"
                value=""
                data-validator="auto"
                data-filter="trim"
                data-error-class="error-foo-bar"
                data-error-message--email="Your email [%s] address is not correct."
                data-error-template-selector="span#email-error-message-template"
                required="required"
            >
            <span style="color: red;" id="email-error-message-template"></span>
            
            <label for="username">Name:</label>
            <input
                type="text"
                id="username"
                name="user[name]"
                value=""
                data-validator="notEmpty|maxLength(100)"
                data-filter="strip_tags(<p>)|trim|escape"
                data-error-class="error-foo-bar"
                data-error-template-selector="span#username-error-message-template"
                required="required"
            >
            <span style="color: red;" id="username-error-message-template"></span>
            
            <label for="date">Date:</label>
            <input 
                type="text"
                id="date"
                name="user[date]"
                value=""
                data-validator="dateGerman|notEmpty"
                data-filter="trim"
                data-error-class="error-foo-bar"
                data-error-message--dateGerman="Date is not correct."
                data-error-message--notEmpty="Date is empty."
                data-error-template-selector="span#date-error-message-template"
                required="required"
            >
            <span style="color: red;" id="date-error-message-template"></span>
            
            <button type="submit">submit</button>
        </form>
        ';

        $formValidator = new Validator($html);

        // fake some data
        $_POST = [
            'user' => [
                'email' => 'foo@isanemail',
                'name'  => 'bar',
            ],
        ];

        // validate the form
        $formValidatorResult = $formValidator->validate($_POST);

        // check the result
        static::assertFalse($formValidatorResult->isSuccess());

        // get the error messages
        static::assertSame(
            [
                'user[email]' => ['Your email [foo@isanemail] address is not correct.'],
                'user[date]'  => [
                    'Date is not correct.',
                    'Date is empty.',
                ],
            ],
            $formValidatorResult->getErrorMessages()
        );

        // get the new html
        static::assertSame(
            '<form id="register" method="post">
            <label for="email">Email:</label>
            <input type="email" id="email" name="user[email]" value="" data-validator="auto" data-filter="trim" data-error-class="error-foo-bar" data-error-message--email="Your email [%s] address is not correct." data-error-template-selector="span#email-error-message-template" required="required" aria-invalid="true">
            <span style="color: red;" id="email-error-message-template">Your email [foo@isanemail] address is not correct.</span>
            
            <label for="username">Name:</label>
            <input type="text" id="username" name="user[name]" value="bar" data-validator="notEmpty|maxLength(100)" data-filter="strip_tags(<p>)|trim|escape" data-error-class="error-foo-bar" data-error-template-selector="span#username-error-message-template" required="required" aria-invalid="false">
            <span style="color: red;" id="username-error-message-template"></span>
            
            <label for="date">Date:</label>
            <input type="text" id="date" name="user[date]" value="" data-validator="dateGerman|notEmpty" data-filter="trim" data-error-class="error-foo-bar" data-error-message--dategerman="Date is not correct." data-error-message--notempty="Date is empty." data-error-template-selector="span#date-error-message-template" required="required" aria-invalid="true">
            <span style="color: red;" id="date-error-message-template">Date is not correct. Date is empty.</span>
            
            <button type="submit">submit</button>
        </form>',
            $formValidatorResult->getHtml()
        );
    }
}
