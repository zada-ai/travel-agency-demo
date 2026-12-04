<?php

declare(strict_types=1);

namespace App\Support\Providers\Exceptions;

use RuntimeException;

/**
 * Thrown by a provider when a requested capability (book, ticket, cancel, refund)
 * is not supported by that provider's API. Never fake the result — surface this.
 */
class UnsupportedFlowException extends RuntimeException
{
    public static function for(string $provider, string $capability): self
    {
        return new self("Provider [{$provider}] does not support the [{$capability}] flow.");
    }
}
