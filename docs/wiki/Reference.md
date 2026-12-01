Written against v0.1.0.

What the package registers today. It has no settings, tags, commands or permissions.

| Item | Value | Effect |
| --- | --- | --- |
| Package name | `uams-web/aether-shared` | The name Composer requires. |
| Namespace | `UAMSWeb\Aether\Shared`, mapped to `src/` | Where shared classes will live. |
| Service provider | `UAMSWeb\Aether\Shared\ServiceProvider` | Registered by discovery through `extra.laravel.providers`. It registers the Control Panel build and nothing else. |
| Control Panel build | `resources/js/cp.js` and `resources/css/cp.css`, built into `resources/dist` | Loaded in the Control Panel. The built files are committed, because a Composer install does not run npm. |

## Configuration

The package merges `config/aether-shared.php` into the application's configuration under the handle `aether-shared`. The file returns an empty array, so there is nothing to set. To copy it into the application's `config/` directory anyway:

```bash
php artisan vendor:publish --tag=aether-shared-config
```

Each setting a later release adds will be listed on this page with its values, default and effect.
