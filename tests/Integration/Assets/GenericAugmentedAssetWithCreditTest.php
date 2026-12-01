<?php

declare(strict_types=1);

use Statamic\Assets\Asset as StatamicAsset;
use Statamic\Assets\AssetContainer as StatamicAssetContainer;
use Statamic\Facades\Antlers;
use Statamic\Facades\AssetContainer;
use UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetCreditText;
use UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetIptcDigitalSourceValues;
use UAMSWeb\Aether\Shared\Assets\GenericAugmentedAssetWithCredit;
use UAMSWeb\Aether\Shared\Tests\Support\CreditAwareAugmentedAsset;

covers(ComputesAssetCreditText::class, ComputesAssetIptcDigitalSourceValues::class);

/**
 * The computed fields the fallback augmented asset adds: `credit_text` and the IPTC digital
 * source value and schema keys for each digital source group.
 *
 * Each asset is made in memory on an unsaved container, so nothing is written to disk. The
 * credit-aware container class of this suite's own runs the same cases, since a consumer's
 * container class uses the same two traits.
 *
 * @command  vendor/bin/pest tests/Integration/Assets/GenericAugmentedAssetWithCreditTest.php
 */

/**
 * An in-memory asset carrying the given blueprint data.
 *
 * @param  array<array-key, mixed>  $data
 */
function genericCreditAsset(array $data): StatamicAsset
{
    // Make an unsaved container on a local disk
    $container = AssetContainer::make('generic_credit_probe');
    if (! $container instanceof StatamicAssetContainer) {
        throw new LogicException('The asset container facade no longer makes the Statamic container class.');
    }
    $container->disk('local');

    // Make the asset and give it the data
    $asset = $container->makeAsset('probe.jpg');
    $asset->data($data);

    return $asset;
}

it('augments the credit line from the creator and the creator organization', function (string $augmentedClass, array $data, ?string $expected): void {
    /** @var class-string<GenericAugmentedAssetWithCredit|CreditAwareAugmentedAsset> $augmentedClass */
    $augmented = new $augmentedClass(genericCreditAsset($data));

    expect($augmented->get('credit_text')->value())->toBe($expected);
})->with([
    'the generic fallback' => [GenericAugmentedAssetWithCredit::class],
    'a credit-aware container class' => [CreditAwareAugmentedAsset::class],
])->with([
    'both' => [['creator' => 'Ann Lee', 'creator_organization' => 'UAMS'], 'Ann Lee / UAMS'],
    'the creator alone' => [['creator' => 'Ann Lee'], 'Ann Lee'],
    'the organization alone' => [['creator_organization' => 'UAMS'], 'UAMS'],
    'neither' => [[], null],
]);

it('lists `credit_text` once', function (string $augmentedClass): void {
    /** @var class-string<GenericAugmentedAssetWithCredit|CreditAwareAugmentedAsset> $augmentedClass */
    $keys = new $augmentedClass(genericCreditAsset(['alt' => 'A photo']))->keys();

    // A stored key is listed by the parent, so this asset shows only the de-duplication
    $keysWithStoredValue = new $augmentedClass(genericCreditAsset(['credit_text' => 'stale']))->keys();

    expect(array_count_values($keys))->toHaveKey('credit_text', 1)
        ->and(array_count_values($keysWithStoredValue))->toHaveKey('credit_text', 1);
})->with([
    'the generic fallback' => [GenericAugmentedAssetWithCredit::class],
    'a credit-aware container class' => [CreditAwareAugmentedAsset::class],
]);

it('renders `credit_text` through Antlers inside an asset tag pair', function (string $augmentedClass): void {
    /** @var class-string<GenericAugmentedAssetWithCredit|CreditAwareAugmentedAsset> $augmentedClass */
    $augmented = new $augmentedClass(genericCreditAsset(['creator' => 'Ann Lee', 'creator_organization' => 'UAMS']));

    expect((string) Antlers::parse('{{ a }}{{ credit_text }}{{ /a }}|{{ a:credit_text }}', ['a' => $augmented->all()], true))
        ->toBe('Ann Lee / UAMS|Ann Lee / UAMS');
})->with([
    'the generic fallback' => [GenericAugmentedAssetWithCredit::class],
    'a credit-aware container class' => [CreditAwareAugmentedAsset::class],
]);

