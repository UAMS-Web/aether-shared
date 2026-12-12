<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Validation;

use Illuminate\Container\Attributes\Singleton;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Contracts\Validation\ValidatorAwareRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\Validator;
use InvalidArgumentException;

/**
 * Registers a named validation rule from an add-on's service provider.
 *
 * Statamic's Rules field takes a rule by its name, such as `npi`, so a rule class
 * has to be registered under that name with the validator, and the Control Panel
 * lists it by a display name the host reads back. One `register()` call does the
 * three parts: it extends the validator with the name, loads the rule's failure
 * message under the `statamic` translation namespace (`statamic::validation.<name>`),
 * and records the display name.
 *
 * A message the host's own language file defines for the same key wins over the
 * one passed here: the host's file is loaded first, and a key that is already
 * present is left alone.
 *
 * The container resolves one shared instance (`#[Singleton]`), so a host reads the
 * display names of every add-on's rules from the same object that registered them.
 */
#[Singleton]
final class ValidationRuleRegistry
{
    /**
     * @var array<string, string>
     */
    private array $displayNames = [];

    public function __construct(
        private readonly Factory $validator,
        private readonly Translator $translator,
    ) {}

    /**
     * Register a rule class under a name, with its failure message and display name.
     *
     * The rule is built for each validation as `new $ruleClass(...$parameters)`, with
     * the parameters the rule string carries (`name:a,b`). It receives the validator
     * first when it implements `ValidatorAwareRule`. Its failure messages are recorded
     * on the field the rule was applied to.
     *
     * @param  string  $name  The rule name a blueprint's Rules field uses, such as `npi`
     * @param  class-string  $ruleClass  The rule class, checked to be a `ValidationRule` before it is registered
     * @param  string|null  $displayName  How the Control Panel lists the rule, or null to leave Statamic's own title for the name
     * @param  string|null  $message  The failure message to load as `statamic::validation.<name>`, or null to load none
     * @param  string  $locale  The locale the message is for
     *
     * @throws InvalidArgumentException When the class is not a validation rule
     */
    public function register(
        string $name,
        string $ruleClass,
        ?string $displayName = null,
        ?string $message = null,
        string $locale = 'en',
    ): void {
        // Refuse a class the validator could not run, here rather than at the first validation
        if (! is_subclass_of($ruleClass, ValidationRule::class)) {
            throw new InvalidArgumentException(sprintf('The rule class %s for "%s" does not implement %s.', $ruleClass, $name, ValidationRule::class));
        }

        // Make the name resolve to the rule class
        $this->validator->extend(
            $name,
            function (string $attribute, mixed $value, array $parameters, Validator $validator) use ($ruleClass): bool {
                /** @var list<string> $parameters */
                $rule = new $ruleClass(...$parameters);

                // A rule that resolves displayable attribute names needs the validator
                if ($rule instanceof ValidatorAwareRule) {
                    $rule->setValidator($validator);
                }

                // The rule's failures are recorded here, so Laravel does not add a second one. The
                // returned string lets a rule chain `translate()`, which does not change what was recorded.
                $rule->validate(
                    $attribute,
                    $value,
                    function (string $message) use ($attribute, $validator): PotentiallyTranslatedString {
                        $validator->errors()->add($attribute, $message);

                        return new PotentiallyTranslatedString($message, $this->translator);
                    },
                );

                return true;
            },
        );

        // Record how the Control Panel lists the rule
        if ($displayName !== null) {
            $this->displayNames[$name] = $displayName;
        }

        // Load the rule's failure message under the statamic namespace
        if ($message !== null) {
            $this->loadMessage($name, $message, $locale);
        }
    }

    /**
     * The display names registered so far, by rule name.
     *
     * @return array<string, string>
     */
    public function displayNames(): array
    {
        return $this->displayNames;
    }

    /**
     * Add the message for a rule unless the host already defines that key.
     *
     * Looking the key up loads the group, so the host's file and Statamic's own are read
     * before a line is added. Adding a line to a group that is not loaded yet would mark
     * it loaded, and the host's file would then never be read.
     *
     * @param  string  $name  The rule name
     * @param  string  $message  The failure message
     * @param  string  $locale  The locale the message is for
     */
    private function loadMessage(string $name, string $message, string $locale): void
    {
        // Leave a key the host already defines; the lookup also loads the group
        if ($this->translator->has('statamic::validation.'.$name, $locale, false)) {
            return;
        }

        $this->translator->addLines(['validation.'.$name => $message], $locale, 'statamic');
    }
}
