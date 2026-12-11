<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realestate_sequences', function (Blueprint $table) {
            $table->id();
            $table->string('sequence_key', 80)->unique();
            $table->string('prefix', 20);
            $table->string('reset_period', 20)->default('year');
            $table->unsignedTinyInteger('padding')->default(6);
            $table->unsignedBigInteger('next_number')->default(1);
            $table->string('last_period', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('realestate_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('realestate_owners', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->string('owner_type', 20)->default('individual');
            $table->string('name', 191);
            $table->string('company_name', 191)->nullable();
            $table->string('phone', 40);
            $table->string('email', 120)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('city', 80)->nullable();
            $table->unsignedInteger('country_id')->nullable()->index();
            $table->string('tax_id', 40)->nullable();
            $table->string('id_number', 60)->nullable();
            $table->string('bank_name', 120)->nullable();
            $table->string('bank_account', 60)->nullable();
            $table->string('iban', 60)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('realestate_properties', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('name', 191);
            $table->unsignedBigInteger('owner_id');
            $table->string('property_type', 30)->index();
            $table->string('address', 255);
            $table->string('city', 80)->default('Dakar');
            $table->string('district', 120)->nullable();
            $table->unsignedInteger('country_id')->nullable()->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('year_built')->nullable();
            $table->unsignedInteger('total_units')->default(0);
            $table->unsignedBigInteger('cover_document_id')->nullable();
            $table->decimal('sale_price', 18, 4)->nullable();
            $table->boolean('is_published')->default(false)->index();
            $table->timestamp('published_at')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('owner_id')->references('id')->on('realestate_owners')->restrictOnDelete();
        });

        Schema::create('realestate_units', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('property_id');
            $table->string('code', 30);
            $table->string('name', 120);
            $table->string('unit_type', 20)->default('apartment');
            $table->string('floor', 20)->nullable();
            $table->decimal('area_sqm', 10, 2)->nullable();
            $table->unsignedSmallInteger('rooms')->default(0);
            $table->unsignedSmallInteger('bathrooms')->default(0);
            $table->unsignedSmallInteger('capacity')->nullable();
            $table->decimal('rent_amount', 18, 4)->default(0);
            $table->decimal('charges_amount', 18, 4)->default(0);
            $table->decimal('deposit_amount', 18, 4)->default(0);
            $table->decimal('sale_price', 18, 4)->nullable();
            $table->string('status', 20)->default('available')->index();
            $table->text('description')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['property_id', 'code']);
            $table->index(['property_id', 'status']);
            $table->foreign('property_id')->references('id')->on('realestate_properties')->cascadeOnDelete();
        });

        Schema::create('realestate_tenants', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->string('tenant_type', 20)->default('individual');
            $table->string('name', 191);
            $table->string('company_name', 191)->nullable();
            $table->string('phone', 40);
            $table->string('email', 120)->nullable();
            $table->string('id_number', 60)->nullable();
            $table->string('tax_id', 40)->nullable();
            $table->string('address', 255)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realestate_tenants');
        Schema::dropIfExists('realestate_units');
        Schema::dropIfExists('realestate_properties');
        Schema::dropIfExists('realestate_owners');
        Schema::dropIfExists('realestate_settings');
        Schema::dropIfExists('realestate_sequences');
    }
};
