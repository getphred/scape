<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class IfNode extends Node
{
    public function __construct(
        public readonly string $condition,
        public readonly array $body,
        public readonly array $elseifs = [],
        public readonly ?array $else = null,
        int $line = 0
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "<( if " . $this->condition . " )>";
    }
}
