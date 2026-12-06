# Aether Shared

Fields and utilities that more than one UAMS Aether Statamic add-on uses, kept in one package so each add-on depends on it instead of carrying its own copy. See [Requirements](#requirements) and [Installation](#installation). The package is tracked in [`UAMS-Web/uams-statamic#1646`](https://github.com/UAMS-Web/uams-statamic/issues/1646). It holds the tag parameter and word metrics helpers, the department hub contracts, the entry-class registry, the asset credit pipeline layer and the shared page-builder fieldsets, served under the `aether-shared` namespace; [the wiki](https://github.com/UAMS-Web/aether-shared/wiki) lists them.

It started from the [`UAMS-Web/statamic-addon-template`](https://github.com/UAMS-Web/statamic-addon-template) template repository.

## Requirements

- PHP 8.4 or later
- Statamic 6.35 or later
- `uams-web/aether-enums`, `uams-web/aether-fieldtypes` and `uams-web/aether-geography`, which Composer installs with the package

## Installation

```bash
composer require uams-web/aether-shared
```

The package is not on Packagist yet. Until it is, require it from a path repository, as [the development guide](docs/DEVELOPMENT.md) shows.

## Development

[The development guide](docs/DEVELOPMENT.md) covers developing against a host application, and [the submission checklist](docs/SUBMISSION.md) covers the Packagist and Marketplace steps. Decisions that closed are recorded in [`docs/DECISIONS.md`](docs/DECISIONS.md).

The package's namespace is `UAMSWeb\Aether\Shared`, mapped to `src/`. Run the gate with `composer ci` and the script tests with `npm run test:scripts`, after `composer install` and `npm ci`.

## License

None is declared yet. The choice waits on the general decision from UAMS legal in [`UAMS-Web/uams-statamic#261`](https://github.com/UAMS-Web/uams-statamic/issues/261).
