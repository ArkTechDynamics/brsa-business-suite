<?php

namespace App\Tenancy;

use App\Tenancy\Contracts\ProvisioningStep;
use App\Tenancy\Exceptions\ProvisioningException;
use Throwable;

/**
 * Orchestrates the creation of a tenant.
 *
 * Pipeline: create database -> register connection -> run ordered steps
 * (migrations, baseline seed, first administrator, domain record...).
 *
 * Steps must be idempotent: a failed provisioning is retried with the same
 * tenant context, and the tenant database is never dropped automatically on
 * failure (it is kept for diagnosis and manual cleanup).
 *
 * Concurrency is the caller's responsibility: run provisioning through a
 * unique queued job or under a cache lock keyed by tenant id.
 */
final class TenantProvisioner
{
    /** @var list<ProvisioningStep> */
    private array $steps = [];

    public function __construct(private readonly TenantDatabaseManager $databases)
    {
    }

    /**
     * @param iterable<ProvisioningStep> $steps
     */
    public static function fromConfig(TenantDatabaseManager $databases, iterable $steps = []): self
    {
        $provisioner = new self($databases);

        foreach ($steps as $step) {
            $provisioner->addStep($step);
        }

        return $provisioner;
    }

    public function addStep(ProvisioningStep $step): self
    {
        $this->steps[] = $step;

        return $this;
    }

    /**
     * @return list<ProvisioningStep>
     */
    public function steps(): array
    {
        return $this->steps;
    }

    /**
     * Create a new tenant context from an id/domain and provision it.
     *
     * @param array<string, mixed> $metadata
     */
    public function provisionNew(
        string $id,
        string $domain,
        TenantPlan $plan = TenantPlan::BrsaStart,
        array $metadata = [],
    ): TenantContext {
        return $this->provision(new TenantContext(
            $id,
            $domain,
            $this->databases->databaseNameFor($id),
            TenantStatus::Pending,
            $plan,
            $metadata
        ));
    }

    /**
     * Provision an existing tenant context and return it as active.
     */
    public function provision(TenantContext $tenant): TenantContext
    {
        if ($tenant->status->isTerminal()) {
            throw ProvisioningException::aborted($tenant, 'the tenant is archived.');
        }

        $this->databases->createDatabase($tenant);
        $this->databases->configure($tenant);

        $stepName = 'database';

        try {
            foreach ($this->steps as $step) {
                $stepName = $step->name();
                $step->handle($tenant);
            }
        } catch (Throwable $e) {
            $this->databases->purge($tenant);

            if ($e instanceof ProvisioningException) {
                throw $e;
            }

            throw ProvisioningException::stepFailed($tenant, $stepName, $e);
        }

        return $tenant->withStatus(TenantStatus::Active);
    }
}
