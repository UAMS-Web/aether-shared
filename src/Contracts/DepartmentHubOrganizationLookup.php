<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Contracts;

use Statamic\Entries\Entry;

/**
 * Which `organizations` entry a site's department hub maps to.
 *
 * `news_archive` and `department_hub` need only this lookup, so the posts add-on depends on this
 * contract and not on the add-on that owns the `organizations` collection. That add-on binds the
 * implementation (UAMS-Web/aether-people#213); a host binds nothing.
 *
 * Unbound: a caller that resolves the contract from the container gets no implementation, so it
 * treats the site as not being a hub, exactly as when an implementation returns null.
 */
interface DepartmentHubOrganizationLookup
{
    /**
     * The `organizations` entry a hub site maps to.
     *
     * An implementation returns the organization entry for a site that is an opt-in department hub,
     * and null for any other site, including a site handle it does not know.
     *
     * @param  string  $siteHandle  The handle of the site being rendered
     * @return Entry|null The organization, or null when the site is not a hub
     */
    public function organization(string $siteHandle): ?Entry;
}
