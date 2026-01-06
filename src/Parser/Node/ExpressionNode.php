<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class ExpressionNode extends Node
{
    public function __construct(
        public readonly string $expression,
        int $line,
        public readonly array $filters = []
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "<< " . $this->expression . " >>";
    }
}
