<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class BlockNode extends Node
{
    public function __construct(
        public readonly string $name,
        public readonly array $body,
        public readonly array $context = [],
        int $line = 0
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "[[ block " . $this->name . " ]]";
    }
}
