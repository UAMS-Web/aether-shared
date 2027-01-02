What the package provides. It has one template tag, `{{ aether_asset:css }}`, and no settings, commands or permissions of its own; the classes below are for other add-ons and the site to call.

| Item | Value | Effect |
| --- | --- | --- |
| Package name | `uams-web/aether-shared` | The name Composer requires. |
| Namespace | `UAMSWeb\Aether\Shared`, mapped to `src/` | Where the shared classes live. |
| Service provider | `UAMSWeb\Aether\Shared\ServiceProvider` | Registered by discovery through `extra.laravel.providers`. It registers the Control Panel build, and Statamic serves the fieldsets in `resources/fieldsets` under the `aether-shared` namespace. |
| Sass importer | `uams-web/aether-scss-importer`, required since v0.16.0 | Installed with this package, so a site that installs any add-on requiring it finds the importer under `vendor/uams-web/aether-scss-importer/` and registers it in its Vite build. This package declares no SCSS of its own. |
| Control Panel build | `resources/js/cp.js` and `resources/css/cp.css`, built into `resources/dist` | Loaded in the Control Panel. The built files are committed, because a Composer install does not run npm. |

## Shared fieldsets

Since v0.3.0. The page-builder fields that two or more add-ons, or an add-on and the site, use are served from `resources/fieldsets` under the `aether-shared` namespace, so a field is imported as `aether-shared::uamsweb_common_link.link_text`. Every field keeps the handle it had in the site, and only the namespace it is served under changes. Since v0.5.0, the namespace also serves 23 fields that nothing referenced when they moved, among them image sizes, an international phone number, a Vimeo URL and an SMS phone number group. Since v0.8.0, it serves 16 more that add-ons and the site reach, in `uamsweb_common_status`, `uamsweb_common_google`, `uamsweb_common_fad_hours_rule` and `uamsweb_common_identifiers`; the last two hold only the shared fields of the site's fieldsets of the same name. Since v0.9.0, it serves 15 more: the 14 that nothing referenced when they moved, in `uamsweb_common_fad_medline` and `uamsweb_common_identifiers`, and `pubmed_author_id`, which `aether-people` reads from here.

