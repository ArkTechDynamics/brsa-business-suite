<?php

use Illuminate\Support\Facades\Route;
use Modules\Construction\Http\Controllers\ConstructionDashboardController;
use Modules\Construction\Http\Controllers\ConstructionFieldController;
use Modules\Construction\Http\Controllers\ConstructionFinanceController;
use Modules\Construction\Http\Controllers\ConstructionSettingController;
use Modules\Construction\Http\Controllers\ConstructionSiteController;
use Modules\Construction\Http\Controllers\ConstructionStatementController;
use Modules\Construction\Http\Controllers\ConstructionStructureController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge(
    $tenancyMiddleware,
    ['common', 'auth', 'active', 'module.access:construction']
);

Route::middleware($middlewares)->group(function () {
    Route::prefix('construction')->name('construction.')->group(function () {

        // -------------------------------------------------------------
        // Tableau de bord
        // -------------------------------------------------------------
        Route::get('/', [ConstructionDashboardController::class, 'dashboard'])
            ->middleware('permission:construction-site-view')->name('dashboard');

        // -------------------------------------------------------------
        // Chantiers
        // -------------------------------------------------------------
        Route::get('sites', [ConstructionSiteController::class, 'index'])
            ->middleware('permission:construction-site-view')->name('sites.index');
        Route::get('sites/create', [ConstructionSiteController::class, 'create'])
            ->middleware('permission:construction-site-create')->name('sites.create');
        Route::post('sites', [ConstructionSiteController::class, 'store'])
            ->middleware('permission:construction-site-create')->name('sites.store');
        Route::get('sites/{site}', [ConstructionSiteController::class, 'show'])
            ->middleware('permission:construction-site-view')->name('sites.show');
        Route::get('sites/{site}/edit', [ConstructionSiteController::class, 'edit'])
            ->middleware('permission:construction-site-edit')->name('sites.edit');
        Route::put('sites/{site}', [ConstructionSiteController::class, 'update'])
            ->middleware('permission:construction-site-edit')->name('sites.update');
        Route::delete('sites/{site}', [ConstructionSiteController::class, 'destroy'])
            ->middleware('permission:construction-site-delete')->name('sites.destroy');
        Route::patch('sites/{site}/status', [ConstructionSiteController::class, 'status'])
            ->middleware('permission:construction-site-edit')->name('sites.status');

        // -------------------------------------------------------------
        // Contrats
        // -------------------------------------------------------------
        Route::post('sites/{site}/contract', [ConstructionStructureController::class, 'contractStore'])
            ->middleware('permission:construction-contract-manage')->name('contracts.store');
        Route::put('contracts/{contract}', [ConstructionStructureController::class, 'contractUpdate'])
            ->middleware('permission:construction-contract-manage')->name('contracts.update');

        // -------------------------------------------------------------
        // Lots
        // -------------------------------------------------------------
        Route::post('sites/{site}/lots', [ConstructionStructureController::class, 'lotStore'])
            ->middleware('permission:construction-lot-manage')->name('lots.store');
        Route::put('lots/{lot}', [ConstructionStructureController::class, 'lotUpdate'])
            ->middleware('permission:construction-lot-manage')->name('lots.update');
        Route::delete('lots/{lot}', [ConstructionStructureController::class, 'lotDestroy'])
            ->middleware('permission:construction-lot-manage')->name('lots.destroy');

        // -------------------------------------------------------------
        // BPU
        // -------------------------------------------------------------
        Route::get('sites/{site}/price-schedule', [ConstructionStructureController::class, 'priceScheduleIndex'])
            ->middleware('permission:construction-lot-manage')->name('price-schedule.index');
        Route::post('sites/{site}/price-schedule', [ConstructionStructureController::class, 'priceScheduleStore'])
            ->middleware('permission:construction-lot-manage')->name('price-schedule.store');
        Route::put('price-schedule/{item}', [ConstructionStructureController::class, 'priceScheduleUpdate'])
            ->middleware('permission:construction-lot-manage')->name('price-schedule.update');
        Route::delete('price-schedule/{item}', [ConstructionStructureController::class, 'priceScheduleDestroy'])
            ->middleware('permission:construction-lot-manage')->name('price-schedule.destroy');

        // -------------------------------------------------------------
        // Métrés
        // -------------------------------------------------------------
        Route::get('sites/{site}/metres', [ConstructionStructureController::class, 'metreIndex'])
            ->middleware('permission:construction-metre-manage')->name('metres.index');
        Route::post('sites/{site}/metres', [ConstructionStructureController::class, 'metreStore'])
            ->middleware('permission:construction-metre-manage')->name('metres.store');
        Route::put('metres/{line}', [ConstructionStructureController::class, 'metreUpdate'])
            ->middleware('permission:construction-metre-manage')->name('metres.update');
        Route::delete('metres/{line}', [ConstructionStructureController::class, 'metreDestroy'])
            ->middleware('permission:construction-metre-manage')->name('metres.destroy');

        // -------------------------------------------------------------
        // Phases / planning
        // -------------------------------------------------------------
        Route::get('sites/{site}/phases', [ConstructionStructureController::class, 'phaseIndex'])
            ->middleware('permission:construction-phase-manage')->name('phases.index');
        Route::post('sites/{site}/phases', [ConstructionStructureController::class, 'phaseStore'])
            ->middleware('permission:construction-phase-manage')->name('phases.store');
        Route::put('phases/{phase}', [ConstructionStructureController::class, 'phaseUpdate'])
            ->middleware('permission:construction-phase-manage')->name('phases.update');

        // -------------------------------------------------------------
        // Rapports journaliers
        // -------------------------------------------------------------
        Route::get('sites/{site}/daily-reports', [ConstructionFieldController::class, 'dailyReportIndex'])
            ->middleware('permission:construction-daily-report-manage')->name('daily-reports.index');
        Route::post('sites/{site}/daily-reports', [ConstructionFieldController::class, 'dailyReportStore'])
            ->middleware('permission:construction-daily-report-manage')->name('daily-reports.store');
        Route::put('daily-reports/{report}', [ConstructionFieldController::class, 'dailyReportUpdate'])
            ->middleware('permission:construction-daily-report-manage')->name('daily-reports.update');

        // -------------------------------------------------------------
        // Situations de travaux
        // -------------------------------------------------------------
        Route::get('sites/{site}/statements', [ConstructionStatementController::class, 'index'])
            ->middleware('permission:construction-statement-view')->name('statements.index');
        Route::get('sites/{site}/statements/create', [ConstructionStatementController::class, 'create'])
            ->middleware('permission:construction-statement-create')->name('statements.create');
        Route::post('sites/{site}/statements', [ConstructionStatementController::class, 'store'])
            ->middleware('permission:construction-statement-create')->name('statements.store');
        Route::get('statements/{statement}', [ConstructionStatementController::class, 'show'])
            ->middleware('permission:construction-statement-view')->name('statements.show');
        Route::put('statements/{statement}', [ConstructionStatementController::class, 'update'])
            ->middleware('permission:construction-statement-create')->name('statements.update');
        Route::post('statements/{statement}/submit', [ConstructionStatementController::class, 'submit'])
            ->middleware('permission:construction-statement-create')->name('statements.submit');
        Route::post('statements/{statement}/approve', [ConstructionStatementController::class, 'approve'])
            ->middleware('permission:construction-statement-certify')->name('statements.approve');
        Route::post('statements/{statement}/certify', [ConstructionStatementController::class, 'certify'])
            ->middleware('permission:construction-statement-certify')->name('statements.certify');
        Route::post('statements/{statement}/invoice', [ConstructionStatementController::class, 'invoice'])
            ->middleware('permission:construction-statement-certify')->name('statements.invoice');
        Route::post('statements/{statement}/reject', [ConstructionStatementController::class, 'reject'])
            ->middleware('permission:construction-statement-certify')->name('statements.reject');
        Route::post('statements/{statement}/cancel', [ConstructionStatementController::class, 'cancel'])
            ->middleware('permission:construction-statement-create')->name('statements.cancel');

        // -------------------------------------------------------------
        // Sous-traitance
        // -------------------------------------------------------------
        Route::get('sites/{site}/subcontracts', [ConstructionFinanceController::class, 'subcontractIndex'])
            ->middleware('permission:construction-subcontract-manage')->name('subcontracts.index');
        Route::post('sites/{site}/subcontracts', [ConstructionFinanceController::class, 'subcontractStore'])
            ->middleware('permission:construction-subcontract-manage')->name('subcontracts.store');
        Route::put('subcontracts/{subcontract}', [ConstructionFinanceController::class, 'subcontractUpdate'])
            ->middleware('permission:construction-subcontract-manage')->name('subcontracts.update');

        // -------------------------------------------------------------
        // Coûts
        // -------------------------------------------------------------
        Route::get('sites/{site}/costs', [ConstructionFinanceController::class, 'costIndex'])
            ->middleware('permission:construction-cost-view')->name('costs.index');
        Route::post('sites/{site}/costs', [ConstructionFinanceController::class, 'costStore'])
            ->middleware('permission:construction-cost-manage')->name('costs.store');
        Route::delete('costs/{cost}', [ConstructionFinanceController::class, 'costDestroy'])
            ->middleware('permission:construction-cost-manage')->name('costs.destroy');

        // -------------------------------------------------------------
        // Engins / matériel
        // -------------------------------------------------------------
        Route::get('sites/{site}/equipment', [ConstructionFieldController::class, 'equipmentIndex'])
            ->middleware('permission:construction-equipment-manage')->name('equipment.index');
        Route::post('sites/{site}/equipment', [ConstructionFieldController::class, 'equipmentStore'])
            ->middleware('permission:construction-equipment-manage')->name('equipment.store');
        Route::put('equipment/{assignment}', [ConstructionFieldController::class, 'equipmentUpdate'])
            ->middleware('permission:construction-equipment-manage')->name('equipment.update');

        // -------------------------------------------------------------
        // Main-d'œuvre
        // -------------------------------------------------------------
        Route::get('sites/{site}/labor', [ConstructionFieldController::class, 'laborIndex'])
            ->middleware('permission:construction-labor-manage')->name('labor.index');
        Route::post('sites/{site}/labor', [ConstructionFieldController::class, 'laborStore'])
            ->middleware('permission:construction-labor-manage')->name('labor.store');

        // -------------------------------------------------------------
        // Réserves
        // -------------------------------------------------------------
        Route::get('sites/{site}/reserves', [ConstructionFieldController::class, 'reserveIndex'])
            ->middleware('permission:construction-reserve-manage')->name('reserves.index');
        Route::post('sites/{site}/reserves', [ConstructionFieldController::class, 'reserveStore'])
            ->middleware('permission:construction-reserve-manage')->name('reserves.store');
        Route::post('reserves/{reserve}/lift', [ConstructionFieldController::class, 'reserveLift'])
            ->middleware('permission:construction-reserve-manage')->name('reserves.lift');

        // -------------------------------------------------------------
        // Réceptions
        // -------------------------------------------------------------
        Route::post('sites/{site}/acceptances', [ConstructionFieldController::class, 'acceptanceStore'])
            ->middleware('permission:construction-acceptance-manage')->name('acceptances.store');

        // -------------------------------------------------------------
        // Avenants
        // -------------------------------------------------------------
        Route::get('variation-orders', [ConstructionFinanceController::class, 'variationOrderIndex'])
            ->middleware('permission:construction-variation-order-manage')->name('variation-orders.index');
        Route::post('sites/{site}/variation-orders', [ConstructionFinanceController::class, 'variationOrderStore'])
            ->middleware('permission:construction-variation-order-manage')->name('variation-orders.store');
        Route::post('variation-orders/{order}/approve', [ConstructionFinanceController::class, 'variationOrderApprove'])
            ->middleware('permission:construction-variation-order-manage')->name('variation-orders.approve');

        // -------------------------------------------------------------
        // Rapports
        // -------------------------------------------------------------
        Route::get('reports/margin', [ConstructionDashboardController::class, 'reportsMargin'])
            ->middleware('permission:construction-report-view')->name('reports.margin');
        Route::get('reports/progress', [ConstructionDashboardController::class, 'reportsProgress'])
            ->middleware('permission:construction-report-view')->name('reports.progress');

        // -------------------------------------------------------------
        // Paramètres
        // -------------------------------------------------------------
        Route::get('settings', [ConstructionSettingController::class, 'index'])
            ->middleware('permission:construction-settings-manage')->name('settings.index');
    });
});
