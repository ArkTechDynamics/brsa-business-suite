<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Base centrale (landlord) de la BRSA Business Suite.
 *
 * Cette migration ne s'exécute QUE sur la connexion `central` :
 *   php artisan migrate --path=database/migrations/central --database=central
 *
 * Aucune contrainte inter-bases : tenant_id est une colonne applicative, pas
 * une FK vers la base métier d'un tenant.
 */
return new class extends Migration
{
    private const CONNECTION = 'central';

    public function up(): void
    {
        $schema = Schema::connection(self::CONNECTION);

        // -----------------------------------------------------------------
        // Tenants et domaines
        // -----------------------------------------------------------------
        if (! $schema->hasTable('tenants')) {
            $schema->create('tenants', function (Blueprint $table) {
                $table->string('id', 50)->primary();
                $table->string('name', 191);
                $table->string('company_name', 191)->nullable();
                $table->string('email', 191)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('database', 100)->unique();
                $table->unsignedBigInteger('plan_id')->nullable()->index();
                $table->string('status', 20)->default('pending')->index();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('subscription_ends_at')->nullable();
                $table->json('settings')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('tenant_domains')) {
            $schema->create('tenant_domains', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50);
                $table->string('domain', 191)->unique();
                $table->boolean('is_primary')->default(false);
                $table->timestamp('verified_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        // -----------------------------------------------------------------
        // Offres et abonnements
        // -----------------------------------------------------------------
        if (! $schema->hasTable('plans')) {
            $schema->create('plans', function (Blueprint $table) {
                $table->id();
                $table->string('code', 50)->unique();
                $table->string('name', 191);
                $table->decimal('price_monthly', 18, 2)->default(0);
                $table->decimal('price_yearly', 18, 2)->default(0);
                $table->string('currency', 3)->default('XOF');
                $table->json('modules')->nullable();
                $table->json('features')->nullable();
                $table->json('limits')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('subscriptions')) {
            $schema->create('subscriptions', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->index();
                $table->unsignedBigInteger('plan_id');
                $table->string('status', 20)->default('trialing')->index();
                $table->string('billing_cycle', 20)->default('monthly');
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->timestamp('trial_ends_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
                $table->foreign('plan_id')->references('id')->on('plans')->restrictOnDelete();
            });
        }

        // -----------------------------------------------------------------
        // Facturation
        // -----------------------------------------------------------------
        if (! $schema->hasTable('invoices')) {
            $schema->create('invoices', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->index();
                $table->unsignedBigInteger('subscription_id')->nullable()->index();
                $table->string('number', 50)->unique();
                $table->string('status', 20)->default('draft')->index();
                $table->decimal('subtotal', 18, 2)->default(0);
                $table->decimal('tax', 18, 2)->default(0);
                $table->decimal('total', 18, 2)->default(0);
                $table->string('currency', 3)->default('XOF');
                $table->timestamp('due_at')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
                $table->foreign('subscription_id')->references('id')->on('subscriptions')->nullOnDelete();
            });
        }

        if (! $schema->hasTable('invoice_items')) {
            $schema->create('invoice_items', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id');
                $table->string('label', 191);
                $table->decimal('quantity', 12, 2)->default(1);
                $table->decimal('unit_price', 18, 2)->default(0);
                $table->decimal('total', 18, 2)->default(0);
                $table->timestamps();

                $table->foreign('invoice_id')->references('id')->on('invoices')->cascadeOnDelete();
            });
        }

        if (! $schema->hasTable('payments')) {
            $schema->create('payments', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('invoice_id');
                $table->string('tenant_id', 50)->index();
                $table->string('method', 30)->default('bank_transfer');
                $table->decimal('amount', 18, 2)->default(0);
                $table->string('reference', 100)->nullable()->unique();
                $table->timestamp('paid_at')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->timestamps();

                $table->foreign('invoice_id')->references('id')->on('invoices')->restrictOnDelete();
                $table->foreign('tenant_id')->references('id')->on('tenants')->restrictOnDelete();
            });
        }

        // -----------------------------------------------------------------
        // Exploitation
        // -----------------------------------------------------------------
        if (! $schema->hasTable('tenant_impersonations')) {
            $schema->create('tenant_impersonations', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->index();
                $table->unsignedBigInteger('superadmin_id');
                $table->unsignedBigInteger('tenant_user_id')->nullable();
                $table->string('token_hash', 64)->unique();
                $table->string('created_ip', 45)->nullable();
                $table->string('created_user_agent', 255)->nullable();
                $table->timestamp('expires_at');
                $table->timestamp('consumed_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        if (! $schema->hasTable('provisioning_runs')) {
            $schema->create('provisioning_runs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->index();
                $table->string('step', 100);
                $table->string('status', 20)->default('running')->index();
                $table->text('error')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        if (! $schema->hasTable('backup_runs')) {
            $schema->create('backup_runs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->index();
                $table->string('disk', 50)->default('local');
                $table->string('path', 500);
                $table->unsignedBigInteger('size_bytes')->default(0);
                $table->string('sha256', 64)->nullable();
                $table->boolean('encrypted')->default(false);
                $table->string('status', 20)->default('pending')->index();
                $table->timestamp('restored_at')->nullable();
                $table->timestamps();

                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        if (! $schema->hasTable('usage_metrics')) {
            $schema->create('usage_metrics', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->index();
                $table->string('metric', 50);
                $table->decimal('value', 18, 4)->default(0);
                $table->string('period', 20);
                $table->timestamps();

                $table->unique(['tenant_id', 'metric', 'period']);
                $table->foreign('tenant_id')->references('id')->on('tenants')->cascadeOnDelete();
            });
        }

        if (! $schema->hasTable('audit_logs')) {
            $schema->create('audit_logs', function (Blueprint $table) {
                $table->id();
                $table->string('tenant_id', 50)->nullable()->index();
                $table->string('actor_type', 50)->nullable();
                $table->unsignedBigInteger('actor_id')->nullable();
                $table->string('action', 100)->index();
                $table->string('ip', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->json('payload')->nullable();
                $table->timestamp('created_at')->nullable()->index();
            });
        }

        // -----------------------------------------------------------------
        // Administration centrale
        // -----------------------------------------------------------------
        if (! $schema->hasTable('central_admins')) {
            $schema->create('central_admins', function (Blueprint $table) {
                $table->id();
                $table->string('name', 191);
                $table->string('email', 191)->unique();
                $table->string('password', 191);
                $table->string('mfa_secret', 191)->nullable();
                $table->string('role', 30)->default('admin');
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_login_at')->nullable();
                $table->timestamps();
            });
        }

        if (! $schema->hasTable('central_settings')) {
            $schema->create('central_settings', function (Blueprint $table) {
                $table->string('key', 100)->primary();
                $table->json('value')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        $schema = Schema::connection(self::CONNECTION);

        foreach ([
            'central_settings', 'central_admins', 'audit_logs', 'usage_metrics', 'backup_runs',
            'provisioning_runs', 'tenant_impersonations', 'payments', 'invoice_items', 'invoices',
            'subscriptions', 'plans', 'tenant_domains', 'tenants',
        ] as $table) {
            $schema->dropIfExists($table);
        }
    }
};
