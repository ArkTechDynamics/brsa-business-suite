<?php

namespace App\Tenancy\Exceptions;

use App\Tenancy\TenantContext;

/**
 * Raised when a tenant is known but cannot serve requests (suspended,
 * pending, archived...). The tenant is kept on the exception so the future
 * middleware can render a maintenance/billing page.
 */
final class TenantSuspendedException extends TenancyException
{
    public function __construct(public readonly TenantContext $tenant)
    {
        parent::__construct(sprintf(
            'Tenant "%s" cannot serve requests (status: %s).',
            $tenant->id,
            $tenant->status->value
        ));
    }

    public static function for(TenantContext $tenant): self
    {
        return new self($tenant);
    }

    public function statusCode(): int
    {
        return 403;
    }
}
