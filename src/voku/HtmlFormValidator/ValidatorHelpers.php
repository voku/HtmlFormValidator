<?php

declare(strict_types=1);

namespace voku\HtmlFormValidator;

/**
 * Class ValidatorHelpers
 *
 * @internal
 */
final class ValidatorHelpers
{
    /**
     * @param string $string
     *
     * @return array<int, array<bool|string|null>|string>
     */
    public static function getArgsFromString($string): array
    {
        $args = [];
        $argsStart = \strpos($string, '(');
        if ($argsStart !== false && \substr($string, -1) === ')') {
            $argTmpString = (string) \substr($string, $argsStart + 1, -1);
            $string = (string) \substr($string, 0, $argsStart);

            if (self::is_serialized($argTmpString, $argsTmpUnserialized)) {
                $args = [$argsTmpUnserialized];
            } else {
                $argsTmpArray = \explode(',', $argTmpString);
                foreach ($argsTmpArray as $argTmp) {
                    $arg = \trim($argTmp);

                    if ($arg === 'true' || $arg === 'false') {
                        $arg = $arg === 'true';
                    } elseif ($arg === 'null') {
                        $arg = null;
                    }

                    $args[] = $arg;
                }
            }
        }

        return [$string, $args];
    }

    /**
     * Unserialize numbers, texts, booleans, null and arrays, but no objects.
     *
     * @param mixed $value  <p>The value to test for the serialized form.</p>
     * @param mixed $result <p>The result of "unserialize()".</p>
     *
     * @throws \InvalidArgumentException if $value contains an object
     *
     * @return bool <p>"true" if $value is serialized data, otherwise "false".</p>
     */
    public static function is_serialized($value, &$result = null): bool
    {
        if (!\is_string($value) || !\preg_match('/^(?:N;|[bid]:[^;]+;|s:\d+:".*";|[aO]:\d+:.*})$/Ds', $value)) {
            return false;
        }

        // "unserialize()" also returns "false" for an invalid string
        if ($value === 'b:0;') {
            $result = false;

            return true;
        }

        /** @noinspection PhpUsageOfSilenceOperatorInspection */
        $unserialized = @\unserialize($value, ['allowed_classes' => false]);
        if ($unserialized === false) {
            return false;
        }

        $values = [$unserialized];
        \array_walk_recursive($values, static function ($value) {
            if (\is_object($value)) {
                throw new \InvalidArgumentException('Objects are not supported as arguments of a rule or a filter.');
            }
        });

        $result = $unserialized;

        return true;
    }
}
