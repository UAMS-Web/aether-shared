<?php

declare(strict_types=1);

use Mockery\Adapter\Phpunit\MockeryPHPUnitIntegration;
use Statamic\Assets\Asset as StatamicAsset;
use Statamic\Assets\AssetContainer as StatamicAssetContainer;
use Statamic\Assets\AugmentedAsset as StatamicAugmentedAsset;
use Statamic\Contracts\Assets\Asset as AssetContract;
use Statamic\Contracts\Assets\AssetContainer as AssetContainerContract;
use Statamic\Contracts\Data\Augmented as AugmentedContract;
use Statamic\Facades\AssetContainer;
use UAMSWeb\Aether\Shared\Assets\AugmentedAssetHook;
use UAMSWeb\Aether\Shared\Assets\GenericAugmentedAssetWithCredit;
use UAMSWeb\Aether\Shared\Tests\Support\CreditAwareAugmentedAsset;
use UAMSWeb\Aether\Shared\Tests\Support\HookProbeAsset;
use UAMSWeb\Aether\Shared\Tests\Support\PlainAugmentedAsset;

covers(AugmentedAssetHook::class);

uses(MockeryPHPUnitIntegration::class);

/**
 * Tests AugmentedAssetHook pipeline closures (Statamic binds them to
 * the asset, which affects `self` and method visibility) and the order in which a
 * consumer's container-specific hook and the credit fallback run.
 *
 * @command  vendor/bin/pest tests/Integration/Assets/AugmentedAssetHookTest.php
 */

/**
 * How many `augmented` hooks are registered for an asset class.
 */
function augmentedHookCount(string $class): int
{
    // Read the hook registry Statamic keeps per class and hook name
    $registry = app('statamic.hooks');
    $augmented = data_get($registry, [$class, 'augmented'], []);

    // Count the hooks under `augmented`
    return is_countable($augmented) ? count($augmented) : 0;
}

/**
 * An in-memory probe asset in the named container, so nothing is written to disk.
 */
function hookProbeAsset(string $containerHandle): HookProbeAsset
{
    // Make an unsaved container on a local disk
    $container = AssetContainer::make($containerHandle);
    if (! $container instanceof StatamicAssetContainer) {
        throw new LogicException('The asset container facade no longer makes the Statamic container class.');
    }
    $container->disk('local');

    // Make the asset on this suite's own asset class
    $asset = new HookProbeAsset;
    $asset->container($container);
    $asset->path('probe.jpg');

    return $asset;
}

it('returns the original augmented value when the container mismatches', function (): void {
    $container = Mockery::mock(AssetContainerContract::class);
    $container->shouldReceive('handle')->andReturn('portraits');

    $asset = Mockery::mock(AssetContract::class);
    $asset->shouldReceive('container')->andReturn($container);

    $hook = AugmentedAssetHook::pipelineHook(
        'logos_unrestricted',
        CreditAwareAugmentedAsset::class
    );

    $bound = $hook->bindTo($asset, $asset);

    $original = Mockery::mock(AugmentedContract::class);

    $nextWasCalled = false;
    $next = static function (mixed $passable) use (&$nextWasCalled): mixed {
        $nextWasCalled = true;

        return $passable;
    };

    expect($bound($original, $next))->toBe($original);
    expect($nextWasCalled)->toBeTrue();
});

it('returns the custom augmented value when the container matches', function (): void {
    $container = Mockery::mock(AssetContainerContract::class);
    $container->shouldReceive('handle')->andReturn('logos_unrestricted');

    $asset = Mockery::mock(AssetContract::class);
    $asset->shouldReceive('container')->andReturn($container);

    $hook = AugmentedAssetHook::pipelineHook(
        'logos_unrestricted',
        CreditAwareAugmentedAsset::class
    );

    $bound = $hook->bindTo($asset, $asset);

    $original = Mockery::mock(AugmentedContract::class);

    $nextWasCalled = false;
    $next = static function (mixed $passable) use (&$nextWasCalled): mixed {
        $nextWasCalled = true;

        return $passable;
    };

    $result = $bound($original, $next);

    expect($result)->toBeInstanceOf(CreditAwareAugmentedAsset::class);
    expect($nextWasCalled)->toBeTrue();
});

it('wraps a non-credit augmented payload with the fallback credit hook', function (): void {
    $container = Mockery::mock(AssetContainerContract::class);
    $container->shouldReceive('handle')->andReturn('audio');

    $asset = Mockery::mock(AssetContract::class);
    $asset->shouldReceive('container')->andReturn($container);

    $hook = AugmentedAssetHook::creditTextFallbackPipelineHook(
        GenericAugmentedAssetWithCredit::class
    );

    $bound = $hook->bindTo($asset, $asset);

    $original = Mockery::mock(AugmentedContract::class);

    $nextWasCalled = false;
    $next = static function (mixed $passable) use (&$nextWasCalled): mixed {
        $nextWasCalled = true;

        return $passable;
    };

    $result = $bound($original, $next);

    expect($result)->toBeInstanceOf(GenericAugmentedAssetWithCredit::class);
    expect($nextWasCalled)->toBeTrue();
});

