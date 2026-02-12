<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class BlockNode
 *
 * Represents an inheritance block {[ block 'name' ]}.
 *
 * @package Scape\Parser\Node
 */
class BlockNode extends Node
{
    /**
     * @param string $name
     * @param Node[] $body
     * @param int $line
     * @param bool $isLayoutOnly Whether this block was defined in a layout (placeholder)
     */
    public function __construct(
        public readonly string $name,
        public readonly array $body,
        int $line,
        public readonly bool $isLayoutOnly = false
    ) {
        parent::__construct($line);
    }
}
