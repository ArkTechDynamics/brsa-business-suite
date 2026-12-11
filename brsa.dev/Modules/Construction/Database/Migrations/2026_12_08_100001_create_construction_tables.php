<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // -------------------------------------------------------------
        // Chantiers (racine) — adossés à projects
        // -------------------------------------------------------------
        Schema::create('construction_sites', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('project_id')->nullable()->unique();
            $table->string('code', 40)->unique();
            $table->string('name', 191);
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->string('site_type', 30)->default('building');
            $table->string('address', 255)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedInteger('country_id')->nullable()->index();
            $table->date('start_date');
            $table->date('planned_end_date');
            $table->date('actual_end_date')->nullable();
            $table->decimal('contract_amount', 18, 4)->default(0);
            $table->decimal('budget_amount', 18, 4)->default(0);
            $table->decimal('retention_rate', 5, 2)->default(5);
            $table->decimal('advance_rate', 5, 2)->default(0);
            $table->unsignedInteger('manager_id')->nullable()->index();
            $table->string('engineer_name', 120)->nullable();
            $table->string('architect_name', 120)->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();
        });

        // -------------------------------------------------------------
        // Contrats et marchés
        // -------------------------------------------------------------
        Schema::create('construction_contracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->string('contract_no', 40)->unique();
            $table->string('contract_type', 30)->default('lump_sum');
            $table->decimal('amount', 18, 4)->default(0);
            $table->boolean('vat_applicable')->default(true);
            $table->date('signed_at')->nullable();
            $table->unsignedInteger('client_id')->nullable()->index();
            $table->decimal('retention_rate', 5, 2)->nullable();
            $table->decimal('advance_amount', 18, 4)->default(0);
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('document_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Lots techniques
        // -------------------------------------------------------------
        Schema::create('construction_lots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->string('code', 40);
            $table->string('name', 191);
            $table->text('description')->nullable();
            $table->decimal('budget_amount', 18, 4)->default(0);
            $table->decimal('weight', 6, 2)->nullable();
            $table->unsignedInteger('responsible_id')->nullable()->index();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['site_id', 'code']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Bordereau des prix unitaires (BPU)
        // -------------------------------------------------------------
        Schema::create('construction_price_schedule_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('lot_id')->nullable();
            $table->unsignedInteger('product_id')->nullable()->index();
            $table->string('item_code', 40);
            $table->string('designation', 191);
            $table->string('unit', 20)->default('u');
            $table->decimal('quantity', 14, 3)->default(0);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('total_price', 18, 4)->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['site_id', 'item_code']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
            $table->foreign('lot_id')->references('id')->on('construction_lots')->nullOnDelete();
        });

        // -------------------------------------------------------------
        // Métrés estimatifs
        // -------------------------------------------------------------
        Schema::create('construction_metre_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('lot_id')->nullable();
            $table->unsignedBigInteger('price_schedule_item_id')->nullable();
            $table->string('designation', 191);
            $table->string('unit', 20)->default('u');
            $table->decimal('quantity', 14, 3)->default(0);
            $table->decimal('unit_cost', 18, 4)->default(0);
            $table->decimal('total_cost', 18, 4)->default(0);
            $table->string('type', 30)->default('material');
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
            $table->foreign('lot_id')->references('id')->on('construction_lots')->nullOnDelete();
            $table->foreign('price_schedule_item_id')->references('id')->on('construction_price_schedule_items')->nullOnDelete();
        });

        // -------------------------------------------------------------
        // Planning / phases
        // -------------------------------------------------------------
        Schema::create('construction_phases', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('lot_id')->nullable();
            $table->string('name', 191);
            $table->date('planned_start');
            $table->date('planned_end');
            $table->date('actual_start')->nullable();
            $table->date('actual_end')->nullable();
            $table->decimal('progress_percent', 5, 2)->default(0);
            $table->decimal('weight', 6, 2)->default(1);
            $table->string('status', 30)->default('pending');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
            $table->foreign('lot_id')->references('id')->on('construction_lots')->nullOnDelete();
        });

        // -------------------------------------------------------------
        // Sous-traitance
        // -------------------------------------------------------------
        Schema::create('construction_subcontracts', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('lot_id')->nullable();
            $table->unsignedInteger('supplier_id')->nullable()->index();
            $table->string('subcontract_no', 40)->unique();
            $table->string('title', 191);
            $table->decimal('amount', 18, 4)->default(0);
            $table->decimal('retention_rate', 5, 2)->default(5);
            $table->decimal('advance_amount', 18, 4)->default(0);
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->string('status', 30)->default('draft');
            $table->unsignedBigInteger('document_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
            $table->foreign('lot_id')->references('id')->on('construction_lots')->nullOnDelete();
        });

        // -------------------------------------------------------------
        // Rapports journaliers
        // -------------------------------------------------------------
        Schema::create('construction_daily_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->date('report_date');
            $table->string('weather', 30)->nullable();
            $table->unsignedInteger('workforce_count')->default(0);
            $table->text('work_done');
            $table->text('incidents')->nullable();
            $table->text('equipment_notes')->nullable();
            $table->unsignedInteger('submitted_by')->nullable()->index();
            $table->unsignedInteger('validated_by')->nullable()->index();
            $table->string('status', 20)->default('draft');
            $table->timestamps();

            $table->unique(['site_id', 'report_date']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Situations de travaux / décomptes
        // -------------------------------------------------------------
        Schema::create('construction_statements', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('site_id');
            $table->unsignedInteger('statement_no');
            $table->date('period_start');
            $table->date('period_end');
            $table->date('statement_date');
            $table->decimal('previous_cumulative_amount', 18, 4)->default(0);
            $table->decimal('current_amount', 18, 4)->default(0);
            $table->decimal('cumulative_amount', 18, 4)->default(0);
            $table->decimal('retention_amount', 18, 4)->default(0);
            $table->decimal('advance_deduction', 18, 4)->default(0);
            $table->decimal('other_deductions', 18, 4)->default(0);
            $table->decimal('vat_rate', 5, 2)->default(18);
            $table->decimal('vat_amount', 18, 4)->default(0);
            $table->decimal('total_due', 18, 4)->default(0);
            $table->string('status', 30)->default('draft')->index();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('certified_at')->nullable();
            $table->timestamp('invoiced_at')->nullable();
            $table->unsignedInteger('certified_by')->nullable()->index();
            $table->unsignedInteger('sale_id')->nullable()->index();
            $table->text('rejection_reason')->nullable();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['site_id', 'statement_no']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        Schema::create('construction_statement_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('statement_id');
            $table->unsignedBigInteger('price_schedule_item_id')->nullable();
            $table->unsignedBigInteger('lot_id')->nullable();
            $table->string('designation', 191);
            $table->string('unit', 20)->default('u');
            $table->decimal('quantity_previous', 14, 3)->default(0);
            $table->decimal('quantity_current', 14, 3)->default(0);
            $table->decimal('quantity_cumulative', 14, 3)->default(0);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('amount_previous', 18, 4)->default(0);
            $table->decimal('amount_current', 18, 4)->default(0);
            $table->decimal('amount_cumulative', 18, 4)->default(0);
            $table->timestamps();

            $table->foreign('statement_id')->references('id')->on('construction_statements')->cascadeOnDelete();
            $table->foreign('price_schedule_item_id')->references('id')->on('construction_price_schedule_items')->nullOnDelete();
            $table->foreign('lot_id')->references('id')->on('construction_lots')->nullOnDelete();
        });

        // -------------------------------------------------------------
        // Avenants
        // -------------------------------------------------------------
        Schema::create('construction_variation_orders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->string('code', 40);
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->decimal('amount_delta', 18, 4)->default(0);
            $table->integer('time_extension_days')->default(0);
            $table->string('status', 30)->default('draft');
            $table->timestamp('approved_at')->nullable();
            $table->unsignedInteger('approved_by')->nullable()->index();
            $table->unsignedBigInteger('document_id')->nullable()->index();
            $table->timestamps();

            $table->unique(['site_id', 'code']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Registre des coûts (budget / engagé / réel / payé)
        // -------------------------------------------------------------
        Schema::create('construction_site_costs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->date('cost_date');
            $table->string('cost_type', 20)->default('actual');
            $table->string('source_type', 20)->default('other');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('label', 191);
            $table->decimal('amount', 18, 4)->default(0);
            $table->unsignedInteger('supplier_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->index(['site_id', 'cost_type', 'cost_date']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Engins / matériel affectés
        // -------------------------------------------------------------
        Schema::create('construction_equipment_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->unsignedInteger('asset_id')->index();
            $table->date('assigned_from');
            $table->date('assigned_until')->nullable();
            $table->unsignedInteger('operator_id')->nullable()->index();
            $table->decimal('hourly_rate', 18, 4)->default(0);
            $table->decimal('hours_used', 10, 2)->default(0);
            $table->decimal('total_cost', 18, 4)->default(0);
            $table->string('status', 20)->default('active');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['asset_id', 'status']);
            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Main-d'œuvre
        // -------------------------------------------------------------
        Schema::create('construction_labor_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->date('log_date');
            $table->unsignedInteger('employee_id')->nullable()->index();
            $table->string('worker_name', 191)->nullable();
            $table->decimal('hours', 8, 2)->default(0);
            $table->decimal('hourly_rate', 18, 4)->default(0);
            $table->decimal('total_cost', 18, 4)->default(0);
            $table->text('task_description')->nullable();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });

        // -------------------------------------------------------------
        // Réserves / malfaçons
        // -------------------------------------------------------------
        Schema::create('construction_reserves', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->unsignedBigInteger('statement_id')->nullable();
            $table->text('description');
            $table->string('severity', 20)->default('minor');
            $table->string('status', 20)->default('open');
            $table->timestamp('raised_at')->nullable();
            $table->timestamp('lifted_at')->nullable();
            $table->unsignedInteger('lifted_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
            $table->foreign('statement_id')->references('id')->on('construction_statements')->nullOnDelete();
        });

        // -------------------------------------------------------------
        // Réceptions (provisoire / définitive)
        // -------------------------------------------------------------
        Schema::create('construction_acceptances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('site_id');
            $table->string('acceptance_type', 20)->default('provisional');
            $table->date('acceptance_date');
            $table->unsignedBigInteger('report_document_id')->nullable()->index();
            $table->decimal('retention_release_amount', 18, 4)->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamp('signed_by_client_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('site_id')->references('id')->on('construction_sites')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('construction_acceptances');
        Schema::dropIfExists('construction_reserves');
        Schema::dropIfExists('construction_labor_logs');
        Schema::dropIfExists('construction_equipment_assignments');
        Schema::dropIfExists('construction_site_costs');
        Schema::dropIfExists('construction_variation_orders');
        Schema::dropIfExists('construction_statement_lines');
        Schema::dropIfExists('construction_statements');
        Schema::dropIfExists('construction_daily_reports');
        Schema::dropIfExists('construction_subcontracts');
        Schema::dropIfExists('construction_phases');
        Schema::dropIfExists('construction_metre_lines');
        Schema::dropIfExists('construction_price_schedule_items');
        Schema::dropIfExists('construction_lots');
        Schema::dropIfExists('construction_contracts');
        Schema::dropIfExists('construction_sites');
    }
};
