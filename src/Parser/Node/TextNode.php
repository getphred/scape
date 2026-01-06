<?php

declare(strict_types=1);

namespace Eyrie\Parser\Node;

class TextNode extends Node
{
    public function __construct(public readonly string $content, int $line)
    {
        parent::__construct($line);
    }

    public function __toString(): string
    {
        return $this->content;
    }
}
