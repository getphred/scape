<?php

declare(strict_types=1);

namespace Scape;

use Scape\Interpreter\Interpreter;
use Scape\Parser\Lexer;
use Scape\Parser\Parser;
use Scape\Exceptions\TemplateNotFoundException;
use Scape\Exceptions\FilterNotFoundException;
use Scape\Interfaces\FilterInterface;
use Scape\Interfaces\HostProviderInterface;

/**
 * Class Engine
 *
 * The primary entry point for the Scape template engine.
 *
 * @package Scape
 */
class Engine
{
    private Config $config;
    private Interpreter $interpreter;

    /** @var FilterInterface[] */
    private array $loadedFilters = [];

    /** @var HostProviderInterface|null */
    private ?HostProviderInterface $hostProvider = null;

    /**
     * Engine constructor.
     *
     * @param array|Config|null $config Optional configuration.
     */
    public function __construct(array|Config|null $config = null)
    {
        if ($config instanceof Config) {
            $this->config = $config;
        } else {
            $this->config = new Config($config ?? []);
        }

        $this->interpreter = new Interpreter($this->config, $this);
    }

    /**
     * Renders a template with the provided data.
     *
     * @param string $template The dot-notated path to the template.
     * @param array  $data     The data context for rendering.
     *
     * @return string The rendered output.
     *
     * @throws TemplateNotFoundException If the template cannot be found.
     */
    public function render(string $template, array $data = []): string
    {
        try {
            $ast = $this->loadAst($template);
        } catch (TemplateNotFoundException $e) {
            return $this->handle404($template, $e);
        }

        // Check for extends
        if (!empty($ast) && $ast[0] instanceof \Scape\Parser\Node\ExtendsNode) {
            $extendsNode = array_shift($ast);
            $layoutPath = $extendsNode->path;
            try {
                $layoutAst = $this->loadAst($layoutPath, true);
            } catch (TemplateNotFoundException $e) {
                return $this->handle404($layoutPath, $e);
            }
            
            return $this->interpreter->interpretWithLayout($layoutAst, $ast, $data);
        }

        return $this->interpreter->interpret($ast, $data);
    }

