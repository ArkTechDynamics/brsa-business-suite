<?php

namespace App\Tenancy;

use App\Tenancy\Exceptions\TenantNotResolvedException;
use App\Tenancy\Exceptions\TenantSuspendedException;
use Closure;

/**
 * Holds the tenant context of the current process, request or job.
 *
 * The manager is intentionally dependency-free (no database, no container)
 * so it can be unit tested and reused from HTTP, queue workers and console
 * commands. A stack is used so nested scopes (a queued job, an impersonation,
 * a test) restore the previous tenant when they end.
 *
 * It does NOT switch the database connection: TenantBootstrapper (HTTP) or a
 * queue job middleware does that around the manager. This separation keeps
 * context tracking testable without a database.
 */
final class TenantManager
{
    /** @var list<TenantContext> */
    private array $stack = [];

    public function current(): ?TenantContext
    {
        if ($this->stack === []) {
            return null;
        }

        return $this->stack[array_key_last($this->stack)];
    }

    public function check(): bool
    {
        return $this->stack !== [];
    }

    public function id(): ?string
    {
        return $this->current()?->id;
    }

    /**
     * Push a tenant on the stack and return it.
     */
    public function initialize(TenantContext $tenant): TenantContext
    {
        $this->stack[] = $tenant;

        return $tenant;
    }

    /**
     * Pop the current tenant and return it (null when the stack is empty).
     */
    public function end(): ?TenantContext
    {
        return array_pop($this->stack);
    }

    /**
     * Return the current tenant or fail if it is missing or not active.
     *
     * This is the check every tenant-facing controller should pass through;
     * a suspended tenant must never reach business code.
     */
    public function requireActive(): TenantContext
    {
        $tenant = $this->current();

        if ($tenant === null) {
            throw TenantNotResolvedException::forCurrentContext();
        }

        if (!$tenant->isServable()) {
            throw TenantSuspendedException::for($tenant);
        }

        return $tenant;
    }

    /**
     * Run a callback in the tenant scope and always restore the previous one.
     *
     * @template TReturn
     * @param Closure(TenantContext): TReturn $callback
     * @return TReturn
     */
    public function run(TenantContext $tenant, Closure $callback): mixed
    {
        $this->initialize($tenant);

        try {
            return $callback($tenant);
        } finally {
            $this->end();
        }
    }

    /**
     * Run a callback with no tenant, restoring the stack afterwards.
     *
     * Useful for central/landlord operations executed from a tenant request
     * (billing notifications, platform maintenance...).
     *
     * @template TReturn
     * @param Closure(): TReturn $callback
     * @return TReturn
     */
    public function withoutTenant(Closure $callback): mixed
    {
        $previous = $this->stack;
        $this->stack = [];

        try {
            return $callback();
        } finally {
            $this->stack = $previous;
        }
    }

    /**
     * Clear the whole stack (long-running workers between two jobs).
     */
    public function forget(): void
    {
        $this->stack = [];
    }
}
