<?php

declare(strict_types=1);

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Statamic\Facades\Fieldset;
use Statamic\Facades\YAML;
use Statamic\Fields\Field;
use Statamic\Fields\Fields;
use Statamic\Fields\Fieldset as FieldsetInstance;
use Statamic\Fields\Fieldtype;
use Statamic\Fieldtypes\Group;
use UAMSWeb\Aether\Shared\ServiceProvider;

covers(ServiceProvider::class);

/**
 * The shared page-builder fieldsets the add-on serves under the `aether-shared` namespace
 * (UAMS-Web/aether-shared#39), the 23 fields nothing referenced that joined them
 * (UAMS-Web/aether-shared#49), and the 16 leftover shared fields in four more fieldsets
 * (UAMS-Web/aether-shared#81), and the 22 digital source type fields the video segment needs
 * (UAMS-Web/aether-shared#156). Each keeps the handles it had in the host, so only the
 * namespace a field is served under changes.
 *
 * @command  vendor/bin/pest tests/Integration/Fieldsets/SharedFieldsetsTest.php
 */

/**
 * Every fieldset and the field handles it carries, in the order the host had them.
 *
 * @return array<string, list<string>>
 */
function sharedFieldsets(): array
{
    return [
        'digital_source_type' => [
            'digital_source_type_preset_text', 'digital_source_type_text', 'digital_source_type_preset_portrait',
            'digital_source_type_portrait', 'digital_source_type_preset_image', 'digital_source_type_image',
            'digital_source_type_preset_audio', 'digital_source_type_audio', 'digital_source_type_preset_video',
            'digital_source_type_video', 'digital_source_type_preset_document', 'digital_source_type_document',
        ],
        'digital_source_type_questions' => [
            'is_composite', 'composite_type', 'origin_type', 'is_computational', 'is_screen_capture',
            'digitized_medium', 'ai_type', 'is_data_driven', 'has_gen_ai_edits', 'enhancement_type',
        ],
        'uamsweb_audio_segment_local_file' => [
            'file', 'file_alternate', 'title_override', 'excerpt_override', 'preload', 'loop',
        ],
        'uamsweb_common' => [
            'excerpt', 'true_false', 'article', 'bard_simple', 'bard_simple_lists',
            'bard_simple_lists_links', 'bard_email_message', 'bard_boilerplate', 'bard_transcript',
            'url', 'url_grid', 'icon_class', 'year', 'month', 'day', 'align_other', 'utility_colors',
            'date_field', 'is_password_hashed', 'heading_level', 'title_short', 'genre',
            'subject_matter', 'language', 'phonetic_text', 'text_with_phonetic_text',
        ],
        'uamsweb_common_address' => [
            'street_address', 'city', 'state', 'state_district_territory', 'zip',
            'country_iso31661_alpha2', 'address_group', 'regions', 'map',
        ],
        'uamsweb_common_block_footer_link' => [
            'more_heading', 'more_button_text', 'more_button_url', 'more_button_target',
            'more_button_link_description',
        ],
        'uamsweb_common_contact' => [
            'phone', 'phone_international', 'sms_short_code', 'phone_contactpointoption', 'phone_group',
            'fax_group', 'sms_phone_type', 'sms_phone_type_group', 'email_address',
            'email_address_group',
        ],
        'uamsweb_common_fad' => [
            'clinical_locations', 'regions', 'portal_multiple', 'open', 'close', 'time_comment',
            'hours_day', 'page_builder', 'syndication_embed_code',
        ],
        'uamsweb_common_fad_hours' => [
            'closed', 'hours_24_query', 'time_span',
        ],
        'uamsweb_common_fad_hours_rule' => [
            'service_mode', 'status', 'time_span',
        ],
        'uamsweb_common_fad_medline' => [
            'medline_code_type', 'medline_code_id', 'medline_data_verification',
        ],
        'uamsweb_common_google' => [
            'google_business_profile_query', 'google_business_profile_cid', 'google_business_profile_exclude_query',
            'google_business_profile_category',
        ],
        'uamsweb_common_identifiers' => [
            'npi', 'google_business_profile_cid', 'google_business_profile_cid_multiple', 'pubmed_author_id',
            'pubmed_author_id_replicator', 'va_station_id', 'va_station_substation_id', 'duns', 'isicv4',
            'iso6523code', 'leicode', 'naics', 'taxid', 'tickersymbol', 'vatid',
        ],
        'uamsweb_common_images' => [
            'exempt_from_alt', 'alt', 'image_alt_text_override', 'caption', 'image_caption_override',
            'image', 'image_1920x720', 'image_1227x1635', 'image_1435x768', 'image_578x409',
            'image_768x432', 'image_1920x600', 'image_992x806', 'image_1200x1600',
            'image_1200x1600_3_4', 'image_1200x675', 'image_1200x675_16_9',
            'image_1200x675_16_9_recommended', 'image_1280x720', 'image_1280x720_16_9',
            'image_1280x720_16_9_recommended', 'image_675x675', 'image_675x675_1_1',
            'image_675x675_1_1_recommended', 'image_1600x1200_4_3', 'image_1600x1200_4_3_recommended',
            'logo', 'logo_color_group', 'logo_group',
        ],
        'uamsweb_common_link' => [
            'link_text', 'link_url', 'new_window_query', 'link_description', 'link_class', 'text_link_group',
            'optional_text_link_group', 'icon_link_group',
        ],
        'uamsweb_common_map' => [
            'map', 'caption', 'height', 'zoom',
        ],
        'uamsweb_common_status' => [
            'editors_only', 'date', 'password_protected', 'visibility_password',
            'is_password_hashed',
        ],
        'uamsweb_common_video' => [
            'video_url', 'youtube_video_url', 'vimeo_video_url', 'aspect_ratio', 'caption_track',
            'caption_track_url', 'series',
        ],
        'uamsweb_post_creator' => [
            'hide_creator_query', 'creator',
        ],
        'uamsweb_post_creator_roles_all' => [
            'host', 'guest', 'writer', 'editor', 'sound_recordist', 'videographer', 'audio_editor',
            'video_editor', 'producer', 'generic_creator',
        ],
        'uamsweb_post_creator_roles_video' => [
            'host', 'guest', 'writer', 'sound_recordist', 'videographer', 'audio_editor', 'video_editor',
            'producer', 'generic_creator',
        ],
        'uamsweb_post_creator_video' => [
            'hide_creator_query', 'creator',
        ],
        'uamsweb_post_settings' => [
            'creator_person', 'title', 'excerpt', 'excerpt_display_query',
        ],
        'uamsweb_post_video_segment' => [
            'title', 'excerpt', 'transcript', 'digital_source_type', 'about', 'mentions', 'language',
            'geographic_location', 'geographic_location_content',
        ],
        'uamsweb_video_caption' => [
            'caption_track_source', 'caption_track_file', 'caption_track_url',
        ],
    ];
}

