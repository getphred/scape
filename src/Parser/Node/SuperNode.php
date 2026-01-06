<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class SuperNode extends Node
{
    public function __construct(int $line = 0)
    {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return "[[ super ]]";
    }
}
