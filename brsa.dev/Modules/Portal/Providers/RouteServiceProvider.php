<?php

namespace Modules\Portal\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

class RouteServiceProvider extends ServiceProvider
{
    protected $moduleNamespace = 'Modules\Portal\Http\Controllers';

    public function boot()
    {
        parent::boot();
    }

    public function map()
    {
        $this->mapWebRoutes();
        $this->mapCallbackRoutes();
    }

    protected function mapWebRoutes()
    {
        $isSaaS = (bool) config('database.connections.saleprosaas_landlord');
        $middlewares = $isSaaS
            ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class, 'web']
            : ['web'];

        Route::middleware($middlewares)
            ->namespace($this->moduleNamespace)
            ->group(module_path('Portal', '/Routes/web.php'));
    }

    /**
     * Les callbacks de paiement n'utilisent ni session ni jeton CSRF :
     * ils sont authentifiés par signature HMAC.
     */
    protected function mapCallbackRoutes()
    {
        Route::middleware('api')
            ->namespace($this->moduleNamespace)
            ->group(module_path('Portal', '/Routes/callbacks.php'));
    }
}