/**
 * Every `aether-shared::` reference inside a fieldset's contents, as [fieldset, handle|null].
 *
 * @param  array<array-key, mixed>  $node
 * @return list<array{0: string, 1: string|null}>
 */
function sharedReferences(array $node): array
{
    $found = [];
    foreach ($node as $key => $value) {
        if (is_array($value)) {
            $found = [...$found, ...sharedReferences($value)];
        } elseif (($key === 'field' || $key === 'import') && is_string($value) && str_starts_with($value, 'aether-shared::')) {
            $parts = explode('.', substr($value, strlen('aether-shared::')), 2);
            $found[] = [$parts[0], $parts[1] ?? null];
        }
    }

    return $found;
}

/**
 * Every field type a fieldset's contents name. A field's definition is the array under `field`,
 * and only there is `type` a field type; a set and a condition use the key too.
 *
 * @param  array<array-key, mixed>  $node
 * @return list<string>
 */
function sharedFieldTypes(array $node): array
{
    $found = [];
    foreach ($node as $key => $value) {
        if (! is_array($value)) {
            continue;
        }
        if ($key === 'field' && is_string($value['type'] ?? null)) {
            $found[] = $value['type'];
        }
        $found = [...$found, ...sharedFieldTypes($value)];
    }

    return $found;
}

/**
 * Every reference to a fieldset in another package, as [package, fieldset, handle|null]. A reference is a
 * `field` or `import` value written `<package>::<fieldset>[.<handle>]`, other than one to this package.
 *
 * @param  array<array-key, mixed>  $node
 * @return list<array{0: string, 1: string, 2: string|null}>
 */
