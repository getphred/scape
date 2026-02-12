<?php

declare(strict_types=1);

namespace Scape\Parser\Node;

/**
 * Class TextNode
 *
 * Represents a block of plain text.
 *
 * @package Scape\Parser\Node
 */
class TextNode extends Node
{
    public function __construct(
        public readonly string $content,
        int $line
    ) {
        parent::__construct($line);
    }
}
