<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;
use NumberFormatter;

/**
 * Class CurrencyFilter
 *
 * Converts a numeric value into a formatted currency string.
 *
 * @package Scape\Filters
 */
class CurrencyFilter implements FilterInterface
{
    /**
     * @param mixed $value The numeric value to format.
     * @param array $args  [0 => string $currencyCode] (e.g., 'USD', 'EUR').
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        $currencyCode = $args[0] ?? 'USD';
        
        // Ensure value is numeric
        if (!is_numeric($value)) {
            return $value;
        }

        $formatter = new NumberFormatter('en_US', NumberFormatter::CURRENCY);
        return $formatter->formatCurrency((float)$value, (string)$currencyCode);
    }
}
