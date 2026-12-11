<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Tests\Support;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Validation\Validator;

/**
 * A validation rule that records the validator it was handed, and always passes.
 */
final class ValidatorAwareProbeRule implements ValidationRule, ValidatorAwareRule
{
    public static ?Validator $received = null;

    #[\Override]
    public function setValidator(\Illuminate\Contracts\Validation\Validator $validator): static
    {
        self::$received = $validator instanceof Validator ? $validator : null;

        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void {}
}
