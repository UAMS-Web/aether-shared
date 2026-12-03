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

it('declares the people lookup as the roster and leadership methods, each taking an organization entry and returning an entry collection', function (string $name): void {
    // Read the contract's methods
    $methods = new ReflectionClass(DepartmentHubPeopleLookup::class)->getMethods();

    // Expect exactly the roster and leadership methods on an interface
    expect(DepartmentHubPeopleLookup::class)->toBeInterface()
        ->and(array_map(static fn (ReflectionMethod $method): string => $method->getName(), $methods))
        ->toBe(['resolvePeople', 'resolveLeadership']);

    // Read the method's parameter and return type
    $method = new ReflectionMethod(DepartmentHubPeopleLookup::class, $name);
    $parameter = $method->getParameters()[0];

    // Pin the parameter and non-nullable return type
    expect($method->getNumberOfParameters())->toBe(1)
        ->and($parameter->getName())->toBe('organization')
        ->and((string) $parameter->getType())->toBe(Entry::class)
        ->and((string) $method->getReturnType())->toBe(EntryCollection::class);
})->with(['resolvePeople', 'resolveLeadership']);

it('documents what the leadership method returns and what unbound means', function (): void {
    // Read the leadership method's docblock
    $doc = (string) new ReflectionMethod(DepartmentHubPeopleLookup::class, 'resolveLeadership')->getDocComment();

    // Expect the leadership-only meaning, the empty case and the unbound behavior
    expect($doc)->toContain('leadership role')
        ->and($doc)->toContain('empty collection')
        ->and($doc)->toContain('Unbound');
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
