<?php

use Illuminate\Support\Facades\Route;
use Modules\Fleet\Http\Controllers\TelematicsController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

/*
|--------------------------------------------------------------------------
| Routes API Fleet (sans session ni CSRF)
|--------------------------------------------------------------------------
| Webhook télématique : POST /api/fleet/telematics/webhook
| Authentification par en-tête X-Telematics-Secret (config fleet.telematics).
*/
$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

Route::middleware($tenancyMiddleware)->prefix('fleet')->name('fleet.api.')->group(function () {
    Route::post('telematics/webhook', [TelematicsController::class, 'webhook'])
        ->name('telematics.webhook');
});
