<?php

namespace Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Modules\Portal\Exceptions\InvalidWebhookSignatureException;
use Modules\Portal\Services\OrangeMoneyService;
use Modules\Portal\Services\WavePaymentService;

/**
 * Callbacks publics des passerelles : aucune session, aucune authentification.
 * La sécurité repose sur la signature HMAC du corps brut de la requête.
 */
class PaymentCallbackController extends Controller
{
    public function wave(Request $request, WavePaymentService $wave): JsonResponse
    {
        return $this->handle(
            'wave',
            fn () => $wave->handleCallback(
                $request->getContent(),
                $request->header('Wave-Signature'),
                $request->all()
            ),
            $request
        );
    }

    public function orange(Request $request, OrangeMoneyService $orange): JsonResponse
    {
        return $this->handle(
            'orange_money',
            fn () => $orange->handleCallback(
                $request->getContent(),
                $request->header('X-Orange-Signature') ?: $request->header('X-Signature') ?: $request->query('signature'),
                $request->all()
            ),
            $request
        );
    }

    private function handle(string $provider, callable $callback, Request $request): JsonResponse
    {
        try {
            $transaction = $callback();
        } catch (InvalidWebhookSignatureException $e) {
            Log::warning('Portal webhook rejected: invalid signature', [
                'provider' => $provider,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'invalid signature'], 403);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['message' => 'processing error'], 500);
        }

        // Toujours 200 après une signature valide : évite les rejeux inutiles
        // du fournisseur, y compris pour une transaction inconnue ou déjà réglée.
        return response()->json([
            'received' => true,
            'status' => $transaction?->status ?? 'ignored',
        ]);
    }
}
