<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Assets\Contracts;

/**
 * Marker for augmented asset classes that expose computed `credit_text`.
 *
 * Used by
 * UAMSWeb\Aether\Shared\Assets\AugmentedAssetHook::creditTextFallbackPipelineHook
 * so the fallback hook does not replace container-specific augmented instances
 * that already include credit resolution.
 */
interface ProvidesComputedCreditText {}
