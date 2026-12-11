<?php

namespace App\Tenancy\Exceptions;

/**
 * Raised when a tenant id, database name or domain is not safe to use.
 *
 * Values coming from a request or from the central database are never
 * interpolated into SQL or file paths without passing these checks.
 */
final class InvalidTenantIdentifierException extends TenancyException
{
    public static function forTenantId(string $id): self
    {
        return new self(sprintf(
            'Invalid tenant id "%s": expected 1-63 lowercase letters, digits or dashes (no leading/trailing dash).',
            $id
        ));
    }

    public static function forDatabaseName(string $name): self
    {
        return new self(sprintf(
            'Invalid tenant database name "%s": expected 1-64 characters from [A-Za-z0-9_].',
            $name
        ));
    }

    public static function forDomain(string $domain): self
    {
        return new self(sprintf('Invalid tenant domain "%s".', $domain));
    }

    public function statusCode(): int
    {
        return 422;
    }
}
