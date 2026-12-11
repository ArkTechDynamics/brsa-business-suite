<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realestate_inspections', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lease_id');
            $table->unsignedBigInteger('unit_id');
            $table->string('inspection_type', 20)->default('move_in');
            $table->date('inspection_date');
            $table->unsignedInteger('inspector_id')->nullable()->index();
            $table->json('meter_readings')->nullable();
            $table->json('condition_notes')->nullable();
            $table->decimal('deposit_deduction_amount', 18, 4)->default(0);
            $table->unsignedBigInteger('document_id')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->timestamps();

            $table->foreign('lease_id')->references('id')->on('realestate_leases')->cascadeOnDelete();
            $table->foreign('unit_id')->references('id')->on('realestate_units')->restrictOnDelete();
        });

        Schema::create('realestate_maintenance_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('unit_id');
            $table->unsignedBigInteger('lease_id')->nullable();
            $table->unsignedBigInteger('tenant_id')->nullable();
            $table->string('title', 191);
            $table->text('description');
            $table->string('priority', 20)->default('medium');
            $table->date('reported_at');
            $table->unsignedInteger('assigned_supplier_id')->nullable()->index();
            $table->decimal('estimated_cost', 18, 4)->nullable();
            $table->decimal('actual_cost', 18, 4)->nullable();
            $table->string('status', 20)->default('reported')->index();
            $table->timestamp('completed_at')->nullable();
            $table->unsignedInteger('expense_id')->nullable()->index();
            $table->timestamps();

            $table->foreign('unit_id')->references('id')->on('realestate_units')->restrictOnDelete();
            $table->foreign('lease_id')->references('id')->on('realestate_leases')->nullOnDelete();
            $table->foreign('tenant_id')->references('id')->on('realestate_tenants')->nullOnDelete();
        });

        Schema::create('realestate_owner_statements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('owner_id');
            $table->date('period_start');
            $table->date('period_end');
            $table->decimal('gross_rent', 18, 4)->default(0);
            $table->decimal('management_fees', 18, 4)->default(0);
            $table->decimal('other_charges', 18, 4)->default(0);
            $table->decimal('tax_withheld', 18, 4)->default(0);
            $table->decimal('net_payable', 18, 4)->default(0);
            $table->string('status', 20)->default('draft')->index();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['owner_id', 'period_start']);
            $table->foreign('owner_id')->references('id')->on('realestate_owners')->restrictOnDelete();
        });

        Schema::create('realestate_owner_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('statement_id');
            $table->string('line_type', 20);
            $table->string('reference_type', 40)->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('label', 191);
            $table->decimal('debit', 18, 4)->default(0);
            $table->decimal('credit', 18, 4)->default(0);
            $table->decimal('amount', 18, 4)->default(0);
            $table->timestamps();

            $table->foreign('statement_id')->references('id')->on('realestate_owner_statements')->cascadeOnDelete();
        });

        Schema::create('realestate_owner_payouts', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('owner_id');
            $table->unsignedBigInteger('statement_id')->nullable();
            $table->date('payout_date');
            $table->decimal('amount', 18, 4);
            $table->string('payment_method', 30)->default('bank');
            $table->string('bank_reference', 80)->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->string('accounting_status', 20)->default('pending')->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('owner_id')->references('id')->on('realestate_owners')->restrictOnDelete();
            $table->foreign('statement_id')->references('id')->on('realestate_owner_statements')->nullOnDelete();
        });

        Schema::create('realestate_commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mandate_id')->nullable();
            $table->string('source_type', 20);
            $table->unsignedBigInteger('source_id');
            $table->string('commission_type', 20)->default('percentage');
            $table->decimal('base_amount', 18, 4)->default(0);
            $table->decimal('rate', 8, 4)->nullable();
            $table->decimal('amount', 18, 4)->default(0);
            $table->decimal('tax_amount', 18, 4)->default(0);
            $table->decimal('total_amount', 18, 4)->default(0);
            $table->unsignedInteger('invoice_id')->nullable()->index();
            $table->string('status', 20)->default('pending')->index();
            $table->date('earned_at')->nullable();
            $table->timestamps();

            $table->index(['source_type', 'source_id']);
            $table->foreign('mandate_id')->references('id')->on('realestate_mandates')->nullOnDelete();
        });

        Schema::create('realestate_sale_deals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('property_id')->nullable();
            $table->unsignedBigInteger('unit_id')->nullable();
            $table->unsignedInteger('buyer_customer_id')->index();
            $table->unsignedBigInteger('mandate_id')->nullable();
            $table->decimal('deal_price', 18, 4)->default(0);
            $table->decimal('commission_amount', 18, 4)->default(0);
            $table->string('status', 20)->default('prospect')->index();
            $table->unsignedInteger('quotation_id')->nullable()->index();
            $table->unsignedInteger('sale_id')->nullable()->index();
            $table->timestamp('completed_at')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('property_id')->references('id')->on('realestate_properties')->nullOnDelete();
            $table->foreign('unit_id')->references('id')->on('realestate_units')->nullOnDelete();
            $table->foreign('mandate_id')->references('id')->on('realestate_mandates')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realestate_sale_deals');
        Schema::dropIfExists('realestate_commissions');
        Schema::dropIfExists('realestate_owner_payouts');
        Schema::dropIfExists('realestate_owner_statement_lines');
        Schema::dropIfExists('realestate_owner_statements');
        Schema::dropIfExists('realestate_maintenance_requests');
        Schema::dropIfExists('realestate_inspections');
    }
};
