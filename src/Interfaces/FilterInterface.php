<?php

declare(strict_types=1);

namespace Scape\Interfaces;

/**
 * Interface FilterInterface
 *
 * Defines the contract for all Scape filters.
 *
 * @package Scape\Interfaces
 */
interface FilterInterface
{
    /**
     * Transforms the given value using the provided arguments.
     *
     * @param mixed $value The value to be transformed.
     * @param array $args  An array of optional arguments for the filter.
     *
     * @return mixed The transformed value.
     */
    public function transform(mixed $value, array $args = []): mixed;
}
