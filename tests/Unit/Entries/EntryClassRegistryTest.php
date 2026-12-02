<?php

declare(strict_types=1);

use Illuminate\Container\Container;
use Statamic\Entries\Entry;
use UAMSWeb\Aether\Shared\Entries\EntryClassRegistry;

covers(EntryClassRegistry::class);

/**
 * Behavior of EntryClassRegistry (src/Entries/EntryClassRegistry.php): the entry class
 * each collection's entries are built as.
 *
 * @command  vendor/bin/pest tests/Unit/Entries/EntryClassRegistryTest.php
 */
final class RegistryProbeEntry extends Entry {}

final class OtherRegistryProbeEntry extends Entry {}

it('returns the class registered for a collection', function (): void {
    $registry = new EntryClassRegistry;
    $registry->register('people', RegistryProbeEntry::class);

    expect($registry->classFor('people'))->toBe(RegistryProbeEntry::class);
});

it('returns null for a collection with no registration', function (): void {
    $registry = new EntryClassRegistry;
    $registry->register('people', RegistryProbeEntry::class);

    expect($registry->classFor('pages'))->toBeNull();
});

it('returns null for an entry with no collection', function (): void {
    $registry = new EntryClassRegistry;
    $registry->register('people', RegistryProbeEntry::class);

    expect($registry->classFor(null))->toBeNull();
});

it('replaces an earlier registration for the same collection', function (): void {
    $registry = new EntryClassRegistry;
    $registry->register('people', RegistryProbeEntry::class);
    $registry->register('people', OtherRegistryProbeEntry::class);

    expect($registry->classFor('people'))->toBe(OtherRegistryProbeEntry::class)
        ->and($registry->classes())->toBe([OtherRegistryProbeEntry::class]);
});

it('lists every registered class once, in registration order', function (): void {
    $registry = new EntryClassRegistry;
    $registry->register('people', RegistryProbeEntry::class);
    $registry->register('knowledge_bases', OtherRegistryProbeEntry::class);
    $registry->register('staff', RegistryProbeEntry::class);

    expect($registry->classes())->toBe([RegistryProbeEntry::class, OtherRegistryProbeEntry::class]);
});

it('lists no classes when nothing is registered', function (): void {
    expect((new EntryClassRegistry)->classes())->toBe([]);
});

it('resolves one shared instance from a container with no binding for it', function (): void {
    $container = new Container;
    $container->make(EntryClassRegistry::class)->register('people', RegistryProbeEntry::class);

    expect($container->make(EntryClassRegistry::class))->toBe($container->make(EntryClassRegistry::class))
        ->and($container->make(EntryClassRegistry::class)->classFor('people'))->toBe(RegistryProbeEntry::class);
});
