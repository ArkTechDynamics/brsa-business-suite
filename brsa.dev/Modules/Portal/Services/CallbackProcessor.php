<?php

namespace Modules\Portal\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Modules\Portal\Entities\PortalPaymentTransaction;
use Modules\Portal\Enums\PaymentStatus;

/**
 * Traitement idempotent des callbacks de paiement.
 *
 * La transaction est verrouillée (SELECT ... FOR UPDATE) : deux callbacks
 * concurrents pour le même paiement ne peuvent pas produire deux mises à jour.
 * Un callback rejoué sur une transaction déjà finale est un no-op.
 */
class CallbackProcessor
{
    public function __construct(private readonly PaymentTransactionService $transactions)
    {
    }

    /**
     * @param array{provider_reference?: ?string, reference?: ?string, status?: ?string, amount?: float|int|null, provider_transaction_id?: ?string, notif_token?: ?string, payload?: array, reason?: ?string} $callback
     */
    public function process(string $provider, array $callback): ?PortalPaymentTransaction
    {
        $providerReference = $this->clean($callback['provider_reference'] ?? null);
        $reference = $this->clean($callback['reference'] ?? null);
        $status = PaymentStatus::fromString($callback['status'] ?? null);
        $notifToken = $this->clean($callback['notif_token'] ?? null);
        $amount = $callback['amount'] ?? null;

        if (! $providerReference && ! $reference) {
            Log::warning('Portal callback without transaction identifier', ['provider' => $provider]);

            return null;
        }

        return DB::transaction(function () use (
            $provider, $providerReference, $reference, $status, $notifToken, $amount, $callback
        ) {
            $query = PortalPaymentTransaction::query()->where('provider', $provider);
            $query->where(function ($sub) use ($providerReference, $reference) {
                if ($providerReference) {
                    $sub->where('provider_reference', $providerReference);
                }
                if ($reference) {
                    $providerReference ? $sub->orWhere('reference', $reference) : $sub->where('reference', $reference);
                }
            });

            $transaction = $query->lockForUpdate()->first();
            if (! $transaction) {
                Log::warning('Portal callback for unknown transaction', [
                    'provider' => $provider,
                    'provider_reference' => $providerReference,
                    'reference' => $reference,
                ]);

                return null;
            }

            $current = $transaction->statusEnum();

            // Idempotence : un callback rejoué ne modifie plus rien.
            if ($current->isFinal()) {
                return $transaction;
            }

            // Défense en profondeur : le jeton de notification doit correspondre.
            if ($notifToken && $transaction->provider_notif_token
                && ! hash_equals((string) $transaction->provider_notif_token, $notifToken)) {
                Log::warning('Portal callback notification token mismatch', [
                    'reference' => $transaction->reference,
                    'provider' => $provider,
                ]);

                return null;
            }

            // Un montant incohérent ne doit jamais valider un paiement.
            if ($amount !== null && abs((float) $amount - (float) $transaction->amount) > 0.01) {
                $transaction->forceFill([
                    'status' => PaymentStatus::Failed->value,
                    'failure_reason' => __('Montant du callback incohérent avec la transaction.'),
                    'callback_payload' => $callback['payload'] ?? [],
                ])->save();

                Log::warning('Portal callback amount mismatch', [
                    'reference' => $transaction->reference,
                    'expected' => (float) $transaction->amount,
                    'received' => (float) $amount,
                ]);

                return $transaction;
            }

            if ($status === $current) {
                return $transaction;
            }

            // Ne jamais rétrograder un paiement en cours vers « en attente ».
            if ($current === PaymentStatus::Processing && $status === PaymentStatus::Pending) {
                return $transaction;
            }

            $transaction->forceFill([
                'status' => $status->value,
                'provider_transaction_id' => $callback['provider_transaction_id'] ?? $transaction->provider_transaction_id,
                'callback_payload' => $callback['payload'] ?? [],
                'paid_at' => $status->isSuccessful() ? ($transaction->paid_at ?? now()) : $transaction->paid_at,
                'failure_reason' => $status->isSuccessful()
                    ? null
                    : ($callback['reason'] ?? $transaction->failure_reason),
            ])->save();

            Log::info('Portal payment status updated', [
                'reference' => $transaction->reference,
                'provider' => $provider,
                'status' => $status->value,
            ]);

            return $transaction;
        });
    }

    private function clean(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }
}
