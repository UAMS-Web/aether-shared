<?php

declare(strict_types=1);

use Statamic\Facades\Fieldset;
use Statamic\Fields\Fieldset as FieldsetInstance;
use UAMSWeb\Aether\Shared\ServiceProvider;

covers(ServiceProvider::class);

/**
 * The shared page-builder fieldsets the add-on serves under the `aether-shared` namespace
 * (UAMS-Web/aether-shared#39). Each keeps the handles it had in the host, so only the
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
        'uamsweb_audio_segment_local_file' => [
            'file', 'file_alternate', 'title_override', 'excerpt_override', 'preload', 'loop',
        ],
        'uamsweb_common' => [
            'excerpt', 'true_false', 'article', 'article_with_sets', 'bard_simple', 'bard_simple_lists',
            'bard_simple_lists_links', 'bard_boilerplate', 'bard_transcript', 'url', 'url_grid',
            'icon_class', 'align_other', 'date_field', 'is_password_hashed', 'heading_level', 'title_short',
            'genre', 'subject_matter', 'language', 'phonetic_text', 'text_with_phonetic_text',
        ],
        'uamsweb_common_address' => [
            'street_address', 'city', 'state', 'zip', 'country_iso31661_alpha2', 'address_group', 'regions',
            'map',
        ],
        'uamsweb_common_block_footer_link' => [
            'more_heading', 'more_button_text', 'more_button_url', 'more_button_target',
            'more_button_link_description',
        ],
        'uamsweb_common_contact' => [
            'phone', 'sms_short_code', 'phone_contactpointoption', 'phone_group', 'fax_group',
            'sms_phone_type', 'email_address', 'email_address_group',
        ],
        'uamsweb_common_fad' => [
            'expertise', 'special_interest_clinical_conditions', 'special_interest_clinical_services',
            'clinical_resources', 'conditions', 'treatments', 'clinical_locations', 'portal', 'open',
            'close', 'time_comment',
        ],
        'uamsweb_common_fad_hours' => [
            'closed', 'hours_24_query', 'time_span',
        ],
        'uamsweb_common_images' => [
            'exempt_from_alt', 'alt', 'image_alt_text_override', 'caption', 'image_caption_override',
            'image', 'image_1920x720', 'image_1435x768', 'image_578x409', 'image_768x432', 'image_1920x600',
            'image_992x806', 'image_1200x675', 'image_1200x675_16_9_recommended',
            'image_1280x720_16_9_recommended', 'image_675x675_1_1', 'image_1600x1200_4_3', 'logo',
            'logo_color_group', 'logo_group',
        ],
        'uamsweb_common_link' => [
            'link_text', 'link_url', 'new_window_query', 'link_description', 'link_class', 'text_link_group',
            'optional_text_link_group', 'icon_link_group',
        ],
        'uamsweb_common_map' => [
            'map', 'caption', 'height', 'zoom',
        ],
        'uamsweb_common_video' => [
            'video_url', 'youtube_video_url', 'aspect_ratio', 'caption_track', 'caption_track_url', 'series',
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

it('serves each shared fieldset under the add-on namespace', function (string $fieldset, array $handles): void {
    // Expect it to be served and to carry exactly the moved handles, in order
    $fields = sharedFieldsetContents($fieldset)['fields'] ?? [];
    expect(is_array($fields) ? array_column($fields, 'handle') : null)->toBe($handles);
})->with(fn (): array => array_map(null, array_keys(sharedFieldsets()), array_values(sharedFieldsets())));

it('moves 140 fields in 18 fieldsets', function (): void {
    expect(sharedFieldsets())->toHaveCount(18)
        ->and(array_sum(array_map(count(...), sharedFieldsets())))->toBe(140);
});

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
    expect($checked)->toBe(73);
});
