<?php

declare(strict_types=1);

namespace Pentacore\Typefinder\Support;

use ParseError;
use Throwable;

/**
 * The text to report for a throwable. HTTP exceptions from `abort()` carry
 * no message by default, so an empty message is replaced by the exception's
 * class instead of leaving the report blank. A syntax error names the file
 * it is in, which its message does not (#360).
 */
final class ThrowableMessage
{
    public static function describe(Throwable $throwable): string
    {
        $message = trim($throwable->getMessage());

        if ($throwable instanceof ParseError) {
            return sprintf('%s in %s:%d', $message, $throwable->getFile(), $throwable->getLine());
        }

        return $message === '' ? $throwable::class.' (no message)' : $message;
    }
}
