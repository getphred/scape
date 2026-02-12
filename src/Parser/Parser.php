<?php

declare(strict_types=1);

namespace Scape\Parser;

use Scape\Exceptions\SyntaxException;
use Scape\Parser\Node\BlockNode;
use Scape\Parser\Node\ExtendsNode;
use Scape\Parser\Node\FilterLoadNode;
use Scape\Parser\Node\ForeachNode;
use Scape\Parser\Node\IncludeNode;
use Scape\Parser\Node\Node;
use Scape\Parser\Node\ParentNode;
use Scape\Parser\Node\TextNode;
use Scape\Parser\Node\VariableNode;

/**
 * Class Parser
 *
 * Converts a stream of tokens into an AST.
 *
 * @package Scape\Parser
 */
class Parser
{
    /** @var Token[] */
    private array $tokens;
    private int $position = 0;
    private bool $isLayout = false;

    /**
     * @param Token[] $tokens
     * @param bool    $isLayout
     */
    public function __construct(array $tokens, bool $isLayout = false)
    {
        $this->tokens = $tokens;
        $this->isLayout = $isLayout;
    }

    /**
     * Parses the tokens into an array of AST nodes.
     *
     * @return Node[]
     * @throws SyntaxException
     */
    public function parse(): array
    {
        $nodes = [];
        while (!$this->isAtEnd()) {
            $nodes[] = $this->parseNode();
        }
        return $nodes;
    }

    /**
     * @return Node
     * @throws SyntaxException
     */
    private function parseNode(): Node
    {
        $token = $this->peek();

        return match ($token->type) {
            TokenType::TEXT => $this->parseText(),
            TokenType::INTERPOLATION_START => $this->parseVariable(false),
            TokenType::RAW_START => $this->parseVariable(true),
            TokenType::LOGIC_START => $this->parseLogic(),
            TokenType::BLOCK_START => $this->parseBlockTag(),
            default => throw new SyntaxException("Unexpected token: {$token->type->value} at line {$token->line}"),
        };
    }

    private function parseText(): TextNode
    {
        $token = $this->consume(TokenType::TEXT);
        return new TextNode($token->value, $token->line);
    }

    private function parseVariable(bool $isRaw): VariableNode
    {
        $startType = $isRaw ? TokenType::RAW_START : TokenType::INTERPOLATION_START;
        $endType = $isRaw ? TokenType::RAW_END : TokenType::INTERPOLATION_END;

        $startToken = $this->consume($startType);
        $expression = '';

        while (!$this->check($endType) && !$this->isAtEnd()) {
            $expression .= $this->advance()->value;
        }

        $this->consume($endType, "Expected closing tag for variable interpolation at line " . $startToken->line);

        $trimmedExpression = trim($expression);
        $isRawFromFilter = false;
        
        // Handle nested pipes in arguments (very basic)
        // We split by | but only if it's not inside quotes
        $parts = [];
        $currentPart = '';
        $inQuote = false;
        $quoteChar = '';
        for ($i = 0; $i < strlen($trimmedExpression); $i++) {
            $char = $trimmedExpression[$i];
            if (($char === "'" || $char === '"') && ($i === 0 || $trimmedExpression[$i-1] !== '\\')) {
                if (!$inQuote) {
                    $inQuote = true;
                    $quoteChar = $char;
                } elseif ($char === $quoteChar) {
                    $inQuote = false;
                }
            }
            if ($char === '|' && !$inQuote) {
                $parts[] = $currentPart;
                $currentPart = '';
            } else {
                $currentPart .= $char;
            }
        }
        $parts[] = $currentPart;

        $path = trim(array_shift($parts));
        $filters = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if (empty($part)) continue;
            
            if (preg_match('/^([\w:]+)(?:\((.*)\))?$/', $part, $matches)) {
                $filterName = $matches[1];
                if ($filterName === 'raw') {
                    $isRawFromFilter = true;
                    continue;
                }
                $argsString = $matches[2] ?? '';
                $args = [];
                if ($argsString !== '') {
                    // Simple comma-separated args
                    $args = [];
                    $argsString = trim($argsString);
                    if ($argsString !== '') {
                        // Improved regex to handle quoted strings with commas
                        $args = [];
                        preg_match_all('/\'(?:\\\\\'|[^\'])*\'|"(?:\\\\"|[^"])*"|[^,]+/', $argsString, $argMatches);
                        foreach ($argMatches[0] as $match) {
                            $match = trim($match);
                            // If it starts with comma, remove it
                            if (str_starts_with($match, ',')) {
                                $match = ltrim(substr($match, 1));
                            }
                            // If it ends with comma, remove it
                            if (str_ends_with($match, ',')) {
                                $match = rtrim(substr($match, 0, -1));
                            }
                            $match = trim($match);
                            if ($match !== '') {
                                $args[] = $match;
                            }
                        }
                    }
                }
                $filters[] = [
                    'name' => $filterName,
                    'args' => $args
                ];
            }
        }

