By the end of this page you will have confirmed that Aether Shared is installed in a Statamic install and loaded by it. Loading is the whole result here; the shared fieldsets and classes it provides are listed in the [Reference](Reference.md).

It assumes the package is installed (see [Installation (README)](https://github.com/UAMS-Web/aether-shared#installation)) in a Statamic 6 install, and that the commands run from that install's root.

## 1. Check that Laravel discovered the package

```bash
php artisan package:discover
```

The output lists `uams-web/aether-shared` among the discovered packages. Discovery is how the package's service provider is registered, through `extra.laravel.providers` in its `composer.json`.

## 2. Check that Statamic sees the add-on

```bash
php artisan tinker --execute='echo \Statamic\Facades\Addon::all()->map->package()->implode(",");'
```

The printed list includes `uams-web/aether-shared`.

## 3. Check the Control Panel

Sign in to the Control Panel as a super user and open `/cp/addons`. The page lists Aether Shared with the installed version.

**Note:** the package has no settings, and its one template tag prints nothing until a template calls it. The Control Panel's Fieldsets screen also lists its shared fieldsets, and their fields reach a form only through a blueprint that imports them.

## Go further

- [Task guide](Task-guide.md): depend on the package from another add-on.
- [Reference](Reference.md): what the package registers today.
- [Troubleshooting](Troubleshooting.md): the package does not appear.
