<?php

use Illuminate\Support\Facades\Route;
use Modules\Portal\Http\Controllers\DashboardController;
use Modules\Portal\Http\Controllers\DocumentController;
use Modules\Portal\Http\Controllers\InvoiceController;
use Modules\Portal\Http\Controllers\PaymentController;
use Modules\Portal\Http\Controllers\ProfileController;
use Modules\Portal\Http\Controllers\TicketController;
use Modules\Portal\Http\Controllers\TransitController;
use Modules\Portal\Http\Middleware\EnsurePortalCustomer;

Route::middleware([
    'common',
    'auth',
    'active',
    EnsurePortalCustomer::class,
    'permission:module.portal.access',
])
    ->prefix('portal')
    ->name('portal.')
    ->group(function () {
        Route::get('dashboard', [DashboardController::class, 'index'])
            ->middleware('permission:portal-dashboard-view')
            ->name('dashboard');
        // Alias de la racine du portail (peut être capturé par une route
        // storefront existante selon l'ordre de chargement des modules).
        Route::get('/', [DashboardController::class, 'index'])
            ->middleware('permission:portal-dashboard-view')
            ->name('home');

        // Dossiers de transit du client
        Route::get('transit', [TransitController::class, 'index'])
            ->middleware('permission:portal-transit-view')
            ->name('transit.index');
        Route::get('transit/{dossier}', [TransitController::class, 'show'])
            ->whereNumber('dossier')
            ->middleware('permission:portal-transit-view')
            ->name('transit.show');

        // Factures et paiements
        Route::get('invoices', [InvoiceController::class, 'index'])
            ->middleware('permission:portal-invoices-view')
            ->name('invoices.index');
        Route::get('payments', [PaymentController::class, 'index'])
            ->middleware('permission:portal-invoices-view')
            ->name('payments.index');
        Route::post('pay/wave', [PaymentController::class, 'initiateWave'])
            ->middleware('permission:portal-payments-initiate')
            ->name('pay.wave');
        Route::post('pay/orange', [PaymentController::class, 'initiateOrange'])
            ->middleware('permission:portal-payments-initiate')
            ->name('pay.orange');
        Route::get('pay/return/{reference}', [PaymentController::class, 'returnPage'])
            ->middleware('permission:portal-invoices-view')
            ->name('payments.return');
        Route::get('pay/cancel/{reference}', [PaymentController::class, 'cancelPage'])
            ->middleware('permission:portal-invoices-view')
            ->name('payments.cancel');

        // Documents GED
        Route::get('documents', [DocumentController::class, 'index'])
            ->middleware('permission:portal-documents-view')
            ->name('documents.index');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])
            ->whereNumber('document')
            ->middleware('permission:portal-documents-view')
            ->name('documents.download');

        // Support
        Route::get('tickets', [TicketController::class, 'index'])
            ->middleware('permission:portal-tickets-view')
            ->name('tickets.index');
        Route::get('tickets/create', [TicketController::class, 'create'])
            ->middleware('permission:portal-tickets-create')
            ->name('tickets.create');
        Route::post('tickets', [TicketController::class, 'store'])
            ->middleware('permission:portal-tickets-create')
            ->name('tickets.store');
        Route::get('tickets/{ticket}', [TicketController::class, 'show'])
            ->whereNumber('ticket')
            ->middleware('permission:portal-tickets-view')
            ->name('tickets.show');
        Route::post('tickets/{ticket}/reply', [TicketController::class, 'reply'])
            ->whereNumber('ticket')
            ->middleware('permission:portal-tickets-reply')
            ->name('tickets.reply');

        // Profil
        Route::get('profile', [ProfileController::class, 'edit'])
            ->middleware('permission:portal-profile-manage')
            ->name('profile.edit');
        Route::put('profile', [ProfileController::class, 'update'])
            ->middleware('permission:portal-profile-manage')
            ->name('profile.update');
    });
