<?php

declare(strict_types=1);

namespace Eyrie;

use Eyrie\Loader\LoaderInterface;
use Eyrie\Parser\Lexer;
use Eyrie\Parser\Parser;
use Eyrie\Compiler\Compiler;

class Engine
{
    private LoaderInterface $loader;
    private Compiler $compiler;
    private array $helpers = [];
    private array $filters = [];
    private array $globals = [];
    private string $cachePath;
    private bool $debug = false;

    private array $blocks = [];
    private array $capturedBlocks = [];
    public array $renderedBlocks = [];
    private ?string $currentLayout = null;
    private string $parentBlock = '';

    public function __construct(LoaderInterface $loader, array $options = [])
    {
        $this->loader = $loader;
        $this->compiler = new Compiler();
        $this->cachePath = $options['cache'] ?? sys_get_temp_dir() . '/eyrie_cache';
        $this->debug = $options['debug'] ?? false;
        
        if (!is_dir($this->cachePath)) {
            mkdir($this->cachePath, 0777, true);
        }
    }

    public function render(string $name, array $context = []): string
    {
        $this->blocks = []; // Reset blocks for each top-level render
        $this->capturedBlocks = [];
        $this->renderedBlocks = [];
        $this->parentBlock = '';
        $this->currentLayout = null;
        
        $current = $name;
        $chain = [];
        
        // Pass 1: Collect blocks
        while (true) {
            $cacheKey = $this->loader->getCacheKey($current);
            $cachedFile = $this->cachePath . '/' . md5($cacheKey) . '.php';
            if ($this->debug || !file_exists($cachedFile) || !$this->loader->isFresh($current, filemtime($cachedFile))) {
                $php = $this->compile($current);
                file_put_contents($cachedFile, $php);
            }
            
            if (in_array($cachedFile, $chain)) {
                throw new \RuntimeException("Circular inheritance detected: " . implode(' -> ', $chain) . " -> $cachedFile");
            }
            $chain[] = $cachedFile;
            $this->capturedBlocks = [];
            $this->currentLayout = null;
            
            // Collect blocks into $this->blocks
            $fullContext = array_merge($this->globals, $context);
            $this->evaluate($cachedFile, $fullContext);
            
            foreach ($this->capturedBlocks as $blockName => $callback) {
                if (!isset($this->blocks[$blockName])) {
                    $this->blocks[$blockName] = $callback;
                }
            }
            
            if ($this->currentLayout !== null) {
                $current = $this->currentLayout;
                continue;
            }
            break;
        }
        
        // Pass 2: Final render of the top-most layout
        $topLayoutFile = end($chain);
        $this->capturedBlocks = [];
        $this->renderedBlocks = [];
        $this->currentLayout = null;
        
        return $this->evaluate($topLayoutFile, $context);
    }

    public function doRender(string $name, array $context = []): string
    {
        // For nested renders (include, component), we want a fresh block state 
        // but perhaps they should inherit the parent blocks? 
        // Eyrie specs say components encapsulate their rendering.
        $oldBlocks = $this->blocks;
        $this->blocks = [];
        $res = $this->render($name, $context);
        $this->blocks = $oldBlocks;
        return $res;
    }

    private function compile(string $name): string
    {
        $source = $this->loader->load($name);
        $lexer = new Lexer($source);
        $parser = new Parser($lexer->tokenize());
        $ast = $parser->parse();
        return $this->compiler->compile($ast);
    }

    private function evaluate(string $file, array $context): string
    {
        ob_start();
        try {
            // Flatten context for extraction.
            $vars = array_merge($this->globals, $context);
            // Compiled expressions use ($context['var'] ?? null)
            $vars['context'] = $vars;
            $vars['engine'] = $this; // Provide $engine for closures that might need it
            
            // Templates are included in the scope of this closure, 
            // which is bound to the Engine instance.
            $result = (function ($__tpl_file, $context) {
                extract($context, EXTR_SKIP);
                return include $__tpl_file;
            })->call($this, $file, $vars);
        } catch (\Throwable $e) {
            ob_end_clean();
            throw $e;
        }

        $output = ob_get_clean();
        
        if (is_array($result) && isset($result['layout'])) {
            $this->currentLayout = $result['layout'];
        }
        
        return $output;
    }

    public function getGlobals(): array
    {
        return $this->globals;
    }

    public function escape(mixed $value): string
    {
        if ($value instanceof SafeString) {
            return (string)$value;
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function access(mixed $object, string $property): mixed
    {
        if (is_array($object)) {
            return $object[$property] ?? null;
        }

        if (is_object($object)) {
            if (isset($object->{$property})) {
                return $object->{$property};
            }
            $method = 'get' . ucfirst($property);
            if (method_exists($object, $method)) {
                return $object->$method();
            }
        }

        return null;
    }

    public function renderBlock(string $name, callable $fallback, array $context): string
    {
        $this->renderedBlocks[$name] = true;
        
        ob_start();
        $fallback();
        $fallbackContent = ob_get_clean();

        if (isset($this->blocks[$name])) {
            $callback = $this->blocks[$name];
            
            $oldParentBlock = $this->parentBlock;
            $this->parentBlock = $fallbackContent;
            
            ob_start();
            $callback($context);
            $result = ob_get_clean();
            
            $this->parentBlock = $oldParentBlock;
            
            return $result;
        }

        return $fallbackContent;
    }

    public function registerBlock(string $name, array $blockCtx, callable $callback): void
    {
        $this->capturedBlocks[$name] = function(array $context) use ($callback, $blockCtx) {
            $vars = array_merge($context, $blockCtx);
            $callback($vars);
        };
    }

    private function evaluateBlock(string $php, array $context): string
    {
        return "";
    }

    public function renderComponent(string $name, array $props): string
    {
        // For now, components are just templates with their own scope
        return $this->doRender($name, $props);
    }

    public function applyFilter(string $name, mixed $value, ...$args): mixed
    {
        if (isset($this->filters[$name])) {
            return $this->filters[$name]($value, ...$args);
        }

        // Built-in filters
        switch ($name) {
            case 'upper':
                return strtoupper((string)$value);
            case 'lower':
                return strtolower((string)$value);
            case 'raw':
                return new SafeString((string)$value);
        }

        return $value;
    }

    public function callHelper(string $name, ...$args): mixed
    {
        if (!isset($this->helpers[$name])) {
            throw new \RuntimeException(sprintf('Helper "%s" not found.', $name));
        }

        return ($this->helpers[$name])(...$args);
    }

    public function addHelper(string $name, callable $helper): void
    {
        $this->helpers[$name] = $helper;
    }

    public function addFilter(string $name, callable $filter): void
    {
        $this->filters[$name] = $filter;
    }

    public function addGlobal(string $name, mixed $value): void
    {
        $this->globals[$name] = $value;
    }

    public function getLoader(): LoaderInterface
    {
        return $this->loader;
    }

    public function isDebug(): bool
    {
        return $this->debug;
    }
}
