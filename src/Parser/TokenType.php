<?php

declare(strict_types=1);

namespace Scape\Parser;

/**
 * Enum TokenType
 *
 * Defines the types of tokens identified by the Lexer.
 *
 * @package Scape\Parser
 */
enum TokenType: string
{
    case TEXT = 'TEXT';
    case INTERPOLATION_START = 'INTERPOLATION_START'; // {{
    case INTERPOLATION_END = 'INTERPOLATION_END';     // }}
    case RAW_START = 'RAW_START';                     // {{{
    case RAW_END = 'RAW_END';                         // }}}
    case LOGIC_START = 'LOGIC_START';                 // {(
    case LOGIC_END = 'LOGIC_END';                     // )}
    case BLOCK_START = 'BLOCK_START';                 // {[
    case BLOCK_END = 'BLOCK_END';                     // ]}
    case EOF = 'EOF';
}
