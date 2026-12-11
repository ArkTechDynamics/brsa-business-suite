<?php

namespace App\Tenancy\Provisioning;

use App\Tenancy\Contracts\ProvisioningStep;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantDatabaseManager;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

/**
 * Runs the tenant migrations against the tenant connection.
 *
 * Tenant migrations must live outside the central migrations path; by default
 * database/migrations/tenant (configurable through
 * tenancy_brsa.provisioning.migrations_path). This step is idempotent because
 * Laravel's migration repository records executed migrations.
 */
final class MigrateTenantDatabase implements ProvisioningStep
{
    public function __construct(
        private readonly TenantDatabaseManager $databases,
        private readonly string $migrationsPath = 'database/migrations/tenant',
    ) {
    }

    public static function fromConfig(TenantDatabaseManager $databases): self
    {
        return new self(
            $databases,
            (string) config('tenancy_brsa.provisioning.migrations_path', 'database/migrations/tenant')
        );
    }

    public function name(): string
    {
        return 'tenant-migrations';
    }

    public function handle(TenantContext $tenant): void
    {
        $connection = $this->databases->configure($tenant);

        $exitCode = Artisan::call('migrate', [
            '--database' => $connection,
            '--path' => $this->migrationsPath,
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf(
                'artisan migrate exited with code %d for tenant "%s".',
                $exitCode,
                $tenant->id
            ));
        }
    }
}
