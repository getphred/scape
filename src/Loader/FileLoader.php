<?php

declare(strict_types=1);

namespace Eyrie\Loader;

class FileLoader implements LoaderInterface
{
    private array $paths;
    private string $extension;

    public function __construct(array $paths, string $extension = '.eyrie.php')
    {
        $this->paths = array_map(fn($path) => rtrim($path, DIRECTORY_SEPARATOR), $paths);
        $this->extension = '.' . ltrim($extension, '.');
    }

    public function load(string $name): string
    {
        $path = $this->findTemplate($name);

        if ($path === null) {
            throw new \RuntimeException(sprintf('Template "%s" not found.', $name));
        }

        return file_get_contents($path);
    }

    public function exists(string $name): bool
    {
        return $this->findTemplate($name) !== null;
    }

    public function getCacheKey(string $name): string
    {
        $path = $this->findTemplate($name);

        if ($path === null) {
            throw new \RuntimeException(sprintf('Template "%s" not found.', $name));
        }

        return $path;
    }

    public function isFresh(string $name, int $timestamp): bool
    {
        $path = $this->findTemplate($name);

        if ($path === null) {
            return false;
        }

        return filemtime($path) <= $timestamp;
    }

    private function findTemplate(string $name): ?string
    {
        $relative = str_replace('.', DIRECTORY_SEPARATOR, $name) . $this->extension;

        foreach ($this->paths as $path) {
            $fullPath = $path . DIRECTORY_SEPARATOR . $relative;
            if (file_exists($fullPath)) {
                return $fullPath;
            }
        }

        return null;
    }
}
