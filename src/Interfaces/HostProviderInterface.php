<?php

declare(strict_types=1);

namespace Scape\Interfaces;

/**
 * Interface HostProviderInterface
 *
 * Defines the contract for registering custom providers to handle calls in the 'host' namespace.
 *
 * @package Scape\Interfaces
 */
interface HostProviderInterface
{
    /**
     * Checks if the host provider can handle the given name.
     *
     * @param string $name The name of the property or method being queried.
     *
     * @return bool True if the provider can handle the call; otherwise false.
     */
    public function has(string $name): bool;

    /**
     * Invokes the host provider for the given name.
     *
     * @param string $name The name of the property or method being called.
     * @param array  $args Optional arguments for the call.
     *
     * @return mixed The resolved value.
     */
    public function call(string $name, array $args = []): mixed;
}
