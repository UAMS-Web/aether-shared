<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Tests\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * A validation rule that passes a string of even length and fails any other value.
 */
final class EvenLengthRule implements ValidationRule
{
    /**
     * The parameters the last instance was built with, so a test can read what the registry passed.
     *
     * @var list<string>
     */
    public static array $lastParameters = [];

    public function __construct(string ...$parameters)
    {
        self::$lastParameters = array_values($parameters);
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || strlen($value) % 2 !== 0) {
            $fail('The '.$attribute.' must have an even length.');
        }
    }
}
