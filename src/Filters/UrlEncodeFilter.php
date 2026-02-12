<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class UrlEncodeFilter
 *
 * URL encodes a string.
 *
 * @package Scape\Filters
 */
class UrlEncodeFilter implements FilterInterface
{
    /**
     * @param mixed $value The string to encode.
     * @param array $args  Not used.
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        return urlencode((string)$value);
    }
}
