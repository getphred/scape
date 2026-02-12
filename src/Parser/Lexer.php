<?php

declare(strict_types=1);

namespace Scape\Parser;

/**
 * Class Lexer
 *
 * Tokenizes a Scape template string into a stream of Tokens.
 *
 * @package Scape\Parser
 */
class Lexer
{
    private const TAG_MAP = [
        '{{{' => TokenType::RAW_START,
        '}}}' => TokenType::RAW_END,
        '{{'  => TokenType::INTERPOLATION_START,
        '}}'  => TokenType::INTERPOLATION_END,
        '{('  => TokenType::LOGIC_START,
        ')}'  => TokenType::LOGIC_END,
        '{['  => TokenType::BLOCK_START,
        ']}'  => TokenType::BLOCK_END,
    ];

    private string $input;
    private int $position = 0;
    private int $line = 1;
    private int $length;

    /**
     * Lexer constructor.
     *
     * @param string $input The template string to tokenize.
     */
    public function __construct(string $input)
    {
        $this->input = $input;
        $this->length = strlen($input);
    }

    /**
     * Tokenizes the input string.
     *
     * @return Token[]
     */
    public function tokenize(): array
    {
        $tokens = [];

        while ($this->position < $this->length) {
            $char = $this->input[$this->position];

            if ($char === '{' && $this->peek(1) !== '') {
                $tokens = array_merge($tokens, $this->tokenizeTag());
            } else {
                $tokens[] = $this->tokenizeText();
            }
        }

        $tokens[] = new Token(TokenType::EOF, '', $this->line);

        return $tokens;
    }

    /**
     * Tokenizes a tag and its contents.
     *
     * @return Token[]
     */
    private function tokenizeTag(): array
    {
        $tagType = null;
        $startTag = '';

        // Check for 3-char tags first ({{{)
        $triple = substr($this->input, $this->position, 3);
        if ($triple === '{{{') {
            $startTag = $triple;
            $tagType = TokenType::RAW_START;
        } else {
            // Check for 2-char tags
            $double = substr($this->input, $this->position, 2);
            if (isset(self::TAG_MAP[$double])) {
                $startTag = $double;
                $tagType = self::TAG_MAP[$double];
            }
        }

        if ($tagType === null) {
            return [$this->tokenizeText()];
        }

        $tokens = [];
        $tokens[] = new Token($tagType, $startTag, $this->line);
        $this->position += strlen($startTag);

        // Find the matching end tag
        $endTag = match($tagType) {
            TokenType::RAW_START           => '}}}',
            TokenType::INTERPOLATION_START => '}}',
            TokenType::LOGIC_START         => ')}',
            TokenType::BLOCK_START         => ']}',
            default                        => '',
        };

        $endPos = strpos($this->input, $endTag, $this->position);
        
        if ($endPos === false) {
            // Malformed tag, treat as text (though in a real engine we might throw a SyntaxException)
            // For now, we'll just consume until EOF
            $content = substr($this->input, $this->position);
            $tokens[] = new Token(TokenType::TEXT, $content, $this->line);
            $this->updateLineCount($content);
            $this->position = $this->length;
            return $tokens;
        }

        $content = substr($this->input, $this->position, $endPos - $this->position);
        $tokens[] = new Token(TokenType::TEXT, $content, $this->line);
        $this->updateLineCount($content);
        $this->position = $endPos;

        $tokens[] = new Token(self::TAG_MAP[$endTag], $endTag, $this->line);
        $this->position += strlen($endTag);

        // Special Rule: Logic and Block tags consume one trailing newline
        if ($tagType === TokenType::LOGIC_START || $tagType === TokenType::BLOCK_START) {
            if ($this->peek() === "\r") {
                $this->position++;
                if ($this->peek() === "\n") {
                    $this->position++;
                }
                $this->line++;
            } elseif ($this->peek() === "\n") {
                $this->position++;
                $this->line++;
            }
        }

        return $tokens;
    }

    /**
     * Tokenizes a block of plain text.
     *
     * @return Token
     */
    private function tokenizeText(): Token
    {
        $nextTagPos = strpos($this->input, '{', $this->position);

        if ($nextTagPos === false) {
            $content = substr($this->input, $this->position);
            $this->position = $this->length;
        } else {
            // Peek to see if it's a real tag or just a stray '{'
            $peek = substr($this->input, $nextTagPos, 2);
            if (isset(self::TAG_MAP[$peek]) || substr($this->input, $nextTagPos, 3) === '{{{') {
                $content = substr($this->input, $this->position, $nextTagPos - $this->position);
                $this->position = $nextTagPos;
            } else {
                // Not a tag, consume the '{' and continue
                $content = substr($this->input, $this->position, $nextTagPos - $this->position + 1);
                $this->position = $nextTagPos + 1;
            }
        }

        // Determine the starting line for this text token. If the text begins with a newline,
        // the visible content effectively starts on the next line; record that for better diagnostics.
        $lineForToken = $this->line;
        if ($content !== '') {
            if ($content[0] === "\n") {
                $lineForToken++;
            } elseif ($content[0] === "\r" && (strlen($content) > 1 && $content[1] === "\n")) {
                $lineForToken++;
            }
        }

        $token = new Token(TokenType::TEXT, $content, $lineForToken);
        $this->updateLineCount($content);
        return $token;
    }

    /**
     * Peeks at the character at a relative offset.
     *
     * @param int $offset
     * @return string
     */
    private function peek(int $offset = 0): string
    {
        if ($this->position + $offset >= $this->length) {
            return '';
        }
        return $this->input[$this->position + $offset];
    }

    /**
     * Updates the internal line counter based on newlines in the content.
     *
     * @param string $content
     */
    private function updateLineCount(string $content): void
    {
        $this->line += substr_count($content, "\n");
    }
}
