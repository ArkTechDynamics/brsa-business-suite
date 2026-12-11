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

class OrangeMoneyService
{
    private readonly PaymentTransactionService $transactions;
    private readonly CallbackProcessor $callbacks;
    private ?string $accessToken = null;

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
        return PortalPaymentTransaction::PROVIDER_ORANGE;
    }

    public function isEnabled(): bool
    {
        return (bool) ($this->config['enabled'] ?? true);
    }

    public function isConfigured(): bool
    {
        return $this->isEnabled()
            && $this->filled($this->config['client_id'] ?? null)
            && $this->filled($this->config['client_secret'] ?? null)
            && $this->filled($this->config['merchant_key'] ?? null)
            && $this->canVerifyCallbacks();
    }

    public function canVerifyCallbacks(): bool
    {
        return $this->filled($this->config['callback_secret'] ?? null);
    }

    public function checkout(PortalPaymentTransaction $transaction): PortalPaymentTransaction
    {
        if (! $this->isConfigured()) {
            throw new PaymentProviderNotConfiguredException(__('Orange Money n’est pas configuré.'));
        }

        $token = $this->token();
        $payload = [
            'merchant_key' => (string) $this->config['merchant_key'],
            'currency' => (string) ($this->config['currency'] ?? 'XOF'),
            'order_id' => $transaction->reference,
            'amount' => (int) round((float) $transaction->amount),
            'return_url' => route('portal.payments.return', ['reference' => $transaction->reference]),
            'cancel_url' => route('portal.payments.cancel', ['reference' => $transaction->reference]),
            'notif_url' => route('portal.pay.orange.callback'),
            'reference' => $transaction->reference,
            'lang' => (string) ($this->config['lang'] ?? 'fr'),
        ];

        try {
            $response = Http::withToken($token)
                ->acceptJson()
                ->asJson()
                ->timeout((int) ($this->config['timeout'] ?? 20))
                ->post($this->baseUrl() . '/webpayment', $payload);
        } catch (\Throwable $e) {
            $this->transactions->markFailed($transaction, __('Passerelle Orange Money injoignable.'));

            throw new PaymentProviderException(__('La passerelle Orange Money est momentanément indisponible.'), 0, $e);
        }

        if ($response->failed()) {
            Log::error('Orange Money checkout failed', [
                'reference' => $transaction->reference,
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);
            $this->transactions->markFailed($transaction, __('Échec de l’initialisation du paiement Orange Money.'));

            throw new PaymentProviderException(__('Le paiement Orange Money n’a pas pu être initialisé.'));
        }

        $data = (array) ($response->json() ?? []);
        $paymentUrl = $data['payment_url'] ?? $data['pay_url'] ?? null;
        $payToken = $data['pay_token'] ?? null;
        $notifToken = $data['notif_token'] ?? null;

        if (! $paymentUrl || ! $payToken) {
            $this->transactions->markFailed($transaction, __('Réponse Orange Money incomplète.'));

            throw new PaymentProviderException(__('Réponse inattendue de la passerelle Orange Money.'));
        }

        return $this->transactions->recordProviderResponse(
            $transaction,
            $data,
            (string) $payToken,
            (string) $paymentUrl,
            $notifToken ? (string) $notifToken : null
        );
    }

    public function checkStatus(PortalPaymentTransaction $transaction): ?PaymentStatus
    {
        if (! $this->isConfigured() || ! $transaction->provider_reference) {
            return null;
        }

        try {
            $response = Http::withToken($this->token())
                ->acceptJson()
                ->asJson()
                ->timeout((int) ($this->config['timeout'] ?? 20))
                ->post($this->baseUrl() . '/transactionstatus', [
                    'order_id' => $transaction->reference,
                    'amount' => (int) round((float) $transaction->amount),
                    'pay_token' => $transaction->provider_reference,
                ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if ($response->failed()) {
            return null;
        }

        $data = (array) ($response->json() ?? []);
        $status = $this->mapStatus($data['status'] ?? null);

        $this->callbacks->process($this->provider(), [
            'reference' => $transaction->reference,
            'provider_reference' => null,
            'status' => $status->value,
            'provider_transaction_id' => $data['txnid'] ?? null,
            'payload' => $data,
        ]);

        return $status;
    }

    public function verifyWebhookSignature(string $rawBody, ?string $signatureHeader): bool
    {
        return $this->canVerifyCallbacks() && WebhookSignature::verify(
            $rawBody,
            $signatureHeader,
            (string) $this->config['callback_secret'],
            (int) ($this->config['webhook_tolerance'] ?? 0)
        );
    }

    public function handleCallback(string $rawBody, ?string $signatureHeader, array $payload): ?PortalPaymentTransaction
    {
        if (! $this->verifyWebhookSignature($rawBody, $signatureHeader)) {
            throw new InvalidWebhookSignatureException('Signature Orange Money invalide.');
        }

        return $this->callbacks->process(
            $this->provider(),
            $this->normalizeCallback($payload) + ['payload' => $payload]
        );
    }

    /**
     * Normalise une notification Orange Money Web Payment.
     */
    public function normalizeCallback(array $payload): array
    {
        $rawStatus = strtoupper(trim((string) ($payload['status'] ?? '')));
        $status = $this->mapStatus($rawStatus);
        $amount = $payload['amount'] ?? null;

        return [
            'reference' => $payload['order_id'] ?? $payload['reference'] ?? null,
            'provider_reference' => null,
            'provider_transaction_id' => $payload['txnid'] ?? $payload['transaction_id'] ?? null,
            'notif_token' => $payload['notif_token'] ?? null,
            'amount' => ($amount !== null && ($this->config['verify_callback_amount'] ?? true))
                ? (float) $amount
                : null,
            'status' => $status->value,
            'raw_status' => $rawStatus,
        ];
    }

    private function token(): string
    {
        if ($this->accessToken) {
            return $this->accessToken;
        }

        try {
            $response = Http::asForm()
                ->withBasicAuth(
                    (string) ($this->config['client_id'] ?? ''),
                    (string) ($this->config['client_secret'] ?? '')
                )
                ->timeout((int) ($this->config['timeout'] ?? 20))
                ->post((string) ($this->config['oauth_url'] ?? 'https://api.orange.com/oauth/v3/token'), [
                    'grant_type' => 'client_credentials',
                ]);
        } catch (\Throwable $e) {
            throw new PaymentProviderException(__('Impossible de joindre Orange Money.'), 0, $e);
        }

        if ($response->failed()) {
            Log::error('Orange Money OAuth failed', [
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);

            throw new PaymentProviderException(__('Authentification Orange Money impossible.'));
        }

        $token = $response->json('access_token');
        if (! $token) {
            throw new PaymentProviderException(__('Jeton Orange Money absent de la réponse.'));
        }

        return $this->accessToken = (string) $token;
    }

    private function mapStatus(mixed $value): PaymentStatus
    {
        $value = strtoupper(trim((string) $value));

        return match (true) {
            in_array($value, ['SUCCESS', 'SUCCESSFUL', 'PAID', 'COMPLETED', '200'], true) => PaymentStatus::Paid,
            in_array($value, ['FAILED', 'FAILURE', 'ERROR', '400'], true) => PaymentStatus::Failed,
            in_array($value, ['CANCELLED', 'CANCELED'], true) => PaymentStatus::Cancelled,
            $value === 'EXPIRED' => PaymentStatus::Expired,
            in_array($value, ['INITIATED', 'PENDING', 'PROCESSING', '201'], true) => PaymentStatus::Processing,
            default => PaymentStatus::Pending,
        };
    }

    private function baseUrl(): string
    {
        return rtrim((string) ($this->config['base_url'] ?? 'https://api.orange.com/orange-money-webpay/dev/v1'), '/');
    }

    private function filled(mixed $value): bool
    {
        return trim((string) $value) !== '';
    }
}
