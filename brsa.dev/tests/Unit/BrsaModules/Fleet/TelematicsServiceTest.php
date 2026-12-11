<?php

namespace Tests\Unit\BrsaModules\Fleet;

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Schema;
use Modules\Fleet\Entities\TelematicsPosition;
use Modules\Fleet\Entities\Vehicle;
use Modules\Fleet\Services\TelematicsService;
use Tests\TestCase;

class TelematicsServiceTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<int, string> */
    private array $tempFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['fleet_vehicles', 'fleet_telematics_positions'] as $table) {
            if (! Schema::hasTable($table)) {
                $this->markTestSkipped("Table {$table} absente : exécuter php artisan migrate sur la base de test.");
            }
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            @unlink($file);
        }
        $this->tempFiles = [];

        parent::tearDown();
    }

    private function vehicle(array $attributes = []): Vehicle
    {
        $suffix = strtoupper(substr(uniqid(), -8));

        return Vehicle::create(array_merge([
            'code' => 'TST-' . $suffix,
            'plate_number' => 'TS-' . $suffix,
            'make' => 'Toyota',
            'model' => 'Hilux',
            'odometer' => 1000,
        ], $attributes));
    }

    /** Crée un CSV temporaire (nettoyé en fin de test). */
    private function csv(array $lines): string
    {
        $path = tempnam(sys_get_temp_dir(), 'brsa-fleet-test-');
        file_put_contents($path, implode(PHP_EOL, $lines) . PHP_EOL);
        $this->tempFiles[] = $path;

        return $path;
    }

    public function test_import_csv_ingere_les_positions(): void
    {
        $vehicle = $this->vehicle();
        $path = $this->csv([
            'vehicle_id;recorded_at;latitude;longitude;speed_kmh;odometer_km;ignition',
            "{$vehicle->id};2026-12-01 08:00:00;14,6928;-17,4467;42,5;1200,5;1",
        ]);

        $stats = app(TelematicsService::class)->ingestCsv($path);

        $this->assertSame(1, $stats['received']);
        $this->assertSame(1, $stats['created']);
        $this->assertSame(0, $stats['skipped']);
        $this->assertSame([], $stats['errors']);
        $this->assertDatabaseHas('fleet_telematics_positions', [
            'vehicle_id' => $vehicle->id,
            'odometer_km' => 1200.5,
        ]);
    }

    public function test_deduplication_par_vehicule_et_horodatage(): void
    {
        $vehicle = $this->vehicle();
        $path = $this->csv([
            'plate_number,recorded_at,latitude,longitude,speed_kmh',
            "{$vehicle->plate_number},2026-12-01 08:00:00,14.6928,-17.4467,50",
        ]);

        $service = app(TelematicsService::class);
        $first = $service->ingestCsv($path);
        $second = $service->ingestCsv($path);

        $this->assertSame(1, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(1, $second['duplicates']);
        $this->assertSame(1, $vehicle->telematicsPositions()->count());
        self::assertSame(1, TelematicsPosition::query()
            ->where('vehicle_id', $vehicle->id)
            ->where('recorded_at', '2026-12-01 08:00:00')
            ->count());
    }

    public function test_compteur_vehicule_mis_a_jour_si_superieur(): void
    {
        $vehicle = $this->vehicle(['odometer' => 1000]);
        $service = app(TelematicsService::class);

        $stats = $service->ingestCsv($this->csv([
            'vehicle_id,recorded_at,latitude,longitude,odometer_km',
            "{$vehicle->id},2026-12-01 08:00:00,14.69,-17.44,1500",
        ]));

        $this->assertSame(1, $stats['odometer_updates']);
        $this->assertSame(1500.0, (float) $vehicle->fresh()->odometer);

        // Un relevé inférieur ne fait jamais régresser le compteur.
        $service->ingestCsv($this->csv([
            'vehicle_id,recorded_at,latitude,longitude,odometer_km',
            "{$vehicle->id},2026-12-01 09:00:00,14.69,-17.44,1400",
        ]));

        $this->assertSame(1500.0, (float) $vehicle->fresh()->odometer);
    }

    public function test_position_suspecte_au_dela_du_seuil(): void
    {
        config(['fleet.telematics.speed_threshold_kmh' => 140]);
        $vehicle = $this->vehicle();

        $stats = app(TelematicsService::class)->ingestCsv($this->csv([
            'vehicle_id,recorded_at,latitude,longitude,speed_kmh',
            "{$vehicle->id},2026-12-01 08:00:00,14.69,-17.44,180",
        ]));

        $this->assertSame(1, $stats['suspicious']);
    }

    public function test_ligne_invalide_ignoree_sans_bloquer_le_lot(): void
    {
        $vehicle = $this->vehicle();

        $stats = app(TelematicsService::class)->ingestCsv($this->csv([
            'vehicle_id,recorded_at,latitude,longitude',
            '999999,2026-12-01 08:00:00,14.69,-17.44',
            "{$vehicle->id},2026-12-01 08:05:00,14.70,-17.45",
        ]));

        $this->assertSame(2, $stats['received']);
        $this->assertSame(1, $stats['created']);
        $this->assertSame(1, $stats['skipped']);
        $this->assertCount(1, $stats['errors']);
    }

    public function test_webhook_refuse_un_secret_invalide(): void
    {
        config(['fleet.telematics.webhook_secret' => 'secret-test']);

        $this->postJson('/api/fleet/telematics/webhook', ['positions' => []], [
            'X-Telematics-Secret' => 'mauvais-secret',
        ])->assertStatus(401);
    }

    public function test_webhook_ingere_les_positions_avec_le_bon_secret(): void
    {
        config(['fleet.telematics.webhook_secret' => 'secret-test']);
        $vehicle = $this->vehicle();

        $this->postJson('/api/fleet/telematics/webhook', [
            'positions' => [[
                'vehicle_id' => $vehicle->id,
                'recorded_at' => '2026-12-02 10:00:00',
                'latitude' => 14.6928,
                'longitude' => -17.4467,
                'speed_kmh' => 60,
                'odometer_km' => 1300,
            ]],
        ], [
            'X-Telematics-Secret' => 'secret-test',
        ])->assertOk()
            ->assertJsonPath('stats.created', 1);

        $this->assertSame(1300.0, (float) $vehicle->fresh()->odometer);
    }
}
