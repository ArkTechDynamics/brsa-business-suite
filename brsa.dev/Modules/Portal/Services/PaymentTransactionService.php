<?php

namespace Modules\Portal\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Portal\Entities\PortalPaymentTransaction;
use Modules\Portal\Enums\PaymentStatus;
use Modules\Portal\Exceptions\IdempotencyConflictException;

class PaymentTransactionService
{
    public function open(
        string $provider,
        Customer $customer,
        ?User $user,
        float $amount,
        ?int $saleId,
        string $idempotencyKey,
        array $requestPayload = []
    ): PortalPaymentTransaction {
        $amount = round($amount, 2);
        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('Le montant doit être supérieur à zéro.'),
            ]);
        }

        $idempotencyKey = trim($idempotencyKey);
        if ($idempotencyKey === '' || mb_strlen($idempotencyKey) > 100) {
            throw ValidationException::withMessages([
                'idempotency_key' => __('Clé d’idempotence invalide.'),
            ]);
        }

        $fingerprint = $this->fingerprint($provider, (int) $customer->id, $saleId, $amount);

        $existing = PortalPaymentTransaction::where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $this->reuse($existing, $fingerprint);
        }

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return PortalPaymentTransaction::create([
                    'reference' => $this->nextReference(),
                    'provider' => $provider,
                    'customer_id' => $customer->id,
                    'user_id' => $user?->id,
                    'sale_id' => $saleId,
                    'amount' => $amount,
                    'currency' => (string) config('portal.currency', 'XOF'),
                    'status' => PaymentStatus::Pending->value,
                    'idempotency_key' => $idempotencyKey,
                    'fingerprint' => $fingerprint,
                    'request_payload' => $this->sanitize($requestPayload),
                ]);
            } catch (UniqueConstraintViolationException $e) {
                $existing = PortalPaymentTransaction::where('idempotency_key', $idempotencyKey)->first();
                if ($existing) {
                    return $this->reuse($existing, $fingerprint);
                }
                // Collision sur la référence : nouvelle tentative.
            }
        }

        throw new \RuntimeException('Impossible de créer la transaction de paiement.');
    }

    public function recordProviderResponse(
        PortalPaymentTransaction $transaction,
        array $response,
        ?string $providerReference,
        ?string $paymentUrl,
        ?string $notifToken = null
    ): PortalPaymentTransaction {
        if ($transaction->statusEnum()->isSuccessful()) {
            return $transaction;
        }

        $transaction->forceFill([
            'provider_reference' => $providerReference ?: $transaction->provider_reference,
            'provider_payment_url' => $paymentUrl ?: $transaction->provider_payment_url,
            'provider_notif_token' => $notifToken ?: $transaction->provider_notif_token,
            'response_payload' => $this->sanitize($response),
            'status' => in_array($transaction->status, [
                PaymentStatus::Pending->value,
                PaymentStatus::Failed->value,
                PaymentStatus::Cancelled->value,
                PaymentStatus::Expired->value,
            ], true) ? PaymentStatus::Processing->value : $transaction->status,
        ])->save();

        return $transaction;
    }

    public function markFailed(PortalPaymentTransaction $transaction, string $reason, array $context = []): PortalPaymentTransaction
    {
        if ($transaction->statusEnum()->isSuccessful()) {
            return $transaction;
        }

        $transaction->forceFill([
            'status' => PaymentStatus::Failed->value,
            'failure_reason' => Str::limit($reason, 490),
        ])->save();

        Log::warning('Portal payment failed', [
            'reference' => $transaction->reference,
            'provider' => $transaction->provider,
            'reason' => $reason,
        ] + $context);

        return $transaction;
    }

    public function findOwned(Customer $customer, string $reference): ?PortalPaymentTransaction
    {
        return PortalPaymentTransaction::query()
            ->ownedBy((int) $customer->id)
            ->where('reference', $reference)
            ->first();
    }

    private function reuse(PortalPaymentTransaction $transaction, string $fingerprint): PortalPaymentTransaction
    {
        if (! hash_equals((string) $transaction->fingerprint, $fingerprint)) {
            throw new IdempotencyConflictException(
                __('Cette clé d’idempotence a déjà été utilisée pour un autre paiement.')
            );
        }

        return $transaction;
    }

    private function fingerprint(string $provider, int $customerId, ?int $saleId, float $amount): string
    {
        return hash('sha256', implode('|', [
            $provider,
            $customerId,
            $saleId ?? 'none',
            number_format($amount, 2, '.', ''),
            (string) config('portal.currency', 'XOF'),
        ]));
    }

    private function nextReference(): string
    {
        return 'PTL-' . now()->format('Ymd') . '-' . strtoupper(Str::random(8));
    }

    /**
     * Ne jamais stocker de secret ou de donnée de carte dans les payloads.
     */
    private function sanitize(array $payload): array
    {
        $blocked = ['api_key', 'api_secret', 'client_secret', 'webhook_secret', 'callback_secret', 'merchant_key', 'authorization', 'access_token', 'pay_token'];
        foreach ($payload as $key => $value) {
            if (in_array(strtolower((string) $key), $blocked, true)) {
                $payload[$key] = '[redacted]';
            } elseif (is_array($value)) {
                $payload[$key] = $this->sanitize($value);
            }
        }

        return $payload;
    }
}
