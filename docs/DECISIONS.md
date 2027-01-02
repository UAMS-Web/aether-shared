# Decision log

The canonical record of **why** this repository is the way it is: the reasoning and the **rejected alternatives** behind decisions that have closed. It is the guard against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question, or picking an approach, check here first: the path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record (or make the case to revisit it); do not quietly re-decide.

**When a seam closes, record the verdict in both places.** Capture the *what*, *why* and rejected alternatives **here** (the cross-ticket index) **and** in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two in sync. This file does not replace the issue tracker, which stays the system of record for a single ticket's status.

See the [`design-decision-forks`](../.claude/rules/design-decision-forks.md) rule for how a fork is surfaced and driven to resolution before its verdict lands here.

## How to add an entry

Oldest first, one entry per closed decision, so **a new entry is appended to the end of the file**. Keep it terse; the issue carries the depth. Each entry is preceded by exactly one blank line, which `.claude/skills/decision-log/scripts/check-decision-log-order.mjs` enforces along with the date order. The file is marked `merge=union` in `.gitattributes`, so two branches that each append an entry merge without a conflict.

```markdown
## YYYY-MM-DD: <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the GitHub issue holding the full reasoning>
```

---

## 2026-11-29: Named the package `aether-shared` (UAMS-Web/aether-shared#1)

**Decision.** The package is `uams-web/aether-shared` with the namespace `UAMSWeb\Aether\Shared`, and the config handle and publish tag are `aether-shared`. `mutate: false` stays in `ci.yml` until the add-on has code. The repository carries no `LICENSE`, and `composer.json` has no `license` field.

**Why.** The package is the shared home for fields and utilities used by more than one Aether add-on (`UAMS-Web/uams-statamic#1646`), so it sits under the `UAMSWeb\Aether\` ecosystem prefix. With no code in `src/`, the mutation pass would create no mutants and fail on a push to `main`. The license waits on the general decision from UAMS legal in `UAMS-Web/uams-statamic#261`.

**Rejected.** A `UAMSWeb\Aether\<Family>\Shared` level: no second package shares a family with this one. Keeping the config file under the template name: the handle must follow the package name. Copying a license from an existing add-on: legal has not decided which license applies.

**Companion.** `UAMS-Web/aether-shared#1`.

## 2026-12-01: Remote CI stays on for this repository (UAMS-Web/aether-shared#6)

**Decision.** Remote CI runs here as it does in every public add-on: no repository variable sets `RUN_REMOTE_CI`, and the organization's `RUN_REMOTE_CI=false` is scoped to private repositories, so it does not reach this one.

**Why.** From creation until 2026-12-01, `ci.yml` and the three other workflows started no run on a push or a pull request, so no required check had reported. Actions was not enabled on the repository, and a manual dispatch of `ci.yml` on `main` ran the whole chain and passed. Once Actions was set to allow all actions and reusable workflows, a push to a pull request started `CI`, `Attribution footer` and `Closing keywords` and all three passed. Public repositories use no billed minutes, so the budget switch has nothing to save here.

**Rejected.** Setting `RUN_REMOTE_CI=false` on this repository: it would leave the required checks reporting success on skipped jobs. Changing the organization variable: not this repository's decision.

**Companion.** `UAMS-Web/aether-shared#6`.

## 2026-12-01: The asset credit layer moves here with the IPTC resolver (UAMS-Web/aether-shared#27)

**Decision.** The asset credit pipeline layer lives in this package: `AugmentedAssetHook`, `ProvidesComputedCreditText`, `ComputesAssetCreditText`, `ComputesAssetIptcDigitalSourceValues` and `GenericAugmentedAssetWithCredit` under `UAMSWeb\Aether\Shared\Assets`, with `CreditTextResolver` beside them and `IptcDigitalSourceValueResolver` under `UAMSWeb\Aether\Shared\Iptc`. This package requires `uams-web/aether-enums` (`>=0.1 <1.0`), which the resolver reads. `registerPipelineHook` takes the asset classes to hook as an argument and defaults to Statamic's `Asset` plus the Eloquent driver's `Asset` when that driver is installed, so the site passes its own subclass.