        return new VariableNode($trimmedExpression, $path, $filters, $isRaw || $isRawFromFilter, $startToken->line);
    }

    private function parseLogic(): Node
    {
        $startToken = $this->consume(TokenType::LOGIC_START);
        $content = '';
        while (!$this->check(TokenType::LOGIC_END) && !$this->isAtEnd()) {
            $content .= $this->advance()->value;
        }
        $this->consume(TokenType::LOGIC_END, "Expected ')}' at line " . $startToken->line);

        $content = trim($content);

        if (str_starts_with($content, 'foreach ')) {
            return $this->parseForeach($content, $startToken->line);
        }

        if (str_starts_with($content, 'uses ')) {
            $path = trim(substr($content, 5));
            return new FilterLoadNode($path, true, $startToken->line);
        }

        if (preg_match('/^load_filter\([\'"](.+?)[\'"]\)$/', $content, $matches)) {
            return new FilterLoadNode($matches[1], false, $startToken->line);
        }

        throw new SyntaxException("Unknown logic tag: '{( $content )}' at line {$startToken->line}");
    }

    private function parseForeach(string $content, int $line): ForeachNode
    {
        // {( foreach item in collection )}
        // {( foreach key, item in collection )}
        if (preg_match('/^foreach\s+(?:(?P<key>\w+)\s*,\s*)?(?P<value>\w+)\s+in\s+(?P<collection>.+)$/', $content, $matches)) {
            $keyVar = $matches['key'] ?: null;
            $valueVar = $matches['value'];
            $collection = $matches['collection'];

            $body = [];
            $first = [];
            $inner = [];
            $last = [];

            while (!$this->isAtEnd() && !$this->isLogicEnd('endforeach')) {
                if ($this->isLogicStart('first')) {
                    $this->consumeLogic('first');
                    $first = $this->parseUntilLogicEnd('endfirst');
                } elseif ($this->isLogicStart('inner')) {
                    $this->consumeLogic('inner');
                    $inner = $this->parseUntilLogicEnd('endinner');
                } elseif ($this->isLogicStart('last')) {
                    $this->consumeLogic('last');
                    $last = $this->parseUntilLogicEnd('endlast');
                } else {
                    $body[] = $this->parseNode();
                }
            }

            $this->consumeLogic('endforeach');

            return new ForeachNode($collection, $valueVar, $keyVar, $body, $line, $first, $inner, $last);
        }

        throw new SyntaxException("Invalid foreach syntax: '{( $content )}' at line $line");
    }

    private function parseBlockTag(): Node
    {
        $startToken = $this->consume(TokenType::BLOCK_START);
        $content = '';
        while (!$this->check(TokenType::BLOCK_END) && !$this->isAtEnd()) {
            $content .= $this->advance()->value;
        }
        $this->consume(TokenType::BLOCK_END, "Expected ']}' at line " . $startToken->line);

        $content = trim($content);

        if (preg_match('/^extends\s+[\'"](.+?)[\'"]$/', $content, $matches)) {
            return new ExtendsNode($matches[1], $startToken->line);
        }

        if (preg_match('/^block\s+[\'"](.+?)[\'"]$/', $content, $matches)) {
            $name = $matches[1];
            $body = $this->parseUntilBlockEnd('endblock');
            return new BlockNode($name, $body, $startToken->line, $this->isLayout);
        }

        if ($content === 'parent') {
            return new ParentNode($startToken->line);
        }

        if (preg_match('/^include\s+[\'"](.+?)[\'"](?:\s+with\s+(.+))?$/', $content, $matches)) {
            $path = $matches[1];
            $context = isset($matches[2]) ? trim($matches[2]) : null;
            return new IncludeNode($path, $context, $startToken->line);
        }

        if (preg_match('/^include\s+[\'"](.+?)[\'"]\s+with\s+(\[.*\])$/', $content, $matches)) {
            $path = $matches[1];
            $context = $matches[2];
            return new IncludeNode($path, $context, $startToken->line);
        }

        throw new SyntaxException("Unknown block tag: '{[ $content ]}' at line {$startToken->line}");
    }

    private function parseUntilLogicEnd(string $endTag): array
    {
        $nodes = [];
        while (!$this->isAtEnd() && !$this->isLogicEnd($endTag)) {
            $nodes[] = $this->parseNode();
        }
        $this->consumeLogic($endTag);
        return $nodes;
    }

    private function parseUntilBlockEnd(string $endTag): array
    {
        $nodes = [];
        while (!$this->isAtEnd() && !$this->isBlockEnd($endTag)) {
            $nodes[] = $this->parseNode();
        }
        $this->consumeBlock($endTag);
        return $nodes;
    }

    private function isLogicStart(string $tag): bool
    {
        if ($this->peek()->type !== TokenType::LOGIC_START) {
            return false;
        }
        $contentToken = $this->peek(1);
        return $contentToken && trim($contentToken->value) === $tag;
    }

    private function isLogicEnd(string $tag): bool
    {
        return $this->isLogicStart($tag);
    }

    private function isBlockEnd(string $tag): bool
    {
        if ($this->peek()->type !== TokenType::BLOCK_START) {
            return false;
        }
        $contentToken = $this->peek(1);
        return $contentToken && trim($contentToken->value) === $tag;
    }

    private function consumeLogic(string $tag): void
    {
        $this->consume(TokenType::LOGIC_START);
        $content = '';
        while (!$this->check(TokenType::LOGIC_END) && !$this->isAtEnd()) {
            $content .= $this->advance()->value;
        }
        if (trim($content) !== $tag) {
            throw new SyntaxException("Expected '{( $tag )}' but got '{( $content )}'");
        }
        $this->consume(TokenType::LOGIC_END);
    }

    private function consumeBlock(string $tag): void
    {
        $this->consume(TokenType::BLOCK_START);
        $content = '';
        while (!$this->check(TokenType::BLOCK_END) && !$this->isAtEnd()) {
            $content .= $this->advance()->value;
        }
        if (trim($content) !== $tag) {
            throw new SyntaxException("Expected '{[ $tag ]}' but got '{[ $content ]}'");
        }
        $this->consume(TokenType::BLOCK_END);
    }

    private function peek(int $offset = 0): Token
    {
        if ($this->position + $offset >= count($this->tokens)) {
            return new Token(TokenType::EOF, '', -1);
        }
        return $this->tokens[$this->position + $offset];
    }

    private function advance(): Token
    {
        if (!$this->isAtEnd()) {
            $this->position++;
        }
        return $this->tokens[$this->position - 1];
    }

    private function isAtEnd(): bool
    {
        return $this->peek()->type === TokenType::EOF || $this->position >= count($this->tokens);
    }

    private function check(TokenType $type): bool
    {
        if ($this->isAtEnd()) {
            return false;
        }
        return $this->peek()->type === $type;
    }

    private function consume(TokenType $type, string $message = ''): Token
    {
        if ($this->check($type)) {
            return $this->advance();
        }

        throw new SyntaxException($message ?: "Expected token $type->name but found " . $this->peek()->type->name);
    }
}
