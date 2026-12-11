<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // -----------------------------------------------------------------
        // Chauffeurs
        // -----------------------------------------------------------------
        Schema::create('fleet_drivers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedInteger('employee_id')->nullable()->index();
            $table->unsignedInteger('user_id')->nullable()->index();
            $table->string('name', 191);
            $table->string('phone', 40)->nullable();
            $table->string('license_no', 40);
            $table->string('license_category', 10)->nullable();
            $table->date('license_expires_at')->nullable()->index();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // -----------------------------------------------------------------
        // Véhicules (extension de assets)
        // -----------------------------------------------------------------
        Schema::create('fleet_vehicles', function (Blueprint $table) {
            $table->id();
            // Référence socle : assets.id (unsignedInteger) sans contrainte inter-module.
            $table->unsignedInteger('asset_id')->nullable()->unique();
            $table->unsignedInteger('warehouse_id')->nullable()->index();
            $table->string('code', 40)->unique();
            $table->string('plate_number', 20)->unique();
            $table->string('make', 60);
            $table->string('model', 60);
            $table->unsignedSmallInteger('year')->nullable();
            $table->string('vin', 40)->nullable();
            $table->string('vehicle_type', 20)->default('car')->index();
            $table->string('ownership_type', 20)->default('owned');
            $table->string('status', 20)->default('available')->index();
            $table->decimal('odometer', 12, 1)->default(0);
            $table->string('odometer_unit', 10)->default('km');
            $table->string('fuel_type', 20)->default('diesel');
            $table->decimal('tank_capacity', 8, 2)->nullable();
            $table->date('acquisition_date')->nullable();
            $table->decimal('acquisition_cost', 18, 4)->nullable();
            $table->date('insurance_expires_at')->nullable()->index();
            $table->date('technical_visit_expires_at')->nullable()->index();
            $table->decimal('next_maintenance_odometer', 12, 1)->nullable();
            $table->date('next_maintenance_date')->nullable();
            $table->unsignedBigInteger('driver_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('driver_id')->references('id')->on('fleet_drivers')->nullOnDelete();
        });

        // -----------------------------------------------------------------
        // Affectations véhicule <-> chauffeur <-> projet/chantier
        // -----------------------------------------------------------------
        Schema::create('fleet_assignments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->unsignedBigInteger('driver_id')->nullable()->index();
            $table->dateTime('assigned_from');
            $table->dateTime('assigned_until')->nullable();
            $table->decimal('odometer_start', 12, 1)->default(0);
            $table->decimal('odometer_end', 12, 1)->nullable();
            $table->unsignedBigInteger('project_id')->nullable()->index();
            $table->unsignedBigInteger('construction_site_id')->nullable()->index();
            $table->string('department', 60)->nullable();
            $table->string('purpose', 191)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('closed_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('fleet_vehicles')->cascadeOnDelete();
            $table->foreign('driver_id')->references('id')->on('fleet_drivers')->nullOnDelete();
            $table->index(['vehicle_id', 'status']);
        });

        // -----------------------------------------------------------------
        // Relevés kilométriques
        // -----------------------------------------------------------------
        Schema::create('fleet_odometer_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->date('reading_date');
            $table->decimal('odometer', 12, 1);
            $table->string('source', 20)->default('manual');
            $table->unsignedInteger('recorded_by')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('fleet_vehicles')->cascadeOnDelete();
            $table->index(['vehicle_id', 'reading_date']);
        });

        // -----------------------------------------------------------------
        // Carburant
        // -----------------------------------------------------------------
        Schema::create('fleet_fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->unsignedBigInteger('driver_id')->nullable()->index();
            $table->dateTime('fueled_at');
            $table->string('fuel_type', 20)->default('diesel');
            $table->decimal('liters', 10, 2);
            $table->decimal('unit_price', 10, 4);
            $table->decimal('total_amount', 18, 4);
            $table->decimal('odometer', 12, 1);
            $table->string('station_name', 191)->nullable();
            $table->unsignedInteger('supplier_id')->nullable()->index();
            $table->string('payment_method', 40)->nullable();
            $table->unsignedBigInteger('receipt_document_id')->nullable()->index();
            $table->unsignedInteger('expense_id')->nullable()->index();
            $table->boolean('is_full_tank')->default(true);
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('fleet_vehicles')->cascadeOnDelete();
            $table->foreign('driver_id')->references('id')->on('fleet_drivers')->nullOnDelete();
            $table->index(['vehicle_id', 'fueled_at']);
        });

        // -----------------------------------------------------------------
        // Entretiens / réparations
        // -----------------------------------------------------------------
        Schema::create('fleet_maintenance_orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->unsignedBigInteger('vehicle_id');
            $table->string('maintenance_type', 20)->default('preventive')->index();
            $table->unsignedInteger('supplier_id')->nullable()->index();
            $table->date('requested_at');
            $table->date('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->decimal('odometer', 12, 1)->nullable();
            $table->text('diagnosis')->nullable();
            $table->decimal('parts_cost', 18, 4)->default(0);
            $table->decimal('labor_cost', 18, 4)->default(0);
            $table->decimal('other_cost', 18, 4)->default(0);
            $table->decimal('total_cost', 18, 4)->default(0);
            $table->string('status', 20)->default('requested')->index();
            $table->unsignedInteger('expense_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('vehicle_id')->references('id')->on('fleet_vehicles')->cascadeOnDelete();
        });

        Schema::create('fleet_maintenance_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('maintenance_order_id');
            $table->string('item_type', 20)->default('part');
            $table->string('description', 191);
            $table->decimal('quantity', 10, 2)->default(1);
            $table->decimal('unit_price', 18, 4)->default(0);
            $table->decimal('total', 18, 4)->default(0);
            $table->timestamps();

            $table->foreign('maintenance_order_id')->references('id')->on('fleet_maintenance_orders')->cascadeOnDelete();
        });

        // -----------------------------------------------------------------
        // Incidents
        // -----------------------------------------------------------------
        Schema::create('fleet_incidents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->unsignedBigInteger('driver_id')->nullable()->index();
            $table->dateTime('incident_at');
            $table->string('incident_type', 20)->default('accident')->index();
            $table->string('severity', 20)->default('minor');
            $table->text('description');
            $table->string('location', 191)->nullable();
            $table->string('police_report_no', 60)->nullable();
            $table->string('insurance_claim_no', 60)->nullable();
            $table->decimal('repair_cost', 18, 4)->nullable();
            $table->string('status', 20)->default('open')->index();
            $table->timestamp('closed_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign('vehicle_id')->references('id')->on('fleet_vehicles')->cascadeOnDelete();
            $table->foreign('driver_id')->references('id')->on('fleet_drivers')->nullOnDelete();
        });

        // -----------------------------------------------------------------
        // Paramètres du module (seuils d'alerte, prix carburant…)
        // -----------------------------------------------------------------
        Schema::create('fleet_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_settings');
        Schema::dropIfExists('fleet_incidents');
        Schema::dropIfExists('fleet_maintenance_items');
        Schema::dropIfExists('fleet_maintenance_orders');
        Schema::dropIfExists('fleet_fuel_logs');
        Schema::dropIfExists('fleet_odometer_logs');
        Schema::dropIfExists('fleet_assignments');
        Schema::dropIfExists('fleet_vehicles');
        Schema::dropIfExists('fleet_drivers');
    }
};
