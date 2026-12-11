<?php

namespace Tests\Unit\BrsaModules\Portal;

require_once __DIR__ . '/PortalTestCase.php';

use App\Models\Customer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Modules\Portal\Exceptions\PaymentProviderNotConfiguredException;
use Modules\Portal\Services\CallbackProcessor;
use Modules\Portal\Services\OrangeMoneyService;
use Modules\Portal\Services\PaymentTransactionService;
use Modules\Portal\Services\WavePaymentService;

final class PaymentGatewayHttpTest extends PortalTestCase
{
    use DatabaseTransactions;

    public function test_wave_checkout_is_mocked_and_records_the_payment_url(): void
    {
        Http::fake([
            'api.wave.com/*' => Http::response([
                'id' => 'cos_http_1',
                'wave_launch_url' => 'https://pay.wave.test/1',
            ]),
        ]);

        $transactions = new PaymentTransactionService();
        $callbacks = new CallbackProcessor($transactions);
        $service = new WavePaymentService([
            'enabled' => true,
            'api_key' => 'wave_key',
            'webhook_secret' => 'wave_secret',
            'base_url' => 'https://api.wave.com/v1',
        ], $transactions, $callbacks);

        $transaction = $transactions->open('wave', $this->customer(), null, 15000, null, 'idem-' . Str::uuid());
        $service->checkout($transaction);

        $fresh = $transaction->fresh();
        $this->assertSame('cos_http_1', $fresh->provider_reference);
        $this->assertSame('https://pay.wave.test/1', $fresh->provider_payment_url);
        $this->assertSame('processing', $fresh->status);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/checkout/sessions')
            && $request['amount'] === '15000'
            && $request['currency'] === 'XOF'
            && $request['client_reference'] === $fresh->reference);
    }

    public function test_orange_money_checkout_is_mocked_and_records_notif_token(): void
    {
        Http::fake([
            'api.orange.com/oauth/v3/token' => Http::response(['access_token' => 'orange-token']),
            'api.orange.com/orange-money-webpay/dev/v1/webpayment' => Http::response([
                'payment_url' => 'https://orange.test/pay/1',
                'pay_token' => 'pay-token-1',
                'notif_token' => 'notif-token-1',
            ]),
        ]);

        $transactions = new PaymentTransactionService();
        $callbacks = new CallbackProcessor($transactions);
        $service = new OrangeMoneyService([
            'enabled' => true,
            'client_id' => 'client',
            'client_secret' => 'secret',
            'merchant_key' => 'merchant',
            'callback_secret' => 'callback-secret',
            'oauth_url' => 'https://api.orange.com/oauth/v3/token',
            'base_url' => 'https://api.orange.com/orange-money-webpay/dev/v1',
        ], $transactions, $callbacks);

        $transaction = $transactions->open('orange_money', $this->customer(), null, 25000, null, 'idem-' . Str::uuid());
        $service->checkout($transaction);

        $fresh = $transaction->fresh();
        $this->assertSame('pay-token-1', $fresh->provider_reference);
        $this->assertSame('notif-token-1', $fresh->provider_notif_token);
        $this->assertSame('https://orange.test/pay/1', $fresh->provider_payment_url);

        Http::assertSent(fn ($request) => str_contains($request->url(), '/webpayment')
            && $request['order_id'] === $fresh->reference
            && $request['merchant_key'] === 'merchant');
    }

    public function test_checkout_without_configuration_is_refused(): void
    {
        $transactions = new PaymentTransactionService();
        $transaction = $transactions->open('wave', $this->customer(), null, 1000, null, 'idem-' . Str::uuid());

        $this->expectException(PaymentProviderNotConfiguredException::class);
        (new WavePaymentService([], $transactions))->checkout($transaction);
    }

    public function test_wave_callback_endpoint_accepts_a_signed_payload(): void
    {
        config(['portal.payments.wave.webhook_secret' => 'wave_secret']);
        $transactions = new PaymentTransactionService();
        $transaction = $transactions->open('wave', $this->customer(), null, 15000, null, 'idem-' . Str::uuid());
        $transactions->recordProviderResponse($transaction, ['id' => 'cos_cb_1'], 'cos_cb_1', 'https://pay.wave.test/1');

        $payload = [
            'type' => 'checkout.session.completed',
            'data' => [
                'id' => 'cos_cb_1',
                'payment_status' => 'succeeded',
                'amount' => 15000,
            ],
        ];
        $body = json_encode($payload);
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'wave_secret');

        $response = $this->call(
            'POST',
            '/portal/pay/wave/callback',
            [], [], [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_ACCEPT' => 'application/json',
                'HTTP_WAVE_SIGNATURE' => "t={$timestamp},v1={$signature}",
            ],
            $body
        );

        $response->assertOk();
        $this->assertSame('paid', $transaction->fresh()->status);
    }

    public function test_wave_callback_endpoint_rejects_an_unsigned_payload(): void
    {
        $response = $this->postJson('/portal/pay/wave/callback', [
            'type' => 'checkout.session.completed',
            'data' => ['id' => 'cos_cb_2'],
        ]);

        $response->assertForbidden();
    }

    public function test_orange_callback_endpoint_accepts_a_signed_payload(): void
    {
        config(['portal.payments.orange_money.callback_secret' => 'orange_callback_secret']);

        $transactions = new PaymentTransactionService();
        $transaction = $transactions->open('orange_money', $this->customer(), null, 5000, null, 'idem-' . Str::uuid());
        $transactions->recordProviderResponse($transaction, ['pay_token' => 'pay_cb_1'], 'pay_cb_1', 'https://orange.test/1', 'notif-cb-1');

        $payload = [
            'status' => 'SUCCESS',
            'order_id' => $transaction->reference,
            'amount' => 5000,
            'notif_token' => 'notif-cb-1',
            'txnid' => 'TX-CB-1',
        ];
        $body = http_build_query($payload);
        $signature = hash_hmac('sha256', $body, 'orange_callback_secret');

        $response = $this->call(
            'POST',
            '/portal/pay/orange/callback',
            $payload,
            [], [],
            [
                'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
                'HTTP_X_ORANGE_SIGNATURE' => $signature,
            ],
            $body
        );

        $response->assertOk();
        $fresh = $transaction->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertSame('TX-CB-1', $fresh->provider_transaction_id);
    }

    private function customer(): Customer
    {
        return Customer::create([
            'customer_group_id' => 1,
            'name' => 'Client portail ' . Str::random(6),
            'email' => Str::random(8) . '@example.test',
            'phone_number' => '770000000',
            'is_active' => true,
            'opening_balance' => 0,
        ]);
    }
}
