<?php

use Illuminate\Support\Facades\Route;
use Modules\Helpdesk\Http\Controllers\DashboardController;
use Modules\Helpdesk\Http\Controllers\KbController;
use Modules\Helpdesk\Http\Controllers\ReportController;
use Modules\Helpdesk\Http\Controllers\SettingsController;
use Modules\Helpdesk\Http\Controllers\SlaPolicyController;
use Modules\Helpdesk\Http\Controllers\TicketCategoryController;
use Modules\Helpdesk\Http\Controllers\TicketController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge(
    $tenancyMiddleware,
    ['common', 'auth', 'active', 'module.access:helpdesk']
);

Route::middleware($middlewares)->group(function () {
    Route::prefix('helpdesk')->name('helpdesk.')->group(function () {
        // Tableau de bord et rapports
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('reports', [ReportController::class, 'index'])
            ->middleware('permission:helpdesk-report-view')->name('reports.index');
        Route::get('settings', [SettingsController::class, 'index'])
            ->middleware('permission:helpdesk-settings-manage')->name('settings.index');

        // Tickets
        Route::get('tickets', [TicketController::class, 'index'])
            ->middleware('permission:helpdesk-ticket-view')->name('tickets.index');
        Route::get('tickets/create', [TicketController::class, 'create'])
            ->middleware('permission:helpdesk-ticket-create')->name('tickets.create');
        Route::post('tickets', [TicketController::class, 'store'])
            ->middleware('permission:helpdesk-ticket-create')->name('tickets.store');
        Route::get('tickets/{ticket}', [TicketController::class, 'show'])
            ->middleware('permission:helpdesk-ticket-view')->name('tickets.show');
        Route::put('tickets/{ticket}', [TicketController::class, 'update'])
            ->middleware('permission:helpdesk-ticket-manage')->name('tickets.update');
        Route::delete('tickets/{ticket}', [TicketController::class, 'destroy'])
            ->middleware('permission:helpdesk-ticket-delete')->name('tickets.destroy');

        Route::post('tickets/{ticket}/reply', [TicketController::class, 'reply'])
            ->middleware('permission:helpdesk-ticket-reply')->name('tickets.reply');
        Route::post('tickets/{ticket}/note', [TicketController::class, 'note'])
            ->middleware('permission:helpdesk-ticket-reply')->name('tickets.note');
        Route::post('tickets/{ticket}/assign', [TicketController::class, 'assign'])
            ->middleware('permission:helpdesk-ticket-assign')->name('tickets.assign');
        Route::post('tickets/{ticket}/status', [TicketController::class, 'status'])
            ->middleware('permission:helpdesk-ticket-manage')->name('tickets.status');
        Route::post('tickets/{ticket}/resolve', [TicketController::class, 'resolve'])
            ->middleware('permission:helpdesk-ticket-manage')->name('tickets.resolve');
        Route::post('tickets/{ticket}/close', [TicketController::class, 'close'])
            ->middleware('permission:helpdesk-ticket-manage')->name('tickets.close');
        Route::post('tickets/{ticket}/reopen', [TicketController::class, 'reopen'])
            ->middleware('permission:helpdesk-ticket-manage')->name('tickets.reopen');

        // Pièces jointes
        Route::post('tickets/{ticket}/attachments', [TicketController::class, 'attachmentsStore'])
            ->middleware('permission:helpdesk-ticket-reply')->name('tickets.attachments.store');
        Route::get('tickets/{ticket}/attachments/{attachment}/download', [TicketController::class, 'attachmentsDownload'])
            ->middleware('permission:helpdesk-ticket-view')->name('tickets.attachments.download');
        Route::delete('tickets/{ticket}/attachments/{attachment}', [TicketController::class, 'attachmentsDestroy'])
            ->middleware('permission:helpdesk-ticket-reply')->name('tickets.attachments.destroy');

        // Catégories de tickets
        Route::get('categories', [TicketCategoryController::class, 'index'])
            ->middleware('permission:helpdesk-ticket-manage')->name('categories.index');
        Route::post('categories', [TicketCategoryController::class, 'store'])
            ->middleware('permission:helpdesk-ticket-manage')->name('categories.store');
        Route::put('categories/{category}', [TicketCategoryController::class, 'update'])
            ->middleware('permission:helpdesk-ticket-manage')->name('categories.update');

        // Politiques SLA
        Route::get('sla', [SlaPolicyController::class, 'index'])
            ->middleware('permission:helpdesk-sla-manage')->name('sla.index');
        Route::post('sla', [SlaPolicyController::class, 'store'])
            ->middleware('permission:helpdesk-sla-manage')->name('sla.store');
        Route::put('sla/{policy}', [SlaPolicyController::class, 'update'])
            ->middleware('permission:helpdesk-sla-manage')->name('sla.update');

        // Base de connaissances
        Route::get('kb', [KbController::class, 'index'])
            ->middleware('permission:helpdesk-kb-view')->name('kb.index');
        Route::post('kb', [KbController::class, 'store'])
            ->middleware('permission:helpdesk-kb-manage')->name('kb.store');
        Route::get('kb/{article}', [KbController::class, 'show'])
            ->middleware('permission:helpdesk-kb-view')->name('kb.show');
        Route::put('kb/{article}', [KbController::class, 'update'])
            ->middleware('permission:helpdesk-kb-manage')->name('kb.update');
        Route::delete('kb/{article}', [KbController::class, 'destroy'])
            ->middleware('permission:helpdesk-kb-manage')->name('kb.destroy');
        Route::post('kb/categories', [KbController::class, 'categoryStore'])
            ->middleware('permission:helpdesk-kb-manage')->name('kb.categories.store');
        Route::put('kb/categories/{category}', [KbController::class, 'categoryUpdate'])
            ->middleware('permission:helpdesk-kb-manage')->name('kb.categories.update');
    });
});
