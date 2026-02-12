<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class FloatFilter
 *
 * Formats a numeric value as a string with a fixed number of decimal places.
 *
 * @package Scape\Filters
 */
class FloatFilter implements FilterInterface
{
    /**
     * @param mixed $value The numeric value to format.
     * @param array $args  [0 => int $precision]
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        $precision = isset($args[0]) ? (int)$args[0] : 2;

        if (!is_numeric($value)) {
            return $value;
        }

        return number_format((float)$value, $precision, '.', ',');
    }
}
