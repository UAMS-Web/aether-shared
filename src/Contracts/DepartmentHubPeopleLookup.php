<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Contracts;

use Statamic\Entries\Entry;
use Statamic\Entries\EntryCollection;

/**
 * The people in a department hub organization's roster.
 *
 * Optional: a tag shows a people zone only when an implementation is bound, so the posts add-on
 * works without the add-on that owns the roster. That add-on binds the implementation
 * (UAMS-Web/aether-people#213).
 *
 * Unbound: no implementation exists, so a caller that finds the contract unbound yields no people
 * and renders no people zone. A bound implementation with an empty roster yields an empty collection.
 */
interface DepartmentHubPeopleLookup
{
    /**
     * The people in an organization's roster (leadership and mapped members).
     *
     * An implementation returns the `people` entries for the organization, or an empty collection
     * when the organization has none.
     *
     * @param  Entry  $organization  The organization returned by `DepartmentHubOrganizationLookup::organization()`
     * @return EntryCollection<int, Entry> The roster's `people` entries
     */
    public function resolvePeople(Entry $organization): EntryCollection;

    /**
     * The people who hold a mapped leadership role in an organization.
     *
     * An implementation returns only the `people` entries with a leadership role, a subset of
     * `resolvePeople()`, or an empty collection when the organization has none. Unbound, the
     * contract yields no leadership and the tag renders no leadership spine.
     *
     * @param  Entry  $organization  The organization returned by `DepartmentHubOrganizationLookup::organization()`
     * @return EntryCollection<int, Entry> The leadership `people` entries
     */
    public function resolveLeadership(Entry $organization): EntryCollection;
}
