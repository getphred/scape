<?php

declare(strict_types=1);

namespace Scape\Parser;

/**
 * Class Token
 *
 * Represents a single token identified in a Scape template.
 *
 * @package Scape\Parser
 */
class Token
{
    /**
     * Token constructor.
     *
     * @param TokenType $type  The type of the token.
     * @param string    $value The raw value of the token.
     * @param int       $line  The line number where the token was found.
     */
    public function __construct(
        public readonly TokenType $type,
        public readonly string $value,
        public readonly int $line
    ) {
    }
}
