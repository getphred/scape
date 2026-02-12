<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class ExtendsNode
 *
 * Represents an {[ extends 'path' ]} tag.
 *
 * @package Scape\Parser\Node
 */
class ExtendsNode extends Node
{
    public function __construct(
        public readonly string $path,
        int $line
    ) {
        parent::__construct($line);
    }
}
