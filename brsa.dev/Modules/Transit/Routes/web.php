<?php

use Illuminate\Support\Facades\Route;
use Modules\Transit\Http\Controllers\TransitDossierController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge(
    $tenancyMiddleware,
    ['common', 'auth', 'active', 'module.access:transit']
);

Route::middleware($middlewares)->group(function () {
    Route::prefix('transit')->name('transit.')->group(function () {
        Route::get('dossiers', [TransitDossierController::class, 'index'])
            ->middleware('permission:transit-dossiers-index')->name('dossiers.index');
        Route::get('dossiers/create', [TransitDossierController::class, 'create'])
            ->middleware('permission:transit-dossiers-add')->name('dossiers.create');
        Route::post('dossiers', [TransitDossierController::class, 'store'])
            ->middleware('permission:transit-dossiers-add')->name('dossiers.store');
        Route::get('dossiers/{dossier}', [TransitDossierController::class, 'show'])
            ->middleware('permission:transit-dossiers-view')->name('dossiers.show');
        Route::get('dossiers/{dossier}/edit', [TransitDossierController::class, 'edit'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.edit');
        Route::put('dossiers/{dossier}', [TransitDossierController::class, 'update'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.update');
        Route::delete('dossiers/{dossier}', [TransitDossierController::class, 'destroy'])
            ->middleware('permission:transit-dossiers-delete')->name('dossiers.destroy');
        Route::patch('dossiers/{dossier}/status', [TransitDossierController::class, 'updateStatus'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.status');

        Route::post('dossiers/{dossier}/parties', [TransitDossierController::class, 'storeParty'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.parties.store');
        Route::delete('dossiers/{dossier}/parties/{party}', [TransitDossierController::class, 'destroyParty'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.parties.destroy');

        Route::post('dossiers/{dossier}/declarations/{declaration}/lines', [TransitDossierController::class, 'storeLiquidationLine'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.declarations.lines.store');
        Route::delete('dossiers/{dossier}/lines/{line}', [TransitDossierController::class, 'destroyLiquidationLine'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.lines.destroy');

        Route::post('dossiers/{dossier}/containers', [TransitDossierController::class, 'storeContainer'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.containers.store');
        Route::delete('dossiers/{dossier}/containers/{container}', [TransitDossierController::class, 'destroyContainer'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.containers.destroy');

        Route::post('dossiers/{dossier}/declarations', [TransitDossierController::class, 'storeDeclaration'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.declarations.store');

        Route::post('dossiers/{dossier}/documents', [TransitDossierController::class, 'storeDocument'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.documents.store');
        Route::get('dossiers/{dossier}/documents/{document}/download', [TransitDossierController::class, 'downloadDocument'])
            ->middleware('permission:transit-dossiers-view')->name('dossiers.documents.download');
        Route::delete('dossiers/{dossier}/documents/{document}', [TransitDossierController::class, 'destroyDocument'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.documents.destroy');

        Route::post('dossiers/{dossier}/costs', [TransitDossierController::class, 'storeCost'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.costs.store');
        Route::delete('dossiers/{dossier}/costs/{cost}', [TransitDossierController::class, 'destroyCost'])
            ->middleware('permission:transit-dossiers-edit')->name('dossiers.costs.destroy');
    });
});
