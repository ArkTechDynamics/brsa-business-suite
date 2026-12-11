<?php

namespace Modules\Portal\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Modules\Portal\Entities\PortalPaymentTransaction;
use Modules\Portal\Enums\PaymentStatus;
use Modules\Portal\Exceptions\InvalidWebhookSignatureException;
use Modules\Portal\Exceptions\PaymentProviderException;
use Modules\Portal\Exceptions\PaymentProviderNotConfiguredException;
use Modules\Portal\Services\Support\WebhookSignature;

class WavePaymentService
{
    private readonly PaymentTransactionService $transactions;
    private readonly CallbackProcessor $callbacks;

    public function __construct(
        private readonly array $config = [],
        ?PaymentTransactionService $transactions = null,
        ?CallbackProcessor $callbacks = null
    ) {
        $this->transactions = $transactions ?? new PaymentTransactionService();
        $this->callbacks = $callbacks ?? new CallbackProcessor($this->transactions);
    }

    public function provider(): string
    {
        return PortalPaymentTransaction::PROVIDER_WAVE;
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? true);
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && $this->filled($this->config['api_key'] ?? null)
            && $this->filled($this->config['webhook_secret'] ?? null);
    }

    public function checkout(PortalPaymentTransaction $transaction): PortalPaymentTransaction
    {
        if (! $this->isConfigured()) {
            throw new PaymentProviderNotConfiguredException(__('Wave n’est pas configuré.'));
        }

        $url = $this->baseUrl() . '/checkout/sessions';
        $payload = [
            'amount' => $this->amount($transaction->amount),
            'currency' => $transaction->currency ?: 'XOF',
            'success_url' => route('portal.payments.return', ['reference' => $transaction->reference]),
            'error_url' => route('portal.payments.cancel', ['reference' => $transaction->reference]),
            'client_reference' => $transaction->reference,
        ];

        try {
            $response = Http::withToken((string) $this->config['api_key'])
                ->acceptJson()
                ->asJson()
                ->timeout((int) ($this->config['timeout'] ?? 20))
                ->post($url, $payload);
        } catch (\Throwable $e) {
            $this->transactions->markFailed($transaction, __('Passerelle Wave injoignable.'));

            throw new PaymentProviderException(__('La passerelle Wave est momentanément indisponible.'), 0, $e);
        }

        if ($response->failed()) {
            Log::error('Wave checkout failed', [
                'reference' => $transaction->reference,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            $this->transactions->markFailed($transaction, __('Échec de l’initialisation du paiement Wave.'));

            throw new PaymentProviderException(__('Le paiement Wave n’a pas pu être initialisé.'));
        }

        $data = (array) ($response->json() ?? []);
        $providerReference = $data['id'] ?? $data['checkout_id'] ?? null;
        $paymentUrl = $data['wave_launch_url'] ?? $data['checkout_url'] ?? $data['payment_url'] ?? null;

        if (! $providerReference || ! $paymentUrl) {
            $this->transactions->markFailed($transaction, __('Réponse Wave incomplète.'));

            throw new PaymentProviderException(__('Réponse inattendue de la passerelle Wave.'));
        }

        return $this->transactions->recordProviderResponse(
            $transaction,
            $data,
            (string) $providerReference,
            (string) $paymentUrl
        );
    }

    public function checkStatus(PortalPaymentTransaction $transaction): ?PaymentStatus
    {
        if (! $this->isConfigured() || ! $transaction->provider_reference) {
            return null;
        }

        try {
            $response = Http::withToken((string) $this->config['api_key'])
                ->acceptJson()
                ->timeout((int) ($this->config['timeout'] ?? 20))
                ->get($this->baseUrl() . '/checkout/sessions/' . rawurlencode((string) $transaction->provider_reference));
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $data = (array) ($response->json() ?? []);
        $status = $this->mapStatus($data['payment_status'] ?? $data['checkout_status'] ?? null);

        $this->callbacks->process($this->provider(), [
            'provider_reference' => $transaction->provider_reference,
            'reference' => $transaction->reference,
            'status' => $status->value,
            'provider_transaction_id' => $data['payment_id'] ?? null,
            'payload' => $data,
        ]);

        return $status;
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        return WebhookSignature::verify(
            $rawBody,
            $signatureHeader,
            (string) ($this->config['webhook_secret'] ?? ''),
            (int) ($this->config['webhook_tolerance'] ?? 300)
        );
    }

    public function handleCallback(string $rawBody, ?string $signatureHeader, array $payload): ?PortalPaymentTransaction
    {
        if (! $this->verifyWebhookSignature($rawBody, $signatureHeader)) {
            throw new InvalidWebhookSignatureException('Signature Wave invalide.');
        }

        return $this->callbacks->process(
            $this->provider(),
            $this->normalizeCallback($payload) + ['payload' => $payload]
        );
    }

    /**
     * Normalise un événement Wave (checkout.session.completed, ..._failed, ...).
     */
    public function normalizeCallback(array $payload): array
    {
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : $payload;
        $type = strtolower((string) ($payload['type'] ?? $data['type'] ?? ''));
        $rawStatus = strtolower((string) ($data['payment_status'] ?? $data['status'] ?? ''));

        if ($rawStatus === '' && $type !== '') {
            $rawStatus = match (true) {
                str_contains($type, 'fail') => 'failed',
                str_contains($type, 'cancel') => 'cancelled',
                str_contains($type, 'expire') => 'expired',
                str_contains($type, 'complete') => 'succeeded',
                default => 'processing',
            };
        }

        $status = $this->mapStatus($rawStatus);
        $amount = $data['amount'] ?? null;
        $multiplier = (float) ($this->config['amount_multiplier'] ?? 1);

        return [
            'provider_reference' => $data['id'] ?? $payload['id'] ?? null,
            'reference' => $data['client_reference'] ?? $data['reference'] ?? null,
            'provider_transaction_id' => $data['payment_id'] ?? $data['transaction_id'] ?? null,
            'amount' => ($amount !== null && ($this->config['verify_callback_amount'] ?? true) && $multiplier > 0)
                ? ((float) $amount / $multiplier)
                : null,
            'status' => $status->value,
            'raw_status' => $rawStatus,
        ];
    }

    private function mapStatus(mixed $value): PaymentStatus
    {
        $value = strtolower(trim((string) $value));

        return match (true) {
            in_array($value, ['succeeded', 'success', 'paid', 'completed', 'complete'], true) => PaymentStatus::Paid,
            in_array($value, ['failed', 'declined', 'error'], true) => PaymentStatus::Failed,
            in_array($value, ['cancelled', 'canceled'], true) => PaymentStatus::Cancelled,
            $value === 'expired' => PaymentStatus::Expired,
            in_array($value, ['processing', 'open', 'pending'], true) => PaymentStatus::Processing,
            default => PaymentStatus::Pending,
        };
    }

    private function amount(float|int|string $amount): string
    {
        $multiplier = (float) ($this->config['amount_multiplier'] ?? 1);

        return (string) (int) round(((float) $amount) * $multiplier);
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($this->config['base_url'] ?? 'https://api.wave.com/v1'), '/');
    }

    private function filled(mixed $value): bool
    {
        return trim((string) $value) !== '';
    }
}
