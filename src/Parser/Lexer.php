<?php

declare(strict_types=1);

namespace Eyrie\Parser;

use Eyrie\Parser\TokenType;

class Lexer
{
    private const DELIMITERS = [
        '<<' => TokenType::OUTPUT_START,
        '>>' => TokenType::OUTPUT_END,
        '<(' => TokenType::CONTROL_START,
        ')>' => TokenType::CONTROL_END,
        '[[' => TokenType::BLOCK_START,
        ']]' => TokenType::BLOCK_END,
        '<@' => TokenType::COMPONENT_START,
        '/>' => TokenType::COMPONENT_END,
    ];

    private string $source;
    private int $cursor = 0;
    private int $line = 1;
    private ?TokenType $state = null;

    public function __construct(string $source)
    {
        $this->source = $source;
    }

    /**
     * @return Token[]
     */
    public function tokenize(): array
    {
        $tokens = [];
        $length = strlen($this->source);

        while ($this->cursor < $length) {
            if ($this->state === null) {
                $tokens[] = $this->lexText();
            } else {
                $tokens = array_merge($tokens, $this->lexExpression());
            }
        }

        $tokens[] = new Token(TokenType::EOF, '', $this->line);
        return array_filter($tokens);
    }

    private function lexText(): ?Token
    {
        $start = $this->cursor;
        $length = strlen($this->source);
        $text = '';

        while ($this->cursor < $length) {
            foreach (self::DELIMITERS as $delim => $type) {
                if (substr($this->source, $this->cursor, strlen($delim)) === $delim) {
                    if ($this->cursor > $start) {
                        return new Token(TokenType::TEXT, $text, $this->line);
                    }
                    $this->state = $type;
                    $this->cursor += strlen($delim);
                    return new Token($type, $delim, $this->line);
                }
            }

            $char = $this->source[$this->cursor];
            if ($char === "\n") {
                $this->line++;
            }
            $text .= $char;
            $this->cursor++;
        }

        return $text !== '' ? new Token(TokenType::TEXT, $text, $this->line) : null;
    }

    private function lexExpression(): array
    {
        $tokens = [];
        $length = strlen($this->source);

        while ($this->cursor < $length) {
            $this->skipWhitespace();

            // Check for end delimiters
            foreach (self::DELIMITERS as $delim => $type) {
                if ($this->isEndDelimiter($type) && substr($this->source, $this->cursor, strlen($delim)) === $delim) {
                    $tokens[] = new Token($type, $delim, $this->line);
                    $this->cursor += strlen($delim);
                    $this->state = null;
                    return $tokens;
                }
            }

            $char = $this->source[$this->cursor];

            if (ctype_alpha($char) || $char === '_') {
                $tokens[] = $this->lexIdentifier();
            } elseif (ctype_digit($char)) {
                $tokens[] = $this->lexNumber();
            } elseif ($char === '"' || $char === "'") {
                $tokens[] = $this->lexString($char);
            } elseif ($char === '|') {
                $tokens[] = new Token(TokenType::OPERATOR, '|', $this->line);
                $this->cursor++;
            } else {
                // Operators or other symbols
                $tokens[] = new Token(TokenType::OPERATOR, $char, $this->line);
                $this->cursor++;
            }
        }

        return $tokens;
    }

    private function isEndDelimiter(TokenType $type): bool
    {
        return in_array($type, [
            TokenType::OUTPUT_END,
            TokenType::CONTROL_END,
            TokenType::BLOCK_END,
            TokenType::COMPONENT_END
        ]);
    }

    private function skipWhitespace(): void
    {
        while ($this->cursor < strlen($this->source) && ctype_space($this->source[$this->cursor])) {
            if ($this->source[$this->cursor] === "\n") {
                $this->line++;
            }
            $this->cursor++;
        }
    }

    private function lexIdentifier(): Token
    {
        $start = $this->cursor;
        while ($this->cursor < strlen($this->source) && (ctype_alnum($this->source[$this->cursor]) || $this->source[$this->cursor] === '_')) {
            $this->cursor++;
        }
        return new Token(TokenType::IDENTIFIER, substr($this->source, $start, $this->cursor - $start), $this->line);
    }

    private function lexNumber(): Token
    {
        $start = $this->cursor;
        while ($this->cursor < strlen($this->source) && ctype_digit($this->source[$this->cursor])) {
            $this->cursor++;
        }
        return new Token(TokenType::NUMBER, substr($this->source, $start, $this->cursor - $start), $this->line);
    }

    private function lexString(string $quote): Token
    {
        $start = $this->cursor;
        $this->cursor++; // Skip opening quote
        while ($this->cursor < strlen($this->source) && $this->source[$this->cursor] !== $quote) {
            $this->cursor++;
        }
        $this->cursor++; // Skip closing quote
        $value = substr($this->source, $start, $this->cursor - $start);
        return new Token(TokenType::STRING, $value, $this->line);
    }
}
