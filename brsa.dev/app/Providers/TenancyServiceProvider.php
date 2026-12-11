<?php

namespace App\Providers;

use App\Tenancy\Contracts\TenantRepository;
use App\Tenancy\Contracts\TenantResolver;
use App\Tenancy\DbTenantRepository;
use App\Tenancy\DomainTenantResolver;
use App\Tenancy\Http\Middleware\ResolveTenant;
use App\Tenancy\TenantBootstrapper;
use App\Tenancy\TenantDatabaseManager;
use App\Tenancy\TenantManager;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Enregistre la couche SaaS multi-tenant.
 *
 * Le middleware est ajouté au groupe web mais il ne fait rien tant que
 * `tenancy_brsa.enabled` est false : l'installation mono-entreprise actuelle
 * conserve exactement son comportement.
 */
class TenancyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);

        $this->app->singleton(TenantDatabaseManager::class, function () {
            return TenantDatabaseManager::fromConfig();
        });

        $this->app->bind(TenantRepository::class, DbTenantRepository::class);

        $this->app->bind(TenantResolver::class, function ($app) {
            return DomainTenantResolver::fromConfig($app->make(TenantRepository::class));
        });

        $this->app->singleton(TenantBootstrapper::class, function ($app) {
            return new TenantBootstrapper(
                $app->make(TenantResolver::class),
                $app->make(TenantManager::class),
                $app->make(TenantDatabaseManager::class),
            );
        });
    }

    public function boot(): void
    {
        Route::pushMiddlewareToGroup('web', ResolveTenant::class);

        if (file_exists($file = base_path('routes/landlord.php'))) {
            Route::middleware('web')->group($file);
        }
    }
}
