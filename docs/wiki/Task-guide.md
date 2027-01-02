Another Aether add-on needs a field or utility that Aether Shared will hold, and should depend on the package instead of carrying its own copy.

## Steps

1. Require the package from the add-on's repository: `composer require uams-web/aether-shared`. The package is not on Packagist yet, so first add a path repository for it, as [the development guide](https://github.com/UAMS-Web/aether-shared/blob/main/docs/DEVELOPMENT.md) shows.
2. Keep the constraint compatible with the package's floors: PHP 8.4 or later and Statamic 6.43.2 or later.
3. Import shared classes from the `UAMSWeb\Aether\Shared` namespace; the [Reference](Reference.md) lists them. The package requires `uams-web/aether-enums`, since v0.6.0 `uams-web/aether-fieldtypes`, since v0.7.0 `uams-web/aether-geography`, and since v0.16.0 `uams-web/aether-scss-importer`, so Composer installs them alongside.
4. Run the add-on's own tests with the package installed, and [check that the package loaded](Walkthrough.md) in a host install.

## Registering a container-specific augmented asset

Since v0.2.0. An add-on that gives one asset container its own augmented class, such as a news release container, registers it through `UAMSWeb\Aether\Shared\Assets\AugmentedAssetHook`:

1. Make the class extend Statamic's `AugmentedAsset`, use the `ComputesAssetCreditText` and `ComputesAssetIptcDigitalSourceValues` traits, and implement `ProvidesComputedCreditText`.
2. Register `AugmentedAssetHook::pipelineHook('<container handle>', YourClass::class)` with `AugmentedAssetHook::registerPipelineHook()`. Pass the asset classes to hook as the second argument when the application has its own subclass of the asset.
3. A class that implements `ProvidesComputedCreditText` is kept whether it registers before or after the host's credit fallback. A class that does not implement it is replaced by the fallback when the fallback runs after it.

## Linking an add-on's stylesheet once

An add-on that publishes a stylesheet for a block calls the tag in each view that needs the file:

```antlers
{{ aether_asset:css href="/vendor/aether-example/block.css" }}
```

The site needs no change: the first call on a page prints the link in place. To collect the links in the page head, add the stack to the site's layout file:

```antlers
<head>
    {{ stack:aether_assets }}
</head>
```

The tag reads the layout file to see whether the stack is there, because Statamic drops a push to a stack no layout prints. Write the stack in the layout file itself. In a partial of the layout it is not seen, and the links stay in place.

## Reference

- [Reference](Reference.md): the namespace, the shared classes and the service provider this guide refers to.
