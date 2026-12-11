<?php

use Illuminate\Support\Facades\Route;
use Modules\Crm\Http\Controllers\ActivityController;
use Modules\Crm\Http\Controllers\DashboardController;
use Modules\Crm\Http\Controllers\LeadController;
use Modules\Crm\Http\Controllers\OpportunityController;
use Modules\Crm\Http\Controllers\PipelineController;
use Modules\Crm\Http\Controllers\ReportController;
use Modules\Crm\Http\Controllers\SettingController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge(
    $tenancyMiddleware,
    ['common', 'auth', 'active', 'module.access:crm']
);

Route::middleware($middlewares)->group(function () {
    Route::prefix('crm')->name('crm.')->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        // Pipeline kanban
        Route::get('pipeline', [PipelineController::class, 'index'])
            ->middleware('permission:crm-opportunity-view')->name('pipeline.index');
        Route::post('opportunities/{opportunity}/move', [PipelineController::class, 'move'])
            ->middleware('permission:crm-opportunity-edit')->name('pipeline.move');

        // Prospects
        Route::prefix('leads')->name('leads.')->group(function () {
            Route::get('/', [LeadController::class, 'index'])
                ->middleware('permission:crm-lead-view')->name('index');
            Route::get('create', [LeadController::class, 'create'])
                ->middleware('permission:crm-lead-create')->name('create');
            Route::post('/', [LeadController::class, 'store'])
                ->middleware('permission:crm-lead-create')->name('store');
            Route::get('{lead}', [LeadController::class, 'show'])
                ->middleware('permission:crm-lead-view')->name('show');
            Route::get('{lead}/edit', [LeadController::class, 'edit'])
                ->middleware('permission:crm-lead-edit')->name('edit');
            Route::put('{lead}', [LeadController::class, 'update'])
                ->middleware('permission:crm-lead-edit')->name('update');
            Route::delete('{lead}', [LeadController::class, 'destroy'])
                ->middleware('permission:crm-lead-delete')->name('destroy');
            Route::post('{lead}/convert', [LeadController::class, 'convert'])
                ->middleware('permission:crm-lead-convert')->name('convert');
            Route::post('{lead}/contacts', [LeadController::class, 'storeContact'])
                ->middleware('permission:crm-lead-edit')->name('contacts.store');
            Route::delete('{lead}/contacts/{contact}', [LeadController::class, 'destroyContact'])
                ->middleware('permission:crm-lead-edit')->name('contacts.destroy');
        });

        // Opportunités
        Route::prefix('opportunities')->name('opportunities.')->group(function () {
            Route::get('/', [OpportunityController::class, 'index'])
                ->middleware('permission:crm-opportunity-view')->name('index');
            Route::get('create', [OpportunityController::class, 'create'])
                ->middleware('permission:crm-opportunity-create')->name('create');
            Route::post('/', [OpportunityController::class, 'store'])
                ->middleware('permission:crm-opportunity-create')->name('store');
            Route::get('{opportunity}', [OpportunityController::class, 'show'])
                ->middleware('permission:crm-opportunity-view')->name('show');
            Route::get('{opportunity}/edit', [OpportunityController::class, 'edit'])
                ->middleware('permission:crm-opportunity-edit')->name('edit');
            Route::put('{opportunity}', [OpportunityController::class, 'update'])
                ->middleware('permission:crm-opportunity-edit')->name('update');
            Route::delete('{opportunity}', [OpportunityController::class, 'destroy'])
                ->middleware('permission:crm-opportunity-delete')->name('destroy');
            Route::post('{opportunity}/quotation', [OpportunityController::class, 'quotation'])
                ->middleware('permission:crm-opportunity-edit')->name('quotation');
        });

        // Activités
        Route::prefix('activities')->name('activities.')->group(function () {
            Route::get('/', [ActivityController::class, 'index'])
                ->middleware('permission:crm-activity-manage')->name('index');
            Route::post('/', [ActivityController::class, 'store'])
                ->middleware('permission:crm-activity-manage')->name('store');
            Route::put('{activity}', [ActivityController::class, 'update'])
                ->middleware('permission:crm-activity-manage')->name('update');
            Route::post('{activity}/complete', [ActivityController::class, 'complete'])
                ->middleware('permission:crm-activity-manage')->name('complete');
        });

        // Rapports
        Route::prefix('reports')->name('reports.')->group(function () {
            Route::get('/', [ReportController::class, 'index'])
                ->middleware('permission:crm-report-view')->name('index');
            Route::get('pipeline', [ReportController::class, 'pipeline'])
                ->middleware('permission:crm-report-view')->name('pipeline');
            Route::get('conversion', [ReportController::class, 'conversion'])
                ->middleware('permission:crm-report-view')->name('conversion');
        });

        // Paramètres
        Route::prefix('settings')->name('settings.')
            ->middleware('permission:crm-settings-manage')->group(function () {
                Route::get('/', [SettingController::class, 'index'])->name('index');
                Route::post('pipelines', [SettingController::class, 'storePipeline'])
                    ->middleware('permission:crm-pipeline-manage')->name('pipelines.store');
                Route::put('pipelines/{pipeline}', [SettingController::class, 'updatePipeline'])
                    ->middleware('permission:crm-pipeline-manage')->name('pipelines.update');
                Route::post('stages', [SettingController::class, 'storeStage'])
                    ->middleware('permission:crm-pipeline-manage')->name('stages.store');
                Route::put('stages/{stage}', [SettingController::class, 'updateStage'])
                    ->middleware('permission:crm-pipeline-manage')->name('stages.update');
                Route::delete('stages/{stage}', [SettingController::class, 'destroyStage'])
                    ->middleware('permission:crm-pipeline-manage')->name('stages.destroy');
                Route::post('sources', [SettingController::class, 'storeSource'])->name('sources.store');
                Route::put('sources/{source}', [SettingController::class, 'updateSource'])->name('sources.update');
                Route::post('lost-reasons', [SettingController::class, 'storeLostReason'])->name('lost_reasons.store');
                Route::put('lost-reasons/{lostReason}', [SettingController::class, 'updateLostReason'])->name('lost_reasons.update');
            });
    });
});
