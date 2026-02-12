<?php

declare(strict_types=1);

namespace Scape\Interpreter;

use Scape\Config;
use Scape\Engine;
use Scape\Exceptions\PropertyNotFoundException;

/**
 * Class ValueResolver
 *
 * Handles resolving variable paths (dot-notation and bracket-notation) against a data context.
 *
 * @package Scape\Interpreter
 */
class ValueResolver
{
    public function __construct(
        private readonly Config $config,
        private readonly ?Engine $engine = null
    ) {
    }

    public function resolve(string $expression, array $context): mixed
    {
        if (empty($expression)) {
            return null;
        }

        // Split expression by pipe symbol, respecting quotes
        $parts = $this->splitByPipe($expression);
        $path = trim(array_shift($parts));

        $value = $this->resolvePath($path, $context);

        foreach ($parts as $filterExpression) {
            $value = $this->applyFilter($value, $filterExpression, $context);
        }

        return $value;
    }

    /**
     * Splits a string by pipes, but only if they are not inside quotes.
     *
     * @param string $expression
     * @return array
     */
    private function splitByPipe(string $expression): array
    {
        $parts = [];
        $currentPart = '';
        $inQuote = false;
        $quoteChar = '';
        $length = strlen($expression);

        for ($i = 0; $i < $length; $i++) {
            $char = $expression[$i];
            if (($char === "'" || $char === '"') && ($i === 0 || $expression[$i - 1] !== '\\')) {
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

        return $parts;
    }

    /**
     * Applies a filter to a value.
     *
     * @param mixed  $value
     * @param string $filterExpression
     * @param array  $context
     * @return mixed
     */
    private function applyFilter(mixed $value, string $filterExpression, array $context): mixed
    {
        $filterExpression = trim($filterExpression);
        if ($filterExpression === '') {
            return $value;
        }

        if (preg_match('/^([\w:]+)(?:\((.*)\))?$/', $filterExpression, $matches)) {
            $filterName = $matches[1];
            
            // Special case for 'raw' filter which is handled by VariableNode
            if ($filterName === 'raw') {
                return $value;
            }

            $argsString = $matches[2] ?? '';
            $args = [];

            if ($argsString !== '') {
                preg_match_all('/\'(?:\\\\\'|[^\'])*\'|"(?:\\\\"|[^"])*"|[^,]+/', $argsString, $argMatches);
                foreach ($argMatches[0] as $match) {
                    $match = trim($match);
                    if (str_starts_with($match, ',')) {
                        $match = ltrim(substr($match, 1));
                    }
                    if (str_ends_with($match, ',')) {
                        $match = rtrim(substr($match, 0, -1));
                    }
                    $match = trim($match);
                    if ($match !== '') {
                        // Resolve argument
                        if ((str_starts_with($match, "'") && str_ends_with($match, "'")) ||
                            (str_starts_with($match, '"') && str_ends_with($match, '"'))) {
                            $args[] = substr($match, 1, -1);
                        } elseif (is_numeric($match)) {
                            $args[] = $match + 0;
                        } else {
                            $args[] = $this->resolve($match, $context);
                        }
                    }
                }
            }

            if ($this->engine !== null) {
                try {
                    $filter = $this->engine->getFilter($filterName);
                    return $filter->transform($value, $args);
                } catch (\Scape\Exceptions\FilterNotFoundException) {
                    // Fallback or ignore if filter not found? 
                    // Usually Engine::getFilter throws, but maybe we should fail silently in production?
                    // For now, let it throw to maintain Excellence.
                    throw new \Scape\Exceptions\FilterNotFoundException("Filter '{$filterName}' not found.");
                }
            }
        }

        return $value;
    }

    /**
     * Resolves a path against the given context.
     *
     * @param string $path    The path to resolve (e.g., 'user.name' or 'items[0]').
     * @param array  $context The data context.
     *
     * @return mixed The resolved value.
     */
    private function resolvePath(string $path, array $context): mixed
    {
        if (empty($path)) {
            return null;
        }

        // Handle special host namespace
        if (str_starts_with($path, 'host.')) {
            if ($this->engine === null) {
                return null;
            }

            $provider = $this->engine->getHostProvider();
            if ($provider === null) {
                return null;
            }

            $expression = substr($path, 5); // remove 'host.'
            
            // Handle method-like call: host.translate('key')
            if (preg_match('/^(\w+)\((.*)\)$/', $expression, $matches)) {
                $method = $matches[1];
                $argsString = $matches[2];
                $args = [];
                if ($argsString !== '') {
                    // Simple argument parsing for now
                    $rawArgs = array_map('trim', explode(',', $argsString));
                    foreach ($rawArgs as $arg) {
                        if ((str_starts_with($arg, "'") && str_ends_with($arg, "'")) ||
                            (str_starts_with($arg, '"') && str_ends_with($arg, '"'))) {
                            $args[] = substr($arg, 1, -1);
                        } elseif (is_numeric($arg)) {
                            $args[] = $arg + 0;
                        } else {
                            $args[] = $this->resolve($arg, $context);
                        }
                    }
                }
                
                if ($provider->has($method)) {
                    return $provider->call($method, $args);
                }
            }

            // Handle property-like access: host.version
            if ($provider->has($expression)) {
                return $provider->call($expression);
            }

            return null;
        }

        // Split path into parts, preserving bracket content
        $parts = $this->parsePath($path);
        $current = $context;

        foreach ($parts as $part) {
            if ($this->isBracket($part)) {
                $key = $this->extractBracketKey($part, $context);
                if ($this->hasKey($current, $key)) {
                    $current = $this->getValue($current, $key);
                } else {
                    return $this->handleMissing($path, $key);
                }
            } else {
                if ($this->hasKey($current, $part)) {
                    $current = $this->getValue($current, $part);
                } else {
                    return $this->handleMissing($path, $part);
                }
            }
        }

        return $current;
    }

    private function parsePath(string $path): array
    {
        // Simple regex to split by dot or bracket
        // e.g. user.items[0]['title'] -> ['user', 'items', '[0]', "['title']"]
        preg_match_all('/[^.\[\]]+|\[[^\]]+\]/', $path, $matches);
        return $matches[0];
    }

    private function isBracket(string $part): bool
    {
        return str_starts_with($part, '[');
    }

    private function extractBracketKey(string $part, array $context): string|int
    {
        $inner = trim($part, '[]');
        
        // Check if it's a string literal 'key' or "key"
        if ((str_starts_with($inner, "'") && str_ends_with($inner, "'")) ||
            (str_starts_with($inner, '"') && str_ends_with($inner, '"'))) {
            return substr($inner, 1, -1);
        }

        // Check if it's numeric
        if (is_numeric($inner)) {
            return (int)$inner;
        }

        // Otherwise it's a variable reference inside brackets (e.g. items[index])
        // Recursively resolve it
        return (string)$this->resolve($inner, $context);
    }

    private function hasKey(mixed $container, string|int $key): bool
    {
        if (is_array($container)) {
            return array_key_exists($key, $container);
        }

        if (is_object($container)) {
            return property_exists($container, (string)$key) || isset($container->{$key});
        }

        return false;
    }

    private function getValue(mixed $container, string|int $key): mixed
    {
        if (is_array($container)) {
            return $container[$key];
        }

        if (is_object($container)) {
            return $container->{$key};
        }

        return null;
    }

    private function handleMissing(string $fullPath, string|int $key): mixed
    {
        if ($this->config->isDebug()) {
            throw new PropertyNotFoundException("Property '{$key}' not found in path '{$fullPath}'.");
        }

        return null;
    }
}