    /**
     * Handles template not found errors.
     *
     * @param string $template
     * @param TemplateNotFoundException $e
     * @return string
     * @throws TemplateNotFoundException
     */
    private function handle404(string $template, TemplateNotFoundException $e): string
    {
        $fallbackPath = rtrim($this->config->getTemplatesDir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . '404.scape.php';
        
        if (file_exists($fallbackPath)) {
            $source = file_get_contents($fallbackPath);
            $lexer = new Lexer($source);
            $tokens = $lexer->tokenize();
            $parser = new Parser($tokens);
            $ast = $parser->parse();
            return $this->interpreter->interpret($ast, ['missing_template' => $template]);
        }

        if ($this->config->isDebug()) {
            throw $e;
        }

        return "<!-- Scape: Template '{$template}' not found -->";
    }

    /**
     * Loads and parses a template into an AST.
     *
     * @param string $template
     * @param bool   $isLayout
     * @return array
     * @throws TemplateNotFoundException
     */
    private function loadAst(string $template, bool $isLayout = false): array
    {
        $filePath = $isLayout ? $this->resolveLayoutPath($template) : $this->resolveTemplatePath($template);

        if (!file_exists($filePath)) {
            throw new TemplateNotFoundException("Template '{$template}' not found at '{$filePath}'.");
        }

        $cacheDir = $this->config->getCacheDir();
        $cacheKey = md5($filePath . ($isLayout ? ':layout' : ''));
        $cachePath = rtrim($cacheDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $cacheKey . '.ast';

        if (file_exists($cachePath)) {
            $useCache = true;
            if (!$this->config->isDebug()) {
                // In production, always use cache if it exists
                $useCache = true;
            } else {
                // In debug mode, check mtime
                if (filemtime($filePath) > filemtime($cachePath)) {
                    $useCache = false;
                }
            }

            if ($useCache) {
                $cachedAst = unserialize(file_get_contents($cachePath));
                if (is_array($cachedAst)) {
                    return $cachedAst;
                }
            }
        }

        $source = file_get_contents($filePath);
        $lexer = new Lexer($source);
        $tokens = $lexer->tokenize();
        $parser = new Parser($tokens, $isLayout);
        $ast = $parser->parse();

        // Save to cache
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }
        file_put_contents($cachePath, serialize($ast));

        return $ast;
    }

    /**
     * Resolves a dot-notated template path to a file path.
     *
     * @param string $template
     * @return string
     */
    private function resolveTemplatePath(string $template): string
    {
        $path = str_replace('.', DIRECTORY_SEPARATOR, $template);
        return rtrim($this->config->getTemplatesDir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $path . '.scape.php';
    }

    /**
     * Resolves a dot-notated layout path to a file path.
     *
     * @param string $layout
     * @return string
     */
    private function resolveLayoutPath(string $layout): string
    {
        $path = str_replace('.', DIRECTORY_SEPARATOR, $layout);
        return rtrim($this->config->getLayoutsDir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $path . '.scape.php';
    }

    /**
     * Resolves a dot-notated partial path to a file path.
     *
     * @param string $partial
     * @return string
     */
    public function resolvePartialPath(string $partial): string
    {
        $path = str_replace('.', DIRECTORY_SEPARATOR, $partial);
        return rtrim($this->config->getPartialsDir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $path . '.scape.php';
    }

    /**
     * Loads a filter by its alias.
     *
     * @param string $name
     * @param FilterInterface $filter
     */
    public function registerFilter(string $name, FilterInterface $filter): void
    {
        $this->loadedFilters[$name] = $filter;
    }

    /**
     * Gets a loaded filter.
     *
     * @param string $name
     * @return FilterInterface
     * @throws FilterNotFoundException
     */
    public function getFilter(string $name): FilterInterface
    {
        if (!isset($this->loadedFilters[$name])) {
            throw new FilterNotFoundException("Filter '{$name}' is not loaded.");
        }

        return $this->loadedFilters[$name];
    }

    /**
     * Registers a host provider.
     *
     * @param HostProviderInterface $provider
     */
    public function registerHostProvider(HostProviderInterface $provider): void
    {
        $this->hostProvider = $provider;
    }

    /**
     * Gets the host provider.
     *
     * @return HostProviderInterface|null
     */
    public function getHostProvider(): ?HostProviderInterface
    {
        return $this->hostProvider;
    }

    /**
     * Internal method for Interpreter to load partial ASTs.
     *
     * @param string $partial
     * @return array
     * @throws TemplateNotFoundException
     */
    public function loadPartialAst(string $partial): array
    {
        $filePath = $this->resolvePartialPath($partial);

        if (!file_exists($filePath)) {
            throw new TemplateNotFoundException("Partial '{$partial}' not found at '{$filePath}'.");
        }

        $cacheDir = $this->config->getCacheDir();
        $cacheKey = md5($filePath . ':partial');
        $cachePath = rtrim($cacheDir, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $cacheKey . '.ast';

        if (file_exists($cachePath)) {
            $useCache = true;
            if ($this->config->isDebug()) {
                if (filemtime($filePath) > filemtime($cachePath)) {
                    $useCache = false;
                }
            }

            if ($useCache) {
                $cachedAst = unserialize(file_get_contents($cachePath));
                if (is_array($cachedAst)) {
                    return $cachedAst;
                }
            }
        }

        $source = file_get_contents($filePath);
        $lexer = new Lexer($source);
        $tokens = $lexer->tokenize();
        $parser = new Parser($tokens, false);
        $ast = $parser->parse();

        // Save to cache
        if (!is_dir($cacheDir)) {
            mkdir($cacheDir, 0777, true);
        }
        file_put_contents($cachePath, serialize($ast));

        return $ast;
    }
}
