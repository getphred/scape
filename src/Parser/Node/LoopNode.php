<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class LoopNode extends Node
{
    public function __construct(
        public readonly string $from,
        public readonly string $to,
        public readonly array $body,
        int $line = 0
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "<( loop from " . $this->from . " to " . $this->to . " )>";
    }
}
