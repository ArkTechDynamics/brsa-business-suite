<?php

use Illuminate\Support\Facades\Route;
use Modules\Dms\Http\Controllers\DocumentActivityController;
use Modules\Dms\Http\Controllers\DocumentController;
use Modules\Dms\Http\Controllers\DocumentFolderController;
use Modules\Dms\Http\Controllers\DocumentLinkController;
use Modules\Dms\Http\Controllers\DocumentSettingsController;
use Modules\Dms\Http\Controllers\DocumentShareController;
use Modules\Dms\Http\Controllers\DocumentTagController;
use Modules\Dms\Http\Controllers\DocumentVersionController;
use Stancl\Tenancy\Middleware\InitializeTenancyByDomain;
use Stancl\Tenancy\Middleware\PreventAccessFromCentralDomains;

$isSaaS = (bool) config('database.connections.saleprosaas_landlord');
$tenancyMiddleware = $isSaaS ? [InitializeTenancyByDomain::class, PreventAccessFromCentralDomains::class] : [];

$middlewares = array_merge(
    $tenancyMiddleware,
    ['common', 'auth', 'active', 'module.access:dms']
);

Route::middleware($middlewares)->group(function () {
    Route::prefix('ged')->name('dms.')->group(function () {
        // Explorateur et recherche
        Route::get('/', [DocumentController::class, 'index'])
            ->middleware('permission:dms-documents-index')->name('documents.index');
        Route::get('search', [DocumentController::class, 'search'])
            ->middleware('permission:dms-documents-index')->name('documents.search');

        // Upload
        Route::get('upload', [DocumentController::class, 'create'])
            ->middleware('permission:dms-documents-upload')->name('documents.create');
        Route::post('upload', [DocumentController::class, 'store'])
            ->middleware('permission:dms-documents-upload')->name('documents.store');

        // Dossiers
        Route::get('folders/{folder}', [DocumentFolderController::class, 'show'])
            ->middleware('permission:dms-documents-index')->name('folders.show');
        Route::post('folders', [DocumentFolderController::class, 'store'])
            ->middleware('permission:dms-folders-manage')->name('folders.store');
        Route::put('folders/{folder}', [DocumentFolderController::class, 'update'])
            ->middleware('permission:dms-folders-manage')->name('folders.update');
        Route::delete('folders/{folder}', [DocumentFolderController::class, 'destroy'])
            ->middleware('permission:dms-folders-manage')->name('folders.destroy');

        // Tags
        Route::get('tags', [DocumentTagController::class, 'index'])
            ->middleware('permission:dms-tags-manage')->name('tags.index');
        Route::post('tags', [DocumentTagController::class, 'store'])
            ->middleware('permission:dms-tags-manage')->name('tags.store');
        Route::delete('tags/{tag}', [DocumentTagController::class, 'destroy'])
            ->middleware('permission:dms-tags-manage')->name('tags.destroy');

        // Paramètres et journal d'audit
        Route::get('settings', [DocumentSettingsController::class, 'index'])
            ->middleware('permission:dms-settings-manage')->name('settings.index');
        Route::get('activity', [DocumentActivityController::class, 'index'])
            ->middleware('permission:dms-audit-view')->name('activity.index');

        // Documents
        Route::get('{document}', [DocumentController::class, 'show'])
            ->middleware('permission:dms-documents-view')->name('documents.show');
        Route::get('{document}/edit', [DocumentController::class, 'edit'])
            ->middleware('permission:dms-documents-edit')->name('documents.edit');
        Route::put('{document}', [DocumentController::class, 'update'])
            ->middleware('permission:dms-documents-edit')->name('documents.update');
        Route::delete('{document}', [DocumentController::class, 'destroy'])
            ->middleware('permission:dms-documents-delete')->name('documents.destroy');
        Route::get('{document}/download', [DocumentController::class, 'download'])
            ->middleware('permission:dms-documents-download')->name('documents.download');
        Route::get('{document}/preview', [DocumentController::class, 'preview'])
            ->middleware('permission:dms-documents-view')->name('documents.preview');
        Route::post('{document}/archive', [DocumentController::class, 'archive'])
            ->middleware('permission:dms-documents-archive')->name('documents.archive');
        Route::post('{document}/restore', [DocumentController::class, 'restore'])
            ->middleware('permission:dms-documents-archive')->name('documents.restore');

        // Versions
        Route::get('{document}/versions', [DocumentVersionController::class, 'index'])
            ->middleware('permission:dms-documents-view')->name('documents.versions.index');
        Route::post('{document}/versions', [DocumentVersionController::class, 'store'])
            ->middleware('permission:dms-documents-edit')->name('documents.versions.store');
        Route::get('{document}/versions/{version}/download', [DocumentVersionController::class, 'download'])
            ->middleware('permission:dms-documents-download')->name('documents.versions.download');

        // Partages
        Route::post('{document}/shares', [DocumentShareController::class, 'store'])
            ->middleware('permission:dms-documents-share')->name('documents.shares.store');
        Route::delete('{document}/shares/{share}', [DocumentShareController::class, 'destroy'])
            ->middleware('permission:dms-documents-share')->name('documents.shares.destroy');

        // Liens polymorphes vers les autres modules
        Route::post('{document}/links', [DocumentLinkController::class, 'store'])
            ->middleware('permission:dms-documents-edit')->name('documents.links.store');
        Route::delete('{document}/links/{link}', [DocumentLinkController::class, 'destroy'])
            ->middleware('permission:dms-documents-edit')->name('documents.links.destroy');
    });
});
