<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class LastFilter
 *
 * Returns the last element of a collection.
 *
 * @package Scape\Filters
 */
class LastFilter implements FilterInterface
{
    /**
     * @param mixed $value The collection.
     * @param array $args  Not used.
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        if (is_iterable($value)) {
            $array = is_array($value) ? $value : iterator_to_array($value);
            if (empty($array)) {
                return null;
            }
            return end($array);
        }

        return null;
    }
}
