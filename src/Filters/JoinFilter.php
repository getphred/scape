<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class JoinFilter
 *
 * Joins array elements with a glue string.
 *
 * @package Scape\Filters
 */
class JoinFilter implements FilterInterface
{
    /**
     * @param mixed $value The array to join.
     * @param array $args  [0 => string $glue]
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        $glue = $args[0] ?? '';

        if (is_iterable($value)) {
            $array = is_array($value) ? $value : iterator_to_array($value);
            return implode((string)$glue, $array);
        }

        return $value;
    }
}
