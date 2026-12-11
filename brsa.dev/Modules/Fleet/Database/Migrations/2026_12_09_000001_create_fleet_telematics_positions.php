<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Positions télématiques des véhicules. Migration additive : ne touche pas
 * aux tables Fleet existantes et peut être rejouée sans erreur.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fleet_telematics_positions')) {
            return;
        }

        Schema::create('fleet_telematics_positions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('vehicle_id');
            $table->dateTime('recorded_at');
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 11, 7);
            $table->decimal('speed_kmh', 6, 2)->nullable();
            $table->decimal('odometer_km', 12, 1)->nullable();
            $table->boolean('ignition')->nullable();
            $table->string('source', 30)->default('csv');
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            // Déduplication : une seule position par véhicule et horodatage.
            $table->unique(['vehicle_id', 'recorded_at'], 'fleet_telematics_vehicle_recorded_unique');
            $table->index('recorded_at');
            $table->foreign('vehicle_id')->references('id')->on('fleet_vehicles')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fleet_telematics_positions');
    }
};
