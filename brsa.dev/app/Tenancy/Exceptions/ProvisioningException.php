<?php

namespace App\Tenancy\Exceptions;

use App\Tenancy\TenantContext;
use Throwable;

/**
 * Raised when the provisioning pipeline of a tenant cannot complete.
 */
final class ProvisioningException extends TenancyException
{
    public static function aborted(TenantContext $tenant, string $reason): self
    {
        return new self(sprintf('Provisioning of tenant "%s" aborted: %s', $tenant->id, $reason));
    }

    public static function stepFailed(TenantContext $tenant, string $step, Throwable $previous): self
    {
        return new self(
            sprintf(
                'Provisioning step "%s" failed for tenant "%s": %s',
                $step,
                $tenant->id,
                $previous->getMessage()
            ),
            0,
            $previous
        );
    }
}
