<?php

namespace Tests\Unit\BrsaModules\Portal;

require_once __DIR__ . '/PortalTestCase.php';

use Modules\Portal\Services\OrangeMoneyService;

final class OrangeMoneyServiceTest extends PortalTestCase
{
    private function service(array $overrides = []): OrangeMoneyService
    {
        return new OrangeMoneyService($overrides + [
            'enabled' => true,
            'client_id' => 'client',
            'client_secret' => 'secret',
            'merchant_key' => 'merchant',
            'callback_secret' => 'orange_callback_secret',
            'webhook_tolerance' => 0,
        ]);
    }

    public function test_it_is_configured_only_with_all_required_credentials(): void
    {
        $this->assertFalse((new OrangeMoneyService([]))->isConfigured());
        $this->assertFalse((new OrangeMoneyService(['client_id' => 'a', 'client_secret' => 'b']))->isConfigured());
        $this->assertTrue($this->service()->isConfigured());
    }

    public function test_it_accepts_a_valid_callback_signature(): void
    {
        $body = 'status=SUCCESS&order_id=PTL-1&amount=1000';
        $signature = hash_hmac('sha256', $body, 'orange_callback_secret');

        $this->assertTrue($this->service()->verifyWebhookSignature($body, $signature));
    }

    public function test_it_rejects_an_invalid_callback_signature(): void
    {
        $body = 'status=SUCCESS&order_id=PTL-1';
        $signature = hash_hmac('sha256', $body, 'wrong_secret');

        $this->assertFalse($this->service()->verifyWebhookSignature($body, $signature));
    }

    public function test_it_rejects_callbacks_without_callback_secret(): void
    {
        $service = new OrangeMoneyService([
            'enabled' => true,
            'client_id' => 'client',
            'client_secret' => 'secret',
            'merchant_key' => 'merchant',
        ]);
        $body = 'status=SUCCESS';

        $this->assertFalse($service->canVerifyCallbacks());
        $this->assertFalse($service->verifyWebhookSignature($body, hash_hmac('sha256', $body, '')));
    }

    public function test_it_accepts_a_timestamped_signature(): void
    {
        $body = '{"status":"SUCCESS"}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'orange_callback_secret');
        $service = $this->service(['webhook_tolerance' => 300]);

        $this->assertTrue($service->verifyWebhookSignature($body, "t={$timestamp},v1={$signature}"));
    }

    public function test_it_normalizes_a_success_callback(): void
    {
        $normalized = $this->service()->normalizeCallback([
            'status' => 'SUCCESS',
            'order_id' => 'PTL-20260101-ABCDEFGH',
            'txnid' => 'TX-99',
            'amount' => '2500',
            'notif_token' => 'notif-1',
        ]);

        $this->assertSame('paid', $normalized['status']);
        $this->assertSame('PTL-20260101-ABCDEFGH', $normalized['reference']);
        $this->assertSame('TX-99', $normalized['provider_transaction_id']);
        $this->assertSame(2500.0, $normalized['amount']);
        $this->assertSame('notif-1', $normalized['notif_token']);
    }

    public function test_it_normalizes_a_failed_callback(): void
    {
        $this->assertSame('failed', $this->service()->normalizeCallback(['status' => 'FAILED'])['status']);
    }

    public function test_it_normalizes_a_pending_callback(): void
    {
        $this->assertSame('processing', $this->service()->normalizeCallback(['status' => 'PENDING'])['status']);
    }
}
