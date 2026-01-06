<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class ComponentNode extends Node
{
    public function __construct(
        public readonly string $name,
        public readonly array $props = [],
        int $line = 0
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "<@ " . $this->name . " />";
    }
}
