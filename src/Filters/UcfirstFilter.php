<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;

class UcfirstFilter implements FilterInterface
{
    public function transform(mixed $value, array $args = []): mixed
    {
        return ucfirst((string)$value);
    }
}