**Why.** The news release asset classes move to `aether-posts` (UAMS-Web/aether-posts#30), and an augmented asset the site's fallback hook does not recognize as credit-aware is replaced by it, so the classes cannot depend on site-owned code. The traits call the IPTC resolver for `keys()` and every value method, so the layer cannot move without it. The credit resolver is small and self-contained.

**Rejected.** Leaving the IPTC resolver in the site behind a contract the site binds: the traits would work only where the site binds it, and the resolver would be written twice or split. Naming the site's `App\Statamic\Eloquent\Assets\Asset` in the package: a package cannot name a host class.

**Companion.** `UAMS-Web/aether-shared#27`.

## 2026-12-04: Require `aether-fieldtypes` for the shared fieldsets' field types (UAMS-Web/aether-shared#52)

**Decision.** This package requires `uams-web/aether-fieldtypes` (`>=0.3 <1.0`), which defines the field types the shared fieldsets use that Statamic does not. `v0.3.0` is the first release that ships `mask_field` and `terms_search_index`.

**Why.** The package serves these fields to any consumer, so it installs what they need. `aether-fieldtypes` does not require this package, so there is no cycle. It brings `propaganistas/laravel-phone`, and its `aether-enums` constraint (`^0.2`) narrows the one here.

**Rejected.** Leaving it out of `require` and documenting the gap: a consumer without it gets fields that fail only when a blueprint uses them. Listing it under `suggest`: Composer would still install nothing.

**Companion.** `UAMS-Web/aether-shared#52`.

## 2026-12-06: The `article_with_sets` field moves to `aether-page-builder` (UAMS-Web/aether-shared#61)

**Decision.** `uamsweb_common.article_with_sets` is removed from this package. The page builder serves the same field as `aether-page-builder::article_with_sets.article_with_sets`, with its own `aether_article_with_sets` field type, and `aether-posts` names that field (UAMS-Web/aether-posts#67). A test resolves every reference into another package against the installed copy and skips a package that is not installed.

**Why.** The field imported 13 page-builder sets, one `aether-people` set and one `aether-tables` set, and the `reusable_content` import named a fieldset the page builder dropped in v0.2.0, so a blueprint naming the field failed to load. The field type belongs to the page builder, which requires this package, so this package cannot require it back without a cycle.

**Rejected.** Dropping only the `reusable_content` group: it leaves the field importing sets from packages this one does not require. Requiring `aether-reusable-content` and importing its fieldset: a new dependency to keep one set that the page builder's field already gains at runtime. Dev-requiring the page builder, people and tables so the test resolves every import: the field would still ship names that a consumer without them cannot resolve.

**Companion.** `UAMS-Web/aether-shared#61`, with the remaining `aether-geography` reference in `UAMS-Web/aether-shared#63`.

## 2026-12-06: `aether-shared` requires `aether-geography` (UAMS-Web/aether-shared#63)

**Decision.** This package requires `uams-web/aether-geography` (`>=0.1 <1.0`), which serves the `uamsweb_creativework_location` fieldset that `uamsweb_post_video_segment` references for its two location fields.

**Why.** `aether-page-builder` imports `aether-shared::uamsweb_post_video_segment` in its three video sets and does not require `aether-geography`, so a host with the page builder and without `aether-geography` fails when a video set loads. `aether-geography` v0.1.1 requires only `php` and `statamic/cms`, so there is no cycle. It adds the `geographic_locations` collection blueprint namespace, an empty config and a Control Panel build to each host, and nine add-ons that require this package newly pull it in.

**Rejected.** Leaving it out of `require` and documenting the gap: a host without the package fails when the segment loads. Moving the two fields out of the segment fieldset: breaking for a blueprint that imports them from here.

**Companion.** `UAMS-Web/aether-shared#63`, built in `UAMS-Web/aether-shared#64`.

## 2026-12-10: `OutboundUrlGuard` and `BaseValidationRule` move here, and `OutboundUrlEgressGuard` stays in the site (UAMS-Web/uams-statamic#1926)

**Decision.** `App\Support\Http\OutboundUrlGuard` becomes `UAMSWeb\Aether\Shared\Http\OutboundUrlGuard`, and `App\Rules\BaseRules\BaseValidationRule` becomes `UAMSWeb\Aether\Shared\Rules\BaseValidationRule`, each with its tests. Only the namespace changes: behavior, method names and messages are as they were in the site. `App\Support\Http\OutboundUrlEgressGuard`, which sits beside the guard in the site, does not move.

**Why.** Both classes have more than one consumer: the site, and the clinical classes `UAMS-Web/aether-clinical#15` moves, which call the guard and extend the rule base. Neither names an `App\` class, so neither brings site code with it. `OutboundUrlEgressGuard` is the site's answer to the `EgressGuard` contract that `uams-web/aether-fieldtypes` declares: it adapts the guard to that contract, and the site's `MapsServiceProvider` binds it. Which guard answers the contract is the host's choice, made where the binding is made, and the adapter has no other caller, so it stays with the binding.

**Rejected.** Moving `OutboundUrlEgressGuard` here too: the binding would stay in the site either way, so the package would carry an adapter only one host binds. Binding the contract from this package's provider: it would choose the egress policy for every host that installs the package. Copying the guard into each add-on that calls it: two copies of security-sensitive code that drift apart.

**Companion.** UAMS-Web/uams-statamic#1926 (the move, and the host pull request that repoints the site and deletes its copies once this package is tagged); `UAMS-Web/aether-clinical#15` (the clinical classes that wait on these two).

## 2026-12-10: The architecture test runs outside the timed test band (UAMS-Web/aether-shared#99)

**Decision.** `tests/Unit/ArchitectureTest.php` moves to `tests/Architecture/`, its own `Architecture` suite. `composer test`, which the shared chain's `pest` job runs and whose JUnit report the slowest-class share check reads, no longer runs it; `composer test:arch` and the `Architecture tests` job in `ci.yml` do, and `composer ci` and `composer test:serial` include it. The rules, their controls and what they enforce are unchanged. Decided by the project owner on 2026-12-10 as the interim measure, with the shared gate's own fix filed against `UAMS-Web/uams-claude-skills`.

**Why.** Each `arch()` rule that names a namespace in `toUse()` pays a once-per-process warm-up of about 4 s for that namespace, whichever test names it first: measured in a probe, `not->toUse('Illuminate')` took 4.18 s, `not->toUse('Statamic')` 3.84 s, and the same two together, run third, 0.01 s. That cost is not test work, and splitting the file repeats it rather than dividing it. Once the moved `OutboundUrlGuardTest` took the band past the check's 10 s floor, the class read as 40.84% of the band against a 25% ceiling and failed the `pest` job with every test passing.

**Rejected.** Splitting the class: the warm-up follows the first rule naming each namespace. Raising the ceiling or the floor: both are inputs of the shared chain and would loosen the check for every class. Replacing the `toUse()` rule with a static read of the modifier files' `use` lines: it weakens a rule to suit a timing gate, when the gate is what misreads the cost.

**Companion.** `UAMS-Web/aether-shared#98` (the change), and the `UAMS-Web/uams-claude-skills` issue that gives architecture tests their own band in `check-slowest-class.php`.

## 2026-12-11: The add-on is MIT licensed, ahead of UAMS legal's decision (UAMS-Web/aether-shared#106)

**Decision.** `uams-web/aether-shared` is MIT licensed: a `LICENSE` file with the MIT text and the copyright line `Copyright (c) 2026 University of Arkansas for Medical Sciences`, `"license": "MIT"` in `composer.json`, and the README's License section pointing at the file. The text is byte-identical to the one in `UAMS-Web/aether-redirects`.

**Why.** The other Aether add-ons are MIT licensed, and the add-ons this package serves require it by name. One license across them avoids a package in the set that nobody may redistribute. `UAMS-Web/uams-statamic#261` is open and no longer gates the choice; the file can change if UAMS legal decides otherwise.

**Rejected.** Waiting for UAMS legal: it leaves a public package with no declared license. A different license from the sibling add-ons: it would make the set inconsistent.

**Companion.** `UAMS-Web/aether-redirects` (the precedent), `UAMS-Web/uams-statamic#261`.

## 2026-12-11: The chain's mutate job runs over `src/` (UAMS-Web/aether-shared#104)

**Decision.** `ci.yml` no longer passes `mutate: false` to the shared chain, and `mutate-paths: src` stays. The chain's `mutate` job runs on pull requests over the changed files and on a manual run over everything. The 2026-11-29 entry's line that `mutate: false` stays until the add-on has code is met: `src/` holds the shared classes. Decided by the project owner on 2026-12-11.

**Why.** Pull requests that add a class (`UAMS-Web/aether-shared#104`, `#105`) ask for a mutation run with no unexplained survivor, and the repository's own rule for a public repository is that mutation runs in Actions, not on a developer machine. With the job off there was nothing to read the result from.

**Rejected.** A local `--mutate` run for each pull request: it is not the run the rule asks for and cannot be read back by a reviewer. Merging those pull requests with the mutation item deferred: it leaves new classes with no mutation result.

**Companion.** `UAMS-Web/aether-shared#104` and `#105`, which close against this job's result.

## 2026-12-12: The entry password verifier lives in this package (UAMS-Web/aether-shared#116)

**Decision.** `PasswordVerifier` moves from `aether-wordpress-importer` to `UAMSWeb\Aether\Shared\Entries\PasswordVerifier`, behavior unchanged: hashed-only, a non-hash denied and logged, the origin entry's `visibility_password` read with `get()`. Decided with `UAMS-Web/uams-statamic#2002`.

**Why.** The entry access gate and any later home for it should read the verifier from a shared place, not from a migration tool. This package already owns the fieldset that defines `visibility_password`. A search of the organization found one caller outside the importer, the site's `ProtectEntry` middleware.

**Rejected.** Leaving it in the importer: the site's gate would depend on a tool that is meant to be removed. Changing what it accepts: out of scope for a move.

**Companion.** `UAMS-Web/uams-statamic#2011` (the site switch) and `UAMS-Web/aether-wordpress-importer#735` (removing the importer's copy), both blocked behind the release that carries this class.

## 2026-12-13: An entry's state is the Published and Editors Only switches (UAMS-Web/aether-shared#124)

**Decision.** `uamsweb_common_status` drops `status_and_visibility` and `date_scheduled` and adds an `editors_only` toggle labeled "Editors Only", off by default and shown only while Statamic's "Published" switch is on. Site admins see these entries too. The password fields show only while `editors_only` is off. `editors_only`, `password_protected` and `visibility_password` set `always_save`, so each keeps its value while hidden, and the password is required only when `password_protected` is on and `editors_only` is off. The switches were decided by the project owner on 2026-12-12 and the name on 2026-12-13, both recorded on the ticket; `always_save` on the first was the implementation choice made with the change, and on the password fields the project owner's decision of 2026-12-13.

**Why.** Publishing state has one control, Statamic's own, and its publish permission stops a user without it from publishing. Without `always_save`, the Control Panel leaves a hidden field out of the save and the entry loses the value, so unpublishing an editors-only entry and publishing it again would open it to the public. The same goes for the password of a protected entry switched to "Editors Only" and back. A submitted empty password fails a plain `required` rule, which would block every save of an unprotected entry, so the rule is `required_if`.

**Rejected.** The name "Private" and the handle `private`: Statamic entries already have a built-in `private` value, taken from the collection's date behavior, so templates and queries read that and not the field. A status select as the only control, and the same select without `scheduled`: both earlier decisions of 2026-12-12. A review or approval state: none until a need is demonstrated.

**Companion.** `UAMS-Web/aether-publishing#30`, `UAMS-Web/uams-statamic#2037` and `UAMS-Web/aether-wordpress-importer#744`.

## 2026-12-14: Raise the `statamic/cms` floor to `^6.43.2` (#132)

**Decision.** `composer.json` requires `statamic/cms` `^6.43.2`. Every repository raises its floor to this constraint. Decided by the repository owner on 2026-12-14.

**Why.** `uams-web/patches-statamic-cms` pins an exact 6.43 release and the version in use is on the 6.43 line or later, so the older releases the previous `^6.35` allowed were not tested.

## 2027-01-02: The four media fieldsets and the map fieldset leave this package (UAMS-Web/aether-shared#163, UAMS-Web/aether-shared#164)

**Decision.** `uamsweb_video_caption`, `uamsweb_post_video_segment`, `uamsweb_post_creator_video`, `uamsweb_post_creator_roles_video` and `uamsweb_common_map` are no longer served here. `uams-web/aether-media-embeds` and `uams-web/aether-map-embeds` serve them under their own namespaces.

**Why.** Both add-ons ship their own copies and `aether-page-builder` v0.10.0 and v0.11.0 stopped registering the sets against this package. A search of every default branch in the organization found no `aether-shared::` import of any of the five, and the one locked page builder that still used them (v0.9.1, in `aether-posts`) moved to v0.13.0 with `aether-media-embeds` in `UAMS-Web/aether-posts#267`.

**Consequence.** The requirement on `uams-web/aether-geography` (decision of 2026-12-06) served only the segment fieldset's two location fields, so nothing here needs it any longer; dropping it is a separate change. The next release of this package drops fieldsets, and its notes must say so.

**Companion.** `UAMS-Web/aether-media-embeds#11`, `UAMS-Web/aether-map-embeds#10` and `UAMS-Web/aether-posts#267`.
