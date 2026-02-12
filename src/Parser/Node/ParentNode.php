<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class ParentNode
 *
 * Represents a {[ parent ]} tag.
 *
 * @package Scape\Parser\Node
 */
class ParentNode extends Node
{
    public function __construct(int $line)
    {
        parent::__construct($line);
    }
}
