<?php

declare(strict_types=1);

use UAMSWeb\Aether\Shared\Assets\CreditTextResolver;

covers(CreditTextResolver::class);

/**
 * Unit tests for asset credit text joining rules.
 *
 * @command  vendor/bin/pest tests/Unit/Assets/CreditTextResolverTest.php
 */
it('returns null when both are missing', function (): void {
    expect(CreditTextResolver::resolve(null, null))->toBeNull();
});

it('returns null when both are empty strings', function (): void {
    expect(CreditTextResolver::resolve('', '   '))->toBeNull();
});

it('returns only the creator when the organization is absent', function (): void {
    expect(CreditTextResolver::resolve('  Jane Doe  ', null))->toBe('Jane Doe');
});

it('returns only the organization when the creator is absent', function (): void {
    expect(CreditTextResolver::resolve(null, 'UAMS'))->toBe('UAMS');
});

it('joins with a separator when both are present', function (): void {
    expect(CreditTextResolver::resolve('Jane Doe', 'UAMS'))->toBe('Jane Doe / UAMS');
});

it('ignores non-string values', function (): void {
    expect(CreditTextResolver::resolve(1, ['x']))->toBeNull();
    expect(CreditTextResolver::resolve('Solo', 99))->toBe('Solo');
});
