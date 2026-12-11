<?php

namespace Tests\Unit\BrsaModules\Portal;

require_once __DIR__ . '/PortalTestCase.php';

use Modules\Portal\Services\WavePaymentService;

final class WavePaymentServiceTest extends PortalTestCase
{
    private function service(array $overrides = []): WavePaymentService
    {
        return new WavePaymentService($overrides + [
            'enabled' => true,
            'api_key' => 'wave_key',
            'api_secret' => 'wave_secret',
            'webhook_secret' => 'wave_webhook_secret',
            'webhook_tolerance' => 300,
        ]);
    }

    public function test_it_accepts_a_valid_timestamped_signature(): void
    {
        $body = '{"type":"checkout.session.completed","data":{"id":"cos_1"}}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'wave_webhook_secret');

        $this->assertTrue(
            $this->service()->verifyWebhookSignature($body, "t={$timestamp},v1={$signature}")
        );
    }

    public function test_it_rejects_an_invalid_signature(): void
    {
        $body = '{"type":"checkout.session.completed"}';
        $timestamp = (string) time();
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'another_secret');

        $this->assertFalse(
            $this->service()->verifyWebhookSignature($body, "t={$timestamp},v1={$signature}")
        );
    }

    public function test_it_rejects_a_stale_timestamp(): void
    {
        $body = '{"type":"checkout.session.completed"}';
        $timestamp = (string) (time() - 1000);
        $signature = hash_hmac('sha256', $timestamp . '.' . $body, 'wave_webhook_secret');

        $this->assertFalse(
            $this->service()->verifyWebhookSignature($body, "t={$timestamp},v1={$signature}")
        );
    }

    public function test_it_accepts_a_plain_body_signature(): void
    {
        $body = 'callback-body';
        $signature = hash_hmac('sha256', $body, 'wave_webhook_secret');

        $this->assertTrue($this->service()->verifyWebhookSignature($body, $signature));
    }

    public function test_it_rejects_a_signature_when_no_secret_is_configured(): void
    {
        $service = new WavePaymentService(['enabled' => true, 'api_key' => 'wave_key']);
        $body = 'callback-body';

        $this->assertFalse(
            $service->verifyWebhookSignature($body, hash_hmac('sha256', $body, ''))
        );
    }

    public function test_it_is_not_configured_without_api_key_or_webhook_secret(): void
    {
        $this->assertFalse((new WavePaymentService([]))->isConfigured());
        $this->assertFalse((new WavePaymentService(['api_key' => 'key']))->isConfigured());
        $this->assertFalse((new WavePaymentService(['webhook_secret' => 'secret']))->isConfigured());
        $this->assertTrue($this->service()->isConfigured());
    }

    public function test_it_normalizes_a_completed_event_to_paid(): void
    {
        $normalized = $this->service()->normalizeCallback([
            'type' => 'checkout.session.completed',
            'data' => [
                'id' => 'cos_123',
                'client_reference' => 'PTL-20260101-ABCDEFGH',
                'payment_status' => 'succeeded',
                'payment_id' => 'pay_123',
            ],
        ]);

        $this->assertSame('paid', $normalized['status']);
        $this->assertSame('cos_123', $normalized['provider_reference']);
        $this->assertSame('PTL-20260101-ABCDEFGH', $normalized['reference']);
        $this->assertSame('pay_123', $normalized['provider_transaction_id']);
    }

    public function test_it_normalizes_a_failed_event_to_failed(): void
    {
        $normalized = $this->service()->normalizeCallback([
            'type' => 'checkout.session.payment_failed',
            'data' => ['id' => 'cos_456'],
        ]);

        $this->assertSame('failed', $normalized['status']);
    }

    public function test_it_normalizes_a_cancelled_event(): void
    {
        $normalized = $this->service()->normalizeCallback([
            'type' => 'checkout.session.cancelled',
            'data' => ['id' => 'cos_789'],
        ]);

        $this->assertSame('cancelled', $normalized['status']);
    }
}
