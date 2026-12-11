<?php

declare(strict_types=1);

use UAMSWeb\Aether\Shared\Contracts\SchemaIdentifierMergerInterface;

/**
 * Signatures of the schema identifier merger contract
 * (src/Contracts/SchemaIdentifierMergerInterface.php).
 * The contract is what add-ons implement and the site's merger service calls, so a
 * changed signature breaks a package this one cannot see.
 *
 * @command  vendor/bin/pest tests/Unit/Contracts/SchemaIdentifierMergerInterfaceTest.php
 */
it("declares the merger as a source key and a fragment builder, with the host interface's signatures", function (): void {
    // Read the contract's methods by name
    $methods = [];

    foreach (new ReflectionClass(SchemaIdentifierMergerInterface::class)->getMethods() as $method) {
        $methods[$method->getName()] = $method;
    }

    // Expect an interface of exactly the two methods
    expect(SchemaIdentifierMergerInterface::class)->toBeInterface()
        ->and(array_keys($methods))->toBe(['sourceKey', 'buildFragment']);

    // Pin the source key: no parameters, a string
    expect($methods['sourceKey']->getNumberOfParameters())->toBe(0)
        ->and((string) $methods['sourceKey']->getReturnType())->toBe('string');

    // Pin the fragment builder: one string value, an array
    $parameter = $methods['buildFragment']->getParameters()[0];

    expect($methods['buildFragment']->getNumberOfParameters())->toBe(1)
        ->and($parameter->getName())->toBe('value')
        ->and((string) $parameter->getType())->toBe('string')
        ->and((string) $methods['buildFragment']->getReturnType())->toBe('array');
});

it('is implemented by a merger and read through the contract', function (): void {
    // A merger that builds a PropertyValue identifier, as the host's mergers do
    $merger = new class implements SchemaIdentifierMergerInterface
    {
        public function sourceKey(): string
        {
            return 'duns';
        }

        public function buildFragment(string $value): array
        {
            return ['duns' => $value, 'identifier' => ['@type' => 'PropertyValue', 'name' => 'DUNS', 'value' => $value]];
        }
    };

    // Read it only through the contract, as a caller that merges fragments does
    $read = fn (SchemaIdentifierMergerInterface $merger, string $value): array => [$merger->sourceKey() => $merger->buildFragment($value)];

    // Expect the fragment under the source key
    expect($read($merger, '122452563'))->toBe([
        'duns' => ['duns' => '122452563', 'identifier' => ['@type' => 'PropertyValue', 'name' => 'DUNS', 'value' => '122452563']],
    ]);
});
