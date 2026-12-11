<?php

namespace App\Console\Commands\Tenancy;

use App\Tenancy\Models\CentralAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Crée ou met à jour un administrateur de la plateforme centrale.
 * Le mot de passe est généré s'il n'est pas fourni et affiché une seule fois.
 */
class CreateCentralAdminCommand extends Command
{
    protected $signature = 'tenancy:admin
        {email : E-mail du compte central}
        {--name=Super Admin : Nom affiché}
        {--password= : Mot de passe (sinon généré)}';

    protected $description = 'Crée un administrateur de la plateforme centrale (landlord)';

    public function handle(): int
    {
        $email = strtolower(trim((string) $this->argument('email')));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error('E-mail invalide : ' . $email);

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: Str::password(20, true, true, true, false));

        CentralAdmin::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => (string) $this->option('name'),
                'password' => Hash::make($password),
                'role' => 'superadmin',
                'is_active' => true,
            ]
        );

        $this->info('Administrateur central enregistré : ' . $email);
        $this->warn('Mot de passe (affiché une seule fois) : ' . $password);

        return self::SUCCESS;
    }
}
