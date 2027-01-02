One entry per symptom, as you meet it: the behavior, its cause, and the fix.

- [Composer cannot find the package](#composer-cannot-find-the-package)
- [The package is missing from the Control Panel](#the-package-is-missing-from-the-control-panel)
- [Fixed](#fixed)

## Composer cannot find the package

`composer require uams-web/aether-shared` stops instead of adding the package. The package is on [Packagist](https://packagist.org/packages/uams-web/aether-shared), so the cause is in the project, and Composer's message tells which one it is.

| Message contains | Cause | Fix |
| --- | --- | --- |
| "Could not find a matching version of package" | The project turns Packagist off (`"packagist.org": false` under `repositories` in `composer.json`), and its own repository does not hold the package. | Remove that entry, or add the package to the repository the project uses. |
| "but it does not match the constraint" | The constraint asks for a version that is not released. | Choose a version from the [releases](https://github.com/UAMS-Web/aether-shared/releases). |
| "has requirements incompatible with your PHP version" | The PHP that runs Composer, or `config.platform.php` in `composer.json`, is older than 8.4. | Run Composer with PHP 8.4 or later, and raise `config.platform.php` where the project sets it. |
| "has higher repository priority", or "supplied for the path ... repository does not exist" | The project still has a `repositories` entry for a local checkout, from before the package was on Packagist. Composer reads that entry first. | Remove the entry, then require the package again. |

## The package is missing from the Control Panel

The install requires the package, but `/cp/addons` does not list it.

**Cause:** the package was installed but its service provider was never registered, usually because package discovery did not run after the install.

**Fix:** run `php artisan package:discover`, confirm `uams-web/aether-shared` appears in its output, and reload the Control Panel. If the package is missing from that output, check that Composer installed it (`composer show uams-web/aether-shared`). The [walkthrough](Walkthrough.md) lists the checks in order.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted. None so far.
