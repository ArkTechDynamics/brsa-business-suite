<?php

namespace Modules\Website\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    protected $moduleNamespace = 'Modules\Website\Http\Controllers';

    public function boot()
    {
        parent::boot();
    }

    public function map()
    {
        $this->mapWebRoutes();
    }

    /**
     * Vitrine publique : uniquement le groupe « web » (session, CSRF, locale).
     * Aucune authentification, aucun middleware « common » et aucun accès
     * à la base de données n'est nécessaire.
     */
    protected function mapWebRoutes()
    {
        Route::middleware('web')
            ->namespace($this->moduleNamespace)
            ->group(module_path('Website', '/Routes/web.php'));
    }
}
