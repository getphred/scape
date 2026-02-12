<?php

declare(strict_types=1);

namespace Scape;

/**
 * Class Config
 *
 * Handles Scape configuration, merging defaults, environment variables, and programmatic overrides.
 *
 * @package Scape
 */
class Config
{
    private string $mode;
    private string $templatesDir;
    private string $layoutsDir;
    private string $partialsDir;
    private string $filtersDir;
    private string $cacheDir;

    /**
     * Config constructor.
     *
     * @param array $overrides Programmatic configuration overrides.
     */
    public function __construct(array $overrides = [])
    {
        $this->mode = $overrides['mode'] ?? (getenv('SCAPE_MODE') ?: 'production');
        $this->templatesDir = $overrides['templates_dir'] ?? (getenv('SCAPE_TEMPLATES_DIR') ?: './templates');
        $this->layoutsDir = $overrides['layouts_dir'] ?? (getenv('SCAPE_LAYOUTS_DIR') ?: './templates/layouts');
        $this->partialsDir = $overrides['partials_dir'] ?? (getenv('SCAPE_PARTIALS_DIR') ?: './templates/partials');
        $this->filtersDir = $overrides['filters_dir'] ?? (getenv('SCAPE_FILTERS_DIR') ?: './filters');
        $this->cacheDir = $overrides['cache_dir'] ?? (getenv('SCAPE_CACHE_DIR') ?: './.scape/cache');
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    public function getTemplatesDir(): string
    {
        return $this->templatesDir;
    }

    public function getLayoutsDir(): string
    {
        return $this->layoutsDir;
    }

    public function getPartialsDir(): string
    {
        return $this->partialsDir;
    }

    public function getFiltersDir(): string
    {
        return $this->filtersDir;
    }

    public function getCacheDir(): string
    {
        return $this->cacheDir;
    }

    public function isDebug(): bool
    {
        return $this->mode === 'debug';
    }
}
