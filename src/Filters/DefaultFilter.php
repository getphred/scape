<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class DefaultFilter
 *
 * Provides a fallback value if the input is empty.
 *
 * @package Scape\Filters
 */
class DefaultFilter implements FilterInterface
{
    /**
     * @param mixed $value The value to check.
     * @param array $args  [0 => mixed $default]
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        $default = $args[0] ?? '';

        if ($value === null || $value === '' || (is_array($value) && empty($value))) {
            return $default;
        }

        return $value;
    }
}
