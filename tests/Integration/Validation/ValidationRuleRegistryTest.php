<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Validator;
use UAMSWeb\Aether\Shared\Tests\Support\EvenLengthRule;
use UAMSWeb\Aether\Shared\Tests\Support\ValidatorAwareProbeRule;
use UAMSWeb\Aether\Shared\Validation\ValidationRuleRegistry;

/**
 * An add-on registers a named validation rule, its message and its Control Panel
 * display name with one call on `ValidationRuleRegistry`.
 *
 * @command  vendor/bin/pest tests/Integration/Validation/ValidationRuleRegistryTest.php
 */
beforeEach(function (): void {
    EvenLengthRule::$lastParameters = [];
    ValidatorAwareProbeRule::$received = null;
});

it('resolves one shared instance, so a host reads what an add-on registered', function (): void {
    expect(app(ValidationRuleRegistry::class))->toBe(app(ValidationRuleRegistry::class));
});

it("passes a value the rule accepts and fails one it refuses, with the rule's message", function (): void {
    // Register the rule under a name
    app(ValidationRuleRegistry::class)->register('even_length', EvenLengthRule::class);

    // Validate a passing and a failing value by that name
    $passing = Validator::make(['code' => 'abcd'], ['code' => 'even_length']);
    $failing = Validator::make(['code' => 'abc'], ['code' => 'even_length']);

    // Expect the first to pass and the second to fail with the rule's own message
    expect($passing->passes())->toBeTrue()
        ->and($failing->passes())->toBeFalse()
        ->and($failing->errors()->get('code'))->toBe(['The code must have an even length.']);
});

it('passes the parameters of the rule string to the rule', function (): void {
    app(ValidationRuleRegistry::class)->register('even_length_params', EvenLengthRule::class);

    Validator::make(['code' => 'abcd'], ['code' => 'even_length_params:first,second'])->passes();

    expect(EvenLengthRule::$lastParameters)->toBe(['first', 'second']);
});

it('hands the validator to a rule that asks for it', function (): void {
    app(ValidationRuleRegistry::class)->register('validator_probe', ValidatorAwareProbeRule::class);

    $validator = Validator::make(['code' => 'x'], ['code' => 'validator_probe']);
    $validator->passes();

    expect(ValidatorAwareProbeRule::$received)->toBe($validator);
});

it('records a display name for the Control Panel, and none when it is not given', function (): void {
    // Register one rule with a display name and one without
    $registry = app(ValidationRuleRegistry::class);
    $registry->register('named_rule', EvenLengthRule::class, 'Even Length Code');
    $registry->register('unnamed_rule', EvenLengthRule::class);

    // Expect only the named rule to carry a display name
    expect($registry->displayNames())->toHaveKey('named_rule', 'Even Length Code')
        ->and($registry->displayNames())->not->toHaveKey('unnamed_rule');
});

it('loads the message under the statamic validation namespace', function (): void {
    app(ValidationRuleRegistry::class)->register('messaged_rule', EvenLengthRule::class, null, 'The value must have an even length.');

    expect(trans('statamic::validation.messaged_rule'))->toBe('The value must have an even length.');
});

it('loads no message when none is given', function (): void {
    app(ValidationRuleRegistry::class)->register('silent_rule', EvenLengthRule::class);

    expect(app('translator')->has('statamic::validation.silent_rule', 'en', false))->toBeFalse();
});

it('leaves a message the host already defines for the key', function (): void {
    // Load the group and define the key the way the host's language file does
    $translator = app('translator');
    $translator->load('statamic', 'validation', 'en');
    $translator->addLines(['validation.host_rule' => 'The host wording.'], 'en', 'statamic');

    // Register the same key with the add-on's wording
    app(ValidationRuleRegistry::class)->register('host_rule', EvenLengthRule::class, null, 'The add-on wording.');

    // Expect the host's wording to stand
    expect(trans('statamic::validation.host_rule'))->toBe('The host wording.');
});

it('keeps the lines Statamic ships readable when the add-on registers first', function (): void {
    // Register a message before anything has loaded the group
    app(ValidationRuleRegistry::class)->register('early_rule', EvenLengthRule::class, null, 'The early wording.');

    // Expect the add-on's line and a line Statamic ships in the same group to both resolve
    expect(trans('statamic::validation.early_rule'))->toBe('The early wording.')
        ->and(trans('statamic::validation.accepted'))->toBe('Must be accepted.');
});

it('loads the message for the locale it is given', function (): void {
    app(ValidationRuleRegistry::class)->register('locale_rule', EvenLengthRule::class, null, 'The Spanish-locale wording.', 'es');

    expect(trans('statamic::validation.locale_rule', [], 'es'))->toBe('The Spanish-locale wording.')
        ->and(app('translator')->has('statamic::validation.locale_rule', 'en', false))->toBeFalse();
});

it('adds the message for a locale even when the fallback locale already defines the key', function (): void {
    // Define the key the way the host's language file does, in the fallback locale only
    $translator = app('translator');
    $translator->load('statamic', 'validation', 'en');
    $translator->addLines(['validation.fallback_rule' => 'The English wording.'], 'en', 'statamic');

    // Register the same key for another locale
    app(ValidationRuleRegistry::class)->register('fallback_rule', EvenLengthRule::class, null, 'The Spanish-locale wording.', 'es');

    // Expect that locale to get the add-on's wording and the fallback to stay as defined
    expect(trans('statamic::validation.fallback_rule', [], 'es'))->toBe('The Spanish-locale wording.')
        ->and(trans('statamic::validation.fallback_rule', [], 'en'))->toBe('The English wording.');
});

it('refuses a class that is not a validation rule, naming the rule and the class', function (): void {
    expect(fn () => app(ValidationRuleRegistry::class)->register('bad_rule', stdClass::class))
        ->toThrow(InvalidArgumentException::class, 'The rule class stdClass for "bad_rule" does not implement Illuminate\Contracts\Validation\ValidationRule.');
});
