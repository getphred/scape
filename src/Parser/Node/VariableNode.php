<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class VariableNode
 *
 * Represents variable interpolation ({{ var }} or {{{ var }}}).
 *
 * @package Scape\Parser\Node
 */
class VariableNode extends Node
{
    /**
     * @param string $expression The full expression.
     * @param string $path       The variable path (before first pipe).
     * @param array  $filters    List of filters and their arguments.
     * @param bool   $isRaw      Whether it's raw interpolation.
     * @param int    $line
     */
    public function __construct(
        public readonly string $expression,
        public readonly string $path,
        public readonly array $filters,
        public readonly bool $isRaw,
        int $line
    ) {
        parent::__construct($line);
    }
}
