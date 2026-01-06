<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

abstract class Node
{
    public function __construct(public readonly int $line)
    {
    }

    abstract public function __toString(): string;
}
