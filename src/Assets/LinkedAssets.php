<?php

declare(strict_types=1);

namespace UAMSWeb\Aether\Shared\Assets;

use Statamic\View\Antlers\Language\Runtime\GlobalRuntimeState;

/**
 * The asset addresses already linked in the response being built.
 *
 * The container keeps one instance per request or queued job. Within it, addresses
 * are kept under Statamic's view environment id, which changes after each response,
 * so a process that builds several responses links a file again in each of them.
 */
final class LinkedAssets
{
    /**
     * The linked addresses, by view environment id.
     *
     * @var array<string, list<string>>
     */
    private array $linked = [];

    /**
     * Record an address as linked.
     *
     * @param  string  $address  The address the link points at
     * @return bool True the first time the address is seen in this response
     */
    public function add(string $address): bool
    {
        $environment = GlobalRuntimeState::$environmentId;

        // Report an address seen before without changing anything
        if (in_array($address, $this->linked[$environment] ?? [], true)) {
            return false;
        }

        $this->linked[$environment][] = $address;

        return true;
    }
}
