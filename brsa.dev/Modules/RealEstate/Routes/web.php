<?php

use Illuminate\Support\Facades\Route;
use Modules\RealEstate\Http\Controllers\CommissionController;
use Modules\RealEstate\Http\Controllers\DashboardController;
use Modules\RealEstate\Http\Controllers\InspectionController;
use Modules\RealEstate\Http\Controllers\LeaseController;
use Modules\RealEstate\Http\Controllers\MaintenanceController;
use Modules\RealEstate\Http\Controllers\MandateController;
use Modules\RealEstate\Http\Controllers\OwnerController;
use Modules\RealEstate\Http\Controllers\OwnerStatementController;
use Modules\RealEstate\Http\Controllers\PropertyController;
use Modules\RealEstate\Http\Controllers\RentController;
use Modules\RealEstate\Http\Controllers\ReportController;
use Modules\RealEstate\Http\Controllers\SaleDealController;
use Modules\RealEstate\Http\Controllers\SettingsController;
use Modules\RealEstate\Http\Controllers\TenantController;
use Modules\RealEstate\Http\Controllers\UnitController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge($tenancyMiddleware, ['common', 'auth', 'active', 'module.access:realestate']);

Route::middleware($middlewares)->group(function () {
    Route::prefix('real-estate')->name('realestate.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        /*
        |----------------------------------------------------------------------
        | Propriétaires
        |----------------------------------------------------------------------
        */
        Route::get('owners', [OwnerController::class, 'index'])->name('owners.index');
        Route::get('owners/create', [OwnerController::class, 'create'])->name('owners.create');
        Route::post('owners', [OwnerController::class, 'store'])
            ->middleware('permission:realestate-owner-manage')->name('owners.store');
        Route::get('owners/{owner}', [OwnerController::class, 'show'])->name('owners.show');
        Route::get('owners/{owner}/edit', [OwnerController::class, 'edit'])->name('owners.edit');
        Route::put('owners/{owner}', [OwnerController::class, 'update'])
            ->middleware('permission:realestate-owner-manage')->name('owners.update');
        Route::delete('owners/{owner}', [OwnerController::class, 'destroy'])
            ->middleware('permission:realestate-owner-manage')->name('owners.destroy');

        /*
        |----------------------------------------------------------------------
        | Biens et lots
        |----------------------------------------------------------------------
        */
        Route::get('properties', [PropertyController::class, 'index'])
            ->middleware('permission:realestate-property-view')->name('properties.index');
        Route::get('properties/create', [PropertyController::class, 'create'])
            ->middleware('permission:realestate-property-create')->name('properties.create');
        Route::post('properties', [PropertyController::class, 'store'])
            ->middleware('permission:realestate-property-create')->name('properties.store');
        Route::get('properties/{property}', [PropertyController::class, 'show'])
            ->middleware('permission:realestate-property-view')->name('properties.show');
        Route::get('properties/{property}/edit', [PropertyController::class, 'edit'])
            ->middleware('permission:realestate-property-edit')->name('properties.edit');
        Route::put('properties/{property}', [PropertyController::class, 'update'])
            ->middleware('permission:realestate-property-edit')->name('properties.update');
        Route::delete('properties/{property}', [PropertyController::class, 'destroy'])
            ->middleware('permission:realestate-property-delete')->name('properties.destroy');

        Route::get('properties/{property}/units/create', [UnitController::class, 'create'])
            ->middleware('permission:realestate-unit-manage')->name('units.create');
        Route::post('properties/{property}/units', [UnitController::class, 'store'])
            ->middleware('permission:realestate-unit-manage')->name('units.store');
        Route::get('units/{unit}/edit', [UnitController::class, 'edit'])
            ->middleware('permission:realestate-unit-manage')->name('units.edit');
        Route::put('units/{unit}', [UnitController::class, 'update'])
            ->middleware('permission:realestate-unit-manage')->name('units.update');
        Route::delete('units/{unit}', [UnitController::class, 'destroy'])
            ->middleware('permission:realestate-unit-manage')->name('units.destroy');

        /*
        |----------------------------------------------------------------------
        | Locataires
        |----------------------------------------------------------------------
        */
        Route::get('tenants', [TenantController::class, 'index'])->name('tenants.index');
        Route::get('tenants/create', [TenantController::class, 'create'])->name('tenants.create');
        Route::post('tenants', [TenantController::class, 'store'])
            ->middleware('permission:realestate-tenant-manage')->name('tenants.store');
        Route::get('tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        Route::get('tenants/{tenant}/edit', [TenantController::class, 'edit'])->name('tenants.edit');
        Route::put('tenants/{tenant}', [TenantController::class, 'update'])
            ->middleware('permission:realestate-tenant-manage')->name('tenants.update');
        Route::delete('tenants/{tenant}', [TenantController::class, 'destroy'])
            ->middleware('permission:realestate-tenant-manage')->name('tenants.destroy');

        /*
        |----------------------------------------------------------------------
        | Mandats
        |----------------------------------------------------------------------
        */
        Route::get('mandates', [MandateController::class, 'index'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.index');
        Route::get('mandates/create', [MandateController::class, 'create'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.create');
        Route::post('mandates', [MandateController::class, 'store'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.store');
        Route::get('mandates/{mandate}', [MandateController::class, 'show'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.show');
        Route::get('mandates/{mandate}/edit', [MandateController::class, 'edit'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.edit');
        Route::put('mandates/{mandate}', [MandateController::class, 'update'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.update');
        Route::delete('mandates/{mandate}', [MandateController::class, 'destroy'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.destroy');
        Route::post('mandates/{mandate}/activate', [MandateController::class, 'activate'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.activate');
        Route::post('mandates/{mandate}/terminate', [MandateController::class, 'terminate'])
            ->middleware('permission:realestate-mandate-manage')->name('mandates.terminate');

        /*
        |----------------------------------------------------------------------
        | Baux
        |----------------------------------------------------------------------
        */
        Route::get('leases', [LeaseController::class, 'index'])
            ->middleware('permission:realestate-lease-view')->name('leases.index');
        Route::get('leases/create', [LeaseController::class, 'create'])
            ->middleware('permission:realestate-lease-create')->name('leases.create');
        Route::post('leases', [LeaseController::class, 'store'])
            ->middleware('permission:realestate-lease-create')->name('leases.store');
        Route::get('leases/{lease}', [LeaseController::class, 'show'])
            ->middleware('permission:realestate-lease-view')->name('leases.show');
        Route::get('leases/{lease}/edit', [LeaseController::class, 'edit'])
            ->middleware('permission:realestate-lease-edit')->name('leases.edit');
        Route::put('leases/{lease}', [LeaseController::class, 'update'])
            ->middleware('permission:realestate-lease-edit')->name('leases.update');
        Route::delete('leases/{lease}', [LeaseController::class, 'destroy'])
            ->middleware('permission:realestate-lease-edit')->name('leases.destroy');
        Route::post('leases/{lease}/activate', [LeaseController::class, 'activate'])
            ->middleware('permission:realestate-lease-edit')->name('leases.activate');
        Route::post('leases/{lease}/renew', [LeaseController::class, 'renew'])
            ->middleware('permission:realestate-lease-edit')->name('leases.renew');
        Route::post('leases/{lease}/terminate', [LeaseController::class, 'terminate'])
            ->middleware('permission:realestate-lease-terminate')->name('leases.terminate');
        Route::post('leases/{lease}/schedule', [LeaseController::class, 'schedule'])
            ->middleware('permission:realestate-lease-edit')->name('leases.schedule');

        /*
        |----------------------------------------------------------------------
        | Loyers, encaissements et quittances
        |----------------------------------------------------------------------
        */
        Route::get('rents', [RentController::class, 'index'])
            ->middleware('permission:realestate-rent-view')->name('rents.index');
        Route::post('rents/generate', [RentController::class, 'generate'])
            ->middleware('permission:realestate-rent-generate')->name('rents.generate');
        Route::get('rents/{invoice}', [RentController::class, 'show'])
            ->middleware('permission:realestate-rent-view')->name('rents.show');
        Route::post('rents/{invoice}/post', [RentController::class, 'post'])
            ->middleware('permission:realestate-rent-generate')->name('rents.post');
        Route::post('rents/{invoice}/payments', [RentController::class, 'storePayment'])
            ->middleware('permission:realestate-payment-record')->name('rents.payments.store');
        Route::post('rents/{invoice}/remind', [RentController::class, 'remind'])
            ->middleware('permission:realestate-collection-manage')->name('rents.remind');
        Route::post('rents/{invoice}/quittance', [RentController::class, 'quittance'])
            ->middleware('permission:realestate-payment-record')->name('rents.quittance');

        /*
        |----------------------------------------------------------------------
        | États des lieux
        |----------------------------------------------------------------------
        */
        Route::get('inspections', [InspectionController::class, 'index'])
            ->middleware('permission:realestate-inspection-manage')->name('inspections.index');
        Route::get('inspections/create', [InspectionController::class, 'create'])
            ->middleware('permission:realestate-inspection-manage')->name('inspections.create');
        Route::post('inspections', [InspectionController::class, 'storeStandalone'])
            ->middleware('permission:realestate-inspection-manage')->name('inspections.store');
        Route::post('leases/{lease}/inspections', [InspectionController::class, 'store'])
            ->middleware('permission:realestate-inspection-manage')->name('leases.inspections.store');
        Route::get('inspections/{inspection}', [InspectionController::class, 'show'])
            ->middleware('permission:realestate-inspection-manage')->name('inspections.show');
        Route::get('inspections/{inspection}/edit', [InspectionController::class, 'edit'])
            ->middleware('permission:realestate-inspection-manage')->name('inspections.edit');
        Route::put('inspections/{inspection}', [InspectionController::class, 'update'])
            ->middleware('permission:realestate-inspection-manage')->name('inspections.update');

        /*
        |----------------------------------------------------------------------
        | Maintenance
        |----------------------------------------------------------------------
        */
        Route::get('maintenance', [MaintenanceController::class, 'index'])
            ->middleware('permission:realestate-maintenance-manage')->name('maintenance.index');
        Route::get('maintenance/create', [MaintenanceController::class, 'create'])
            ->middleware('permission:realestate-maintenance-manage')->name('maintenance.create');
        Route::post('maintenance', [MaintenanceController::class, 'store'])
            ->middleware('permission:realestate-maintenance-manage')->name('maintenance.store');
        Route::get('maintenance/{maintenance}/edit', [MaintenanceController::class, 'edit'])
            ->middleware('permission:realestate-maintenance-manage')->name('maintenance.edit');
        Route::put('maintenance/{maintenance}', [MaintenanceController::class, 'update'])
            ->middleware('permission:realestate-maintenance-manage')->name('maintenance.update');

        /*
        |----------------------------------------------------------------------
        | Relevés et reversements propriétaires
        |----------------------------------------------------------------------
        */
        Route::get('owner-statements', [OwnerStatementController::class, 'index'])
            ->middleware('permission:realestate-owner-statement-manage')->name('owner-statements.index');
        Route::post('owner-statements/generate', [OwnerStatementController::class, 'generate'])
            ->middleware('permission:realestate-owner-statement-manage')->name('owner-statements.generate');
        Route::get('owner-statements/{statement}', [OwnerStatementController::class, 'show'])
            ->middleware('permission:realestate-owner-statement-manage')->name('owner-statements.show');
        Route::post('owner-statements/{statement}/approve', [OwnerStatementController::class, 'approve'])
            ->middleware('permission:realestate-owner-statement-manage')->name('owner-statements.approve');
        Route::post('owner-statements/{statement}/payout', [OwnerStatementController::class, 'payout'])
            ->middleware('permission:realestate-owner-statement-manage')->name('owner-statements.payout');

        /*
        |----------------------------------------------------------------------
        | Commissions
        |----------------------------------------------------------------------
        */
        Route::get('commissions', [CommissionController::class, 'index'])
            ->middleware('permission:realestate-commission-view')->name('commissions.index');
        Route::post('commissions/{commission}/status', [CommissionController::class, 'updateStatus'])
            ->middleware('permission:realestate-commission-view')->name('commissions.status');

        /*
        |----------------------------------------------------------------------
        | Transactions de vente
        |----------------------------------------------------------------------
        */
        Route::get('sale-deals', [SaleDealController::class, 'index'])
            ->middleware('permission:realestate-property-view')->name('sale-deals.index');
        Route::get('sale-deals/create', [SaleDealController::class, 'create'])
            ->middleware('permission:realestate-property-create')->name('sale-deals.create');
        Route::post('sale-deals', [SaleDealController::class, 'store'])
            ->middleware('permission:realestate-property-create')->name('sale-deals.store');
        Route::get('sale-deals/{deal}/edit', [SaleDealController::class, 'edit'])
            ->middleware('permission:realestate-property-edit')->name('sale-deals.edit');
        Route::put('sale-deals/{deal}', [SaleDealController::class, 'update'])
            ->middleware('permission:realestate-property-edit')->name('sale-deals.update');

        /*
        |----------------------------------------------------------------------
        | Rapports et paramètres
        |----------------------------------------------------------------------
        */
        Route::get('reports', [ReportController::class, 'index'])
            ->middleware('permission:realestate-report-view')->name('reports.index');
        Route::get('reports/profitability', [ReportController::class, 'profitability'])
            ->middleware('permission:realestate-report-view')->name('reports.profitability');
        Route::get('reports/receivables', [ReportController::class, 'receivables'])
            ->middleware('permission:realestate-report-view')->name('reports.receivables');

        Route::get('settings', [SettingsController::class, 'index'])
            ->middleware('permission:realestate-settings-manage')->name('settings.index');
        Route::post('settings', [SettingsController::class, 'update'])
            ->middleware('permission:realestate-settings-manage')->name('settings.update');
    });
});
