Written against v0.7.2.

One entry per symptom, as you meet it: the behavior, its cause, and the fix.

- [Composer cannot find the package](#composer-cannot-find-the-package)
- [The package is missing from the Control Panel](#the-package-is-missing-from-the-control-panel)
- [Fixed](#fixed)

## Composer cannot find the package

`composer require uams-web/aether-shared` reports that no matching package was found.

**Cause:** the package is not on Packagist yet, so Composer has nowhere to look it up unless a repository is configured.

**Fix:** add a path repository that points at a checkout of the package, then require it, as [the development guide](https://github.com/UAMS-Web/aether-shared/blob/main/docs/DEVELOPMENT.md) shows.

## The package is missing from the Control Panel

The install requires the package, but `/cp/addons` does not list it.

**Cause:** the package was installed but its service provider was never registered, usually because package discovery did not run after the install.

**Fix:** run `php artisan package:discover`, confirm `uams-web/aether-shared` appears in its output, and reload the Control Panel. If the package is missing from that output, check that Composer installed it (`composer show uams-web/aether-shared`). The [walkthrough](Walkthrough.md) lists the checks in order.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted. None so far.
