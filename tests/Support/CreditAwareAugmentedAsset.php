<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Tests\Support;

use Statamic\Assets\AugmentedAsset as StatamicAugmentedAsset;
use UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetCreditText;
use UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetIptcDigitalSourceValues;
use UAMSWeb\Aether\Shared\Assets\Contracts\ProvidesComputedCreditText;

/**
 * A container-specific augmented asset that is credit-aware, standing in for the class
 * a consumer package registers for its own container.
 */
class CreditAwareAugmentedAsset extends StatamicAugmentedAsset implements ProvidesComputedCreditText
{
    use ComputesAssetCreditText;
    use ComputesAssetIptcDigitalSourceValues;
}