| Fieldsets | Fields |
| --- | --- |
| `uamsweb_common` | Text, URL, icon, heading level, genre, subject matter, language and phonetic text, the Bard configurations, and `true_false`. |
| `uamsweb_common_address`, `uamsweb_common_contact`, `uamsweb_common_link`, `uamsweb_common_map`, `uamsweb_common_block_footer_link` | Address, contact, link, map and footer link fields, and the groups built from them. |
| `uamsweb_common_images`, `uamsweb_common_video`, `uamsweb_video_caption`, `uamsweb_audio_segment_local_file` | Image, logo, video, caption track and audio file fields. |
| `uamsweb_common_fad`, `uamsweb_common_fad_hours`, `uamsweb_common_fad_hours_rule`, `uamsweb_common_fad_medline` | Faculty and department directory fields, opening hours, the service mode, status and time spans of an hours rule, and the MedlinePlus code fields. |
| `digital_source_type`, `digital_source_type_questions` | How text, a portrait, an image, audio, video or a document was produced: a group for each kind, holding a preset list and the questions that settle it when no preset fits. Since v0.17.0. |
| `uamsweb_common_status` | The "Editors Only" switch, the publish date, and password protection. Since v0.14.0, `editors_only` (off by default, shown only while Statamic's "Published" switch is on) replaces `status_and_visibility` and `date_scheduled`, and the password fields show only while "Editors Only" is off and keep their values while hidden. |
| `uamsweb_common_google`, `uamsweb_common_identifiers` | Google Business Profile fields, and identifiers: NPI, Google Business Profile CID, PubMed author, VA station, and organization identifiers such as DUNS, NAICS, LEI and VAT ID. |
| `uamsweb_post_creator`, `uamsweb_post_creator_video`, `uamsweb_post_creator_roles_all`, `uamsweb_post_creator_roles_video`, `uamsweb_post_settings`, `uamsweb_post_video_segment` | Post creator, role, settings and video segment fields. |

Two references are not rewritten, because their targets stay outside this package: `uamsweb_post_video_segment.geographic_location` and `geographic_location_content` name fields of `aether-geography::uamsweb_creativework_location`. Since v0.7.0, the package requires `uams-web/aether-geography`, which serves those two fields, so they resolve wherever this package is installed. Since v0.7.0, the Bard field that offers page-builder sets, `article_with_sets`, is not served here: use `aether-page-builder::article_with_sets.article_with_sets`, which the page builder serves with its own field type.

Since v0.17.0, `uamsweb_post_video_segment.digital_source_type` reads `aether-shared::digital_source_type.digital_source_type_video`, so a site needs no `digital_source_type` fieldset of its own. Through v0.16.0 it named that fieldset in the site, and a form with a video set failed to open where the site had none. The served fields have the handles, options and labels of the UAMS site's fieldset, so stored values stay valid there. A site whose own fieldset differs keeps its version in the video segment by copying the file to `resources/fieldsets/vendor/aether-shared/digital_source_type.yaml`, which Statamic reads in place of the served one. Fields a blueprint imports from the site's own `digital_source_type` are not affected.

Since v0.6.0, the package requires `uams-web/aether-fieldtypes`, so Composer installs the fieldtypes these fields use, among them `mask_field`, `terms_search_index`, `phone`, `zip_code` and `gps`. `uamsweb_common_fad.regions` and `uamsweb_common_address.regions` also name the `regions` taxonomy, `uamsweb_common_fad.portal_multiple` names the `portals` taxonomy, and `uamsweb_common_google.google_business_profile_category` names the `google_business_profile_categories` taxonomy. The site defines all three taxonomies.

## Template tag

`{{ aether_asset:css }}` links an add-on's published stylesheet once per response, however many templates, partials or loop rounds ask for it. Since the release after v0.17.1.

```antlers
{{ aether_asset:css href="/vendor/aether-example/block.css" }}
```

| Parameter | Value | Effect |
| --- | --- | --- |
| `href` | The stylesheet's address | Required. Two addresses are two files, so a query string that differs makes a second link. Spaces around it are ignored. Without an address the tag prints nothing. |

The first call for an address prints `<link rel="stylesheet" href="...">` where it stands, and later calls for the same address print nothing. A page with no call gets no link. Where the site's layout holds `{{ stack:aether_assets }}`, the link is printed there instead: see [Task guide](Task-guide#linking-an-add-ons-stylesheet-once).

| Caching | What happens |
| --- | --- |
| Static caching | The stored page holds the link, so a page read from the cache has it too. A `{{ nocache }}` region is built again on each request, so a call inside one can link a file the stored page already links. |
| `{{ cache }}` tag | A call inside the tag always prints its link in place, even if the page has linked the file already or has the stack, so the stored fragment carries its own link. A page that prints the fragment and also calls the tag elsewhere can link the file twice. |
| `{{ cache }}` inside `{{ cache }}` | Statamic stops marking the outer fragment as cached once the inner one ends. Put the call before the inner tag, or the outer fragment can be stored without its link. |

A second link to the same address is not downloaded again, so a repeated link costs a line of HTML.

## Shared classes

Since v0.2.0. Each class keeps the behavior it had in the site it was moved from.

| Class | Use |
| --- | --- |
| `UAMSWeb\Aether\Shared\Tags\TagParam` | `all()` returns tag parameters as a plain array, and `get()` reads one parameter by key, for both arrays and Statamic `Parameters` objects. |
| `UAMSWeb\Aether\Shared\Modifiers\WhitespaceDelimitedWordMetrics` | Word counts and reading time that split on whitespace only. |
| `UAMSWeb\Aether\Shared\Contracts\DepartmentHubOrganizationLookup` | Returns the `organizations` entry a site's department hub maps to, or null when the site is not a hub. Unbound, the site is treated as not a hub. |
| `UAMSWeb\Aether\Shared\Contracts\DepartmentHubPeopleLookup` | Optional. Returns a hub organization's people (`resolvePeople()`) and its leadership-only subset (`resolveLeadership()`, since v0.4.0). Unbound, a tag yields no people and shows no people zone or leadership spine. |
| `UAMSWeb\Aether\Shared\Entries\EntryClassRegistry` | The entry class each collection's entries are built as. An add-on calls `register()` for the collection it owns from its provider's `register()`; the host reads `classFor()` and `classes()`. A collection with no registration keeps Statamic's own entry. |
| `UAMSWeb\Aether\Shared\Entries\PasswordVerifier` | Checks a submitted password against an entry's stored `visibility_password`. `verify()` takes the origin entry and the submitted password, reads the field with `get()`, and accepts only a password hash checked with `Hash::check()`. A missing, empty or non-string value is denied; a stored value that is not a hash is denied and logged as a warning naming the entry. `is_password_hashed` is never read. Since v0.12.0. |
| `UAMSWeb\Aether\Shared\Support\ReplicatorSetMeta` | Builds the `new` and `defaults` meta a Control Panel replicator reads to add a set without a request. `forSets()` takes a replicator sets config and the handle of the synthetic parent field, and returns the meta and the default values keyed by each set's handle. A set that is not an array, or has no fields, is skipped; a set whose fields cannot be built is kept with empty meta and defaults. Since v0.13.0. |
| `UAMSWeb\Aether\Shared\Support\ReplicatorVueSet` | Builds one replicator set in the shape the Control Panel's Vue replicator reads. `handleFor()` resolves a set's handle as text (its own scalar `handle`, else its key), and `fromSet()` returns the set carrying that handle once at the top level and once at index 0. Since v0.13.0. |
| `UAMSWeb\Aether\Shared\Assets\AugmentedAssetHook` | Builds and registers the `augmented` pipeline hooks for a container-specific class and for the credit fallback. |
| `UAMSWeb\Aether\Shared\Assets\GenericAugmentedAssetWithCredit` | The fallback augmented asset that adds `credit_text` and the IPTC digital source keys. |
| `UAMSWeb\Aether\Shared\Assets\Contracts\ProvidesComputedCreditText` | Marks an augmented asset class as credit-aware, so the fallback leaves it alone. |
| `UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetCreditText` and `ComputesAssetIptcDigitalSourceValues` | The traits that compute `credit_text` and the digital source value and schema keys. |
| `UAMSWeb\Aether\Shared\Assets\CreditTextResolver` | Joins an asset's creator and organization into a credit line. |
| `UAMSWeb\Aether\Shared\Iptc\IptcDigitalSourceValueResolver` | Resolves the IPTC digital source type key and its schema.org URL from a group payload or an entry. |
| `UAMSWeb\Aether\Shared\Http\OutboundUrlGuard` | Guards outbound requests to a URL an editor or a feed supplies. `isAllowedUrl()` and `isAllowedHost()` refuse private, loopback and link-local targets, resolving both A and AAAA records; `fetch()` pins the connection to the vetted address and judges each redirect hop by its own host. A caller may pass exact host names that are allowed to resolve to private-network space. Since v0.10.0. |
| `UAMSWeb\Aether\Shared\Rules\BaseValidationRule` | The base of a validation rule. A subclass implements `validateValue()`; the base skips an empty value, fails an array, passes the rest as a string, and adds `isValid()`, which checks a value without reporting a failure. Since v0.10.0. |
| `UAMSWeb\Aether\Shared\Contracts\SchemaIdentifierMergerInterface` | The contract for a schema identifier merger, which builds a schema.org fragment from one classification or identifier value: `sourceKey()` returns the replicator field's handle, and `buildFragment(string $value)` returns the properties to merge, with an optional `identifier` PropertyValue. It lives here so an add-on can implement it; the site's merger service reads mergers through it. Since v0.11.0. |
| `UAMSWeb\Aether\Shared\Validation\ValidationRuleRegistry` | Registers a named validation rule from an add-on's service provider. `register()` takes the rule name, the rule class (a Laravel `ValidationRule`), an optional Control Panel display name and an optional failure message, and does three things: it makes the name resolve to the rule in a blueprint's Rules field, loads the message as `statamic::validation.<name>` (a message the host's own language file defines for that key wins), and records the display name, which `displayNames()` returns for the host to show in the field picker. Resolved as one shared instance from the container. Since v0.11.0. |

## Configuration

The package merges `config/aether-shared.php` into the application's configuration under the handle `aether-shared`. The file returns an empty array, so there is nothing to set. To copy it into the application's `config/` directory anyway:

```bash
php artisan vendor:publish --tag=aether-shared-config
```

Each setting a later release adds will be listed on this page with its values, default and effect.