function externalReferences(array $node): array
{
    $found = [];
    foreach ($node as $key => $value) {
        if (is_array($value)) {
            $found = [...$found, ...externalReferences($value)];
        } elseif (($key === 'field' || $key === 'import') && is_string($value) && str_contains($value, '::') && ! str_starts_with($value, 'aether-shared::')) {
            [$package, $rest] = explode('::', $value, 2);
            $parts = explode('.', $rest, 2);
            $found[] = [$package, $parts[0], $parts[1] ?? null];
        }
    }

    return $found;
}

/**
 * The references that name a fieldset an installed package does not serve. A package that is not under
 * `$vendor` is not checked, since a host that installs it is the one that resolves the reference.
 *
 * @param  list<array{0: string, 1: string, 2: string|null}>  $references
 * @return list<string>
 */
function unresolvedExternalReferences(array $references, string $vendor): array
{
    $missing = [];
    foreach ($references as [$package, $fieldset, $handle]) {
        $directory = $vendor.'/'.$package.'/resources/fieldsets';
        if (! is_dir($directory)) {
            continue;
        }
        $file = $directory.'/'.$fieldset.'.yaml';
        if (! is_file($file)) {
            $missing[] = "{$package}::{$fieldset}";

            continue;
        }
        $fields = YAML::parse((string) file_get_contents($file))['fields'] ?? [];
        if ($handle !== null && ! in_array($handle, array_column(is_array($fields) ? $fields : [], 'handle'), true)) {
            $missing[] = "{$package}::{$fieldset}.{$handle}";
        }
    }

    return $missing;
}

/**
 * The contents of one shared fieldset, read through Statamic's fieldset repository.
 *
 * @return array<array-key, mixed>
 */
function sharedFieldsetContents(string $name): array
{
    // Find the fieldset in the add-on's namespace
    $found = Fieldset::find('aether-shared::'.$name);
    if (! $found instanceof FieldsetInstance) {
        throw new LogicException("The fieldset aether-shared::{$name} is not served.");
    }

    return $found->contents();
}

/**
 * The fields of one shared fieldset, with every reference to another field resolved.
 *
 * @return Collection<string, Field>
 */
function sharedFieldsetFields(string $name): Collection
{
    $contents = sharedFieldsetContents($name)['fields'] ?? [];

    return new Fields(is_array($contents) ? $contents : [])->all();
}

it('serves each shared fieldset under the add-on namespace', function (string $fieldset, array $handles): void {
    // Expect it to be served and to carry exactly the moved handles, in order
    $fields = sharedFieldsetContents($fieldset)['fields'] ?? [];
    expect(is_array($fields) ? array_column($fields, 'handle') : null)->toBe($handles);
})->with(fn (): array => array_map(null, array_keys(sharedFieldsets()), array_values(sharedFieldsets())));

it('serves 207 fields in 25 fieldsets', function (): void {
    // 140 from UAMS-Web/aether-shared#39 and the 23 unreferenced ones from UAMS-Web/aether-shared#49, less
    // `uamsweb_common.article_with_sets`, which moved to the page builder (UAMS-Web/aether-shared#61), the
    // 16 leftover shared fields in four more fieldsets (UAMS-Web/aether-shared#81), and the 14 unreferenced
    // fields and `pubmed_author_id` (UAMS-Web/aether-shared#90), and less one when the "Editors Only" switch replaced
    // the status field and its scheduled date (UAMS-Web/aether-shared#124), and the 22 digital source type
    // fields in two more fieldsets (UAMS-Web/aether-shared#156)
    expect(sharedFieldsets())->toHaveCount(25)
        ->and(array_sum(array_map(count(...), sharedFieldsets())))->toBe(207);
});

it('accepts the registered MIME type of an MP3 file in the primary audio field', function (): void {
    // Expect audio/mpeg, which league/mime-type-detection maps the mp3 extension to, so an uploaded MP3
    // can be picked and saved (UAMS-Web/aether-shared#179)
    $file = [];
    foreach ((array) (sharedFieldsetContents('uamsweb_audio_segment_local_file')['fields'] ?? []) as $field) {
        if (is_array($field) && ($field['handle'] ?? null) === 'file' && is_array($field['field'] ?? null)) {
            $file = $field['field'];
        }
    }

    expect($file['file_type_restrictions'] ?? null)->toBe('mime_types')
        ->and($file['mime_types'] ?? null)->toContain('audio/mpeg')
        ->and($file['mime_types'] ?? null)->not->toContain('audio/ogg');
});

