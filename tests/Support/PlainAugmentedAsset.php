<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Tests\Support;

use Statamic\Assets\AugmentedAsset as StatamicAugmentedAsset;

/**
 * A container-specific augmented asset that is not credit-aware.
 */
class PlainAugmentedAsset extends StatamicAugmentedAsset {}
