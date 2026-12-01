Written against v0.1.0.

By the end of this page you will have confirmed that Aether Shared is installed in a Statamic install and loaded by it. The package has no features yet, so loading is the whole result; each shared piece that lands adds its own page.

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

**Note:** the package ships no fields, tags or settings yet, so nothing else in the Control Panel changes.

## Go further

- [Task guide](Task-guide.md): depend on the package from another add-on.
- [Reference](Reference.md): what the package registers today.
- [Troubleshooting](Troubleshooting.md): the package does not appear.
