<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transit_dossiers', function (Blueprint $table) {
            $table->id();
            $table->string('reference_no', 191)->unique();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->string('type', 40)->default('import');
            $table->string('regime', 191)->nullable();
            $table->string('bl_number', 191)->nullable();
            $table->unsignedInteger('container_count')->default(0);
            $table->string('port_origin', 191)->nullable();
            $table->string('port_destination', 191)->nullable();
            $table->date('arrival_date')->nullable();
            $table->double('declared_value')->default(0);
            $table->unsignedInteger('currency_id')->nullable();
            $table->double('exchange_rate')->default(1);
            $table->double('duties_amount')->default(0);
            $table->double('taxes_amount')->default(0);
            $table->double('fees_amount')->default(0);
            $table->string('status', 40)->default('draft')->index();
            $table->unsignedTinyInteger('progress')->default(0);
            $table->unsignedInteger('assigned_to')->nullable()->index();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedInteger('sale_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
        });

        Schema::create('transit_containers', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dossier_id');
            $table->string('container_no', 191);
            $table->string('size', 20)->nullable();
            $table->string('seal_no', 191)->nullable();
            $table->double('weight')->nullable();
            $table->string('status', 40)->default('expected');
            $table->timestamps();

            $table->foreign('dossier_id')->references('id')->on('transit_dossiers')->cascadeOnDelete();
        });

        Schema::create('transit_declarations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dossier_id');
            $table->string('declaration_no', 191)->nullable();
            $table->string('customs_office', 191)->nullable();
            $table->string('regime_code', 40)->nullable();
            $table->text('hs_codes')->nullable();
            $table->double('declared_value')->default(0);
            $table->double('duties')->default(0);
            $table->double('taxes')->default(0);
            $table->date('liquidation_date')->nullable();
            $table->string('quittance_no', 191)->nullable();
            $table->string('status', 40)->default('draft');
            $table->timestamps();

            $table->foreign('dossier_id')->references('id')->on('transit_dossiers')->cascadeOnDelete();
        });

        Schema::create('transit_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dossier_id');
            $table->string('type', 40)->default('other');
            $table->string('name', 191);
            $table->string('file_path', 191);
            $table->unsignedInteger('uploaded_by')->nullable();
            $table->timestamps();

            $table->foreign('dossier_id')->references('id')->on('transit_dossiers')->cascadeOnDelete();
        });

        Schema::create('transit_costs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dossier_id');
            $table->string('label', 191);
            $table->string('type', 40)->default('debours');
            $table->double('amount')->default(0);
            $table->boolean('is_rebilled')->default(true);
            $table->unsignedInteger('supplier_id')->nullable()->index();
            $table->unsignedInteger('expense_id')->nullable()->index();
            $table->timestamps();

            $table->foreign('dossier_id')->references('id')->on('transit_dossiers')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transit_costs');
        Schema::dropIfExists('transit_documents');
        Schema::dropIfExists('transit_declarations');
        Schema::dropIfExists('transit_containers');
        Schema::dropIfExists('transit_dossiers');
    }
};
