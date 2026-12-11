<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('portal_payment_transactions')) {
            return;
        }

        Schema::create('portal_payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('provider', 30)->index();
            $table->string('provider_reference', 191)->nullable()->index();
            $table->string('provider_transaction_id', 191)->nullable()->index();
            $table->text('provider_payment_url')->nullable();
            $table->string('provider_notif_token', 191)->nullable();
            $table->unsignedInteger('customer_id')->index();
            $table->unsignedInteger('user_id')->nullable();
            $table->unsignedInteger('sale_id')->nullable()->index();
            $table->decimal('amount', 18, 2)->default(0);
            $table->string('currency', 10)->default('XOF');
            $table->string('status', 30)->default('pending')->index();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('fingerprint', 64)->nullable();
            $table->json('request_payload')->nullable();
            $table->json('response_payload')->nullable();
            $table->json('callback_payload')->nullable();
            $table->string('failure_reason', 500)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['customer_id', 'status'], 'portal_txn_customer_status_index');
            $table->index(['provider', 'provider_reference'], 'portal_txn_provider_reference_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('portal_payment_transactions');
    }
};
