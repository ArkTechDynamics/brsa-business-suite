<?php

namespace App\Tenancy;

use App\Tenancy\Contracts\TenantResolver;
use Illuminate\Http\Request;
use Throwable;

/**
 * Glue between resolution, context and database switching for one request.
 *
 * Future usage (NOT wired yet):
 *
 *   $bootstrapper = new TenantBootstrapper(
 *       DomainTenantResolver::fromConfig($repository),
 *       new TenantManager(),
 *       TenantDatabaseManager::fromConfig(),
 *   );
 *
 *   $tenant = $bootstrapper->bootstrap($request); // in a middleware
 *   try {
 *       // handle the request
 *   } finally {
 *       $bootstrapper->terminate(); // always, even on exceptions
 *   }
 */
final class TenantBootstrapper
{
    private bool $active = false;

    public function __construct(
        private readonly TenantResolver $resolver,
        private readonly TenantManager $manager,
        private readonly TenantDatabaseManager $databases,
    ) {
    }

    /**
     * Resolve the request host and activate the tenant.
     *
     * Returns null on the central domain (landlord application). Throws when
     * the tenant exists but is not active, or when the connection cannot be
     * configured; the context stack is always left clean.
     */
    public function bootstrap(Request $request): ?TenantContext
    {
        $tenant = $this->resolver->resolve($request);

        if ($tenant === null) {
            return null;
        }

        $this->manager->initialize($tenant);

        try {
            $this->manager->requireActive();
            $this->databases->configure($tenant);
            $this->databases->useAsDefault($tenant);
        } catch (Throwable $e) {
            $this->manager->end();

            throw $e;
        }

        $this->active = true;

        return $tenant;
    }

    /**
     * Restore the previous connection and release the tenant connection.
     *
     * Safe to call even if bootstrap() failed or was never called: the
     * context is only popped when this bootstrapper pushed it.
     */
    public function terminate(): void
    {
        if (!$this->active) {
            return;
        }

        $this->active = false;
        $tenant = $this->manager->end();

        if ($tenant === null) {
            return;
        }

        $this->databases->restoreDefault();
        $this->databases->purge($tenant);
    }
}
