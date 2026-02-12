<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class ForeachNode
 *
 * Represents a {( foreach )} loop.
 *
 * @package Scape\Parser\Node
 */
class ForeachNode extends Node
{
    /**
     * @param string $collection The collection being iterated.
     * @param string $valueVar   The variable name for the value.
     * @param string|null $keyVar The optional variable name for the key.
     * @param Node[] $body       The AST nodes inside the loop.
     * @param Node[] $first      Nodes inside {( first )}.
     * @param Node[] $inner      Nodes inside {( inner )}.
     * @param Node[] $last       Nodes inside {( last )}.
     * @param int $line
     */
    public function __construct(
        public readonly string $collection,
        public readonly string $valueVar,
        public readonly ?string $keyVar,
        public readonly array $body,
        int $line,
        public readonly array $first = [],
        public readonly array $inner = [],
        public readonly array $last = []
    ) {
        parent::__construct($line);
    }
}
