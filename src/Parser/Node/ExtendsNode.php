<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class ExtendsNode extends Node
{
    public function __construct(
        public readonly string $layout,
        int $line = 0
    ) {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "[[ extends \"" . $this->layout . "\" ]]";
    }
}
