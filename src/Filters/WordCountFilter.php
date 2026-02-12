<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

/**
 * Class WordCountFilter
 *
 * Counts words in a string.
 *
 * @package Scape\Filters
 */
class WordCountFilter implements FilterInterface
{
    /**
     * @param mixed $value The string to count words in.
     * @param array $args  Not used.
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        return str_word_count((string)$value);
    }
}
