<?php

namespace App\Tenancy\Contracts;

use App\Tenancy\TenantContext;

/**
 * One idempotent unit of work of the tenant provisioning pipeline.
 *
 * Steps run in registration order, after the tenant database has been created
 * and its connection configured. Any step that throws aborts the pipeline and
 * the tenant connection is purged (the database itself is kept for forensics
 * unless an operator drops it explicitly).
 */
interface ProvisioningStep
{
    /**
     * Stable name used in logs and error messages.
     */
    public function name(): string;

    /**
     * Execute the step against an already configured tenant.
     */
    public function handle(TenantContext $tenant): void;
}
