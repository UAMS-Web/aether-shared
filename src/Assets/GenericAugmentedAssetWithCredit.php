<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Assets;

use Statamic\Assets\AugmentedAsset as StatamicAugmentedAsset;
use UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetCreditText;
use UAMSWeb\Aether\Shared\Assets\Concerns\ComputesAssetIptcDigitalSourceValues;
use UAMSWeb\Aether\Shared\Assets\Contracts\ProvidesComputedCreditText;

/**
 * Default augmented wrapper for assets that need shared computed fields.
 *
 * Registered last via `AugmentedAssetHook::creditTextFallbackPipelineHook` when
 * no other `ProvidesComputedCreditText` implementation is already in use.
 */
class GenericAugmentedAssetWithCredit extends StatamicAugmentedAsset implements ProvidesComputedCreditText
{
    /**
     * Computes `credit_text` from blueprint fields.
     */
    use ComputesAssetCreditText;

    /**
     * Computes IPTC Digital Source value/schema fields from blueprint groups.
     */
    use ComputesAssetIptcDigitalSourceValues;
}
