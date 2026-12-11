<?php

use Illuminate\Support\Facades\Route;
use Modules\Fleet\Http\Controllers\AssignmentController;
use Modules\Fleet\Http\Controllers\DashboardController;
use Modules\Fleet\Http\Controllers\DriverController;
use Modules\Fleet\Http\Controllers\FuelLogController;
use Modules\Fleet\Http\Controllers\IncidentController;
use Modules\Fleet\Http\Controllers\MaintenanceOrderController;
use Modules\Fleet\Http\Controllers\ReportController;
use Modules\Fleet\Http\Controllers\SettingController;
use Modules\Fleet\Http\Controllers\TelematicsController;
use Modules\Fleet\Http\Controllers\VehicleController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge(
    $tenancyMiddleware,
    ['common', 'auth', 'active', 'module.access:fleet']
);

Route::middleware($middlewares)->group(function () {
    Route::prefix('fleet')->name('fleet.')->group(function () {

        // Tableau de bord
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:fleet-vehicle-view')->name('dashboard');

        // Véhicules
        Route::get('vehicles', [VehicleController::class, 'index'])
            ->middleware('permission:fleet-vehicle-view')->name('vehicles.index');
        Route::get('vehicles/create', [VehicleController::class, 'create'])
            ->middleware('permission:fleet-vehicle-create')->name('vehicles.create');
        Route::post('vehicles', [VehicleController::class, 'store'])
            ->middleware('permission:fleet-vehicle-create')->name('vehicles.store');
        Route::get('vehicles/{vehicle}', [VehicleController::class, 'show'])
            ->middleware('permission:fleet-vehicle-view')->name('vehicles.show');
        Route::get('vehicles/{vehicle}/edit', [VehicleController::class, 'edit'])
            ->middleware('permission:fleet-vehicle-edit')->name('vehicles.edit');
        Route::put('vehicles/{vehicle}', [VehicleController::class, 'update'])
            ->middleware('permission:fleet-vehicle-edit')->name('vehicles.update');
        Route::delete('vehicles/{vehicle}', [VehicleController::class, 'destroy'])
            ->middleware('permission:fleet-vehicle-delete')->name('vehicles.destroy');
        Route::post('vehicles/{vehicle}/odometer', [VehicleController::class, 'storeOdometer'])
            ->middleware('permission:fleet-vehicle-edit')->name('vehicles.odometer.store');

        // Chauffeurs
        Route::get('drivers', [DriverController::class, 'index'])
            ->middleware('permission:fleet-driver-manage')->name('drivers.index');
        Route::post('drivers', [DriverController::class, 'store'])
            ->middleware('permission:fleet-driver-manage')->name('drivers.store');
        Route::put('drivers/{driver}', [DriverController::class, 'update'])
            ->middleware('permission:fleet-driver-manage')->name('drivers.update');
        Route::delete('drivers/{driver}', [DriverController::class, 'destroy'])
            ->middleware('permission:fleet-driver-manage')->name('drivers.destroy');

        // Affectations
        Route::get('assignments', [AssignmentController::class, 'index'])
            ->middleware('permission:fleet-assignment-manage')->name('assignments.index');
        Route::post('assignments', [AssignmentController::class, 'store'])
            ->middleware('permission:fleet-assignment-manage')->name('assignments.store');
        Route::post('assignments/{assignment}/close', [AssignmentController::class, 'close'])
            ->middleware('permission:fleet-assignment-manage')->name('assignments.close');

        // Carburant
        Route::get('fuel', [FuelLogController::class, 'index'])
            ->middleware('permission:fleet-fuel-manage')->name('fuel.index');
        Route::post('fuel', [FuelLogController::class, 'store'])
            ->middleware('permission:fleet-fuel-manage')->name('fuel.store');
        Route::put('fuel/{fuelLog}', [FuelLogController::class, 'update'])
            ->middleware('permission:fleet-fuel-manage')->name('fuel.update');
        Route::delete('fuel/{fuelLog}', [FuelLogController::class, 'destroy'])
            ->middleware('permission:fleet-fuel-manage')->name('fuel.destroy');

        // Entretien
        Route::get('maintenance', [MaintenanceOrderController::class, 'index'])
            ->middleware('permission:fleet-maintenance-view')->name('maintenance.index');
        Route::post('maintenance', [MaintenanceOrderController::class, 'store'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.store');
        Route::get('maintenance/{order}', [MaintenanceOrderController::class, 'show'])
            ->middleware('permission:fleet-maintenance-view')->name('maintenance.show');
        Route::put('maintenance/{order}', [MaintenanceOrderController::class, 'update'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.update');
        Route::post('maintenance/{order}/approve', [MaintenanceOrderController::class, 'approve'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.approve');
        Route::post('maintenance/{order}/schedule', [MaintenanceOrderController::class, 'schedule'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.schedule');
        Route::post('maintenance/{order}/start', [MaintenanceOrderController::class, 'start'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.start');
        Route::post('maintenance/{order}/complete', [MaintenanceOrderController::class, 'complete'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.complete');
        Route::post('maintenance/{order}/cancel', [MaintenanceOrderController::class, 'cancel'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.cancel');
        Route::post('maintenance/{order}/items', [MaintenanceOrderController::class, 'storeItem'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.items.store');
        Route::delete('maintenance/{order}/items/{item}', [MaintenanceOrderController::class, 'destroyItem'])
            ->middleware('permission:fleet-maintenance-manage')->name('maintenance.items.destroy');

        // Incidents
        Route::get('incidents', [IncidentController::class, 'index'])
            ->middleware('permission:fleet-incident-manage')->name('incidents.index');
        Route::post('incidents', [IncidentController::class, 'store'])
            ->middleware('permission:fleet-incident-manage')->name('incidents.store');
        Route::put('incidents/{incident}', [IncidentController::class, 'update'])
            ->middleware('permission:fleet-incident-manage')->name('incidents.update');
        Route::post('incidents/{incident}/close', [IncidentController::class, 'close'])
            ->middleware('permission:fleet-incident-manage')->name('incidents.close');

        // Télématique
        Route::get('telematics', [TelematicsController::class, 'index'])
            ->middleware('permission:fleet-vehicle-view')->name('telematics.index');

        // Rapports
        Route::get('reports/costs', [ReportController::class, 'costs'])
            ->middleware('permission:fleet-report-view')->name('reports.costs');
        Route::get('reports/consumption', [ReportController::class, 'consumption'])
            ->middleware('permission:fleet-report-view')->name('reports.consumption');

        // Paramètres
        Route::get('settings', [SettingController::class, 'index'])
            ->middleware('permission:fleet-settings-manage')->name('settings.index');
        Route::put('settings', [SettingController::class, 'update'])
            ->middleware('permission:fleet-settings-manage')->name('settings.update');
    });
});
