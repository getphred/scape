<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class ForeachNode extends Node
{
    public function __construct(
        public readonly string $items,
        public readonly string $item,
        public readonly array $body,
        int $line = 0
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "<( foreach " . $this->item . " in " . $this->items . " )>";
    }
}
