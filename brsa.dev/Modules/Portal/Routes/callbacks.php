<?php

use Illuminate\Support\Facades\Route;
use Modules\Portal\Http\Controllers\PaymentCallbackController;

/*
| Callbacks publics des opérateurs de paiement.
| Chargés sans le groupe "web" (pas de CSRF, pas de session) : la requête est
| authentifiée par la signature HMAC vérifiée dans les services de paiement.
*/
Route::post('portal/pay/wave/callback', [PaymentCallbackController::class, 'wave'])
    ->name('portal.pay.wave.callback');

Route::post('portal/pay/orange/callback', [PaymentCallbackController::class, 'orange'])
    ->name('portal.pay.orange.callback');
