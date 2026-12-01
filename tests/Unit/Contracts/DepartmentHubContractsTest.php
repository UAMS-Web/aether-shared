<?php

declare(strict_types=1);

use Statamic\Entries\Entry;
use Statamic\Entries\EntryCollection;
use UAMSWeb\Aether\Shared\Contracts\DepartmentHubOrganizationLookup;
use UAMSWeb\Aether\Shared\Contracts\DepartmentHubPeopleLookup;

/**
 * Signatures of the department hub contracts
 * (src/Contracts/DepartmentHubOrganizationLookup.php and DepartmentHubPeopleLookup.php).
 * The contracts are what `aether-people` implements and `aether-posts` calls, so a
 * changed signature breaks a package this one cannot see.
 *
 * @command  vendor/bin/pest tests/Unit/Contracts/DepartmentHubContractsTest.php
 */
it('declares the organization lookup as one method taking a site handle and returning an entry or null', function (): void {
    // Read the contract's methods
    $methods = new ReflectionClass(DepartmentHubOrganizationLookup::class)->getMethods();

    // Expect exactly the one lookup method on an interface
    expect(DepartmentHubOrganizationLookup::class)->toBeInterface()
        ->and($methods)->toHaveCount(1);

    // Read the method's parameter and return type
    $method = $methods[0];
    $parameter = $method->getParameters()[0];

    // Pin the name, parameter and nullable return type
    expect($method->getName())->toBe('organization')
        ->and($method->getNumberOfParameters())->toBe(1)
        ->and($parameter->getName())->toBe('siteHandle')
        ->and((string) $parameter->getType())->toBe('string')
        ->and((string) $method->getReturnType())->toBe('?'.Entry::class);
});

it('declares the people lookup as one method taking an organization entry and returning an entry collection', function (): void {
    // Read the contract's methods
    $methods = new ReflectionClass(DepartmentHubPeopleLookup::class)->getMethods();

    // Expect exactly the one roster method on an interface
    expect(DepartmentHubPeopleLookup::class)->toBeInterface()
        ->and($methods)->toHaveCount(1);

    // Read the method's parameter and return type
    $method = $methods[0];
    $parameter = $method->getParameters()[0];

    // Pin the name, parameter and non-nullable return type
    expect($method->getName())->toBe('resolvePeople')
        ->and($method->getNumberOfParameters())->toBe(1)
        ->and($parameter->getName())->toBe('organization')
        ->and((string) $parameter->getType())->toBe(Entry::class)
        ->and((string) $method->getReturnType())->toBe(EntryCollection::class);
});

it('documents the unbound behavior of each contract', function (): void {
    // Read each contract's docblock
    $organizationDoc = (string) new ReflectionClass(DepartmentHubOrganizationLookup::class)->getDocComment();
    $peopleDoc = (string) new ReflectionClass(DepartmentHubPeopleLookup::class)->getDocComment();

    // Expect each to state the unbound behavior its tag relies on
    expect($organizationDoc)->toContain('Unbound:')
        ->and($organizationDoc)->toContain('not being a hub')
        ->and($peopleDoc)->toContain('Unbound:')
        ->and($peopleDoc)->toContain('no people zone');
});
