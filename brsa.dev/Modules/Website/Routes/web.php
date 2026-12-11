<?php

use Illuminate\Support\Facades\Route;
use Modules\Website\Http\Controllers\SiteController;

/*
|--------------------------------------------------------------------------
| Vitrine publique BRSAFRICA
|--------------------------------------------------------------------------
| Le préfixe /site, le nom website.* et le middleware web (session, CSRF,
| locale) sont fournis par le RouteServiceProvider du module. Aucune
| authentification et aucun accès à la base de données.
*/

Route::get('/', [SiteController::class, 'home'])->name('home.root');

Route::prefix('site')->name('website.')->group(function () {
    Route::get('/', [SiteController::class, 'home'])->name('home');

    Route::get('a-propos', [SiteController::class, 'about'])->name('about');
    Route::get('poles', [SiteController::class, 'poles'])->name('poles');
    Route::get('saas', [SiteController::class, 'saas'])->name('saas');
    Route::get('fonctionnalites', [SiteController::class, 'features'])->name('features');
    Route::get('secteurs', [SiteController::class, 'industries'])->name('industries');
    Route::get('references', [SiteController::class, 'references'])->name('references');

    Route::get('blog', [SiteController::class, 'blog'])->name('blog.index');
    Route::get('blog/{slug}', [SiteController::class, 'blogPost'])
        ->where('slug', '[a-z0-9-]+')
        ->name('blog.show');

    Route::get('essai', [SiteController::class, 'trial'])->name('trial');
    Route::post('essai', [SiteController::class, 'requestTrial'])
        ->middleware('throttle:6,10')
        ->name('trial.send');

    Route::get('faq', [SiteController::class, 'faq'])->name('faq');

    Route::get('contact', [SiteController::class, 'contact'])->name('contact');
    Route::post('contact', [SiteController::class, 'sendContact'])
        ->middleware('throttle:6,10')
        ->name('contact.send');

    Route::get('carrieres', [SiteController::class, 'careers'])->name('careers');
    Route::get('mentions-legales', [SiteController::class, 'legal'])->name('legal');
    Route::get('confidentialite', [SiteController::class, 'privacy'])->name('privacy');
});
