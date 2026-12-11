<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dms_folders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('name', 120);
            $table->string('path', 500)->default('/');
            $table->string('description', 255)->nullable();
            $table->string('module_context', 30)->nullable()->index();
            $table->boolean('is_system')->default(false);
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();

            $table->unique(['parent_id', 'name']);
            $table->foreign('parent_id')->references('id')->on('dms_folders')->nullOnDelete();
        });

        Schema::create('dms_documents', function (Blueprint $table) {
            $table->id();
            $table->char('uuid', 36)->unique();
            $table->unsignedBigInteger('folder_id')->nullable();
            $table->string('title', 191);
            $table->text('description')->nullable();
            $table->string('document_type', 40)->nullable()->index();
            $table->string('disk', 30)->default('documents');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->string('extension', 20)->nullable();
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->char('sha256', 64);
            $table->unsignedInteger('version')->default(1);
            $table->string('confidentiality', 20)->default('internal')->index();
            $table->string('status', 20)->default('active')->index();
            $table->date('expires_at')->nullable()->index();
            $table->date('retention_until')->nullable();
            $table->json('metadata')->nullable();
            $table->unsignedInteger('uploaded_by')->nullable()->index();
            $table->unsignedInteger('created_by')->nullable()->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index('folder_id');
            $table->index('sha256');
            $table->fullText(['title', 'description']);
            $table->foreign('folder_id')->references('id')->on('dms_folders')->nullOnDelete();
        });

        Schema::create('dms_document_versions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->unsignedInteger('version');
            $table->string('disk', 30)->default('documents');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->unsignedBigInteger('size_bytes')->default(0);
            $table->char('sha256', 64);
            $table->string('change_note', 255)->nullable();
            $table->unsignedInteger('uploaded_by')->nullable()->index();
            $table->timestamp('created_at')->nullable();

            $table->unique(['document_id', 'version']);
            $table->foreign('document_id')->references('id')->on('dms_documents')->cascadeOnDelete();
        });

        Schema::create('dms_document_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->string('linkable_type', 191);
            $table->unsignedBigInteger('linkable_id');
            $table->string('link_role', 40)->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['linkable_type', 'linkable_id']);
            $table->unique(['document_id', 'linkable_type', 'linkable_id', 'link_role'], 'dms_document_links_unique');
            $table->foreign('document_id')->references('id')->on('dms_documents')->cascadeOnDelete();
        });

        Schema::create('dms_document_shares', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->string('shareable_type', 191);
            $table->unsignedBigInteger('shareable_id');
            $table->boolean('can_view')->default(true);
            $table->boolean('can_download')->default(true);
            $table->boolean('can_upload')->default(false);
            $table->dateTime('expires_at')->nullable();
            $table->char('access_token', 64)->nullable()->unique();
            $table->dateTime('token_expires_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['shareable_type', 'shareable_id'], 'dms_shares_shareable_index');
            $table->index('document_id');
            $table->foreign('document_id')->references('id')->on('dms_documents')->cascadeOnDelete();
        });

        Schema::create('dms_tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->unique();
            $table->string('color', 20)->nullable();
            $table->timestamps();
        });

        Schema::create('dms_document_tag', function (Blueprint $table) {
            $table->unsignedBigInteger('document_id');
            $table->unsignedBigInteger('tag_id');

            $table->primary(['document_id', 'tag_id']);
            $table->foreign('document_id')->references('id')->on('dms_documents')->cascadeOnDelete();
            $table->foreign('tag_id')->references('id')->on('dms_tags')->cascadeOnDelete();
        });

        Schema::create('dms_document_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('document_id');
            $table->string('actor_type', 191)->nullable();
            $table->unsignedBigInteger('actor_id')->nullable();
            $table->string('action', 40)->index();
            $table->json('metadata')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->timestamp('created_at')->nullable();

            $table->index('document_id');
            $table->index(['actor_type', 'actor_id'], 'dms_activity_actor_index');
            $table->foreign('document_id')->references('id')->on('dms_documents')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dms_document_activities');
        Schema::dropIfExists('dms_document_tag');
        Schema::dropIfExists('dms_tags');
        Schema::dropIfExists('dms_document_shares');
        Schema::dropIfExists('dms_document_links');
        Schema::dropIfExists('dms_document_versions');
        Schema::dropIfExists('dms_documents');
        Schema::dropIfExists('dms_folders');
    }
};
