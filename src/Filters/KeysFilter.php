<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class KeysFilter
 *
 * Returns the keys of an associative array.
 *
 * @package Scape\Filters
 */
class KeysFilter implements FilterInterface
{
    /**
     * @param mixed $value The array/collection.
     * @param array $args  Not used.
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        if (is_iterable($value)) {
            $array = is_array($value) ? $value : iterator_to_array($value);
            return array_keys($array);
        }

        return [];
    }
}
