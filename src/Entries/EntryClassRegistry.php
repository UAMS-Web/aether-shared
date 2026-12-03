<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Entries;

use Illuminate\Container\Attributes\Singleton;
use Statamic\Entries\Entry;

/**
 * The entry class each collection's entries are built as.
 *
 * An add-on registers the class for the collection it owns, from its own service
 * provider's `register()`, and the host builds that collection's entries as that
 * class. A collection with no registration keeps Statamic's own entry.
 *
 * Statamic's per-collection `entry_class` is not used for this: a class set on a
 * collection in memory is lost on the next lookup of that collection, and the swap
 * `Entry::collection()` makes drops the entry's initial path
 * (UAMS-Web/uams-statamic#1669).
 *
 * The container resolves one shared instance (`#[Singleton]`), so a registration
 * made before this add-on's service provider has registered is not lost.
 */
#[Singleton]
final class EntryClassRegistry
{
    /**
     * @var array<string, class-string<Entry>>
     */
    private array $classes = [];

    /**
     * Build the collection's entries as the given class.
     *
     * @param  string  $collection  The collection handle
     * @param  class-string<Entry>  $class  A subclass of Statamic's entry
     */
    public function register(string $collection, string $class): void
    {
        $this->classes[$collection] = $class;
    }

    /**
     * The class the collection's entries are built as, or null for Statamic's own entry.
     *
     * @param  string|null  $collection  The collection handle, or null for an entry with no collection
     * @return class-string<Entry>|null
     */
    public function classFor(?string $collection): ?string
    {
        return $collection === null ? null : ($this->classes[$collection] ?? null);
    }

    /**
     * Every registered entry class, once each, for the cache's list of classes it may unserialize.
     *
     * @return list<class-string<Entry>>
     */
    public function classes(): array
    {
        return array_values(array_unique($this->classes));
    }
}
