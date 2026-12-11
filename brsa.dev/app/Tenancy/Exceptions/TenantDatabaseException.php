<?php

namespace App\Tenancy\Exceptions;

use App\Tenancy\TenantContext;
use Throwable;

/**
 * Raised when a tenant database cannot be configured, created, inspected
 * or dropped.
 */
final class TenantDatabaseException extends TenancyException
{
    public static function missingConnectionTemplate(string $connection): self
    {
        return new self(sprintf(
            'No connection template is configured for tenant connection "%s" (see config/tenancy_brsa.php).',
            $connection
        ));
    }

    public static function invalidConnectionPrefix(string $prefix): self
    {
        return new self(sprintf(
            'Invalid tenant connection prefix "%s": expected characters from [A-Za-z0-9_].',
            $prefix
        ));
    }

    public static function cannotCreate(TenantContext $tenant, Throwable $previous): self
    {
        return new self(
            sprintf('Cannot create the database for tenant "%s".', $tenant->id),
            0,
            $previous
        );
    }

    public static function cannotInspect(TenantContext $tenant, Throwable $previous): self
    {
        return new self(
            sprintf('Cannot inspect the database of tenant "%s".', $tenant->id),
            0,
            $previous
        );
    }

    public static function cannotDrop(TenantContext $tenant, Throwable $previous): self
    {
        return new self(
            sprintf('Cannot drop the database of tenant "%s".', $tenant->id),
            0,
            $previous
        );
    }

    public static function dropNotAllowed(TenantContext $tenant): self
    {
        return new self(sprintf(
            'Dropping the database of tenant "%s" is disabled (tenancy_brsa.provisioning.allow_database_drop).',
            $tenant->id
        ));
    }

    public static function unsafeSqlToken(string $field, string $value): self
    {
        return new self(sprintf('Unsafe SQL token for "%s": "%s".', $field, $value));
    }
}