it('leaves an already credit-aware augmented payload alone in the fallback hook', function (): void {
    // InstanceOfToFalse on ProvidesComputedCreditText would wrap again.
    $asset = Mockery::mock(AssetContract::class);
    $already = new CreditAwareAugmentedAsset($asset);

    $hook = AugmentedAssetHook::creditTextFallbackPipelineHook(
        GenericAugmentedAssetWithCredit::class
    );
    $bound = $hook->bindTo($asset, $asset);

    $seen = null;
    $next = static function (mixed $passable) use (&$seen): mixed {
        $seen = $passable;

        return $passable;
    };

    expect($bound($already, $next))->toBe($already)
        ->and($seen)->toBe($already);
});

it('registers the augmented hook on exactly the asset classes it is given', function (): void {
    $marker = (static fn (mixed $augmented, Closure $next): mixed => $next($augmented));

    // Count the augmented hooks registered for a class
    $countFor = static fn (string $class): int => augmentedHookCount($class);

    // Register on the probe class alone
    AugmentedAssetHook::registerPipelineHook($marker, [HookProbeAsset::class]);

    // Expect the probe class to carry the hook and Statamic's own class to stay unhooked
    expect($countFor(HookProbeAsset::class))->toBe(1)
        ->and($countFor(StatamicAsset::class))->toBe(0);
});

it("registers on Statamic's own Asset class when none is given", function (): void {
    $marker = (static fn (mixed $augmented, Closure $next): mixed => $next($augmented));

    // Register with the default classes
    AugmentedAssetHook::registerPipelineHook($marker);

    // Expect the default list to name Statamic's Asset and the hook to be registered on it
    expect(AugmentedAssetHook::defaultAssetClasses())->toContain(StatamicAsset::class)
        ->and(augmentedHookCount(StatamicAsset::class))->toBe(1);
});

it("names the Eloquent driver's Asset in the defaults only when that driver is installed", function (): void {
    // Read whether the driver's asset class exists in this install
    $driverAsset = 'Statamic\\Eloquent\\Assets\\Asset';
    $installed = class_exists($driverAsset);

    // Expect the default list to follow the install
    $defaults = expect(AugmentedAssetHook::defaultAssetClasses());
    if ($installed) {
        $defaults->toContain($driverAsset);
    } else {
        $defaults->not->toContain($driverAsset);
    }
});

it('keeps a credit-aware container class whichever of it and the fallback registers first', function (bool $containerFirst): void {
    // Build the container-specific hook and the credit fallback
    $containerHook = AugmentedAssetHook::pipelineHook('news_releases', CreditAwareAugmentedAsset::class);
    $fallbackHook = AugmentedAssetHook::creditTextFallbackPipelineHook(GenericAugmentedAssetWithCredit::class);

    // Register them in the order under test
    foreach ($containerFirst ? [$containerHook, $fallbackHook] : [$fallbackHook, $containerHook] as $hook) {
        AugmentedAssetHook::registerPipelineHook($hook, [HookProbeAsset::class]);
    }

    // Expect the container's own class for its container, and not the generic one
    $augmented = hookProbeAsset('news_releases')->augmented();

    expect($augmented)->toBeInstanceOf(CreditAwareAugmentedAsset::class)
        ->and($augmented)->not->toBeInstanceOf(GenericAugmentedAssetWithCredit::class);

    // Expect any other container to get the generic credit class
    expect(hookProbeAsset('other')->augmented())->toBeInstanceOf(GenericAugmentedAssetWithCredit::class);
})->with([
    'container hook first' => [true],
    'fallback first' => [false],
]);

it('replaces a container class that is not credit-aware when the fallback runs after it', function (): void {
    // Register a plain container class, then the fallback
    AugmentedAssetHook::registerPipelineHook(
        AugmentedAssetHook::pipelineHook('news_releases', PlainAugmentedAsset::class),
        [HookProbeAsset::class]
    );
    AugmentedAssetHook::registerPipelineHook(
        AugmentedAssetHook::creditTextFallbackPipelineHook(GenericAugmentedAssetWithCredit::class),
        [HookProbeAsset::class]
    );

    // Expect the fallback to replace it, which is why a container class must implement the marker
    expect(hookProbeAsset('news_releases')->augmented())->toBeInstanceOf(GenericAugmentedAssetWithCredit::class)
        ->and(hookProbeAsset('news_releases')->augmented())->not->toBeInstanceOf(PlainAugmentedAsset::class);
});

it('runs a plain augmented class through when no hook is registered', function (): void {
    // Expect Statamic's own augmented class when nothing is hooked
    expect(hookProbeAsset('anything')->augmented())->toBeInstanceOf(StatamicAugmentedAsset::class)
        ->and(hookProbeAsset('anything')->augmented())->not->toBeInstanceOf(GenericAugmentedAssetWithCredit::class);
});
