<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realestate_mandates', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('property_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->string('mandate_type', 20)->index();
            $table->boolean('is_exclusive')->default(false);
            $table->string('commission_type', 20)->default('percentage');
            $table->decimal('commission_rate', 8, 4)->nullable();
            $table->decimal('commission_fixed_amount', 18, 4)->nullable();
            $table->date('start_date');
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->date('signed_at')->nullable();
            $table->unsignedBigInteger('document_id')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('owner_id')->references('id')->on('realestate_owners')->restrictOnDelete();
            $table->foreign('property_id')->references('id')->on('realestate_properties')->nullOnDelete();
            $table->foreign('unit_id')->references('id')->on('realestate_units')->nullOnDelete();
        });

        Schema::create('realestate_leases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('mandate_id')->nullable();
            $table->string('lease_type', 20)->default('residential');
            $table->date('start_date');
            $table->date('end_date');
            $table->date('signed_at')->nullable();
            $table->decimal('rent_amount', 18, 4)->default(0);
            $table->decimal('charges_amount', 18, 4)->default(0);
            $table->decimal('deposit_amount', 18, 4)->default(0);
            $table->unsignedTinyInteger('payment_day')->default(1);
            $table->decimal('indexation_rate', 8, 4)->nullable();
            $table->boolean('vat_applicable')->default(false);
            $table->unsignedInteger('tax_id')->nullable()->index();
            $table->unsignedSmallInteger('notice_period_days')->default(30);
            $table->string('status', 30)->default('draft')->index();
            $table->date('termination_date')->nullable();
            $table->text('termination_reason')->nullable();
            $table->unsignedBigInteger('document_id')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['unit_id', 'status']);
            $table->index('tenant_id');
            $table->index('owner_id');
            $table->foreign('unit_id')->references('id')->on('realestate_units')->restrictOnDelete();
            $table->foreign('tenant_id')->references('id')->on('realestate_tenants')->restrictOnDelete();
            $table->foreign('owner_id')->references('id')->on('realestate_owners')->restrictOnDelete();
            $table->foreign('mandate_id')->references('id')->on('realestate_mandates')->nullOnDelete();
        });

        Schema::create('realestate_lease_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lease_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->date('due_date')->index();
            $table->decimal('rent_amount', 18, 4)->default(0);
            $table->decimal('charges_amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4)->default(0);
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedBigInteger('rent_invoice_id')->nullable()->index();
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();

            $table->unique(['lease_id', 'period_start']);
            $table->foreign('lease_id')->references('id')->on('realestate_leases')->cascadeOnDelete();
        });

        Schema::create('realestate_rent_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('lease_id');
            $table->unsignedBigInteger('schedule_id')->nullable()->index();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->date('invoice_date');
            $table->date('due_date')->index();
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('rent_amount', 18, 4)->default(0);
            $table->decimal('charges_amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4)->default(0);
            $table->decimal('paid_amount', 18, 4)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->unsignedInteger('sale_id')->nullable()->index();
            $table->string('quittance_no', 40)->nullable();
            $table->unsignedBigInteger('quittance_document_id')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('lease_id')->references('id')->on('realestate_leases')->restrictOnDelete();
            $table->foreign('schedule_id')->references('id')->on('realestate_lease_schedules')->nullOnDelete();
        });

        Schema::create('realestate_rent_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rent_invoice_id');
            $table->unsignedInteger('payment_id')->nullable()->index();
            $table->decimal('amount', 18, 4);
            $table->date('payment_date');
            $table->string('payment_method', 30)->default('cash');
            $table->string('reference_no', 80)->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('rent_invoice_id')->references('id')->on('realestate_rent_invoices')->cascadeOnDelete();
        });

        Schema::create('realestate_reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('rent_invoice_id');
            $table->unsignedTinyInteger('level')->default(1);
            $table->string('channel', 20)->default('email');
            $table->timestamp('sent_at')->nullable();
            $table->string('status', 20)->default('planned')->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('rent_invoice_id')->references('id')->on('realestate_rent_invoices')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realestate_reminders');
        Schema::dropIfExists('realestate_rent_payments');
        Schema::dropIfExists('realestate_rent_invoices');
        Schema::dropIfExists('realestate_lease_schedules');
        Schema::dropIfExists('realestate_leases');
        Schema::dropIfExists('realestate_mandates');
    }
};
