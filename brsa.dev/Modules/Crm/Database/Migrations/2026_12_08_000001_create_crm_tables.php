<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('crm_pipelines', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('crm_stages', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pipeline_id');
            $table->string('name', 120);
            $table->unsignedTinyInteger('probability')->default(0);
            $table->string('type', 20)->default('open');
            $table->string('color', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->unsignedSmallInteger('rotting_days')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('pipeline_id')->references('id')->on('crm_pipelines')->cascadeOnDelete();
            $table->index(['pipeline_id', 'sort_order']);
        });

        Schema::create('crm_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_lost_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('crm_leads', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 191);
            $table->string('company_name', 191)->nullable();
            $table->string('contact_name', 191)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedInteger('owner_id');
            $table->string('status', 20)->default('new');
            $table->smallInteger('score')->nullable();
            $table->unsignedInteger('customer_id')->nullable();
            $table->text('notes')->nullable();
            $table->dateTime('next_activity_at')->nullable();
            $table->dateTime('last_contacted_at')->nullable();
            $table->timestamp('converted_at')->nullable();
            $table->unsignedInteger('converted_by')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('source_id')->references('id')->on('crm_sources')->nullOnDelete();
            $table->index('owner_id');
            $table->index('status');
            $table->index('customer_id');
            $table->index('email');
            $table->index('phone');
            $table->index(['owner_id', 'status']);
        });

        Schema::create('crm_contacts', function (Blueprint $table) {
            $table->id();
            $table->string('contactable_type', 191);
            $table->unsignedBigInteger('contactable_id');
            $table->string('name', 191);
            $table->string('job_title', 191)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('phone', 40)->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();

            $table->index(['contactable_type', 'contactable_id'], 'crm_contacts_contactable_index');
        });

        Schema::create('crm_opportunities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 191);
            $table->unsignedBigInteger('pipeline_id');
            $table->unsignedBigInteger('stage_id');
            $table->unsignedBigInteger('lead_id')->nullable();
            $table->unsignedInteger('customer_id')->nullable();
            $table->unsignedInteger('owner_id');
            $table->decimal('amount', 18, 4)->default(0);
            $table->unsignedInteger('currency_id')->nullable();
            $table->decimal('exchange_rate', 18, 8)->default(1);
            $table->decimal('amount_xof', 18, 4)->default(0);
            $table->unsignedTinyInteger('probability')->default(0);
            $table->date('expected_close_date')->nullable();
            $table->string('status', 20)->default('open');
            $table->timestamp('won_at')->nullable();
            $table->timestamp('lost_at')->nullable();
            $table->unsignedBigInteger('lost_reason_id')->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->unsignedInteger('quotation_id')->nullable();
            $table->unsignedInteger('sale_id')->nullable();
            $table->text('description')->nullable();
            $table->dateTime('next_activity_at')->nullable();
            $table->timestamp('stage_changed_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('pipeline_id')->references('id')->on('crm_pipelines')->restrictOnDelete();
            $table->foreign('stage_id')->references('id')->on('crm_stages')->restrictOnDelete();
            $table->foreign('lead_id')->references('id')->on('crm_leads')->nullOnDelete();
            $table->foreign('lost_reason_id')->references('id')->on('crm_lost_reasons')->nullOnDelete();
            $table->foreign('source_id')->references('id')->on('crm_sources')->nullOnDelete();
            $table->index('customer_id');
            $table->index('owner_id');
            $table->index('currency_id');
            $table->index('status');
            $table->index('quotation_id');
            $table->index('sale_id');
            $table->index(['pipeline_id', 'stage_id']);
            $table->index(['owner_id', 'status']);
        });

        Schema::create('crm_activities', function (Blueprint $table) {
            $table->id();
            $table->string('activity_type', 20);
            $table->string('subject', 191);
            $table->text('description')->nullable();
            $table->string('activityable_type', 191);
            $table->unsignedBigInteger('activityable_id');
            $table->dateTime('due_at');
            $table->dateTime('remind_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('status', 20)->default('planned');
            $table->text('outcome')->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['activityable_type', 'activityable_id'], 'crm_activities_activityable_index');
            $table->index('due_at');
            $table->index('status');
            $table->index('user_id');
        });

        Schema::create('crm_stage_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('opportunity_id');
            $table->unsignedBigInteger('from_stage_id')->nullable();
            $table->unsignedBigInteger('to_stage_id');
            $table->unsignedInteger('changed_by')->nullable();
            $table->timestamp('changed_at')->nullable();
            $table->unsignedBigInteger('duration_seconds')->nullable();
            $table->string('notes', 500)->nullable();

            $table->foreign('opportunity_id')->references('id')->on('crm_opportunities')->cascadeOnDelete();
            $table->foreign('from_stage_id')->references('id')->on('crm_stages')->nullOnDelete();
            $table->foreign('to_stage_id')->references('id')->on('crm_stages')->restrictOnDelete();
            $table->index(['opportunity_id', 'changed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('crm_stage_histories');
        Schema::dropIfExists('crm_activities');
        Schema::dropIfExists('crm_opportunities');
        Schema::dropIfExists('crm_contacts');
        Schema::dropIfExists('crm_leads');
        Schema::dropIfExists('crm_lost_reasons');
        Schema::dropIfExists('crm_sources');
        Schema::dropIfExists('crm_stages');
        Schema::dropIfExists('crm_pipelines');
    }
};
