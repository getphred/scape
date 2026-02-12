<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class TruncateFilter
 *
 * Truncates a string to a specified length.
 *
 * @package Scape\Filters
 */
class TruncateFilter implements FilterInterface
{
    /**
     * @param mixed $value The string to truncate.
     * @param array $args  [0 => int $length, 1 => string $suffix]
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        $length = (int)($args[0] ?? 100);
        $suffix = $args[1] ?? '...';
        $str = (string)$value;

        if (mb_strlen($str) <= $length) {
            return $str;
        }

        return mb_substr($str, 0, $length) . $suffix;
    }
}