it('offers the people on every site in the creator person field and in each creator role', function (): void {
    // Expect the person field to reach entries of other sites, since every `people` entry is on the default
    // site while posts are on many (UAMS-Web/aether-shared#150)
    $settings = sharedFieldsetFields('uamsweb_post_settings');
    $person = $settings->get('creator_person');
    expect($person instanceof Field ? $person->get('select_across_sites') : null)->toBeTrue();

    // Expect every creator role, which reuses that field, to carry the setting
    $roles = sharedFieldsetFields('uamsweb_post_creator_roles_all');
    expect($roles)->not->toBeEmpty();
    foreach ($roles as $handle => $role) {
        expect($role->get('select_across_sites'))->toBeTrue("The role {$handle} does not select across sites.")
            ->and($role->get('collections'))->toBe(['people']);
    }
});

/**
 * The config of one field in the shared status fieldset.
 *
 * @return array<array-key, mixed>
 */
function sharedStatusField(string $handle): array
{
    foreach ((array) (sharedFieldsetContents('uamsweb_common_status')['fields'] ?? []) as $field) {
        if (is_array($field) && ($field['handle'] ?? null) === $handle && is_array($field['field'] ?? null)) {
            return $field['field'];
        }
    }

    throw new LogicException("The status fieldset has no field {$handle}.");
}

it('makes "Editors Only" an off-by-default switch that shows only while Published is on', function (): void {
    // Expect a toggle that is off by default and keeps its value while hidden, so unpublishing an entry
    // and publishing it again does not open an editors-only entry to the public
    expect(sharedStatusField('editors_only'))->toMatchArray([
        'type' => 'toggle',
        'default' => false,
        'always_save' => true,
        'if' => ['published' => 'equals true'],
    ]);
});

it('shows the password fields only while "Editors Only" is off', function (): void {
    expect(sharedStatusField('password_protected')['if'] ?? null)->toBe(['editors_only' => 'equals false'])
        ->and(sharedStatusField('visibility_password')['if'] ?? null)
        ->toBe(['editors_only' => 'equals false', 'password_protected' => 'equals true']);
});

it('keeps the password settings saved while "Editors Only" hides them', function (): void {
    // Expect both fields to be submitted while hidden, so an entry that leaves "Editors Only" is still protected
    expect(sharedStatusField('password_protected')['always_save'] ?? null)->toBeTrue()
        ->and(sharedStatusField('visibility_password')['always_save'] ?? null)->toBeTrue();
});

it('requires a password only when the entry is protected and not "Editors Only"', function (bool $editorsOnly, bool $protected, array $refused): void {
    // Build the submission the Control Panel sends, which now carries a hidden, empty password
    $fields = new Fields([
        ['handle' => 'editors_only', 'field' => sharedStatusField('editors_only')],
        ['handle' => 'password_protected', 'field' => sharedStatusField('password_protected')],
        ['handle' => 'visibility_password', 'field' => sharedStatusField('visibility_password')],
    ]);
    $submitted = $fields->addValues([
        'editors_only' => $editorsOnly,
        'password_protected' => $protected,
        'visibility_password' => null,
    ]);
    if (! $submitted instanceof Fields) {
        throw new LogicException('Adding values did not return the fields.');
    }

    // Validate it and collect the names of the refused fields
    $errors = [];
    try {
        $submitted->validate();
    } catch (ValidationException $validationException) {
        $errors = array_keys($validationException->errors());
    }

    // Expect the empty password to be refused only where the editor can see the field and needs it
    expect($errors)->toBe($refused);
})->with([
    'not protected' => [false, false, []],
    'protected' => [false, true, ['visibility_password']],
    'protected and editors-only' => [true, true, []],
]);

it('resolves every reference one shared field makes to another', function (): void {
    $checked = 0;
    foreach (sharedFieldsets() as $name => $handles) {
        $fields = sharedFieldsetContents($name)['fields'] ?? [];
        foreach (sharedReferences(is_array($fields) ? $fields : []) as [$target, $handle]) {
            // Expect the target fieldset to be served here and, for a field reference, to carry the handle
            expect(sharedFieldsets())->toHaveKey($target);
            if ($handle !== null) {
                expect(sharedFieldsets()[$target])->toContain($handle);
            }
            $checked++;
        }
    }

    // Expect the walk to have seen the references the move rewrote
    expect($checked)->toBe(103);
});

