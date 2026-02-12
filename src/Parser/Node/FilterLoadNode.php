<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class FilterLoadNode
 *
 * Represents {( uses ... )} or {( load_filter(...) )}.
 *
 * @package Scape\Parser\Node
 */
class FilterLoadNode extends Node
{
    /**
     * @param string $path The path or namespace:library.
     * @param bool $isInternal True if 'uses', false if 'load_filter'.
     * @param int $line
     */
    public function __construct(
        public readonly string $path,
        public readonly bool $isInternal,
        int $line
    ) {
        parent::__construct($line);
    }
}
