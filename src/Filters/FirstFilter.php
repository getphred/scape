<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class FirstFilter
 *
 * Returns the first element of a collection.
 *
 * @package Scape\Filters
 */
class FirstFilter implements FilterInterface
{
    /**
     * @param mixed $value The collection.
     * @param array $args  Not used.
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        if (is_iterable($value)) {
            foreach ($value as $item) {
                return $item;
            }
        }

        return null;
    }
}
