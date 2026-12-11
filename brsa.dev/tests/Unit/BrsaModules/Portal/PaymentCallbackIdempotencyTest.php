<?php

namespace Tests\Unit\BrsaModules\Portal;

require_once __DIR__ . '/PortalTestCase.php';

use App\Models\Customer;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Portal\Entities\PortalPaymentTransaction;
use Modules\Portal\Exceptions\IdempotencyConflictException;
use Modules\Portal\Services\CallbackProcessor;
use Modules\Portal\Services\PaymentTransactionService;

final class PaymentCallbackIdempotencyTest extends PortalTestCase
{
    use DatabaseTransactions;

    private PaymentTransactionService $transactions;
    private CallbackProcessor $callbacks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->transactions = new PaymentTransactionService();
        $this->callbacks = new CallbackProcessor($this->transactions);
    }

    public function test_reusing_an_idempotency_key_returns_the_same_transaction(): void
    {
        $customer = $this->customer();
        $key = 'idem-' . Str::uuid();

        $first = $this->transactions->open('wave', $customer, null, 10000, null, $key);
        $second = $this->transactions->open('wave', $customer, null, 10000, null, $key);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, PortalPaymentTransaction::where('idempotency_key', $key)->count());
    }

    public function test_reusing_an_idempotency_key_with_another_amount_conflicts(): void
    {
        $customer = $this->customer();
        $key = 'idem-' . Str::uuid();
        $this->transactions->open('wave', $customer, null, 10000, null, $key);

        $this->expectException(IdempotencyConflictException::class);
        $this->transactions->open('wave', $customer, null, 20000, null, $key);
    }

    public function test_a_replayed_paid_callback_is_a_noop(): void
    {
        $transaction = $this->pendingTransaction();
        $this->transactions->recordProviderResponse($transaction, ['id' => 'cos_1'], 'cos_1', 'https://pay.test/1');

        $first = $this->callbacks->process('wave', [
            'provider_reference' => 'cos_1',
            'reference' => $transaction->reference,
            'status' => 'paid',
            'amount' => 15000,
            'payload' => ['event' => 'first'],
        ]);
        $this->assertSame('paid', $first->status);
        $paidAt = $first->paid_at->toDateTimeString();

        $second = $this->callbacks->process('wave', [
            'provider_reference' => 'cos_1',
            'reference' => $transaction->reference,
            'status' => 'paid',
            'amount' => 15000,
            'payload' => ['event' => 'second'],
        ]);

        $fresh = $second->fresh();
        $this->assertSame('paid', $fresh->status);
        $this->assertSame(['event' => 'first'], $fresh->callback_payload);
        $this->assertSame($paidAt, $fresh->paid_at->toDateTimeString());
    }

    public function test_a_callback_for_an_unknown_transaction_changes_nothing(): void
    {
        $before = PortalPaymentTransaction::count();

        $result = $this->callbacks->process('wave', [
            'provider_reference' => 'does-not-exist',
            'status' => 'paid',
        ]);

        $this->assertNull($result);
        $this->assertSame($before, PortalPaymentTransaction::count());
    }

    public function test_an_amount_mismatch_marks_the_transaction_failed(): void
    {
        $transaction = $this->pendingTransaction();
        $this->transactions->recordProviderResponse($transaction, ['id' => 'cos_2'], 'cos_2', 'https://pay.test/2');

        $result = $this->callbacks->process('wave', [
            'provider_reference' => 'cos_2',
            'reference' => $transaction->reference,
            'status' => 'paid',
            'amount' => 100,
        ]);

        $fresh = $result->fresh();
        $this->assertSame('failed', $fresh->status);
        $this->assertNotNull($fresh->failure_reason);
        $this->assertNull($fresh->paid_at);
    }

    public function test_a_failed_callback_cannot_downgrade_a_paid_transaction(): void
    {
        $transaction = $this->pendingTransaction();
        $this->transactions->recordProviderResponse($transaction, ['id' => 'cos_3'], 'cos_3', 'https://pay.test/3');

        $this->callbacks->process('wave', [
            'provider_reference' => 'cos_3',
            'status' => 'paid',
            'amount' => 15000,
        ]);

        $result = $this->callbacks->process('wave', [
            'provider_reference' => 'cos_3',
            'status' => 'failed',
        ]);

        $this->assertSame('paid', $result->fresh()->status);
    }

    public function test_a_callback_with_a_wrong_notification_token_is_rejected(): void
    {
        $transaction = $this->pendingTransaction('orange_money');
        $this->transactions->recordProviderResponse($transaction, ['pay_token' => 'pay_1'], 'pay_1', 'https://pay.test/4', 'notif-expected');

        $result = $this->callbacks->process('orange_money', [
            'reference' => $transaction->reference,
            'status' => 'paid',
            'notif_token' => 'notif-wrong',
        ]);

        $this->assertNull($result);
        $fresh = $transaction->fresh();
        $this->assertSame('processing', $fresh->status);
    }

    private function pendingTransaction(string $provider = 'wave'): PortalPaymentTransaction
    {
        return $this->transactions->open(
            $provider,
            $this->customer(),
            null,
            15000,
            null,
            'idem-' . Str::uuid()
        );
    }

    private function customer(): Customer
    {
        return Customer::create([
            'customer_group_id' => 1,
            'name' => 'Client portail ' . Str::random(6),
            'company_name' => 'BRSA Test',
            'email' => Str::random(8) . '@example.test',
            'phone_number' => '770000000',
            'is_active' => true,
            'opening_balance' => 0,
        ]);
    }
}
