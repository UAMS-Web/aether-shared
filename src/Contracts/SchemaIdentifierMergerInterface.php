<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Contracts;

/**
 * Builds a schema.org fragment (scalar properties and an optional PropertyValue
 * identifier) from a single classification or identifier value.
 *
 * The site merges the classifications and identifiers tab values into the schema node
 * through implementations of this contract. It lives here so an add-on can implement it:
 * an interface only the host defines cannot be implemented from a package. The methods
 * and their signatures are the ones the host's interface declared, so an implementer
 * changes only the `use` line that names the interface.
 */
interface SchemaIdentifierMergerInterface
{
    /**
     * Get the entry key (handle) for the replicator field.
     *
     * @return string Entry key (handle) for the replicator field (e.g., "duns", "naics")
     */
    public function sourceKey(): string;

    /**
     * Build the schema fragment for the given value.
     *
     * May include top-level properties (e.g. duns, taxID, naics, iso6523Code)
     * and an "identifier" key with a single PropertyValue structure. Caller
     * merges fragments and combines all identifier PropertyValues.
     *
     * @param  string  $value  Non-empty value from the replicator (e.g. "122452563")
     * @return array<string, mixed> Fragment to merge into the node; use "identifier" => [@type, name, ...] for PropertyValue
     */
    public function buildFragment(string $value): array;
}
