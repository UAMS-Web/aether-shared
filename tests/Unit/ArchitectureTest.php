<?php

declare(strict_types=1);

use PHPUnit\Framework\ExpectationFailedException;
use UAMSWeb\Aether\Shared\Tests\Support\PlainAugmentedAsset;

/**
 * Structural rules for `src/`, kept true by `arch()` so a later change cannot
 * quietly break a decision a review of one pull request would not notice.
 *
 * Each rule has a control that points the same expectation at a class known to
 * break it and requires a failure, so a rule that cannot fail is caught. The
 * checks are static: they read `use` statements and calls, not runtime
 * behavior, so a class name built from a string is not seen.
 *
 * @command  vendor/bin/pest tests/Unit/ArchitectureTest.php
 */

// The add-on never reaches into the host site's namespace
arch('src does not use the host App namespace')
    ->expect('UAMSWeb\Aether\Shared')
    ->not->toUse('App');

// A modifier helper stays pure PHP so it can be tested without a framework
arch('modifiers use no framework classes')
    ->expect('UAMSWeb\Aether\Shared\Modifiers')
    ->not->toUse(['Illuminate', 'Statamic']);

// Contracts are interfaces only
arch('contracts are interfaces')
    ->expect('UAMSWeb\Aether\Shared\Contracts')
    ->toBeInterfaces();

/**
 * Runs an expectation and returns whether it failed as an assertion. Pest
 * raises either exception class depending on the expectation, so both count,
 * and any other error (a typo, a type error) is rethrown rather than read as
 * a failure.
 */
function failsAsAssertion(Closure $run): bool
{
    try {
        $run();
    } catch (Throwable $throwable) {
        // Pest marks its architecture exception internal, so it is matched by name
        if ($throwable instanceof ExpectationFailedException || str_ends_with($throwable::class, 'ArchExpectationFailedException')) {
            return true;
        }

        throw $throwable;
    }

    return false;
}

// Controls: the same expectations must fail on a known violation
it('fails a not-toUse rule on a class that uses the named namespace', function (): void {
    // No class in src uses App, so the control points the same not-toUse form at a support class known to use Statamic
    expect(failsAsAssertion(fn () => expect(PlainAugmentedAsset::class)->not->toUse('Statamic')))->toBeTrue();
});

it('fails the framework rule on a namespace that uses Statamic', function (): void {
    expect(failsAsAssertion(fn () => expect('UAMSWeb\Aether\Shared\Iptc')->not->toUse(['Illuminate', 'Statamic'])))->toBeTrue();
});

it('fails the interface rule on a namespace of classes', function (): void {
    expect(failsAsAssertion(function (): void {
        expect('UAMSWeb\Aether\Shared\Iptc')->toBeInterfaces();
    }))->toBeTrue();
});
