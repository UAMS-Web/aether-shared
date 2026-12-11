<?php

declare(strict_types=1);

use UAMSWeb\Aether\Shared\Iptc\IptcDigitalSourceValueResolver;

/**
 * Branch coverage for IptcDigitalSourceValueResolver (src/Iptc/IptcDigitalSourceValueResolver.php):
 * the preset parsing, the enhancement grids for each origin, the digitized medium map and the
 * toggle coercion. Each case pins one answer the resolver gives, so a mutation that changes it fails.
 *
 * @command  vendor/bin/pest tests/Unit/Iptc/IptcDigitalSourceValueResolverBranchesTest.php
 */
it('lists every supported group handle in display order', function (): void {
    // Read the handles the resolver treats as digital source question groups
    $handles = IptcDigitalSourceValueResolver::digitalSourceTypeGroupHandles();

    // Expect each handle, in the documented order
    expect($handles)->toBe([
        'digital_source_type',
        'digital_source_type_text',
        'digital_source_type_portrait',
        'digital_source_type_image',
        'digital_source_type_audio',
        'digital_source_type_video',
    ]);
});

it('takes the type key from the first segment of a preset', function (string $preset, ?string $expected): void {
    // Resolve a group that stores only the preset
    $resolved = IptcDigitalSourceValueResolver::resolve(['preset' => $preset]);

    // Expect the prefix before the first underscore, with surrounding whitespace ignored
    expect($resolved)->toBe($expected);
})->with([
    'no underscore' => ['digitized', 'digitized'],
    'surrounding whitespace' => ['  digitized_none  ', 'digitized'],
    'leading underscore leaves no prefix' => ['_none', null],
    'underscore only leaves no prefix' => ['_', null],
]);

it('ignores an empty or blank preset and resolves from the questions', function (string $preset): void {
    // Resolve a group whose preset holds no text but whose questions are answered
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'preset' => $preset,
        'origin_type' => 'capture',
        'enhancement_type' => 'none',
    ]);

    // Expect the answer to the questions, not the blank preset
    expect($resolved)->toBe('digitalCapture');
})->with([
    'empty' => [''],
    'spaces' => ['   '],
    'tab and newline' => ["\t\n"],
]);

it('resolves no key for an unknown origin or a missing or blank one', function (mixed $origin): void {
    // Resolve a group with an origin that names no branch
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'origin_type' => $origin,
        'enhancement_type' => 'none',
    ]);

    // Expect nothing to resolve
    expect($resolved)->toBeNull();
})->with([
    'unknown' => ['hologram'],
    'empty' => [''],
    'blank' => ['  '],
    'null' => [null],
    'not a string' => [5],
]);

it('maps generative AI edits to the composite key on every origin', function (string $origin): void {
    // Resolve a group with generative AI edits on this origin
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'origin_type' => $origin,
        'has_gen_ai_edits' => true,
        'digitized_medium' => 'print',
        'enhancement_type' => 'none',
    ]);

    // Expect the composite key whatever the other answers say
    expect($resolved)->toBe('compositeWithTrainedAlgorithmicMedia');
})->with(['capture', 'digitized', 'algorithmic', 'creation']);

it('maps each enhancement to its key on the capture, algorithmic, and creation origins', function (string $origin, string $enhancement, ?string $expected): void {
    // Resolve a group with no generative AI edits and this enhancement
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'origin_type' => $origin,
        'has_gen_ai_edits' => false,
        'enhancement_type' => $enhancement,
    ]);

    // Expect the key for the origin and enhancement, or null for an unknown enhancement
    expect($resolved)->toBe($expected);
})->with([
    'capture human edits' => ['capture', 'humanEdits', 'humanEdits'],
    'capture algorithmic enhancement' => ['capture', 'algorithmicallyEnhanced', 'algorithmicallyEnhanced'],
    'capture unknown' => ['capture', 'airbrushed', null],
    'algorithmic none' => ['algorithmic', 'none', 'trainedAlgorithmicMedia'],
    'algorithmic human edits' => ['algorithmic', 'humanEdits', 'humanEdits'],
    'algorithmic algorithmic enhancement' => ['algorithmic', 'algorithmicallyEnhanced', 'algorithmicallyEnhanced'],
    'algorithmic unknown' => ['algorithmic', 'airbrushed', null],
    'creation human edits' => ['creation', 'humanEdits', 'humanEdits'],
    'creation algorithmic enhancement' => ['creation', 'algorithmicallyEnhanced', 'algorithmicallyEnhanced'],
    'creation unknown' => ['creation', 'airbrushed', null],
]);

it('combines every digitized medium with every enhancement', function (string $medium, string $enhancement, ?string $expected): void {
    // Resolve a digitized group with this medium and enhancement
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'origin_type' => 'digitized',
        'has_gen_ai_edits' => false,
        'digitized_medium' => $medium,
        'enhancement_type' => $enhancement,
    ]);

    // Expect the medium's own key with no enhancement, otherwise the enhancement's key
    expect($resolved)->toBe($expected);
})->with([
    'negative film none' => ['negativeFilm', 'none', 'negativeFilm'],
    'negative film human edits' => ['negativeFilm', 'humanEdits', 'humanEdits'],
    'negative film algorithmic enhancement' => ['negativeFilm', 'algorithmicallyEnhanced', 'algorithmicallyEnhanced'],
    'negative film unknown' => ['negativeFilm', 'airbrushed', null],
    'positive film none' => ['positiveFilm', 'none', 'positiveFilm'],
    'positive film human edits' => ['positiveFilm', 'humanEdits', 'humanEdits'],
    'positive film algorithmic enhancement' => ['positiveFilm', 'algorithmicallyEnhanced', 'algorithmicallyEnhanced'],
    'print none' => ['print', 'none', 'print'],
    'print human edits' => ['print', 'humanEdits', 'humanEdits'],
    'print algorithmic enhancement' => ['print', 'algorithmicallyEnhanced', 'algorithmicallyEnhanced'],
]);

it('resolves no key for a digitized origin without a medium', function (mixed $medium): void {
    // Resolve a digitized group whose medium is absent or blank
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'origin_type' => 'digitized',
        'has_gen_ai_edits' => false,
        'digitized_medium' => $medium,
        'enhancement_type' => 'none',
    ]);

    // Expect nothing to resolve
    expect($resolved)->toBeNull();
})->with([
    'null' => [null],
    'empty' => [''],
    'blank' => ['  '],
]);

it('reads a toggle as on only for the accepted forms', function (mixed $toggle, bool $expected): void {
    // Resolve a capture group whose generative AI toggle holds this value
    $resolved = IptcDigitalSourceValueResolver::resolve([
        'origin_type' => 'capture',
        'has_gen_ai_edits' => $toggle,
        'enhancement_type' => 'none',
    ]);

    // Expect the composite key when the toggle is on, a plain capture when it is off
    expect($resolved)->toBe($expected ? 'compositeWithTrainedAlgorithmicMedia' : 'digitalCapture');
})->with([
    'true' => [true, true],
    'integer one' => [1, true],
    'string one' => ['1', true],
    'string true' => ['true', true],
    'string TRUE' => ['TRUE', true],
    'string true with whitespace' => [' True ', true],
    'false' => [false, false],
    'integer zero' => [0, false],
    'integer two' => [2, false],
    'string zero' => ['0', false],
    'string false' => ['false', false],
    'string yes' => ['yes', false],
    'empty string' => ['', false],
    'null' => [null, false],
    'array' => [[], false],
]);