it("lists the computed digital source keys after the asset's own keys, once each", function (): void {
    // `digital_source_type_value` is also stored on this asset, so it must not be listed twice
    $keys = new GenericAugmentedAssetWithCredit(genericCreditAsset(['alt' => 'A photo', 'digital_source_type_value' => 'stale']))->keys();

    $computed = [
        'digital_source_type_value',
        'digital_source_type_value_schema',
        'digital_source_type_text_digital_source_type_value',
        'digital_source_type_text_digital_source_type_value_schema',
        'digital_source_type_portrait_digital_source_type_value',
        'digital_source_type_portrait_digital_source_type_value_schema',
        'digital_source_type_image_digital_source_type_value',
        'digital_source_type_image_digital_source_type_value_schema',
        'digital_source_type_audio_digital_source_type_value',
        'digital_source_type_audio_digital_source_type_value_schema',
        'digital_source_type_video_digital_source_type_value',
        'digital_source_type_video_digital_source_type_value_schema',
    ];

    expect($keys)->toBe(array_values(array_unique($keys)))
        ->and(array_slice($keys, 0, 2))->toBe(['alt', 'digital_source_type_value'])
        ->and(array_slice($keys, -11))->toBe(array_slice($computed, 1));
});

it("resolves each digital source group's value and schema from that group alone", function (string $group, string $valueKey, string $schemaKey): void {
    // Every other group carries a different preset, so reading the wrong group gives a different answer
    $data = [
        'digital_source_type' => ['preset' => 'print_document_scanned'],
        'digital_source_type_text' => ['preset' => 'print_document_scanned'],
        'digital_source_type_portrait' => ['preset' => 'print_document_scanned'],
        'digital_source_type_image' => ['preset' => 'print_document_scanned'],
        'digital_source_type_audio' => ['preset' => 'print_document_scanned'],
        'digital_source_type_video' => ['preset' => 'print_document_scanned'],
    ];
    $data[$group] = ['preset' => 'trainedAlgorithmicMedia_document_ai_raw'];

    $augmented = new GenericAugmentedAssetWithCredit(genericCreditAsset($data));

    expect($augmented->get($valueKey)->value())->toBe('trainedAlgorithmicMedia')
        ->and($augmented->get($schemaKey)->value())->toBe('https://schema.org/TrainedAlgorithmicMediaDigitalSource');
})->with([
    'the primary group' => ['digital_source_type', 'digital_source_type_value', 'digital_source_type_value_schema'],
    'text' => ['digital_source_type_text', 'digital_source_type_text_digital_source_type_value', 'digital_source_type_text_digital_source_type_value_schema'],
    'portrait' => ['digital_source_type_portrait', 'digital_source_type_portrait_digital_source_type_value', 'digital_source_type_portrait_digital_source_type_value_schema'],
    'image' => ['digital_source_type_image', 'digital_source_type_image_digital_source_type_value', 'digital_source_type_image_digital_source_type_value_schema'],
    'audio' => ['digital_source_type_audio', 'digital_source_type_audio_digital_source_type_value', 'digital_source_type_audio_digital_source_type_value_schema'],
    'video' => ['digital_source_type_video', 'digital_source_type_video_digital_source_type_value', 'digital_source_type_video_digital_source_type_value_schema'],
]);

it('resolves an empty value and schema for a group the asset does not carry', function (): void {
    $augmented = new GenericAugmentedAssetWithCredit(genericCreditAsset([]));

    expect($augmented->get('digital_source_type_value')->value())->toBe('')
        ->and($augmented->get('digital_source_type_value_schema')->value())->toBe('');
});
