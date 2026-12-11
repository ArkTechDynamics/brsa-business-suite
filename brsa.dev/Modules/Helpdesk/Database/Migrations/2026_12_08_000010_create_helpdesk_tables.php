<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('helpdesk_sla_policies', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->text('description')->nullable();
            $table->unsignedInteger('first_response_minutes')->default(240);
            $table->unsignedInteger('resolution_minutes')->default(2880);
            $table->json('business_hours')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('helpdesk_ticket_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->unsignedBigInteger('sla_policy_id')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('helpdesk_ticket_categories')->nullOnDelete();
            $table->foreign('sla_policy_id')->references('id')->on('helpdesk_sla_policies')->nullOnDelete();
        });

        Schema::create('helpdesk_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('subject', 191);
            $table->longText('description');
            $table->unsignedBigInteger('category_id')->nullable();
            $table->string('priority', 20)->default('medium')->index();
            $table->string('status', 30)->default('new')->index();
            $table->string('requester_type', 191)->nullable();
            $table->unsignedBigInteger('requester_id')->nullable()->index();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->string('contact_name', 191)->nullable();
            $table->string('contact_email', 120)->nullable();
            $table->string('contact_phone', 40)->nullable();
            $table->string('source', 20)->default('portal');
            $table->unsignedInteger('assigned_to')->nullable()->index();
            $table->unsignedBigInteger('sla_policy_id')->nullable();
            $table->dateTime('first_response_due_at')->nullable();
            $table->dateTime('resolution_due_at')->nullable();
            $table->dateTime('first_responded_at')->nullable();
            $table->dateTime('resolved_at')->nullable();
            $table->dateTime('closed_at')->nullable();
            $table->dateTime('last_reply_at')->nullable();
            $table->dateTime('reopened_at')->nullable();
            $table->dateTime('sla_paused_at')->nullable();
            $table->unsignedInteger('sla_paused_minutes')->default(0);
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedInteger('sale_id')->nullable()->index();
            $table->unsignedTinyInteger('satisfaction_rating')->nullable();
            $table->string('satisfaction_comment', 500)->nullable();
            $table->string('tags', 255)->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'resolution_due_at']);
            $table->index(['status', 'first_response_due_at']);

            $table->foreign('category_id')->references('id')->on('helpdesk_ticket_categories')->nullOnDelete();
            $table->foreign('sla_policy_id')->references('id')->on('helpdesk_sla_policies')->nullOnDelete();
        });

        Schema::create('helpdesk_ticket_replies', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->string('author_type', 20)->default('user');
            $table->unsignedBigInteger('author_id')->nullable()->index();
            $table->longText('body');
            $table->boolean('is_internal_note')->default(false);
            $table->timestamps();

            $table->foreign('ticket_id')->references('id')->on('helpdesk_tickets')->cascadeOnDelete();
        });

        Schema::create('helpdesk_ticket_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->string('actor_type', 191)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 40)->index();
            $table->string('old_value', 191)->nullable();
            $table->string('new_value', 191)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('ticket_id')->references('id')->on('helpdesk_tickets')->cascadeOnDelete();
        });

        Schema::create('helpdesk_ticket_attachments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('ticket_id');
            $table->unsignedBigInteger('ticket_reply_id')->nullable();
            $table->string('file_name', 191);
            $table->string('file_path', 191);
            $table->string('mime_type', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->unsignedInteger('uploaded_by')->nullable()->index();
            $table->timestamps();

            $table->foreign('ticket_id')->references('id')->on('helpdesk_tickets')->cascadeOnDelete();
            $table->foreign('ticket_reply_id')->references('id')->on('helpdesk_ticket_replies')->cascadeOnDelete();
        });

        Schema::create('helpdesk_kb_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 120);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('parent_id')->references('id')->on('helpdesk_kb_categories')->nullOnDelete();
        });

        Schema::create('helpdesk_kb_articles', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('category_id');
            $table->string('title', 191);
            $table->string('slug', 191)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('content');
            $table->string('status', 20)->default('draft')->index();
            $table->string('visibility', 20)->default('internal')->index();
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('author_id')->nullable()->index();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('category_id')->references('id')->on('helpdesk_kb_categories')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('helpdesk_kb_articles');
        Schema::dropIfExists('helpdesk_kb_categories');
        Schema::dropIfExists('helpdesk_ticket_attachments');
        Schema::dropIfExists('helpdesk_ticket_activities');
        Schema::dropIfExists('helpdesk_ticket_replies');
        Schema::dropIfExists('helpdesk_tickets');
        Schema::dropIfExists('helpdesk_ticket_categories');
        Schema::dropIfExists('helpdesk_sla_policies');
    }
};
