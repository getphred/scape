<?php

declare(strict_types=1);

namespace Eyrie\Loader;

interface LoaderInterface
{
    /**
     * Resolve a template name to its source content.
     *
     * @param string $name The dot-notated template name.
     * @return string The template source content.
     * @throws \RuntimeException If the template cannot be found.
     */
    public function load(string $name): string;

    /**
     * Check if a template exists.
     *
     * @param string $name The dot-notated template name.
     * @return bool
     */
    public function exists(string $name): bool;

    /**
     * Get the cache key for a given template.
     *
     * @param string $name The dot-notated template name.
     * @return string
     */
    public function getCacheKey(string $name): string;

    /**
     * Check if the template source has changed since the given timestamp.
     *
     * @param string $name The dot-notated template name.
     * @param int $timestamp The last compilation timestamp.
     * @return bool
     */
    public function isFresh(string $name, int $timestamp): bool;
}
