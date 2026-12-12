<?php

declare(strict_types=1);

use UAMSWeb\Aether\Shared\Support\ReplicatorVueSet;

/**
 * `ReplicatorVueSet` resolves a replicator set's handle and builds the set in the
 * shape the Control Panel's Vue replicator reads.
 *
 * @command  vendor/bin/pest tests/Unit/Support/ReplicatorVueSetTest.php
 */
it('resolves the handle as text from the set own scalar handle, else its key', function (int|string $key, array $set, string $expected): void {
    expect(ReplicatorVueSet::handleFor($key, $set))->toBe($expected);
})->with([
    'a string handle' => ['key', ['handle' => 'own'], 'own'],
    'an integer handle' => ['key', ['handle' => 7], '7'],
    'a decimal handle' => ['key', ['handle' => 1.5], '1.5'],
    'a boolean handle' => ['key', ['handle' => true], '1'],
    'a handle that is not a scalar' => ['key', ['handle' => ['x']], 'key'],
    'a null handle' => ['key', ['handle' => null], 'key'],
    'no handle' => ['key', [], 'key'],
    'an integer key as text' => [4, [], '4'],
]);

it('carries the handle once at the top level and once at index 0', function (): void {
    $vue = ReplicatorVueSet::fromSet('row', ['display' => 'Row'], [['handle' => 'url']]);

    expect($vue)->toBe([
        'handle' => 'row',
        ['handle' => 'row'],
        'display' => 'Row',
        'fields' => [['handle' => 'url']],
    ]);
});

it('uses the set own handle and drops its handle key and numbered handle entry', function (): void {
    $vue = ReplicatorVueSet::fromSet('key', ['handle' => 'own', ['handle' => 'own'], 'display' => 'Row'], []);

    expect($vue)->toBe([
        'handle' => 'own',
        ['handle' => 'own'],
        'display' => 'Row',
        'fields' => [],
    ]);
});

it('keeps every other entry, including a string-keyed handle array and a numbered entry with other keys', function (): void {
    $vue = ReplicatorVueSet::fromSet('row', [
        'instructions' => 'Pick one',
        'meta' => ['handle' => 'kept'],
        ['handle' => 'extra', 'other' => true],
        ['label' => 'kept too'],
    ], []);

    expect($vue['instructions'])->toBe('Pick one')
        ->and($vue['meta'])->toBe(['handle' => 'kept'])
        ->and(array_values(array_filter($vue, is_int(...), ARRAY_FILTER_USE_KEY)))->toBe([
            ['handle' => 'row'],
            ['handle' => 'extra', 'other' => true],
            ['label' => 'kept too'],
        ]);
});

it('replaces any fields the set config carries with the fields given', function (): void {
    $vue = ReplicatorVueSet::fromSet('row', ['fields' => [['handle' => 'old']]], [['handle' => 'new']]);

    expect($vue['fields'])->toBe([['handle' => 'new']]);
});
