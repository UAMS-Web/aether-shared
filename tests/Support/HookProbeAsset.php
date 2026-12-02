<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Tests\Support;

use Statamic\Assets\Asset as StatamicAsset;

/**
 * A concrete asset class of this suite's own. Statamic keys hooks by `static::class`, so
 * registering on it leaves every other asset class unhooked.
 */
class HookProbeAsset extends StatamicAsset {}