it('resolves every video segment field on a site that has no fieldset of its own', function (): void {
    // Serve the required package's fieldsets, which its own provider does on a site
    Fieldset::addNamespace('aether-geography', dirname(__DIR__, 3).'/vendor/uams-web/aether-geography/resources/fieldsets');

    // Expect the site to have no fieldset the segment could fall back on
    expect(Fieldset::find('digital_source_type'))->toBeNull()
        ->and(Fieldset::find('digital_source_type_questions'))->toBeNull();

    // Expect every reference to resolve; Statamic throws on the first that does not
    $contents = sharedFieldsetContents('uamsweb_post_video_segment')['fields'] ?? [];
    $fields = new Fields(is_array($contents) ? $contents : [])->all();
    expect($fields->keys()->all())->toBe(sharedFieldsets()['uamsweb_post_video_segment']);

    // Expect the group to open with its preset and every question, which it imports in turn
    $field = $fields->get('digital_source_type');
    $group = $field instanceof Field ? $field->fieldtype() : null;
    $grouped = $group instanceof Group ? $group->fields() : null;
    if (! $grouped instanceof Fields) {
        throw new LogicException('The digital source type field is not a group.');
    }
    expect($grouped->all()->keys()->all())
        ->toBe(['preset', ...sharedFieldsets()['digital_source_type_questions']]);
});

it('names only field types that Statamic or a required package provides', function (): void {
    // Register the fieldtypes of the required package, which its own provider does on a site
    $classes = glob(dirname(__DIR__, 3).'/vendor/uams-web/aether-fieldtypes/src/Fieldtypes/*.php') ?: [];
    foreach ($classes as $file) {
        $class = implode('\\', ['UAMSWeb', 'Aether', 'Fieldtypes', 'Fieldtypes', basename($file, '.php')]);
        if (is_subclass_of($class, Fieldtype::class) && ! new ReflectionClass($class)->isAbstract()) {
            $class::register();
        }
    }

    // Collect every type the shared fieldsets name
    $types = [];
    foreach (array_keys(sharedFieldsets()) as $name) {
        $types = [...$types, ...sharedFieldTypes(sharedFieldsetContents($name))];
    }
    $types = array_values(array_unique($types));

    // Expect the walk to have seen the types that package provides, and every type to resolve
    expect($types)->toContain('mask_field', 'terms_search_index', 'phone', 'zip_code', 'gps');
    $unresolved = array_values(array_filter(
        $types,
        static fn (string $type): bool => ! app('statamic.fieldtypes')->has($type),
    ));
    expect($unresolved)->toBe([]);
});

it('names no fieldset that an installed package does not serve', function (): void {
    $references = [];
    foreach (array_keys(sharedFieldsets()) as $name) {
        $fields = sharedFieldsetContents($name)['fields'] ?? [];
        $references = [...$references, ...externalReferences(is_array($fields) ? $fields : [])];
    }

    // Expect the walk to have seen the two references into `aether-geography`, a required package
    expect($references)->toBe([
        ['aether-geography', 'uamsweb_creativework_location', 'geographic_location'],
        ['aether-geography', 'uamsweb_creativework_location', 'geographic_location_content'],
    ]);

    // Expect the required package to be installed, so its references are resolved here and not skipped
    $vendor = dirname(__DIR__, 3).'/vendor/uams-web';
    expect(is_dir($vendor.'/aether-geography/resources/fieldsets'))->toBeTrue();

    // Expect each reference into an installed package to resolve; a package that is not installed is skipped
    expect(unresolvedExternalReferences($references, $vendor))->toBe([]);
});

it('reports a reference to a fieldset or handle an installed package does not serve', function (): void {
    // Control: a package tree that serves one fieldset with one field, built for this test alone
    $vendor = sys_get_temp_dir().'/aether-shared-refs-'.uniqid('', true);
    File::makeDirectory($vendor.'/aether-example/resources/fieldsets', 0755, true);
    File::put($vendor.'/aether-example/resources/fieldsets/present.yaml', 'title: Present
fields:
  -
    handle: kept
    field:
      type: text
');

    try {
        $missing = unresolvedExternalReferences([
            ['aether-example', 'present', 'kept'],
            ['aether-example', 'present', null],
            ['aether-example', 'absent', null],
            ['aether-example', 'present', 'gone'],
            ['aether-not-installed', 'anything', null],
        ], $vendor);
    } finally {
        File::deleteDirectory($vendor);
    }

    // Expect the two that the package does not serve, and neither the resolved ones nor the uninstalled package
    expect($missing)->toBe(['aether-example::absent', 'aether-example::present.gone']);
});
