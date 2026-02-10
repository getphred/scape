<?php

declare(strict_types=1);

namespace Scape\Exceptions;

/**
 * Class RecursionLimitException
 *
 * Thrown if partial nesting exceeds the limit (default 20).
 *
 * @package Scape\Exceptions
 */
class RecursionLimitException extends ScapeException
{
}
