<?php

namespace App\Tenancy\Exceptions;

/**
 * Raised when code requires a tenant but none was resolved for the request.
 */
final class TenantNotResolvedException extends TenancyException
{
    public static function forHost(string $host): self
    {
        return new self(sprintf('No tenant is associated with host "%s".', $host));
    }

    public static function forCurrentContext(): self
    {
        return new self('No tenant is currently initialized.');
    }

    public function statusCode(): int
    {
        return 404;
    }
}
