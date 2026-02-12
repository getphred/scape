<?php

use Scape\Interfaces\FilterInterface;

return new class implements FilterInterface {
    public function transform(mixed $value, array $args = []): mixed {
        $symbol = $args[0] ?? '$';
        return $symbol . number_format((float)$value, 2);
    }
};
