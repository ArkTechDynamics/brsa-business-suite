<?php

namespace App\Tenancy\Provisioning;

use App\Tenancy\Contracts\ProvisioningStep;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantDatabaseManager;
use Database\Seeders\Tenant\TenantDatabaseSeeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Initialise une base tenant fraîche : données de base du socle puis
 * administrateur unique.
 *
 * Aucun seeder de démonstration n'est exécuté et aucun identifiant par défaut
 * n'est conservé : l'e-mail administrateur est fourni et le mot de passe est
 * soit fourni, soit généré aléatoirement (affiché une seule fois par l'appelant).
 */
final class SeedTenantDatabase implements ProvisioningStep
{
    public function __construct(
        private readonly TenantDatabaseManager $databases,
        private readonly ?string $adminEmail = null,
        private readonly ?string $adminPassword = null,
        private readonly string $adminName = 'Administrateur',
    ) {
    }

    public function name(): string
    {
        return 'tenant-seed';
    }

    /** @var array{email: string, password: string}|null */
    private ?array $credentials = null;

    /**
     * Identifiants de l'administrateur créé (mot de passe affichable une fois).
     *
     * @return array{email: string, password: string}|null
     */
    public function credentials(): ?array
    {
        return $this->credentials;
    }

    public function handle(TenantContext $tenant): void
    {
        $connection = $this->databases->configure($tenant);

        $exitCode = Artisan::call('db:seed', [
            '--class' => TenantDatabaseSeeder::class,
            '--database' => $connection,
            '--force' => true,
        ]);

        if ($exitCode !== 0) {
            throw new RuntimeException(sprintf('db:seed exited with code %d for tenant "%s".', $exitCode, $tenant->id));
        }

        $adminEmail = $this->adminEmail ?: 'admin@' . $tenant->domain;
        $password = $this->adminPassword ?: Str::password(20, true, true, true, false);

        $admin = DB::connection($connection)->table('users')
            ->where('role_id', 1)
            ->orderBy('id')
            ->first();

        if (! $admin) {
            throw new RuntimeException('Aucun administrateur n\'a été créé par le seed du tenant.');
        }

        DB::connection($connection)->table('users')->where('id', $admin->id)->update([
            'name' => $this->adminName,
            'email' => $adminEmail,
            'password' => Hash::make($password),
            'is_active' => 1,
            'is_deleted' => 0,
            'updated_at' => now(),
        ]);

        $this->credentials = ['email' => $adminEmail, 'password' => $password];
    }
}
