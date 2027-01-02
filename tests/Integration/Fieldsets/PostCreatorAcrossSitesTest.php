<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Statamic\Auth\File\User as StatamicUser;
use Statamic\Entries\Collection;
use Statamic\Entries\Entry;
use Statamic\Facades\Fieldset;
use Statamic\Facades\Site;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fieldtypes\Entries;
use Statamic\Query\StatusQueryBuilder;

/**
 * Crediting a person of the default site on a post of any site
 * (UAMS-Web/aether-shared#150).
 *
 * Every `people` entry is on the default site, while posts are on many.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldsets/PostCreatorAcrossSitesTest.php
 */
beforeEach(function (): void {
    // Run two sites
    config()->set('statamic.editions.pro', true);
    config()->set('statamic.system.multisite', true);
    Site::setSites([
        'default' => ['name' => 'Main', 'locale' => 'en_US', 'url' => '/'],
        'health' => ['name' => 'Health', 'locale' => 'en_US', 'url' => '/health/'],
    ]);

    // Keep people on the default site only, and posts on both
    foreach (['people' => ['default'], 'posts' => ['default', 'health']] as $handle => $sites) {
        $collection = new Collection;
        $collection->handle($handle);
        $collection->sites($sites);
        $collection->save();
    }

    // Store one person
    creatorTestEntry('people', 'default', 'mccoy')->save();
});

/**
 * An entry that is not saved yet.
 *
 * @param  string  $collection  The collection's handle.
 * @param  string  $site  The handle of the entry's site.
 * @param  string  $id  The entry's ID and slug.
 * @return Entry The entry.
 */
function creatorTestEntry(string $collection, string $site, string $id): Entry
{
    $entry = new Entry;
    $entry->collection($collection);
    $entry->locale($site);
    $entry->id($id);
    $entry->slug($id);
    $entry->set('title', $id);

    return $entry;
}

/**
 * The IDs of the entries found.
 *
 * @param  mixed  $entries  The entries.
 * @return list<string> The IDs, in order.
 */
function creatorTestIds(mixed $entries): array
{
    $ids = [];
    foreach (is_iterable($entries) ? $entries : [] as $entry) {
        $id = $entry instanceof Entry ? $entry->id() : null;
        $ids[] = is_string($id) ? $id : 'no entry';
    }

    return $ids;
}

/**
 * The creator role fields of a post.
 *
 * @param  string  $site  The handle of the post's site.
 * @return array<array-key, Entries> The person picker of each role, by the role's handle.
 */
function postCreatorRoles(string $site): array
{
    $post = creatorTestEntry('posts', $site, 'captains-log');
    $contents = Fieldset::find('aether-shared::uamsweb_post_creator_roles_all')?->contents()['fields'] ?? [];

    $roles = [];
    foreach (new Fields(is_array($contents) ? $contents : [])->all() as $handle => $role) {
        if ($role instanceof Field) {
            $role->setParent($post);
            $picker = $role->fieldtype();
            if ($picker instanceof Entries) {
                $roles[$handle] = $picker;
            }
        }
    }

    // Guard against a vacuous pass over no roles
    expect($roles)->not->toBeEmpty();

    return $roles;
}

it('prints a person of the default site in each creator role of a post', function (string $site): void {
    $roles = postCreatorRoles($site);

    // Read each credit as a template does
    $credits = array_map(function (Entries $role): array {
        $credited = $role->augment(['mccoy']);

        return creatorTestIds($credited instanceof StatusQueryBuilder ? $credited->get() : [$credited]);
    }, $roles);

    expect($credits)->toBe(array_fill_keys(array_keys($roles), ['mccoy']));
})->with(['a post of the default site' => 'default', 'a post of another site' => 'health'])->coversNothing();

it('offers the people of the default site in each creator role of a post', function (string $site): void {
    // Sign in as someone who may see every collection
    $editor = new StatamicUser;
    $editor->id('kirk');
    $editor->makeSuper();
    Auth::setUser($editor);

    // Open each picker from the post's site
    $roles = postCreatorRoles($site);
    $request = new Request(['site' => $site, 'paginate' => false]);
    $offered = array_map(fn (Entries $role): array => creatorTestIds($role->getIndexItems($request)), $roles);

    expect($offered)->toBe(array_fill_keys(array_keys($roles), ['mccoy']));
})->with(['a post of the default site' => 'default', 'a post of another site' => 'health'])->coversNothing();
