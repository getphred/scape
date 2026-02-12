<?php

declare(strict_types=1);

namespace Scape\Filters;

use Scape\Interfaces\FilterInterface;
use DateTime;
use Exception;

/**
 * Class DateFilter
 *
 * Formats a timestamp or date string.
 *
 * @package Scape\Filters
 */
class DateFilter implements FilterInterface
{
    /**
     * @param mixed $value The date value (timestamp, string, or DateTime).
     * @param array $args  [0 => string $format] (e.g., 'Y-m-d').
     * @return mixed
     */
    public function transform(mixed $value, array $args = []): mixed
    {
        $format = $args[0] ?? 'Y-m-d H:i:s';

        if ($value === null || $value === '') {
            return $value;
        }

        try {
            if (is_numeric($value)) {
                $date = new DateTime();
                $date->setTimestamp((int)$value);
            } elseif (is_string($value)) {
                $date = new DateTime($value);
            } elseif ($value instanceof DateTime) {
                $date = $value;
            } else {
                return $value;
            }

            return $date->format($format);
        } catch (Exception) {
            return $value;
        }
    }
}
