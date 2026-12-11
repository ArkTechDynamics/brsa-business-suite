<?php

use App\Tenancy\Http\Controllers\Landlord\AuthController;
use App\Tenancy\Http\Controllers\Landlord\TenantController;
use App\Tenancy\Http\Middleware\AuthenticateCentral;
use App\Tenancy\Http\Middleware\EnsureCentralDomain;
use App\Tenancy\Http\Middleware\RedirectCentralGuest;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Administration centrale (landlord)
|--------------------------------------------------------------------------
| Accessible uniquement sur un hôte central. Le guard `central` est séparé
| des utilisateurs des tenants.
*/

Route::prefix('central')->name('landlord.')->middleware([EnsureCentralDomain::class])->group(function () {
    Route::middleware(RedirectCentralGuest::class)->group(function () {
        Route::get('login', [AuthController::class, 'show'])->name('login');
        Route::post('login', [AuthController::class, 'login'])->name('login.post');
    });

    Route::middleware(AuthenticateCentral::class)->group(function () {
        Route::get('/', [TenantController::class, 'index'])->name('tenants');
        Route::get('tenants/{tenant}', [TenantController::class, 'show'])->name('tenants.show');
        Route::post('tenants/{tenant}/suspend', [TenantController::class, 'suspend'])->name('tenants.suspend');
        Route::post('tenants/{tenant}/activate', [TenantController::class, 'activate'])->name('tenants.activate');
        Route::post('tenants/{tenant}/invoices', [TenantController::class, 'generateInvoice'])->name('tenants.invoices.generate');
        Route::post('tenants/{tenant}/provision', [TenantController::class, 'provision'])->name('tenants.provision');
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
    });
});
